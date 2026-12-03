# Revisão do VolLink Web (`archive/VolLink_Web/`)

> Documento de apoio ao **pair programming** (sem agentes de IA a escrever código na
> entrega): histórico do que foi feito, revisão crítica honesta do que ficou mal
> desenhado e um guia para reconstruir a UI e as funcionalidades à mão, dividido por
> **Web (Yii2)**, **API** e **Android**.
>
> Regras de ferro seguidas na escrita deste documento:
> 1. Só descreve o que existe em `archive/VolLink_Web/`, no histórico Git do repositório
>    e nos documentos `Docs/src/*.md` e `Docs/estudo/**/*.md`. Nada foi inventado.
> 2. Onde algo não está implementado, diz-se "⏳ por fazer" (ver `Docs/src/roadmap.md`).
> 3. Toda a recomendação de "como fazer" aponta para o capítulo exato de
>    `Docs/estudo/plataformas/*` ou `Docs/estudo/android/*` que ensina aquilo — nunca uma
>    técnica que não conste desses guias de estudo.

---

> **Guia passo a passo complementar:** `guia-passo-a-passo/00-indice.md` tem 19
> ficheiros com o projeto explicado ponto a ponto (web, API e Android, do início ao
> fim), pensados para tirar dúvidas durante o pair programming.

## 1. O que é este projeto

- **UC:** Plataformas de Sistemas de Informação (PLSI) + Acesso Móvel a Sistemas de
  Informação (AMSI), TeSP PSI, grupo PL1 (`grupo.txt`).
- **Tema:** VolLink — plataforma de gestão de voluntariado (empresas criam eventos,
  voluntários candidatam-se), escolhido **de propósito como o cenário mais simples**
  possível: só 7 tabelas de domínio (`Docs/src/base-de-dados.md`), 3 roles RBAC, sem
  dashboards nem integrações externas. Isto foi decidido para reduzir o risco de
  inventar requisitos que a matéria não cobre.
- **Divisão do trabalho** (consistente com as duas UCs e os seus critérios de
  avaliação — `Docs/estudo/plataformas/00` e `Docs/estudo/android/00`):
  - **Website (PLSI)** — `archive/VolLink_Web/frontend` + `backend` + `common` +
    `console`: front-office, back-office, RBAC, migrações e testes.
  - **API REST (PLSI + AMSI)** — `archive/VolLink_Web/api/` (ainda não criada,
    ver §4 e §6.2): ponte entre o website e a app.
  - **Android (AMSI)** — app cliente do voluntário, consome só a API (ainda não
    criada, ver §6.3).

---

## 2. Histórico do desenvolvimento

Reconstituído a partir de `git log` na raiz do repositório (a pasta só passou a
chamar-se `archive/VolLink_Web/` no commit `adb920a`, "setup cleanserve linux
development", 2026-12-01; antes disso o caminho era `VolLink_Web/`).

| Data | Commit(s) | O que foi feito |
|---|---|---|
| 2026-09-29 | `627c5e9` | Commit inicial do repositório. |
| 2026-10-23 | `6584a95`, `e522899`, `2edc2ff`, `67bede9`, `093795b` | Esqueleto **Yii2 Advanced**; migrações do domínio (`user_details`, `event`, `shift`, `application`, `attendance`, `notification`); **primeira versão do RBAC** (roles, permissões e `EventOwnerRule`) — com erros, ver §3.1; diagrama de classes. |
| 2026-10-24 a 2026-10-26 | PR #1 a #5 | Fundação do MkDocs (`Docs/src`), mockups, publicação em GitHub Pages, README. Nenhum código da aplicação. |
| 2026-10-29 / 2026-11-03 a 04 | `6972283`, `dc186cc`, `0cbb775`, `229d6cc`, `57f9e8e`, PR #6 | **Templates de interface**: back-office em AdminLTE 3 (`hail812/yii2-adminlte3`), front-office em HTML/CSS próprio — ambos **sem funcionalidades**, só a ler `MockData` (cumpre a Fase 1 do enunciado, `Docs/estudo/plataformas/00` §2.1). |
| 2026-11-07 | `c80d946`, `fb865a2`, `9f49d73`, PR #9/#10 | **Modelos ActiveRecord do domínio** (`Event`, `Shift`, `Application`, `Attendance`, `Notification`, relações e validações cruzadas); **US10** — registo de conta de empresa com estado `PENDING`; **US1 web** — feed público de eventos ligado aos modelos (deixou de usar `MockData` nesta página). |
| 2026-11-15 / 2026-11-16 | `0a59ac7`, `e4e81cb`, `a95e119`, `bbba962`, `0f33cd0`, `81bde50`, `9960310`, `95f7766`, PR #11/#12 | **CRUD de utilizadores no back-office** com soft delete (`UserController`); dump SQL com contas de exemplo; **perfil real** (editar dados, mudar password); URLs amigáveis (`pretty URLs`) ligadas; correção do signup (grava data de nascimento, valida só o tipo de conta escolhido). |
| 2026-11-22 | `eeecaa2`, PR #13 | `Docs/estudo/` — compilação do material das UCs (PLSI/AMSI) em Markdown, **depois** de grande parte do código já estar escrita (ver nota abaixo). |
| 2026-12-01 / 2026-12-03 | `adb920a`, PR #14 | Ambiente de desenvolvimento Linux (`cleanserve`); o código passa a viver em `archive/VolLink_Web/`. |

!!! warning "A teoria chegou depois de parte do código"
    `Docs/estudo/plataformas/05-autenticacao-acf-rbac.md` (o capítulo que explica ACF e
    RBAC em detalhe) só foi escrito em 22-11-2026 (`eeecaa2`), um mês **depois** do
    RBAC ter sido implementado pela primeira vez (`2edc2ff`, 23-10-2026). É a causa
    direta do problema descrito em §3.1: o RBAC inicial não seguiu o modelo que a
    aula realmente ensina, porque essa aula ainda não tinha sido estudada/registada.

### 2.1 Estado funcional em 2026-12-03 (o que existe vs. o que falta)

Resumo de `Docs/src/funcionalidades-web.md` ("Estado de implementação") e
`Docs/src/roadmap.md`:

| Área | Estado |
|---|---|
| Esqueleto Yii2 Advanced, migrações, RBAC (3 roles, 12 permissões, regra `eventOwner`) | ✅ |
| Templates (AdminLTE 3 no back-office, HTML/CSS no front-office) | ✅ mas com páginas por ligar aos modelos (`MockData`) |
| Modelos ActiveRecord do domínio | ✅ |
| Registo de empresa (US10) + feed público de eventos (US1 web) | ✅ |
| CRUD de utilizadores com soft delete (back-office) | ✅ |
| Perfil (editar dados, password) | ✅ |
| Recuperação de password, CRUD de eventos/turnos, candidaturas, presenças, notificações, relatório do evento, perfil público da empresa, dashboard da empresa, moderação real do back-office (eventos/empresas ainda em `MockData`) | ⏳ por fazer |
| API REST (`api/`) | ⏳ não existe |
| App Android | ⏳ não existe |

---

## 3. Revisão crítica — o que foi mal pensado ou não foi ensinado

O pedido do professor para "pair programming" implica perceber **porque** uma decisão
estava errada, não só copiar a correção. Esta secção lista problemas reais,
encontrados no histórico e no código, com a prova (commit/ficheiro).

### 3.1 RBAC inicial fazia do voluntário um "coordenador" — contradizia a própria especificação

No commit `2edc2ff` (23-10-2026), `console/controllers/RbacController.php` tinha:

```php
private const LINKS = [
    'sysAdmin'   => ['accessBackoffice', 'accessFrontoffice', 'accessMobile',
        'moderateEvent', 'userModerate', 'contentModerate', 'systemManage'],
    'voluntario' => ['accessFrontoffice', 'accessMobile',
        'eventCreate', 'eventManage', 'applicationSubmit',
        'applicationDecide', 'presenceConfirm'],          // ← errado
    'empresa'    => ['accessFrontoffice', 'accessMobile',
        'eventCreate', 'eventManage',
        'applicationDecide', 'presenceConfirm'],
];
```

Isto dava ao `voluntario` as permissões `eventCreate`, `eventManage`,
`applicationDecide` e `presenceConfirm` — ou seja, **o voluntário podia criar e
gerir eventos, aprovar as suas próprias candidaturas e confirmar a sua própria
presença**. Isto nunca fez sentido: `Docs/src/funcionalidades-web.md` é explícito —
"**Empresa organiza, voluntário participa**" e "o voluntário **não cria nem gere
eventos**". A causa mais provável é ter-se confundido o conceito de **coordenador do
evento** (que não é uma role RBAC, é só "quem criou o evento",
`event.creator_id` — ver `Docs/src/permissoes.md` §"Coordenador") com o role
`voluntario`.

A versão atual (`archive/VolLink_Web/console/controllers/RbacController.php`)
já corrige isto: `voluntario` só tem `accessFrontoffice`, `accessMobile` e
`applicationSubmit`; só `empresa` tem `eventCreate`/`eventManage`/
`applicationDecide`/`presenceConfirm`. O ficheiro guarda a correção de forma
explícita em `OBSOLETE_LINKS`, para remover os links antigos de instalações que já
tinham corrido o `rbac/init` errado — é uma boa prática (migração idempotente de
dados de autorização), mas também é a prova documental do erro original.

**Lição para reconstruir à mão:** antes de escrever `LINKS`, desenhar a tabela de
permissões por role primeiro (como em `Docs/src/permissoes.md`), e só depois
traduzir cada célula `✅` para uma linha de código. Nunca copiar uma hierarquia de
outro projeto (ex. "autor/admin" de um blog) sem verificar se cada papel do
VolLink corresponde mesmo ao que o enunciado pede.

### 3.2 Permissões "reservadas" estavam atribuídas a um role sem usarem em lado nenhum

No mesmo commit original, o `sysAdmin` recebia `contentModerate` e `systemManage`
desde o início — permissões que, segundo o próprio `permissoes.md`, **"existem no
RBAC, mas não têm entidade/serviço no MVP (…). Estão reservadas e não devem ser
usadas em controladores."** Atribuir uma permissão sem nenhum controlador a
verificá-la é RBAC morto: não protege nada e confunde quem lê `rbac/list` mais
tarde a pensar que existe uma funcionalidade de moderação de conteúdo. A versão
atual já não liga estas duas permissões a nenhum role (ver `LINKS` em
`RbacController.php` — `contentModerate`/`systemManage` ficam sem filhos).

**Lição:** uma permissão só deve ser criada quando existe (ou está a dois passos de
existir) o controlador que a vai verificar. Se é só para "deixar preparado", diz-se
isso explicitamente na documentação (como já faz `permissoes.md`), mas não se liga a
nenhuma role.

### 3.3 Documentação ficou a descrever um bug já corrigido no código

`Docs/src/arquitetura.md` (secção "`accessMobile` no MVP") diz: *"No MVP deve ser
atribuída apenas ao role `voluntario`; o código atual ainda a liga a `sysAdmin` e
`empresa` e será ajustado na fase da API."* Isto já não é verdade: no
`RbacController.php` atual, só `voluntario` tem `accessMobile` em `LINKS` (`sysAdmin`
e `empresa` já não a têm — e o `OBSOLETE_LINKS` até remove explicitamente essa
ligação de instalações antigas). É um exemplo pequeno mas real de **documentação
que não acompanhou o código** — o tipo de coisa que um professor nota logo numa
leitura cruzada. Ao reconstruir, atualizar `arquitetura.md`/`permissoes.md` no
**mesmo commit** que corrige o `RbacController`, não depois.

### 3.4 Back-office com ACF correto mas ligado a dados de exemplo, não aos modelos

`backend/controllers/EventController.php` e `CompanyController.php` já têm o
`AccessControl` certo (`roles => ['moderateEvent']` / `['userModerate']` — note-se
que aqui `roles` leva **nomes de permissões**, o que é válido no ACF do Yii2 e seguro
porque respeita a regra de ouro "nunca verificar roles diretamente", já que
`moderateEvent`/`userModerate` são permissões, não roles). O problema é que as
`actionIndex()` destes dois controladores continuam a chamar `MockData::events()` e
`MockData::companies()` — ou seja, a autorização está pronta, mas por trás não há
nenhuma query real. Isto está correto para a Fase 1 (o enunciado pede só o
"dashboard… sem funcionalidades"), mas teria sido um erro grave entregá-lo assim na
Fase 2: o critério "Back-end 45%" (`Docs/estudo/plataformas/00` §2.7) exige os
requisitos funcionais (RF-BO-02, RF-BO-06) realmente implementados, não só a vista.
O roadmap já assinala isto como `⏳`, por isso não é um erro por corrigir, mas é um
ponto de atenção a não esquecer ao continuar.

### 3.5 Controladores de front-office ainda sem `AccessControl`

`frontend/controllers/ApplicationController.php`, `CompanyController.php`,
`EventController.php` e `NotificationController.php` não têm `behaviors()`/
`AccessControl` (só `ProfileController` e `SiteController` têm). Isto é aceitável
**enquanto estas páginas só mostrarem `MockData`** (ninguém altera dados reais), mas
`Docs/estudo/plataformas/08-aplicacao-ao-vollink.md` §4 é explícito: *"**Autenticação/
Autorização 15%** — ACF em **todos** os controllers + `can()` nas vistas/actions… sem
acesso por URL direto."* Ao ligar estas páginas aos modelos (próximos passos do
roadmap), o ACF tem de entrar **no mesmo PR**, nunca depois.

### 3.6 Resumo — o que estava "sem sentido" e porquê

| Problema | Porque não fazia sentido | Onde foi corrigido |
|---|---|---|
| Voluntário com `eventManage`/`eventCreate`/`applicationDecide`/`presenceConfirm` | Contradiz "só a empresa cria e gere eventos" (regra central do domínio) | `RbacController.php` atual + `OBSOLETE_LINKS` |
| `sysAdmin` com `accessMobile` | A app Android é só para voluntários (`Docs/src/arquitetura.md`) | `RbacController.php` atual |
| `contentModerate`/`systemManage` atribuídas sem controlador nenhum | Permissão "fantasma", não protege nada | `RbacController.php` atual (ficam sem role) |
| Doc a descrever um bug de código já corrigido | Doc desatualizada é tão perigosa como código errado | Por fazer — ver §3.3 |

---

## 4. Arquitetura entregue (ponto de partida para replicar)

```text
archive/VolLink_Web/
├── common/      modelos ActiveRecord, RBAC (EventOwnerRule), config partilhada
├── console/     migrações + RbacController (rbac/init, assign, revoke, check, list)
├── backend/     back-office (sysAdmin) — AdminLTE 3
├── frontend/    front-office — HTML/CSS próprio
├── environments/  templates *-local.php (dev/prod)
└── api/         ainda não existe (ver §6.2)
```

Ver o detalhe completo (fluxo de pedido, aliases do Apache, decisões técnicas) em
`Docs/src/arquitetura.md` — este documento de revisão não o repete.

---

## 5. Como validar o RBAC atual (antes de mexer em mais nada)

Comandos já existentes em `console/controllers/RbacController.php`
(`Docs/src/permissoes.md` §"Comandos"):

```powershell
cd archive/VolLink_Web
php yii rbac/init     # idempotente: cria o que falta, remove os links obsoletos
php yii rbac/list     # confirma 3 roles e a árvore de permissões de cada uma
php yii rbac/check empresa@exemplo.pt eventManage 1
```

Antes de continuar a desenvolver, correr `rbac/list` e confirmar à mão, linha a
linha, contra a tabela de `Docs/src/permissoes.md` — é o teste manual mais barato
para apanhar outro erro como o do §3.1.

---

## 6. Guia para replicar a UI e as funcionalidades

Esta secção não inventa um processo novo: segue **exatamente** a ordem já definida em
`Docs/src/desenvolvimento.md` §"Como adicionar uma funcionalidade" e os checklists de
`Docs/estudo/plataformas/08` e `Docs/estudo/android/11`. Serve de guião para fazer
isto **em pair programming**, sem um agente a escrever o código.

### 6.1 Website (PLSI) — frontend + backend + common + console

Ordem recomendada por funcionalidade nova (resumo de `Docs/src/desenvolvimento.md`):

1. **Requisito/US** — confirmar o RF em `Docs/src/requisitos.md` e a US em
   `Docs/src/user-stories.md`. Se não existir, não se implementa (regra de ouro:
   "se a funcionalidade exigir uma tabela nova, pergunta primeiro se é mesmo do
   MVP" — o núcleo tem 7 tabelas de domínio).
2. **Migração** (só se houver dados novos) — `php yii migrate/create`, sempre com
   `safeUp()`/`safeDown()`, FKs com `ON DELETE` explícito, estados em `VARCHAR`
   (nunca `ENUM`). Ver `Docs/estudo/plataformas/03-migrations-activeform-gii.md`.
3. **Modelo** — ActiveRecord em `common/models`, com constantes de estado e
   relações nos dois sentidos (seguir o padrão já usado em `common/models/Event.php`,
   `Shift.php`, etc. — `Docs/src/base-de-dados.md` §"Modelos ActiveRecord").
4. **Permissão** (se for restrita) — acrescentar em `RbacController::PERMISSIONS`
   e `::LINKS`, correr `php yii rbac/init` e `php yii rbac/list`. **Desenhar a
   tabela role×permissão em `Docs/src/permissoes.md` antes de tocar no código** —
   é o passo que faltou em 23-10-2026 (§3.1).
5. **Web** — controlador e vista em `frontend/` ou `backend/`, sempre com
   `AccessControl` em `behaviors()` (ACF — `Docs/estudo/plataformas/05` §5) e/ou
   `Yii::$app->user->can('permissao', ['event' => $event])` quando a regra depende
   do registo (`Docs/estudo/plataformas/05` §6.4). Usar só os templates permitidos
   (AdminLTE 3 no backend, HTML Codex ou HTML/CSS no frontend —
   `Docs/src/arquitetura.md` §"Templates de interface"). Ao fazer o CRUD com Gii,
   adaptar sempre o código gerado: labels em português, esconder colunas internas,
   `visibleButtons` com `can()` em vez de esconder manualmente
   (`Docs/estudo/plataformas/07` §2.3).
6. **Testes** — mínimo por funcionalidade: 1 unitário sobre o modelo + 1 funcional
   sobre o fluxo principal (`Docs/estudo/plataformas/09-testes-codeception.md`); a
   entrega da UC exige no total só 3 unit + 1 funcional sobre o Create de uma
   entidade (`Docs/estudo/plataformas/00` §2.4), mas o projeto já tem mais suites do
   que isso em `common/tests`, `frontend/tests`, `backend/tests`.
7. **Qualidade** — `composer cs` (PSR-12), `composer static` (PHPStan),
   `composer tests` (Codeception) antes do PR — `Docs/src/desenvolvimento.md`
   §"Qualidade".
8. **Documentação** — atualizar `Docs/src/funcionalidades-web.md` e
   `Docs/src/roadmap.md` no mesmo PR (para não repetir o erro do §3.3).

Funcionalidades que faltam, pela ordem do roadmap (`Docs/src/roadmap.md` §"Próximos
passos", linhas 2–7): recuperação/alteração de password → CRUD de eventos/turnos →
perfil público da empresa + dashboard → candidaturas por turno → presenças/horas →
back-office completo (ligar `EventController`/`CompanyController` do backend aos
modelos reais, substituindo `MockData`).

### 6.2 API REST — é uma extensão do projeto web, não um projeto novo

A API **não tem repositório nem stack própria**: é literalmente mais uma aplicação
Yii2 dentro do `archive/VolLink_Web/`, ao lado de `frontend/` e `backend/`, tal como
já desenhado em `Docs/src/arquitetura.md` ("Apenas um backend" — "A API não é um
serviço separado: é uma aplicação Yii2 dentro do mesmo repositório, que partilha
`common/models`, `common/config` e o RBAC"). Continua a correr no mesmo Apache, com
o mesmo `composer.json`, os mesmos modelos e o mesmo `php yii rbac/init`. Nenhum
código do website é duplicado — só se acrescenta uma quarta "porta de entrada"
(`frontend`, `backend`, `console`, e agora `api`) para os **mesmos** dados.

Ainda não existe nenhum código em `api/`. Passos para a criar (cruzando
`Docs/src/arquitetura.md` §"Estrutura de pastas"/"URLs", `Docs/src/requisitos.md`
§"Endpoints da API" e `Docs/estudo/android/10-api-rest-volley.md`):

1. Criar a aplicação `api/` com a mesma estrutura de `frontend/`/`backend/`
   (`api/config`, `api/controllers`, `api/web` como document root), ligada ao
   mesmo `common/` — não se cria um segundo `composer.json` com outras
   dependências nem outro ORM.
2. Alias Apache `/vollink-api` (a par de `/vollink` e `/vollink-admin`), declarado
   **antes** de `/vollink` no `httpd.conf` por ser mais específico
   (`Docs/src/arquitetura.md` §"URLs").
3. Implementar os 14 endpoints já listados em `Docs/src/requisitos.md`
   §"Endpoints da API":

   | Verbo | Endpoint | Reaproveita |
   |---|---|---|
   | POST | `/api/auth/register` | `frontend/models/SignupForm` (mesma lógica, só muda a resposta para JSON) |
   | POST | `/api/auth/login` | `common/models/User` (mesmo `auth_key`) |
   | POST | `/api/auth/verify-email` | `frontend/models/VerifyEmailForm` |
   | POST | `/api/auth/forgot-password` | fluxo de recuperação a criar no website (§6.1, roadmap) |
   | GET | `/api/events` | `common/models/Event::findPublished()` — o mesmo método do feed web (US1) |
   | GET | `/api/events/{id}` | idem, com `with('shifts')` |
   | POST / GET / DELETE | `/api/applications[/{id}]` | `common/models/Application` |
   | GET / PUT | `/api/profile` | `common/models/UserDetails` |
   | GET / PUT | `/api/notifications[/{id}]` | `common/models/Notification` |
   | GET | `/api/info` | novo, só devolve versão/estado da API |

   Nenhum destes endpoints reimplementa regra de negócio: cada `actionX` da API
   chama o **mesmo** modelo ActiveRecord que o `frontend/` já usa (ou vai usar). Se
   um endpoint parece precisar de uma regra nova, é sinal de que essa regra devia
   primeiro existir no modelo partilhado, não só na API.
4. Autenticação por **token** (`yii\filters\auth\HttpBearerAuth`), reaproveitando o
   `user.auth_key` que o Yii2 Advanced já gera — não se inventa um sistema de login
   novo. A permissão `accessMobile` já existe no RBAC e, depois da correção do
   §3.1, só o role `voluntario` a tem.
5. Autorização: os controladores da API usam o **mesmo** `AccessControl`/`can()`
   que `frontend/`/`backend/` — a API não cria uma segunda árvore de permissões.

### 6.3 App Android — projeto à parte, simples, em Gradle

Ao contrário da API, a app Android **é um projeto separado**: outra linguagem
(Java), outra ferramenta de build (Gradle, não Composer) e outro IDE (Android
Studio, não um editor PHP). Não entra dentro de `archive/VolLink_Web/` nem partilha
`common/`; a única ligação entre os dois projetos é a **rede** (chamadas HTTP à
API do §6.2). Mantém-se deliberadamente simples, só com o que o enunciado da AMSI
pede (`Docs/estudo/android/00-enunciado-e-avaliacao.md`) — sem Room, sem Retrofit,
sem Jetpack Compose, sem injeção de dependências.

**Criação do projeto** (`Docs/estudo/android/01-instalacao-e-introducao.md` §3.1):

- Android Studio → **New Project** → **Empty Views Activity**.
- Linguagem **Java**; *Minimum API level* **API 27 (Oreo, Android 8.1)** — é o
  mínimo pedido nas fichas e compatível com RNF-12 (API 26+).
- Nome/caminho do projeto **sem espaços nem caracteres especiais**.
- Um **módulo único** `app` (o Gradle padrão do wizard), sem *flavors* nem
  módulos extra — não há necessidade de multi-módulo para 9 ecrãs.

**Dependências (`app/build.gradle`) — só as necessárias**, nada mais:

```gradle
dependencies {
    implementation 'com.android.volley:volley:1.2.1'   // rede (único requisito de rede do enunciado)
    implementation 'androidx.appcompat:appcompat:1.6.1'
    implementation 'com.google.android.material:material:1.11.0' // DrawerLayout/NavigationView
    implementation 'androidx.recyclerview:recyclerview:1.3.2'
    implementation 'androidx.constraintlayout:constraintlayout:2.1.4'
}
```

Sem `Room` (o enunciado pede **SQLite puro via `SQLiteOpenHelper`**, ver
`Docs/estudo/android/09-singleton-e-sqlite.md`), sem Retrofit/OkHttp (o enunciado
pede **Volley**), sem Hilt/Dagger (o enunciado não pede injeção de dependências).
Ativar **ViewBinding** no `build.gradle` (`viewBinding { enabled = true }`) em vez
de `findViewById` manual — é o padrão já usado nas fichas
(`Docs/estudo/android/02-interfaces-layouts.md`).

**Estrutura de pacotes** (resumo de `Docs/estudo/android/11` §5, não repetido por
inteiro):

```text
com.vollink.app
├── modelo/          Evento, Turno, Candidatura, Notificacao, Utilizador
│                    + Singletons (dados em memória/SQLite) + ModeloBDHelper
├── adaptadores/      RecyclerView.Adapter (lista de eventos, de candidaturas)
├── listeners/        callbacks Volley → UI
├── utils/            AppPrefs (SharedPreferences), VolleySingleton
└── (activities/fragments na raiz ou em "vistas/")
```

**9 ecrãs** (Login, Registo, Feed, Detalhe do evento, Candidatura, Minhas
candidaturas, Perfil, Notificações, Configurações), navegação por
`DrawerLayout` + `NavigationView` a partir de `MenuMainActivity`
(`Docs/estudo/android/11` §3, tabela completa não repetida aqui).

Regras simples a não quebrar:

- A UI **nunca** chama o Volley diretamente — pede ao Singleton do pacote
  `modelo`, que responde por *listener* (`Docs/estudo/android/11` §5).
- `SharedPreferences` só para `server_url`, `token` e `user_name` — **nunca** a
  password (`Docs/estudo/android/06-menus-sharedpreferences.md`).
- Cache em SQLite atualizada **registo a registo** (insert/update/delete), nunca
  "apagar tudo e reinserir" (`Docs/estudo/android/09` §4).
- `401` da API → limpar o token e voltar ao `LoginActivity`.
- A app só cobre o papel do **voluntário**: nunca criação de eventos, gestão de
  turnos, decisão de candidaturas ou back-office
  (`Docs/src/arquitetura.md` §"Android só para voluntários").
- **Compila sem erros** antes de qualquer entrega — senão a nota é 0
  (`Docs/estudo/android/11` §7, repetido no checklist final abaixo).

Antes de começar o Android, a API (§6.2) tem de ter pelo menos login, feed,
detalhe e candidaturas a funcionar — não vale a pena programar ecrãs contra uma
API que ainda não existe.

---

## 7. Checklist rápido antes de qualquer entrega

Direto de `Docs/estudo/plataformas/08` §3–4 e `Docs/estudo/android/11` §7,
sem adições:

- [ ] `php yii rbac/init` + `php yii rbac/list` confirmam a tabela de
      `Docs/src/permissoes.md`, sem permissões "fantasma" atribuídas (§3.2).
- [ ] Todos os controladores do back-office e os que mexem em dados reais do
      front-office têm `AccessControl` (§3.5) — nunca `can('sysAdmin')`, só
      `can('permissao')`.
- [ ] `composer cs`, `composer static`, `composer tests` sem erros.
- [ ] 3 testes unitários + 1 funcional (Create) no mínimo, sobre uma entidade de
      domínio (`Docs/estudo/plataformas/00` §2.4).
- [ ] `Docs/src/*.md` atualizada no mesmo PR que o código (§3.3).
- [ ] (Android) `Build → Rebuild Project` sem erros — senão a nota é 0
      (`Docs/estudo/android/11` §7).
