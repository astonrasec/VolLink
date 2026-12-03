# 01 — Fundação e Ambiente (Yii2 Advanced)

> ✅ Já implementado no repositório.
> Fontes de verdade: `Docs/src/instalacao.md`, `Docs/src/arquitetura.md`, `Docs/estudo/plataformas/01-introducao-yii2.md`, `Docs/estudo/plataformas/02-core-componentes-routing.md`, `Docs/estudo/plataformas/04-basic-advanced-master-detail.md`. Código real em `archive/VolLink_Web/`.

## 1. O que é o Yii2 e porque Advanced (teoria)

O Yii2 ("Yes It Is!") é um framework PHP **MVC obrigatório, baseado em componentes**, com vantagens concretas sobre PHP puro: performance (lazy loading, cache nativa), segurança nativa (filtros contra SQL injection/XSS/CSRF, tokens automáticos no `ActiveForm`) e geração de código via **Gii** (`Docs/estudo/plataformas/01-introducao-yii2.md`, secções 2.1 e 2.3). O preço é a curva de aprendizagem e o "efeito caixa preta": tens de programar à maneira do Yii2.

O Yii2 tem **dois templates de projeto** oficiais (`Docs/estudo/plataformas/04-basic-advanced-master-detail.md`, secção 1):

| | Basic | Advanced |
|---|---|---|
| Comando | `composer create-project yiisoft/yii2-app-basic` | `composer create-project yiisoft/yii2-app-advanced` |
| Organização | Single-App (1 aplicação) | Multi-App (frontend + backend + consola) |
| Frontend/Backend | Juntos | **Separados**, cada um com os seus controllers/views/config/entry script |
| Código partilhado | Dentro da app | Isolado em `common/` |
| Consola | Integrada | `console/` separada |
| Dimensão alvo | Pequenos/médios | Grandes/complexos |

**Porque o VolLink usa Advanced:** o projeto tem obrigatoriamente três superfícies HTTP distintas — site público + área autenticada do voluntário/empresa (`frontend/`), gestão/moderação do SysAdmin (`backend/`) e, no roadmap, uma API REST para a app Android (`api/`) — mais tarefas de consola (migrações, comandos RBAC). Com o Basic tudo ficaria misturado numa só app; o Advanced separa responsabilidades e deixa `common/` como ponto único de verdade para modelos e RBAC, evitando duplicação (`Docs/src/arquitetura.md`, linha 31-32: "A API não é um serviço separado... evita duplicar modelos e regras de negócio").

## 2. Estrutura real de pastas

`archive/VolLink_Web/` (confirmado com `find -maxdepth 2 -type d`):

```
VolLink_Web/
├── backend/      ✅ implementado — back-office (AdminLTE 3), alias /vollink-admin
├── common/       ✅ implementado — models, config, rbac/ (EventOwnerRule), fixtures
├── console/      ✅ implementado — migrations/, controllers/ (RbacController)
├── environments/ ✅ implementado — templates dev/ e prod/ dos *-local.php
├── frontend/     ✅ implementado — front-office (HTML/CSS próprio), alias /vollink
├── vagrant/      ambiente de VM opcional (provisioning, nginx)
├── api/          ⏳ planeada, ainda NÃO existe no repositório
└── android/      ⏳ planeada, ainda NÃO existe no repositório
```

Cada aplicação (`backend/`, `common/`, `console/`, `frontend/`) tem subpastas `config/`, `controllers/`, `models/`/`views/`/`web/` conforme o papel — ver `Docs/src/arquitetura.md` linhas 34-62, confirmado por `find archive/VolLink_Web -maxdepth 2 -type d`.

!!! aviso "api/ e android/ não existem ainda"
    `Docs/src/arquitetura.md` (tabela "Aplicações", linhas 21-29) marca `api/` como "⏳ planeada" e `android/` como "⏳ planeada". Não inventes ficheiros nessas pastas — confirma sempre com `ls archive/VolLink_Web/` antes de assumir que algo já existe.

### Namespaces por aplicação

Cada app Advanced tem o seu próprio namespace PHP (`Docs/estudo/plataformas/04`, secção 1.1): `frontend\controllers`, `backend\controllers`, `common\models`, `console\controllers`. Isto permite, por exemplo, `frontend\controllers\EventController` e, no futuro, `api\controllers\EventController`, ambos a consumirem o mesmo `common\models\Event`, sem colisão de nomes.

## 3. Instalação passo a passo (Docs/src/instalacao.md)

Sequência real documentada (`Docs/src/instalacao.md`, secções 1-7):

1. **Clonar** o repositório (`git clone ... && cd VolLink`), trabalhar sempre a partir de `main`.
2. **Ferramentas**: PHP ≥ 8.2 (Ubuntu 24.04 já traz 8.3, compatível), Composer, extensões `pdo_mysql`, `mbstring`, `intl`, `openssl`, `fileinfo`, e MySQL/MariaDB.
3. **Dependências PHP**: dentro de `VolLink_Web/`:
   ```bash
   composer install
   ```
   O `composer.lock` está versionado — toda a equipa instala as mesmas versões exatas.
4. **Inicializar ambientes**:
   ```bash
   php init --env=Development --overwrite=n
   ```
   Este comando (do próprio template Advanced) copia os ficheiros de `environments/dev/` por cima da árvore do projeto e gera:
   - `common/config/main-local.php`, `frontend/config/main-local.php`, `backend/config/main-local.php`, `console/config/main-local.php`;
   - `frontend/web/index.php` e `backend/web/index.php` (entry scripts, cada um a definir a constante `YII_ENV` correspondente);
   - as pastas `runtime/` e `web/assets/` com permissões de escrita.

   !!! aviso "Ficheiros `*-local.php` fora do Git"
       `Docs/src/instalacao.md` linha 88-89: "Os `*-local.php` contêm credenciais e não são versionados. Nunca os forces para o repositório." Isto está alinhado com `Docs/estudo/plataformas/05-autenticacao-acf-rbac.md` secção 4: sufixo `-local` = configuração da máquina local, sempre no `.gitignore`; os ficheiros comuns (`main.php`, `params.php`) **vão** para o Git.

5. **Criar a base de dados** `vollink_db` (`utf8mb4`/`utf8mb4_unicode_ci`) e um utilizador dedicado `vollink`/`vollink123` (dev only).
6. **Configurar a ligação** em `common/config/main-local.php`, bloco `db` (classe `\yii\db\Connection`, `dsn`, `username`, `password`, `tablePrefix` vazio).
7. **Migrações e RBAC**:
   ```bash
   php yii migrate --interactive=0
   php yii migrate --migrationPath=@yii/rbac/migrations --interactive=0
   php yii rbac/init
   ```
   O primeiro cria as 11 tabelas/colunas de domínio; o segundo cria as 4 tabelas `auth_*` do Yii; o terceiro sincroniza os 3 roles e 12 permissões (ver ficheiro `04-rbac-passo-a-passo.md`). Resultado esperado: **16 registos** na tabela `migration` (11 projeto + 4 RBAC + `m000000_000000_base`, marcador interno do Yii — `Docs/src/base-de-dados.md` linha 298).

## 4. Correr a aplicação

### Opção A — servidor embutido (recomendado em dev)
```bash
php yii serve 127.0.0.1:8080 --docroot=frontend/web   # front-office
php yii serve 127.0.0.1:8081 --docroot=backend/web    # back-office
```

### Opção B — Apache com aliases `/vollink` e `/vollink-admin`

`Docs/src/instalacao.md` linhas 179-234 e `Docs/src/arquitetura.md` linha 90 são explícitos sobre a **ordem de declaração**:

```apache
Alias /vollink-admin /var/www/VolLink/VolLink_Web/backend/web
<Directory /var/www/VolLink/VolLink_Web/backend/web>
    AllowOverride All
    Require all granted
</Directory>

Alias /vollink /var/www/VolLink/VolLink_Web/frontend/web
<Directory /var/www/VolLink/VolLink_Web/frontend/web>
    AllowOverride All
    Require all granted
</Directory>
```

**Porquê esta ordem e não a inversa?** Porque `/vollink` é **prefixo** de `/vollink-admin`. O Apache resolve aliases por correspondência textual do prefixo do URL; se `/vollink` fosse declarado primeiro, um pedido a `/vollink-admin/site/login` seria capturado pelo alias `/vollink` (que casa como prefixo) e resolvido incorretamente para dentro de `frontend/web`, nunca chegando a `backend/web`. Declarar o alias mais específico/comprido (`/vollink-admin`) antes do mais curto (`/vollink`) evita essa ambiguidade. O mesmo raciocínio aplica-se a um futuro `/vollink-api`, que também deve vir antes de `/vollink` (`Docs/src/arquitetura.md` linha 90).

Pretty URLs (sem `index.php?r=...`) exigem `mod_rewrite` ativo e o bloco `urlManager` descomentado em `frontend/config/main.php` / `backend/config/main.php`, mais um `.htaccess` em cada `web/` (`Docs/src/instalacao.md`, secção opcional do passo 8). Por omissão o `urlManager` está comentado — os URLs usam `index.php?r=controller%2Faction`.

## 5. Ciclo de um pedido HTTP no Yii2 (teoria aplicada)

`Docs/estudo/plataformas/01-introducao-yii2.md` secção 3 e `Docs/estudo/plataformas/02-core-componentes-routing.md` secções 1-2 descrevem o fluxo; `Docs/src/arquitetura.md` linhas 64-71 aplicam-no ao VolLink:

1. O browser pede `/vollink/event/view?id=12` (ou, sem pretty URL, `/vollink/index.php?r=event%2Fview&id=12`).
2. O Apache resolve o alias `/vollink` para `frontend/web` — o **entry script** `frontend/web/index.php` arranca a aplicação Yii2 (bootstrap + `common/config/bootstrap.php` + `frontend/config/main.php` + `main-local.php`).
3. O componente `request` (acessível como `Yii::$app->request`, singleton — `Docs/estudo/plataformas/02` secção 1) interpreta a rota a partir do parâmetro `r` (ou do `.htaccess` reescrito): `event/view`.
4. O `urlManager` mapeia `event` → `EventController` e `view` → `actionView`, extraindo `id=12` como parâmetro do método (`Docs/estudo/plataformas/02` secção 2.2: só métodos prefixados com `action` em minúscula são roteáveis; os argumentos do método fazem *binding* automático com o `$_GET`).
5. `frontend\controllers\EventController::actionView(12)` consulta `common\models\Event` (ActiveRecord partilhado entre frontend/backend/api).
6. A vista é renderizada com o layout do front-office e devolvida ao `response` (`Yii::$app->response`), que trata do `Content-Type`, código HTTP e envio ao browser.

Esta separação de responsabilidades é a razão de ser do MVC imposto pelo Yii2: o controller nunca mistura SQL nem HTML, ao contrário do "código esparguete" descrito em `Docs/estudo/plataformas/01` secção 1.1.

## 6. Armadilhas e decisões reais do projeto

- **Tabela `user` do template nunca é alterada** — toda a informação extra vive em `user_details`, 1:1 por FK (ver ficheiro 02 e 03 deste guia). Isto é imposto por `Docs/src/arquitetura.md` linha 107 e por `Docs/estudo/plataformas/05` secção 2.
- **Sem `ENUM` do MySQL**: todos os estados (de `Event`, `Application`, `Attendance` nunca tem, `Notification`, `UserDetails`) são `VARCHAR` + constantes PHP (`public const STATUS_DRAFT = 'DRAFT';`). Adicionar um estado novo não implica migração — só acrescentar a constante (`Docs/src/arquitetura.md` linhas 127-134).
- **Nomes em inglês, snake_case**, texto de interface em português (`Docs/src/arquitetura.md` linha 109-111).
- **Templates de UI restritos**: back-office só pode usar `hail812/yii2-adminlte3`; front-office só templates do htmlcodex.com ou HTML/CSS próprio — não se inventam temas novos (`Docs/src/arquitetura.md` linhas 113-125). O estado atual é: backend com AdminLTE 3, frontend com HTML/CSS próprio (`frontend/web/css/site.css`, ícones SVG em `frontend/helpers/Icon.php`).
- `php yii migrate` e `php yii rbac/init` são **idempotentes** — podem ser corridos repetidamente sem duplicar nada (`Docs/src/instalacao.md` linhas 328-329). É assim que `git pull` + reinstalação funciona sem drama.

## 7. FAQ rápido (pair programming)

**P: Porque não meteram tudo no `frontend/` como o Basic faz?**
R: Porque há três superfícies com responsabilidades e permissões diferentes (voluntário/empresa, SysAdmin, futura API Android) que partilham os mesmos modelos e RBAC. O Advanced separa isto em apps distintas (`frontend/`, `backend/`, futuramente `api/`) assentes em `common/`, evitando duplicar `Event`, `Application`, etc. em três sítios.

**P: Onde ficam as credenciais da base de dados e porque não estão no Git?**
R: Em `common/config/main-local.php`, gerado por `php init` e listado no `.gitignore` (sufixo `-local`). Os ficheiros `main.php`/`params.php` (sem `-local`) são versionados e contêm só valores neutros/estrutura.

**P: Se eu esquecer de correr `php init`, o que acontece?**
R: Os ficheiros `*-local.php` e os entry scripts (`frontend/web/index.php`, `backend/web/index.php`) não existem — a aplicação nem arranca. É o primeiro item da tabela de "Problemas comuns" de `Docs/src/instalacao.md` (`The directory is not writable` costuma significar falta de `php init` ou permissões em `runtime/`/`web/assets/`).

**P: Porque é que a ordem dos `Alias` no Apache importa?**
R: Porque `/vollink` é um prefixo textual de `/vollink-admin`; o Apache resolve pelo primeiro alias que casa como prefixo do URL pedido, por isso o alias mais específico (mais longo) tem de vir primeiro.

**P: `api/` já existe no código?**
R: Não. É só mencionada em `Docs/src/arquitetura.md` e no roadmap; `find archive/VolLink_Web -maxdepth 2 -type d` confirma que só existem `backend/`, `common/`, `console/`, `environments/`, `frontend/`, `vagrant/`.
