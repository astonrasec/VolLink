# API 01 — Fundação da aplicação `api/` e autenticação por token

> 🧩 **Proposta de implementação (pair programming) — ainda não existe no repositório.**
> A pasta `api/` **não existe** em `archive/VolLink_Web/`. Este guia propõe exatamente os ficheiros a criar, com código Yii2 completo, seguindo o padrão real de `frontend/` e `backend/` (lidos para este guia) e as fontes de verdade `Docs/src/arquitetura.md` (secção "Apenas um backend" e "Autenticação da API"), `Docs/src/requisitos.md` (RNF-16, "Endpoints da API"), `Docs/src/permissoes.md` (`accessMobile`) e `Docs/estudo/android/10-api-rest-volley.md` (secção 8).

## 1. Requisito e onde está escrito

- `Docs/src/arquitetura.md`, linha 25: `api/` é a "API REST — Endpoints JSON consumidos pela app Android", estado "⏳ planeada".
- `Docs/src/arquitetura.md`, secção **"Apenas um backend"** (linha 31-32): *"A API não é um serviço separado: é uma aplicação Yii2 dentro do mesmo repositório, que partilha `common/models`, `common/config` e o RBAC. Isto evita duplicar modelos e regras de negócio."*
- `Docs/src/requisitos.md`, RNF-16: *"A API deve ser REST/JSON e usar autenticação por token."*
- `Docs/src/permissoes.md`: a permissão `accessMobile` já existe e, no MVP, só o role `voluntario` a tem (ver `console/controllers/RbacController.php`, constante `LINKS['voluntario']`).

Conclusão: a API é a **quarta aplicação Yii2** do Advanced (a par de `frontend/`, `backend/`, `console/`), não um microserviço. Isto significa: mesmo `vendor/`, mesmo `composer.json` na raiz, mesma base de dados `vollink_db`, mesmo `common/config/main.php` (onde já vive o `authManager` com `DbManager` — ver `Docs/estudo/plataformas/05-autenticacao-acf-rbac.md` secção 6.1, "Advanced → apenas em `common/config/main.php`").

## 2. Comparação com `frontend/` e `backend/` (estruturas reais lidas)

```text
frontend/                          backend/                           api/ (proposta)
├── config/
│   ├── main.php                   ├── config/main.php                ├── config/main.php
│   ├── main-local.php (gitignore) │   ├── main-local.php             │   ├── main-local.php (gitignore)
│   ├── params.php                 │   ├── params.php                 │   ├── params.php
│   └── bootstrap.php              │   └── bootstrap.php              │   └── bootstrap.php
├── controllers/                   ├── controllers/                   ├── controllers/
│   ├── SiteController.php         │   ├── SiteController.php         │   ├── AuthController.php
│   ├── EventController.php        │   └── ...                        │   ├── EventController.php
│   ├── ApplicationController.php  │                                  │   ├── ApplicationController.php
│   ├── ProfileController.php      │                                  │   ├── ProfileController.php
│   └── NotificationController.php │                                  │   ├── NotificationController.php
├── views/                         ├── views/                         │   └── SiteController.php (actionInfo)
└── web/ (document root)           └── web/ (document root)           └── web/ (document root, SEM views/)
```

A API **não tem `views/`** (não há HTML a renderizar) e **não tem `assets/`**. `main-local.php` segue o mesmo padrão de `frontend/config/main-local.php` (lido): fica fora do Git (regra de `Docs/estudo/plataformas/05-autenticacao-acf-rbac.md`, secção 4 — ficheiros `*-local` nunca vão para o repositório) e só define `cookieValidationKey` (herdado do `request` — mesmo que a API não use cookies, o componente `request` continua a exigir a chave).

### 2.1 `api/config/main.php` (proposta completa)

```php
<?php

declare(strict_types=1);

$params = array_merge(
    require __DIR__ . '/../../common/config/params.php',
    require __DIR__ . '/../../common/config/params-local.php',
    require __DIR__ . '/params.php',
    require __DIR__ . '/params-local.php',
);

return [
    'id' => 'app-api',
    'name' => 'VolLink API',
    'basePath' => dirname(__DIR__),
    'bootstrap' => ['log'],
    'controllerNamespace' => 'api\controllers',
    'components' => [
        'request' => [
            'csrfParam' => '_csrf-api',
            // API stateless: sem CSRF (não há cookies de sessão a proteger) e corpo em JSON.
            'enableCsrfValidation' => false,
            'parsers' => [
                'application/json' => \yii\web\JsonParser::class,
            ],
        ],
        'response' => [
            'format' => \yii\web\Response::FORMAT_JSON,
        ],
        'user' => [
            'identityClass' => \common\models\User::class,
            // Sem sessão/cookies: cada pedido autentica-se pelo token (ver 3.2).
            'enableSession' => false,
            'loginUrl' => null,
        ],
        'log' => [
            'traceLevel' => YII_DEBUG ? 3 : 0,
            'targets' => [
                [
                    'class' => \yii\log\FileTarget::class,
                    'levels' => ['error', 'warning'],
                    // RNF-14: nunca escrever password/auth_key nos logs.
                    'except' => ['yii\web\HttpException:401'],
                ],
            ],
        ],
        'errorHandler' => [
            // Sem errorAction: a API devolve sempre JSON (ver ApiController::behaviors, abaixo).
        ],
        'urlManager' => [
            'enablePrettyUrl' => true,
            'showScriptName' => false,
            'rules' => [
                'POST auth/register' => 'auth/register',
                'POST auth/login' => 'auth/login',
                'POST auth/verify-email' => 'auth/verify-email',
                'POST auth/forgot-password' => 'auth/forgot-password',
                'GET events' => 'event/index',
                'GET events/<id:\d+>' => 'event/view',
                'POST applications' => 'application/create',
                'GET applications' => 'application/index',
                'DELETE applications/<id:\d+>' => 'application/delete',
                'PUT applications/<id:\d+>' => 'application/update',
                'GET profile' => 'profile/index',
                'PUT profile' => 'profile/update',
                'GET notifications' => 'notification/index',
                'PUT notifications/<id:\d+>' => 'notification/update',
                'GET info' => 'site/info',
            ],
        ],
    ],
    'params' => $params,
];
```

**Porquê rotas explícitas e não `yii\rest\UrlRule` (sugestão da secção 8 do `10-api-rest-volley.md`)?** O esboço do documento Android usa `UrlRule` genérico por controlador (`['class' => 'yii\rest\UrlRule', 'controller' => ['event', ...]]`), que gera automaticamente `GET /events`, `POST /events`, `PUT /events/{id}`, etc. Mas o VolLink só expõe **14 endpoints fixos e assimétricos** (ex.: não há `POST /events` na API — só a empresa cria eventos, e a empresa não usa a app Android, ver `Docs/src/arquitetura.md` "Android só para voluntários"). Rotas explícitas evitam expor acidentalmente verbos que a API não deve ter (ex. `DELETE /events/{id}`), o que é mais seguro e mais fácil de ler/testar um a um. Mantemos `ActiveController`/`yii\rest\Controller` como base onde ajuda (listagens com paginação), mas as rotas do `urlManager` continuam explícitas.

### 2.2 `api/config/main-local.php` (proposta, gitignored)

```php
<?php

declare(strict_types=1);

return [
    'components' => [
        'request' => [
            // !!! inserir uma chave secreta (se estiver vazia) — exigido pela validação de cookies
            'cookieValidationKey' => '',
        ],
    ],
];
```

Igual ao padrão de `environments/dev/frontend/config/main-local.php` (lido). Deve também existir `api/config/params.php` (vazio, `return [];`) e um template em `environments/dev/api/config/main-local.php` e `environments/prod/api/config/main-local.php`, tal como já acontece para `frontend/`, `backend/` e `console/`.

### 2.3 `api/web/index.php` (document root)

Tal como `frontend/web/` e `backend/web/`, o `index.php` real **não está versionado** (confirmado: `frontend/web/` só tem `assets/`, `css/`, `images/`, `js/`, `favicon.ico` e `.htaccess` — o `index.php` é gerado pelo `init` do Yii2 Advanced a partir de `environments/*/api/web/index.php`). Proposta de conteúdo (igual ao padrão `frontend`/`backend`, ajustando o caminho do autoload e o nome do ambiente):

```php
<?php

// comment out the following two lines when deployed to production
defined('YII_DEBUG') or define('YII_DEBUG', true);
defined('YII_ENV') or define('YII_ENV', 'dev');

require __DIR__ . '/../../vendor/autoload.php';
require __DIR__ . '/../../vendor/yiisoft/yii2/Yii.php';
require __DIR__ . '/../../common/config/bootstrap.php';
require __DIR__ . '/../../api/config/bootstrap.php';

$config = yii\helpers\ArrayHelper::merge(
    require __DIR__ . '/../../common/config/main.php',
    require __DIR__ . '/../../common/config/main-local.php',
    require __DIR__ . '/../config/main.php',
    require __DIR__ . '/../config/main-local.php'
);

(new yii\web\Application($config))->run();
```

`api/web/.htaccess` é uma cópia exata do de `frontend/web/.htaccess` (lido):

```apache
RewriteEngine on
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule . index.php
```

## 3. Alias Apache `/vollink-api` — ordem de declaração

`Docs/src/arquitetura.md`, linha 90: *"O alias do backend tem de ser declarado antes do alias do frontend no `httpd.conf`, porque `/vollink` é prefixo de `/vollink-admin`. O alias da API também deve ser declarado antes de `/vollink` se for `/vollink-api`."*

### 3.1 Porquê a ordem importa

O Apache resolve `Alias`/`<Directory>` pela **ordem de declaração** quando um prefixo de URL é também prefixo de outro. Se `/vollink` for declarado **antes** de `/vollink-api`, um pedido a `http://localhost/vollink-api/events` pode ser interpretado pelo Apache como `/vollink` + `-api/events`, isto é, tentar resolver dentro de `frontend/web` o caminho `-api/events`, devolvendo 404 em vez de chegar à aplicação `api/`. A regra geral: **o alias mais específico (mais longo/mais caracteres em comum) declara-se primeiro.**

```apache
# httpd.conf — ordem correta: API e admin antes do genérico /vollink
Alias /vollink-api "C:/xampp/htdocs/VolLink_Web/api/web"
<Directory "C:/xampp/htdocs/VolLink_Web/api/web">
    AllowOverride All
    Require all granted
</Directory>

Alias /vollink-admin "C:/xampp/htdocs/VolLink_Web/backend/web"
<Directory "C:/xampp/htdocs/VolLink_Web/backend/web">
    AllowOverride All
    Require all granted
</Directory>

Alias /vollink "C:/xampp/htdocs/VolLink_Web/frontend/web"
<Directory "C:/xampp/htdocs/VolLink_Web/frontend/web">
    AllowOverride All
    Require all granted
</Directory>
```

### 3.2 Exemplos de URL concretos (tabela de `arquitetura.md`, linha 84-88)

| Pedido do browser/Volley | Alias resolvido | Aplicação | Rota Yii2 |
|---|---|---|---|
| `GET /vollink-api/events` | `/vollink-api` | `api/web` | `event/index` |
| `GET /vollink-api/events/12` | `/vollink-api` | `api/web` | `event/view` (id=12) |
| `GET /vollink/event/view?id=12` | `/vollink` | `frontend/web` | `event/view` (id=12) |
| `GET /vollink-admin/user/index` | `/vollink-admin` | `backend/web` | `user/index` |

Se trocássemos a ordem (declarando `/vollink` primeiro), o terceiro exemplo (`/vollink-admin/...`) seria capturado erradamente por `/vollink`, porque o Apache faz correspondência pelo primeiro `Alias` cujo prefixo bate certo — e `/vollink` é um prefixo literal de `/vollink-admin` e de `/vollink-api`.

## 4. Formato de resposta: `ApiController` base

Todos os controladores da API (`EventController`, `ApplicationController`, `ProfileController`, `NotificationController`) estendem uma classe base que garante JSON e autenticação por token:

```php
<?php

declare(strict_types=1);

namespace api\controllers;

use yii\filters\auth\HttpBearerAuth;
use yii\filters\ContentNegotiator;
use yii\rest\Controller;
use yii\web\Response;

/**
 * Base dos controladores da API: respostas sempre em JSON e autenticação Bearer.
 * As ações públicas (login, register, verify-email, forgot-password, info) excluem-se
 * do authenticator com 'except' (ver AuthController e SiteController).
 */
abstract class ApiController extends Controller
{
    public function behaviors(): array
    {
        $behaviors = parent::behaviors();

        $behaviors['contentNegotiator'] = [
            'class' => ContentNegotiator::class,
            'formats' => [
                'application/json' => Response::FORMAT_JSON,
            ],
        ];

        $behaviors['authenticator'] = [
            'class' => HttpBearerAuth::class,
        ];

        // Removido o rateLimiter por omissão do yii\rest\Controller
        // (ver 03-seguranca-testes-e-checklist.md para a proposta de rate limiting).
        unset($behaviors['rateLimiter']);

        return $behaviors;
    }
}
```

`yii\rest\Controller` já desliga o CSRF (`enableCsrfValidation = false`) e devolve JSON por omissão quando `response.format` está configurado — manter os dois por clareza (defesa em profundidade).

## 5. Autenticação por token — fluxo completo

### 5.1 `generateAuthKey()` já existe (`common/models/User.php`, linha 292-295)

```php
public function generateAuthKey(): void
{
    $this->auth_key = Yii::$app->security->generateRandomString();
}
```

É chamado no signup (`frontend/models/SignupForm.php`, linha 137: `$user->generateAuthKey();`), logo **todo o utilizador já tem um `auth_key` aleatório gerado no registo** — nunca é preciso gerar um token novo. Isto significa que o "token" da API **é o próprio `auth_key` da tabela `user`**, exatamente como descrito em `arquitetura.md`, linha 94: *"`POST /api/auth/login` valida email/palavra-passe e devolve o token (`user.auth_key`) e o perfil."*

### 5.2 `findIdentityByAccessToken()` — IMPLEMENTAR (ainda lança exceção)

`common/models/User.php`, linhas 158-161, hoje:

```php
public static function findIdentityByAccessToken($token, $type = null): never
{
    throw new NotSupportedException('"findIdentityByAccessToken" is not implemented.');
}
```

Isto é esperado: o `User` cumpre `IdentityInterface` (usado por `frontend`/`backend` com login por sessão/cookie) mas, até agora, ninguém precisava de autenticação por token. Para a API funcionar, **este método tem de deixar de lançar exceção**. Proposta (reaproveitando a mesma lógica de `canLogin()`, já existente, para impedir tokens de contas suspensas/não aprovadas):

```php
/**
 * {@inheritdoc}
 *
 * Usado pela API REST: a app Android envia "Authorization: Bearer <auth_key>"
 * em cada pedido autenticado (HttpBearerAuth). Ver Docs/src/arquitetura.md
 * secção "Autenticação da API".
 */
public static function findIdentityByAccessToken($token, $type = null): User|null
{
    $user = static::findOne(['auth_key' => $token, 'status' => self::STATUS_ACTIVE, 'deleted_at' => null]);

    return $user !== null && $user->canLogin() ? $user : null;
}
```

**Armadilha:** não validar `canLogin()` aqui permitiria a uma empresa pendente ou a um voluntário suspenso continuar a usar um token antigo mesmo depois de o `account_status` mudar para `SUSPENDED`/`REJECTED`. O `HttpBearerAuth` do Yii chama exatamente este método em cada pedido, por isso o filtro reaplica-se sempre, sem cache.

### 5.3 `POST /api/auth/login`

```php
<?php

declare(strict_types=1);

namespace api\controllers;

use common\models\User;
use Yii;
use yii\web\BadRequestHttpException;
use yii\web\Response;

final class AuthController extends ApiController
{
    public function behaviors(): array
    {
        $behaviors = parent::behaviors();
        // As 4 ações de auth são sempre públicas (não há token antes do login).
        $behaviors['authenticator']['except'] = ['login', 'register', 'verify-email', 'forgot-password'];

        return $behaviors;
    }

    public function actionLogin(): array
    {
        $request = Yii::$app->request;
        $email = (string) $request->post('email', '');
        $password = (string) $request->post('password', '');

        if ($email === '' || $password === '') {
            throw new BadRequestHttpException('Indique email e palavra-passe.');
        }

        $user = User::findByLogin($email);

        if ($user === null || !$user->validatePassword($password)) {
            Yii::$app->response->statusCode = 401;

            return ['error' => 'Credenciais inválidas.'];
        }

        if (!($user->details?->isApproved() ?? true)) {
            Yii::$app->response->statusCode = 403;

            return ['error' => 'Conta ainda não aprovada.'];
        }

        return [
            'token' => $user->auth_key,
            'user' => $this->publicUser($user),
        ];
    }

    private function publicUser(User $user): array
    {
        $details = $user->details;

        // Nunca expor password_hash, auth_key fora do campo "token", nem verification_token.
        return [
            'id' => $user->id,
            'username' => $user->username,
            'email' => $user->email,
            'name' => $details?->name,
            'account_type' => $details?->account_type,
        ];
    }
}
```

**Resposta de exemplo (200):**

```json
{
    "token": "3f1c9e7b2a5d4c6e8f0a1b2c3d4e5f60",
    "user": {
        "id": 42,
        "username": "mariasilva",
        "email": "maria@exemplo.pt",
        "name": "Maria Silva",
        "account_type": "VOLUNTEER"
    }
}
```

**Resposta de exemplo (401):**

```json
{ "error": "Credenciais inválidas." }
```

Pedidos seguintes enviam o cabeçalho:

```http
GET /vollink-api/profile HTTP/1.1
Authorization: Bearer 3f1c9e7b2a5d4c6e8f0a1b2c3d4e5f60
Accept: application/json
```

Se o token for inválido ou o utilizador não cumprir `canLogin()`, `HttpBearerAuth` devolve automaticamente **401 Unauthorized** antes mesmo de a ação correr (o `findIdentityByAccessToken` devolve `null`). Isto corresponde exatamente ao fluxo descrito em `Docs/src/arquitetura.md`, linha 80: *"Se a API devolver 401, a app limpa o token e volta ao login."*

### 5.4 `POST /api/auth/register` — reaproveita `SignupForm`, só voluntário

A app Android só serve voluntários (`Docs/src/arquitetura.md`, "Android só para voluntários"). O `actionRegister` força `accountType = volunteer` e ignora qualquer tentativa de registar como empresa pela API:

```php
public function actionRegister(): array
{
    $form = new \frontend\models\SignupForm([
        'accountType' => \frontend\models\SignupForm::ACCOUNT_VOLUNTEER,
    ]);
    $form->load(Yii::$app->request->post(), '');

    // Reforça o âmbito: a API não aceita registos de empresa.
    $form->accountType = \frontend\models\SignupForm::ACCOUNT_VOLUNTEER;

    $mailer = Yii::$app->mailer;
    $result = $form->signup($mailer, Yii::$app->params['supportEmail'], Yii::$app->name);

    if ($result === null) {
        Yii::$app->response->statusCode = 422;

        return ['errors' => $form->getErrors()];
    }

    Yii::$app->response->statusCode = 201;

    return ['message' => 'Conta criada. Verifique o email para confirmar.'];
}
```

`$form->load(..., '')` usa o segundo argumento vazio porque a API envia JSON "plano" (`{"email": "...", "password": "..."}`), sem o prefixo `SignupForm[...]` que o formulário HTML usa.

### 5.5 `POST /api/auth/verify-email` — reaproveita `VerifyEmailForm`

```php
public function actionVerifyEmail(): array
{
    $token = (string) Yii::$app->request->post('token', '');

    try {
        $form = new \frontend\models\VerifyEmailForm($token);
    } catch (\yii\base\InvalidArgumentException $e) {
        Yii::$app->response->statusCode = 400;

        return ['error' => $e->getMessage()];
    }

    $user = $form->verifyEmail();

    if ($user === null) {
        Yii::$app->response->statusCode = 422;

        return ['error' => 'Não foi possível confirmar o email.'];
    }

    return ['message' => 'Email confirmado com sucesso.'];
}
```

### 5.6 `POST /api/auth/forgot-password` — fluxo novo (não existe em nenhum form atual para a API, mas reaproveita os métodos do `User`)

`common/models/User.php` já tem `generatePasswordResetToken()` (linha 300-303) e `isPasswordResetTokenValid()` (linha 231-242) e `findByPasswordResetToken()` (linha 196-207) — só falta o controlador que os liga e o envio de email:

```php
public function actionForgotPassword(): array
{
    $email = (string) Yii::$app->request->post('email', '');
    $user = User::findOne(['email' => $email, 'status' => User::STATUS_ACTIVE]);

    // Resposta igual com ou sem conta encontrada: não revela que emails existem (RNF-10/RGPD).
    if ($user === null) {
        return ['message' => 'Se o email existir, enviámos instruções de recuperação.'];
    }

    $user->generatePasswordResetToken();
    $user->save(false, ['password_reset_token']);

    Yii::$app->mailer->compose(
        ['html' => 'passwordResetToken-html', 'text' => 'passwordResetToken-text'],
        ['user' => $user],
    )
        ->setFrom([Yii::$app->params['supportEmail'] => Yii::$app->name . ' robot'])
        ->setTo($email)
        ->setSubject('Recuperação de palavra-passe — ' . Yii::$app->name)
        ->send();

    return ['message' => 'Se o email existir, enviámos instruções de recuperação.'];
}
```

Este endpoint **não** troca a password diretamente — devolve sempre a mesma mensagem genérica (evita enumerar contas existentes) e envia o email com o link/token; a troca efetiva de password usa o mesmo fluxo web (`ResetPasswordForm`, fora do âmbito da API no MVP, porque a app Android não tem ecrã de nova password — RF-AM não o inclui).

## 6. Armadilhas

1. **`findIdentityByAccessToken` por omissão lança exceção.** Sem a alteração da secção 5.2, **todos** os pedidos autenticados da API devolvem erro 500, não 401 — é fácil confundir com um bug de configuração do `HttpBearerAuth`.
2. **`enableCsrfValidation = false` só faz sentido porque não há sessão.** Nunca copiar esta configuração para `frontend/` ou `backend/` — lá o CSRF protege formulários HTML com cookies de sessão.
3. **Alias do Apache:** esquecer de declarar `/vollink-api` antes de `/vollink` parte silenciosamente só os pedidos cujo path começa por `-api`, o que pode passar despercebido em testes manuais rápidos (`/vollink-api/info` falha, mas alguém testa só `/vollink-api/` e parece funcionar por coincidência de 404 bonito).
4. **`$form->load($request->post(), '')`** — esquecer o segundo argumento vazio (`formName`) faz o Yii2 procurar `SignupForm[email]` no corpo, que nunca existe em JSON puro vindo do Volley.
5. **Nunca devolver `password_hash`, `auth_key` (fora do campo `token` do login) ou `verification_token`** em nenhuma resposta — ver `publicUser()` acima e o checklist de segurança no documento 03.

## 7. FAQ (antecipando perguntas do professor)

**P: Porque é que a API é uma aplicação Yii2 e não um projeto Laravel/Slim à parte?**
R: Para não duplicar os modelos ActiveRecord (`common/models`) nem o RBAC (`common/rbac`, tabelas `auth_*`). Uma regra de negócio (ex. "só a empresa aprovada cria eventos") vive **uma única vez** em `common`, consumida por `frontend`, `backend` e `api`.

**P: O token expira?**
R: No MVP, não — o `auth_key` só muda se for regenerado explicitamente (ex. troca de password poderia opcionalmente chamar `generateAuthKey()` de novo para invalidar sessões antigas, mas isso não está implementado nos forms atuais). Não há expiração por tempo porque RNF-09 (sessão expira em 30 min) aplica-se à sessão web, não ao token stateless da API.

**P: Porque não usar JWT?**
R: O enunciado (RNF-16) só exige "autenticação por token"; o `auth_key` já existe na tabela `user` desde o template Yii2 Advanced e é exatamente o mecanismo que `IdentityInterface::findIdentityByAccessToken()` foi desenhado para validar — não há necessidade de introduzir uma biblioteca JWT nem gerir assinatura/expiração extra.

**P: Como é que o RBAC entra aqui, se a API só serve voluntários?**
R: Cada ação continua a verificar `Yii::$app->user->can('applicationSubmit')` (ou a permissão equivalente) antes de agir — nunca confiar só no facto de o utilizador ter um token válido. A permissão `accessMobile` é verificada uma vez, de forma transversal, num behavior comum (ver documento 02, `ApiController` com `AccessControl` por `accessMobile`).

**P: Porque é que `/api/auth/register` força sempre voluntário, mesmo que o pedido JSON tente enviar `accountType: company`?**
R: Porque `Docs/src/arquitetura.md` deixa explícito que "a app Android cobre o percurso do voluntário" e "não implementa... back-office" nem fluxos de empresa. Se a validação do `accountType` ficasse só do lado do cliente Android, um pedido `curl` direto à API poderia criar uma conta empresa por este caminho — por isso o controlador sobrepõe sempre o valor no servidor.

---

Próximo documento: [`02-endpoints-eventos-perfil-candidaturas.md`](02-endpoints-eventos-perfil-candidaturas.md) — implementação dos restantes 10 endpoints.
