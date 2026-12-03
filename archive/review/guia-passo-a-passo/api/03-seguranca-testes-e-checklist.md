# API 03 — Segurança, testes e checklist final

> 🧩 **Proposta de implementação (pair programming) — ainda não existe no repositório.**
> Fecha o guia da API: segurança (RNF-03/04/07/14), testes Codeception (suite `api/tests`, seguindo o padrão já usado no projeto) e o checklist que liga os 14 endpoints ao requisito AMSI "C, R, U e D completos" de `Docs/estudo/android/11-aplicacao-ao-vollink.md`.

## 1. Segurança da API

### 1.1 HTTPS em produção (RNF-07)

`Docs/src/requisitos.md`, RNF-07: *"A comunicação entre cliente e servidor deve usar HTTPS (TLS 1.2 ou superior) em produção."* `Docs/src/arquitetura.md`, linha 97: *"A API usa HTTPS em produção."*

Proposta: forçar HTTPS a nível do Apache (não do Yii2), no `VirtualHost` de `api/web` em `environments/prod` (ficheiro de infraestrutura, fora do repositório da aplicação Yii2, mas documentado aqui para fechar o requisito):

```apache
<VirtualHost *:80>
    ServerName api.vollink.exemplo.pt
    Redirect permanent / https://api.vollink.exemplo.pt/
</VirtualHost>

<VirtualHost *:443>
    ServerName api.vollink.exemplo.pt
    DocumentRoot "/var/www/VolLink_Web/api/web"
    SSLEngine on
    SSLProtocol -all +TLSv1.2 +TLSv1.3
    SSLCertificateFile    /etc/letsencrypt/live/api.vollink.exemplo.pt/fullchain.pem
    SSLCertificateKeyFile /etc/letsencrypt/live/api.vollink.exemplo.pt/privkey.pem
</VirtualHost>
```

Em `dev` (XAMPP local, Android no emulador com `10.0.2.2`), HTTP simples é aceitável — por isso `android:usesCleartextTraffic="true"` só em desenvolvimento (`Docs/estudo/android/10-api-rest-volley.md`, secção 2, comentário explícito "só em desenvolvimento").

Dentro da aplicação Yii2, reforça-se com um filtro simples que recusa pedidos HTTP quando `YII_ENV_PROD`:

```php
// api/controllers/ApiController.php — acrescentar ao behaviors()
public function beforeAction($action): bool
{
    if (YII_ENV_PROD && !Yii::$app->request->isSecureConnection) {
        throw new \yii\web\BadRequestHttpException('HTTPS é obrigatório em produção.');
    }

    return parent::beforeAction($action);
}
```

### 1.2 Nunca expor `password_hash` / `auth_key` / `verification_token`

Já tratado nos serializadores manuais dos documentos 01 e 02 (`publicUser()`, `serialize()`): cada ação devolve um **array explícito** de campos, nunca `$model->toArray()` nem `$model->attributes` diretamente. É a defesa mais simples e auditável — qualquer `grep -R "attributes()" api/controllers` no code review deve dar zero resultados.

Se no futuro se migrar para `yii\rest\ActiveController` (serialização automática via `fields()`/`extraFields()`), a regra é a mesma: sobrepor `fields()` em cada modelo exposto pela API para excluir campos sensíveis:

```php
// Exemplo, SE se vier a usar ActiveController para User (não é o caso nos documentos 01/02, que serializam à mão)
public function fields(): array
{
    return ['id', 'username', 'email']; // nunca password_hash, auth_key, verification_token
}
```

### 1.3 `accessMobile` validado em todos os controladores

`Docs/src/permissoes.md`: *"A app Android usa `accessMobile`; no MVP, só o role `voluntario` a deve ter."* Isto é uma permissão **transversal** (o próprio acesso à API, não uma ação específica) — por isso fica melhor num único behavior comum em `ApiController`, aplicado a tudo exceto às rotas públicas:

```php
// api/controllers/ApiController.php
use yii\filters\AccessControl;

public function behaviors(): array
{
    $behaviors = parent::behaviors();
    // ... contentNegotiator, authenticator (documento 01) ...

    $behaviors['accessMobile'] = [
        'class' => AccessControl::class,
        'except' => $this->publicActions(), // override por controller: ['info'], ['login','register',...], ['index','view']
        'rules' => [
            ['allow' => true, 'roles' => ['accessMobile']],
        ],
    ];

    return $behaviors;
}

/** Ações públicas do controlador concreto; cada subclasse sobrepõe. */
protected function publicActions(): array
{
    return [];
}
```

Cada controlador define `publicActions()`: `AuthController` devolve `['register', 'login', 'verify-email', 'forgot-password']`; `EventController` devolve `['index', 'view']`; `SiteController` devolve `['info']`; `ApplicationController`, `ProfileController` e `NotificationController` devolvem `[]` (tudo exige `accessMobile`).

**Importante:** isto **não substitui** `applicationSubmit` em `ApplicationController` (documento 02) — são duas camadas: `accessMobile` garante "é um voluntário com direito a usar a API"; `applicationSubmit` garante "pode candidatar-se". Um `sysAdmin` autenticado nunca tem `accessMobile` (ver `Docs/src/permissoes.md`, tabela: `accessMobile` é ❌ para `sysAdmin` e `empresa`), logo nunca passa da primeira camada.

### 1.4 Rate limiting

RNF não lista um requisito explícito de rate limiting, mas é boa prática numa API pública com `POST /auth/login` (alvo típico de força bruta). Proposta opcional, usando o `RateLimiter` nativo do Yii2 REST, que exige que `User` implemente `yii\filters\RateLimitInterface`:

```php
// common/models/User.php — proposta opcional
use yii\filters\RateLimitInterface;

class User extends ActiveRecord implements IdentityInterface, RateLimitInterface
{
    public function getRateLimit($request, $action): array
    {
        return [60, 60]; // 60 pedidos por 60 segundos
    }

    public function loadAllowance($request, $action): array
    {
        return [$this->rate_limit_allowance ?? 60, time()];
    }

    public function saveAllowance($request, $action, $allowance, $timestamp): void
    {
        // requer colunas rate_limit_allowance / rate_limit_allowance_updated_at em user
        // — avaliar custo/benefício antes de migrar a tabela `user` (que a regra de
        // arquitetura.md diz para não alterar; preferir uma tabela nova se avançar).
    }
}
```

Dado que a tabela `user` **não deve ser alterada** (`Docs/estudo/plataformas/05-autenticacao-acf-rbac.md`, secção 2: "Não mexer nesta tabela"), a alternativa mais simples para o MVP é um rate limit **sem estado em BD**, a nível do Apache/`mod_ratelimit` ou um middleware simples por IP em `AuthController::beforeAction`, guardando contadores em cache (`Yii::$app->cache`, componente já disponível no Advanced):

```php
// AuthController::beforeAction — proposta leve, sem tocar na tabela user
public function beforeAction($action): bool
{
    if ($action->id === 'login') {
        $key = 'login-attempts:' . Yii::$app->request->userIP;
        $attempts = (int) (Yii::$app->cache->get($key) ?: 0);

        if ($attempts >= 10) {
            Yii::$app->response->statusCode = 429;
            Yii::$app->response->data = ['error' => 'Demasiadas tentativas. Tente novamente mais tarde.'];
            return false;
        }

        Yii::$app->cache->set($key, $attempts + 1, 60);
    }

    return parent::beforeAction($action);
}
```

### 1.5 CORS

O Android (Volley) **não corre num browser** — não envia `Origin` nem respeita CORS, por isso **CORS não é necessário** para a app Android em si. Só seria preciso se, no futuro, um cliente JavaScript (SPA) consumisse a mesma API a partir de outro domínio. Proposta, caso venha a ser preciso (não ativar agora, para não abrir a API a qualquer origem sem necessidade):

```php
// api/config/main.php — SE um cliente web vier a precisar
'as corsFilter' => [
    'class' => \yii\filters\Cors::class,
    'cors' => [
        'Origin' => ['https://vollink.exemplo.pt'],
        'Access-Control-Request-Method' => ['GET', 'POST', 'PUT', 'DELETE'],
        'Access-Control-Allow-Credentials' => false, // stateless, sem cookies
    ],
],
```

## 2. Testes — suite `api/tests` (Codeception)

### 2.1 Porque Codeception e não PHPUnit puro

`Docs/estudo/plataformas/05-autenticacao-acf-rbac.md`, secção 7.2: o template Advanced já usa **Codeception** em `frontend/`, `backend/` e `console/` ("✓ nos dois: ... testes Codeception"). A API segue o mesmo padrão, com uma suite própria `api/tests`, análoga a `frontend/tests` (não lida em detalhe aqui, mas o padrão Yii2 Advanced é idêntico nas 4 aplicações).

### 2.2 Estrutura proposta

```text
api/
└── tests/
    ├── _support/
    │   └── ApiTester.php
    ├── functional.suite.yml
    └── functional/
        ├── AuthCest.php
        ├── EventCest.php
        ├── ApplicationCest.php
        ├── ProfileCest.php
        └── NotificationCest.php
```

`api/tests/functional.suite.yml`:

```yaml
actor: ApiTester
modules:
    enabled:
        - REST:
            depends: PhpBrowser
            url: /vollink-api
        - Yii2:
            configFile: '/../../config/test.php'
```

### 2.3 Exemplo: `AuthCest.php` (login e token)

```php
<?php

declare(strict_types=1);

use common\models\User;

class AuthCest
{
    public function loginComSucessoDevolveToken(\ApiTester $I): void
    {
        $I->sendPost('/auth/login', ['email' => 'voluntario@teste.pt', 'password' => 'Teste1234']);
        $I->seeResponseCodeIs(200);
        $I->seeResponseIsJson();
        $I->seeResponseJsonMatchesJsonPath('$.token');
        $I->seeResponseJsonMatchesJsonPath('$.user.id');
        $I->dontSeeResponseJsonMatchesJsonPath('$.user.password_hash');
    }

    public function loginComPasswordErradaDevolve401(\ApiTester $I): void
    {
        $I->sendPost('/auth/login', ['email' => 'voluntario@teste.pt', 'password' => 'errada']);
        $I->seeResponseCodeIs(401);
    }

    public function pedidoSemTokenAProfileDevolve401(\ApiTester $I): void
    {
        $I->sendGet('/profile');
        $I->seeResponseCodeIs(401);
    }
}
```

### 2.4 Exemplo: `ApplicationCest.php` (CRUD completo — RF-FO-08, RF-FO-15)

```php
<?php

declare(strict_types=1);

class ApplicationCest
{
    public function candidatarComSucesso(\ApiTester $I): void
    {
        $token = $I->loginAsVolunteer(); // helper em _support/ApiTester.php
        $I->amBearerAuthenticated($token);
        $I->sendPost('/applications', ['shift_id' => 30]);
        $I->seeResponseCodeIs(201);
        $I->seeResponseJsonMatchesJsonPath('$.id');
    }

    public function candidatarDuasVezesAoMesmoTurnoFalha(\ApiTester $I): void
    {
        $token = $I->loginAsVolunteer();
        $I->amBearerAuthenticated($token);
        $I->sendPost('/applications', ['shift_id' => 30]);
        $I->sendPost('/applications', ['shift_id' => 30]);
        $I->seeResponseCodeIs(422);
    }

    public function mudarDeTurnoAntesDoInicio(\ApiTester $I): void
    {
        $token = $I->loginAsVolunteer();
        $I->amBearerAuthenticated($token);
        $I->sendPost('/applications', ['shift_id' => 30]);
        $I->grabDataFromResponseByJsonPath('$.id');
        $I->sendPut('/applications/101', ['shift_id' => 31]);
        $I->seeResponseCodeIs(200);
        $I->seeResponseJsonMatchesJsonPath('$.shift_id');
    }

    public function cancelarCandidaturaDevolve204(\ApiTester $I): void
    {
        $token = $I->loginAsVolunteer();
        $I->amBearerAuthenticated($token);
        $I->sendDelete('/applications/101');
        $I->seeResponseCodeIs(204);
    }

    public function sysAdminNaoPodeCandidatarSe(\ApiTester $I): void
    {
        $token = $I->loginAsSysAdmin(); // accessMobile = false
        $I->amBearerAuthenticated($token);
        $I->sendPost('/applications', ['shift_id' => 30]);
        $I->seeResponseCodeIs(403);
    }
}
```

### 2.5 Cobertura mínima (RNF-15 / regra "80% coverage é obrigatório")

Cada um dos 14 endpoints precisa de, pelo menos:
- 1 teste de sucesso (200/201/204);
- 1 teste de autenticação em falta (401, exceto `register`/`login`/`verify-email`/`forgot-password`/`info`);
- 1 teste de autorização em falta (403, para quem não tem `accessMobile` ou a permissão específica);
- 1 teste de erro de validação (422) nos endpoints que recebem corpo (`register`, `applications` create/update, `profile` update).

Isto garante que a lógica de RBAC (camada dupla `accessMobile` + permissão específica) e as regras de negócio (vagas, prazo, "já candidatado", "turno já começou") ficam cobertas, não só o caminho feliz.

## 3. Checklist final — ligação aos requisitos AMSI

`Docs/estudo/android/11-aplicacao-ao-vollink.md`, secção 2 (linha 16-17) e secção 4 (linha 46-51):

> *"≥ 4 funcionalidades com CRUD no webservice"* → *"Candidaturas (C/R/D), Perfil (R/U), Notificações (R/U), Eventos (R)"*
> *"As 4 operações CRUD em alguns dados"* → *"Candidaturas: POST/GET/(PUT estado)/DELETE; Perfil: GET/PUT — garantir C, R, U e D completos sobre pelo menos um recurso"*
> Secção 4: *"Candidatura: Create (POST), Read (GET), Update → (falta no desenho: ex. mudar de turno com PUT /applications/{id}, RF-AM-07 'escolher turno'), Delete (DELETE). ... 👉 Ação: incluir o Update da candidatura (alterar de turno antes do início) para a candidatura ter C/R/U/D completos."*

### 3.1 Porque "Candidatura" é o recurso escolhido para C/R/U/D completo

| Operação | Endpoint | Secção deste guia |
|---|---|---|
| **C**reate | `POST /api/applications` | Documento 02, secção 3.2 (`actionCreate`) |
| **R**ead | `GET /api/applications` | Documento 02, secção 3.2 (`actionIndex`) |
| **U**pdate | `PUT /api/applications/{id}` | Documento 02, secção 3.2 (`actionUpdate`) — **endpoint novo, proposto exatamente para fechar este requisito** |
| **D**elete | `DELETE /api/applications/{id}` | Documento 02, secção 3.2 (`actionDelete`) |

Sem o `PUT /api/applications/{id}`, "Candidatura" ficaria com C/R/D (3 operações) — insuficiente para o requisito *"garantir C, R, U e D completos sobre pelo menos um recurso"*. Com o `PUT`, cumpre-se o requisito **sem inventar um recurso novo**: reaproveita RF-AM-07 ("escolher um turno disponível no momento da candidatura") estendido a "escolher um turno disponível **também depois** da candidatura inicial, antes do turno começar" — coerente com RF-FO-15/RF-AM-06 ("cancelar candidatura até ao início do turno"), que já usa o mesmo limite temporal.

Os outros três recursos ficam com cobertura parcial (aceitável, porque o requisito só exige **um** recurso com as 4 operações):
- **Perfil:** R (`GET`) + U (`PUT`) — nunca terá C nem D (o perfil nasce no registo, não há "criar perfil" à parte, e nunca se apaga um perfil isoladamente; RNF-10/RGPD trata disso como "desativação/anonimização da conta", não como DELETE do perfil).
- **Notificações:** R (`GET`) + U (`PUT`, marcar como lida) — não há C (as notificações nascem de eventos do sistema, não de um pedido do voluntário) nem D (histórico).
- **Eventos:** só R (`GET`/`GET /{id}`) — a app Android **nunca cria, edita nem apaga eventos** (só a empresa o faz, e a empresa não usa a app — `Docs/src/arquitetura.md`, "Android só para voluntários").

### 3.2 Checklist de entrega ligado à API

- [ ] `api/` criada dentro de `archive/VolLink_Web`, com `config/main.php`, `config/main-local.php` (gitignored), `web/index.php`, `web/.htaccess`, `controllers/` (documento 01, secção 2).
- [ ] Alias `/vollink-api` declarado **antes** de `/vollink` no `httpd.conf` (documento 01, secção 3).
- [ ] `User::findIdentityByAccessToken()` implementado (deixa de lançar `NotSupportedException`) e reutiliza `canLogin()` (documento 01, secção 5.2).
- [ ] Os 14 endpoints de `Docs/src/requisitos.md` implementados e a devolver JSON (`FORMAT_JSON`), incluindo o `PUT /api/applications/{id}` novo.
- [ ] `accessMobile` validado de forma transversal em todos os controladores não-públicos (secção 1.3 deste documento).
- [ ] Nenhuma resposta expõe `password_hash`, `auth_key` (fora do campo `token` do login) ou `verification_token`.
- [ ] HTTPS forçado em produção (RNF-07); `usesCleartextTraffic` só em `dev`.
- [ ] Suite `api/tests` com, no mínimo, os 4 tipos de teste por endpoint (sucesso, 401, 403, 422) descritos na secção 2.5.
- [ ] "Candidatura" documentada como o recurso com **C, R, U e D completos**, para o relatório PDF do AMSI (`Docs/estudo/android/11-aplicacao-ao-vollink.md`, secção 7, "Relatório PDF com... funcionalidades não implementadas").
- [ ] `php yii rbac/init` corrido após qualquer alteração de permissões (nenhuma foi necessária aqui: `accessMobile` já está correta em `RbacController::LINKS['voluntario']`).

## 4. Armadilhas

1. **Rate limiting com `RateLimitInterface` obriga a alterar a tabela `user`** — viola a regra "não mexer na tabela user" (`Docs/estudo/plataformas/05-autenticacao-acf-rbac.md`). Preferir a alternativa com `Yii::$app->cache` (secção 1.4) ou aceitar não ter rate limiting no MVP e documentar como melhoria futura.
2. **Testes Codeception contra a app `api/` exigem uma base de dados de teste separada** (`api/config/test.php`, análogo a `frontend/config/test.php`, lido), para não poluir `vollink_db` com candidaturas de teste.
3. **CORS "por precaução"** pode acidentalmente abrir a API a qualquer origem se `Origin` ficar `['*']` com `Access-Control-Allow-Credentials` — não ativar sem necessidade real (ver secção 1.5).
4. **Confundir `accessMobile` (acesso à API) com `applicationSubmit` (ação concreta)** — um sysAdmin autenticado com token válido deve ser barrado por `accessMobile`, nunca chegar a testar `applicationSubmit`. Os testes da secção 2.4 (`sysAdminNaoPodeCandidatarSe`) cobrem exatamente isto.
5. **Esquecer o `PUT /api/applications/{id}`** deixa "Candidatura" com só 3 operações — é o detalhe mais fácil de esquecer porque não está na tabela de endpoints original de `Docs/src/requisitos.md` (que lista 14 endpoints **sem** este `PUT`); este guia propõe-no precisamente para fechar o requisito AMSI de C/R/U/D completo, pelo que devia ser adicionado também à tabela de `Docs/src/requisitos.md` quando a API for implementada.

## 5. FAQ

**P: Porque é que "Candidatura" e não "Perfil" foi escolhido como o recurso C/R/U/D completo?**
R: Porque o perfil nunca pode ter "Create" nem "Delete" isolados sem contradizer o modelo de dados (nasce com o registo, não se apaga sozinho — RGPD trata disso como anonimização de toda a conta, não do perfil). A candidatura, pelo contrário, tem um ciclo de vida natural com as 4 operações: candidatar (C), consultar (R), mudar de turno (U) e cancelar (D).

**P: O `PUT /api/applications/{id}` entra em conflito com a regra "o evento da candidatura tem de coincidir com o evento do turno" (`Application::validateShiftEvent`, `common/models/Application.php`, linha 91-106)?**
R: Não — o controlador valida isso explicitamente antes de gravar (`if ((int) $newShift->event_id !== (int) $application->event_id)`), e a validação do modelo reforça a mesma regra a um nível mais baixo (defesa em profundidade). Mudar de turno nunca muda o `event_id` da candidatura.

**P: Os testes de segurança (401/403) contam para os 80% de cobertura exigidos (regras da organização, "80% coverage é mandatory")?**
R: Sim — são os testes mais baratos de escrever e cobrem exatamente os `behaviors()` (authenticator + accessMobile + permissão específica), que são a parte mais crítica da API em termos de segurança. Sem eles, a cobertura de linhas podia ser alta só com testes de caminho feliz, mas sem garantir que o RBAC bloqueia de facto quem não deve passar.

**P: Isto cobre RNF-04 (prevenir XSS e SQL Injection)?**
R: SQL Injection está coberto pelo próprio Yii2 ActiveRecord (todas as queries acima usam `where()`/`andWhere()` com arrays, nunca SQL concatenado). XSS é menos crítico numa API JSON pura (não há HTML renderizado no servidor), mas continua a ser boa prática validar `string`/`max` em todos os campos de texto recebidos (já presente nas `rules()` de `UserDetails`, `Event`, etc., lidas nos modelos reais) para não guardar payloads desproporcionados que seriam depois renderizados sem escaping no `frontend/backend`.

---

Documentos relacionados: [`01-fundacao-e-autenticacao-api.md`](01-fundacao-e-autenticacao-api.md), [`02-endpoints-eventos-perfil-candidaturas.md`](02-endpoints-eventos-perfil-candidaturas.md).
