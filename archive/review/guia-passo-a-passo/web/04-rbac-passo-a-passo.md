# 04 — RBAC Passo a Passo (construir do zero, correto à primeira)

> ✅ Já implementado no repositório.
> Fontes de verdade: `Docs/estudo/plataformas/05-autenticacao-acf-rbac.md` (teoria), `Docs/src/permissoes.md` (mapa de roles/permissões do VolLink), código real em `console/controllers/RbacController.php` e `common/rbac/EventOwnerRule.php`.

## 1. Teoria: ACF vs RBAC

`Docs/estudo/plataformas/05` secção 1: **Autenticação** = "quem és?" (login); **Autorização** = "o que podes fazer?".

A forma mais simples de autorização é o **Access Control Filter (ACF)**, declarado no método `behaviors()` de um controller (secção 5):
```php
public function behaviors(): array
{
    return [
        'access' => [
            'class' => \yii\filters\AccessControl::class,
            'only'  => ['create', 'update', 'delete'],
            'rules' => [
                ['allow' => true, 'roles' => ['@']],   // '@' = autenticado, '?' = anónimo
            ],
        ],
    ];
}
```
O ACF corre **antes** da action — se a regra não permitir, a action nem executa. É suficiente para "só autenticados veem X" ou "só anónimos acedem ao login", mas falha em casos detalhados tipo "um professor só gere os seus alunos" (secção 5, "Limite do ACF"). Para isso existe o **RBAC** (Role-Based Access Control, secção 6):

- **Roles** agrupam utilizadores (podem herdar de outros roles).
- **Permissions** são ações granulares, atribuídas aos **roles**, nunca diretamente ao utilizador.
- **Rules** são classes PHP que acrescentam lógica condicional a uma permissão (ex.: "só edita se for o autor").
- Em vez de `if ($user->type == 'admin')`, pergunta-se `Yii::$app->user->can('editarCurso')`.

### `yii\rbac\DbManager` vs `PhpManager`

| | `PhpManager` | `DbManager` |
|---|---|---|
| Armazenamento | Ficheiros PHP em `@app/rbac` | Tabelas relacionais na BD |
| Gestão dinâmica | Rígida (editar ficheiros) | Flexível (admin cria roles via UI) |
| Requisito | Permissões de escrita no servidor | Migração das 4 tabelas `auth_*` |

O VolLink usa **`DbManager`**, declarado em `common/config/main.php` (único sítio no Advanced — `Docs/estudo/plataformas/05` secção 6.1: "Onde declarar: Basic → `web.php` e `console.php`; Advanced → apenas em `common/config/main.php`", porque `common` é partilhado por todas as apps). As 4 tabelas (`auth_item`, `auth_item_child`, `auth_assignment`, `auth_rule`) vêm da migração nativa `@yii/rbac/migrations`, aplicada à parte (ver ficheiro 02 deste guia).

## 2. O mapa de roles × permissões do VolLink (`Docs/src/permissoes.md`)

**3 roles:**

| Role | Descrição |
|---|---|
| `sysAdmin` | Administrador, atua no back-office |
| `voluntario` | Usa website + app Android; candidata-se; **não cria nem gere eventos** |
| `empresa` | **Única** que cria/gere eventos; não se candidata; sem app Android no MVP |

**12 permissões** (10 ativas, 2 reservadas):

| Permissão | sysAdmin | voluntario | empresa | Estado |
|---|:--:|:--:|:--:|---|
| `accessBackoffice` | ✅ | | | Ativa |
| `accessFrontoffice` | ✅ | ✅ | ✅ | Ativa |
| `accessMobile` | | ✅ | | Ativa (só voluntário no MVP) |
| `eventCreate` | | | ✅ | Ativa |
| `eventManage` (regra `eventOwner`) | | | ✅ | Ativa |
| `moderateEvent` | ✅ | | | Ativa |
| `applicationSubmit` | | ✅ | | Ativa |
| `applicationDecide` (regra `eventOwner`) | | | ✅ | Ativa |
| `presenceConfirm` (regra `eventOwner`) | | | ✅ | Ativa |
| `userModerate` | ✅ | | | Ativa |
| `contentModerate` | — | — | — | Reservada (sem role) |
| `systemManage` | — | — | — | Reservada (sem role) |

**Regra `eventOwner`** aplica-se a três permissões (`eventManage`, `applicationDecide`, `presenceConfirm`): devolve `true` só quando o utilizador autenticado é `event.creator_id`. O SysAdmin não usa esta regra — para intervir em qualquer evento usa `moderateEvent` diretamente.

!!! info "Não existe role `coordenador`"
    `Docs/src/permissoes.md` linha 13-14: "Não existe um role `coordenador`. Quem cria um evento passa a poder geri-lo através da regra `eventOwner`... O SysAdmin não usa esta regra — usa `moderateEvent`." É um ponto fácil de confundir: o "coordenador" é um **conceito dinâmico** (quem criou aquele evento específico), não um papel RBAC estático.

## 3. Construir o RBAC do zero — passo a passo

### Passo 1 — garantir o `DbManager` configurado

Em `common/config/main.php`:
```php
'components' => [
    'authManager' => [
        'class' => \yii\rbac\DbManager::class,
    ],
],
```

### Passo 2 — migrar as tabelas `auth_*`
```bash
php yii migrate --migrationPath=@yii/rbac/migrations --interactive=0
```

### Passo 3 — escrever a regra `common/rbac/EventOwnerRule.php`

Código real completo:
```php
namespace common\rbac;

use yii\rbac\Rule;

class EventOwnerRule extends Rule
{
    public $name = 'eventOwner';

    public function execute($user, $item, $params)
    {
        if ($user === null) {
            return false;
        }

        $event = $params['event'] ?? null;

        if (is_object($event)) {
            $creatorId = $event->creator_id ?? null;
        } elseif (is_array($event)) {
            $creatorId = $event['creator_id'] ?? null;
        } else {
            return false;
        }

        return $creatorId !== null && (int) $creatorId === (int) $user;
    }
}
```
Pontos a reparar: `$name` tem de ser **único** entre as regras (é a chave usada em `auth_rule.name`); `execute()` recebe `$user` (o ID autenticado), `$item` (a permissão/role a avaliar) e `$params` (o array passado em `can('eventManage', ['event' => $event])`); a regra aceita **objeto ou array** para `event` (flexibilidade para quem chama `can()` com um ActiveRecord já carregado ou com um array vindo de uma query crua); a comparação é sempre `(int)` dos dois lados para evitar falsos negativos por tipos diferentes (string vs int).

### Passo 4 — escrever `console/controllers/RbacController.php`, comando a comando

**Estrutura das constantes** (o "dicionário" do RBAC, tudo num só sítio):
```php
private const ROLES = ['sysAdmin', 'voluntario', 'empresa'];

private const PERMISSIONS = [
    'accessBackoffice'  => 'Aceder a area de gestao (back-office)',
    'accessFrontoffice' => 'Aceder ao front-office autenticado',
    'accessMobile'      => 'Aceder a API da aplicacao mobile',
    'eventCreate'       => 'Criar um voluntariado/evento (nasce em DRAFT)',
    'eventManage'       => 'Gerir um evento que criei...',
    'moderateEvent'     => 'Back-office: gerir qualquer evento...',
    'applicationSubmit' => 'Candidatar-se a um evento',
    'applicationDecide' => 'Aprovar ou rejeitar candidaturas dos eventos que criei',
    'presenceConfirm'   => 'Registar horas e confirmar presencas...',
    'userModerate'      => 'Back-office: gerir contas e validar empresas',
    'contentModerate'   => 'Reservada (fase 2): moderar conteudos e publicacoes',
    'systemManage'      => 'Reservada (fase 2): gerir as configuracoes do sistema',
];

private const RULES_ON = ['eventManage', 'applicationDecide', 'presenceConfirm'];

private const LINKS = [
    'sysAdmin'   => ['accessBackoffice', 'accessFrontoffice', 'moderateEvent', 'userModerate'],
    'voluntario' => ['accessFrontoffice', 'accessMobile', 'applicationSubmit'],
    'empresa'    => ['accessFrontoffice', 'eventCreate', 'eventManage',
                      'applicationDecide', 'presenceConfirm'],
];
```

**`actionInit()` — `php yii rbac/init` (idempotente)**:
1. Se a regra `eventOwner` não existe, cria-a (`$auth->add(new EventOwnerRule())`).
2. Para cada permissão em `PERMISSIONS` que ainda não exista, cria-a com `createPermission()` + `description`, e `add()`.
3. Para cada role em `ROLES` que ainda não exista, cria-o com `createRole()` + `add()`.
4. Liga a regra `eventOwner` às 3 permissões de `RULES_ON`, só se ainda não tiver essa regra atribuída (`$permission->ruleName !== $rule->name`).
5. Para cada role → permissões em `LINKS`, cria o link com `addChild()` **só se ainda não existir** (`!$auth->hasChild($parent, $child)`).
6. Remove ligações **obsoletas** de `OBSOLETE_LINKS` (ver a caixa de aviso abaixo) se ainda existirem.

Cada passo verifica o estado atual antes de agir — é isto que torna o comando **idempotente**: corrê-lo várias vezes nunca duplica nem falha.

**`actionAssign($email, $roleName)` — `php yii rbac/assign email role`**: procura o `User` por email, valida que `$roleName` está em `ROLES`, e só atribui se ainda não estiver atribuído (`$auth->getAssignment($roleName, $user->id) === null`).

**`actionRevoke($email, $roleName)` — `php yii rbac/revoke email role`**: remove a linha de `auth_assignment` diretamente via `Yii::$app->db->createCommand()->delete(...)` (não existe um "remove" de alto nível conveniente para uma única atribuição por utilizador+role no `DbManager`, por isso o SQL direto).

**`actionCheck($email, $permissionName, $eventId = '')` — `php yii rbac/check email permissao [eventId]`**: carrega o `User`, valida que a permissão existe, opcionalmente carrega o evento (com `yii\db\Query` crua) para montar `$params['event']`, e chama `$auth->checkAccess($user->id, $permissionName, $params)` — exatamente a mesma chamada que `Yii::$app->user->can(...)` faz por trás.

**`actionList()` — `php yii rbac/list`**: percorre `$auth->getRoles()` e, para cada um, `$auth->getChildren($role->name)`, assinalando `(regra: eventOwner)` quando aplicável.

### Passo 5 — correr e verificar
```bash
php yii rbac/init
php yii rbac/list
php yii rbac/assign empresa@exemplo.pt empresa
php yii rbac/check empresa@exemplo.pt eventManage 1
```

## 4. ⚠️ O erro histórico real do projeto (caixa de aviso didática)

!!! danger "Commit 2edc2ff (23-10-2026) — o voluntário tinha permissões de coordenador"
    No commit `2edc2ff` ("feat(rbac): add roles, permissions and event ownership rule"), o array `LINKS` do `RbacController` tinha:
    ```php
    'voluntario' => ['accessFrontoffice', 'accessMobile',
        'eventCreate', 'eventManage', 'applicationSubmit',
        'applicationDecide', 'presenceConfirm'],
    ```
    Isto dava ao voluntário `eventCreate`, `eventManage`, `applicationDecide` e `presenceConfirm` — ou seja, tratava o voluntário como se fosse um **coordenador** que também cria e gere eventos, decide candidaturas e confirma presenças. Isto **contradiz diretamente** a regra de negócio central do VolLink: "só a empresa cria e gere eventos... o voluntário candidata-se" (`Docs/src/arquitetura.md` linha 152-154, `Docs/src/permissoes.md` linha 10). Um voluntário com `eventManage` podia, por exemplo, editar e cancelar eventos — e com `applicationDecide` podia aprovar as suas próprias candidaturas.

    **Porque aconteceu?** É um erro fácil de copiar-colar: ao escrever o `LINKS` do `sysAdmin` (que recebia tudo, incluindo `accessMobile`, `contentModerate`, `systemManage`) e do `empresa`, o autor do commit também incluiu no `voluntario` as permissões de gestão "só para garantir", sem revalidar contra a tabela role × permissão do enunciado.

    **Como foi corrigido?** Com um mecanismo de limpeza idempotente — `OBSOLETE_LINKS`:
    ```php
    private const OBSOLETE_LINKS = [
        'sysAdmin'   => ['accessMobile', 'contentModerate', 'systemManage'],
        'voluntario' => ['eventCreate', 'eventManage', 'applicationDecide', 'presenceConfirm'],
        'empresa'    => ['accessMobile'],
    ];
    ```
    `actionInit()` percorre `OBSOLETE_LINKS` e remove, com `$auth->removeChild($parent, $child)`, qualquer ligação que ainda exista de instalações antigas — assim quem já tinha corrido `rbac/init` com o código errado fica corrigido ao correr `rbac/init` outra vez, sem ter de apagar a BD manualmente.

    **Lição para quem está a aprender:** antes de escrever o array `LINKS`, desenha primeiro a tabela role × permissão (como a secção 2 deste ficheiro) a partir do enunciado/documentação, e só depois transcreve para código — nunca ao contrário. E sempre que corrigires uma atribuição errada depois de `rbac/init` já ter corrido em algum ambiente, pensa em como remover a ligação antiga (um `OBSOLETE_LINKS` ou equivalente), não só corrigir a lista nova — senão o ambiente antigo fica com a permissão errada presa.

    Verificável com: `git show 2edc2ff:VolLink_Web/console/controllers/RbacController.php`.

## 5. Verificar a permissão no código (controllers e vistas)

```php
// No controller, ACF a delegar numa permissão
public function behaviors(): array
{
    return [
        'access' => [
            'class' => \yii\filters\AccessControl::class,
            'rules' => [
                ['allow' => true, 'roles' => ['accessBackoffice']],
            ],
        ],
    ];
}

// Dentro de uma action, verificação com objeto (regra eventOwner)
if (Yii::$app->user->can('eventManage', ['event' => $event])) {
    // pode gerir este evento específico
}
```

**Regras de ouro** (`Docs/src/permissoes.md`, secção final):
1. Nunca verificar roles diretamente (`can('sysAdmin')`) — verifica sempre **permissões**.
2. Front-office e back-office separam-se por `accessFrontoffice`/`accessBackoffice`.
3. Toda a gestão de um evento passa pela regra `eventOwner`, exceto no back-office (`moderateEvent`).
4. Permissão nova → atualizar `RbacController` **e** correr `php yii rbac/init`.
5. `accessMobile` no MVP só deve estar no role `voluntario`.

## 6. FAQ rápido (pair programming)

**P: Porque é que o `eventOwner` não se aplica a `eventCreate`?**
R: Porque `eventCreate` não tem um evento concreto para verificar posse — é a ação de **criar** (ainda não existe `event.creator_id` para comparar). A regra só faz sentido para ações sobre um evento já existente: `eventManage`, `applicationDecide`, `presenceConfirm`.

**P: Porque o SysAdmin não tem `eventManage`?**
R: Porque a regra `eventOwner` exigiria que o SysAdmin fosse o criador do evento, o que nunca é verdade (o SysAdmin não cria eventos). Em vez disso, o SysAdmin tem `moderateEvent`, uma permissão sem regra, que lhe dá acesso incondicional a qualquer evento via back-office.

**P: O que aconteceria se eu esquecesse de correr `rbac/init` depois de adicionar uma permissão nova ao array `PERMISSIONS`?**
R: A permissão existiria no código mas não na tabela `auth_item` — qualquer `can('novaPermissao')` devolveria `false` sempre, mesmo para quem devia ter acesso, e sem erro visível (falha silenciosa).

**P: Como é que o commit 2edc2ff foi detetado/corrigido, e isso prova o quê?**
R: Prova que um erro de atribuição RBAC não dá erro de PHP nem de teste automático óbvio — só se vê testando manualmente "este voluntário não devia conseguir editar este evento" ou revendo a tabela role×permissão contra o enunciado. É por isso que `rbac/list` e `rbac/check` existem como comandos de verificação manual.

**P: `contentModerate` e `systemManage` têm algum role atribuído?**
R: Não, propositadamente — são permissões reservadas para fase 2, sem entidade/serviço correspondente no MVP (`Docs/src/permissoes.md` linha 38-39). Não as uses em nenhum controller ainda.
