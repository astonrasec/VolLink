# 02 — Base de Dados e Migrações

> ✅ Já implementado no repositório.
> Fontes de verdade: `Docs/src/base-de-dados.md` (completo), `Docs/estudo/plataformas/03-migrations-activeform-gii.md`. Ficheiros reais em `archive/VolLink_Web/console/migrations/`.

## 1. Convenções da base de dados (`Docs/src/base-de-dados.md`, secção "Convenções")

- Base de dados `vollink_db`, MySQL/MariaDB, charset `utf8mb4`.
- Nomes de tabelas/colunas em **inglês**, `snake_case`.
- PK sempre `id` (`INT UNSIGNED AUTO_INCREMENT`).
- Timestamps `created_at`/`updated_at` como `INT` (Unix timestamp), preenchidos por `TimestampBehavior` nos modelos.
- FKs com nome `fk-<tabela>-<coluna>`; índices únicos `uq-<tabela>-<colunas>`.
- **Sem `ENUM` do MySQL** — estados em `VARCHAR` + constantes PHP.
- Motor **InnoDB** (suporta FKs e transações).

## 2. As 11 migrações reais (listadas com `find`)

```
console/migrations/
├── m130524_201442_init.php                                  (tabela user do template)
├── m190124_110200_add_verification_token_column_to_user_table.php
├── m261022_203230_create_user_details_table.php             ✅ domínio
├── m261022_203630_create_event_table.php                    ✅ domínio
├── m261022_203912_create_shift_table.php                    ✅ domínio
├── m261022_203915_create_application_table.php              ✅ domínio
├── m261022_203917_create_attendance_table.php                ✅ domínio
├── m261022_203918_create_notification_table.php              ✅ domínio
├── m261024_130000_add_core_columns.php                       ✅ domínio
├── m261024_150000_application_shift_level.php                ✅ domínio
└── m261024_160000_add_ui_columns.php                         ✅ domínio
```

Mais a migração recente `m261115_120000_add_deleted_at_to_user.php` (soft delete do `user`). `Docs/src/base-de-dados.md` linha 296 fala em "11 migrações do projeto (8 anteriores + add_core_columns + application_shift_level + add_ui_columns)" — confirma sempre o número real com `find`/`ls`, porque o histórico cresce.

**Ordem e dependências** (o nome `m<YYMMDD_HHMMSS>` define a ordem cronológica de aplicação — `Docs/estudo/plataformas/03` secção 1.1 e 1.3):

1. `m130524_201442_init` e `m190124_110200_...` — tabela `user` do template Yii2 (não tocar na estrutura, só acrescentar colunas por migração própria, como fez a `verification_token`).
2. `create_user_details_table` — depende de `user` (FK `user_id → user.id`).
3. `create_event_table` — depende de `user` (FK `creator_id → user.id`).
4. `create_shift_table` — depende de `event` (FK `event_id → event.id`).
5. `create_application_table` — depende de `user`, `event` e `shift` (3 FKs).
6. `create_attendance_table` — depende de `application`, `shift` e `user` (`confirmed_by_id`).
7. `create_notification_table` — depende de `user` e `event` (nullable).
8. `add_core_columns` — altera `shift` e `user_details` (colunas novas, não cria tabelas).
9. `application_shift_level` — ajusta `application` para candidatura ao nível do **turno** (ver secção 5).
10. `add_ui_columns` — acrescenta colunas de apresentação (`shift.name`, `user_details.suspension_reason`, `notification.read_at`).
11. `add_deleted_at_to_user` — soft delete físico adicional em `user` (ver secção 6).

Esta ordem **não é arbitrária**: uma migração que cria uma FK para uma tabela que ainda não existe falha. É por isso que o nome tem timestamp — garante a ordem de execução correta em qualquer ambiente (`Docs/estudo/plataformas/03` secção 1.3, alínea k: "no `safeUp` primeiro cria-se a tabela referenciada, depois a FK; no `safeDown` inverte-se").

## 3. As 7 tabelas de domínio (`Docs/src/base-de-dados.md`, secção "Tabelas")

### `user_details` (1:1 com `user`)
Perfil e estado de aprovação. Colunas-chave: `user_id` (`UNIQUE`, FK CASCADE para `user.id`), `name`, `account_type` (`VOLUNTEER`/`COMPANY`/`ADMIN`), `account_status` (`PENDING`/`APPROVED`/`REJECTED`/`SUSPENDED`), mais campos de empresa (`description`, `website`, `location`), suspensão (`suspended_until`, `suspension_reason`), `last_login_at`, `email_verified`.

!!! aviso "Login de empresa (Docs/src/base-de-dados.md linha 90-91)"
    "O login tem de validar `user.status` e `user_details.account_status`. Se apenas validar `user.status = 10`, uma empresa `PENDING` consegue entrar antes da aprovação." Isto está implementado em `User::canLogin()` (ver ficheiro 03 deste guia).

### `event`
Evento de voluntariado. `creator_id` → FK `user.id` com `ON DELETE RESTRICT` (não se apaga um utilizador que criou eventos — tem de transferir/apagar os eventos primeiro). `status` em `DRAFT`/`PUBLISHED`/`CANCELLED`/`COMPLETED`/`ARCHIVED`. `creator_id` aponta sempre para um utilizador `account_type = COMPANY` (regra de negócio, não imposta por FK — é imposta pelo RBAC/validações do modelo).

### `shift`
Turno de um evento. `event_id` → FK `event.id` com `CASCADE` (apagar o evento apaga os turnos). `capacity` (vagas) chegou pela migração `add_core_columns`; `name` (etiqueta "Turno da manhã") chegou pela `add_ui_columns`.

### `application`
Candidatura de um voluntário **a um turno** (não ao evento diretamente). `user_id`, `event_id`, `shift_id` (3 FKs, todas CASCADE). Índice único `uq-application-user-shift (user_id, shift_id)` impede candidaturas duplicadas ao mesmo turno — mas permite candidatar-se a vários turnos do mesmo evento. `event_id` é mantido "para consultas" mesmo sendo redundante com `shift.event_id` (`Docs/src/base-de-dados.md` linha 155-156) — o modelo tem de garantir que coincidem (ver ficheiro 03, `Application::validateShiftEvent`).

### `attendance`
Presença e horas de um turno. `application_id` + `shift_id` (CASCADE), `confirmed_by_id` → FK `user.id` com `ON DELETE SET NULL` (se o coordenador que confirmou for apagado, a presença não desaparece, só perde a referência). Índice único `uq-attendance-application-shift`. No MVP é o **coordenador** (= criador do evento) que regista `hours_worked` e confirma.

### `notification`
Notificação in-app, opcionalmente ligada a um evento (`event_id` nullable, `ON DELETE SET NULL`). `type` e `status` em `VARCHAR`+constantes.

### Colunas acrescentadas a `user`
A tabela `user` do template **não é alterada estruturalmente**, mas o projeto acrescenta por migração própria: `verification_token` (migração `m190124_...`) e `deleted_at` (migração `m261115_120000_add_deleted_at_to_user.php`, soft delete). `status` continua `SMALLINT`: `10` ativo, `9` inativo, `0` eliminado.

## 4. Resumo de FKs com `ON DELETE` (tabela real de `Docs/src/base-de-dados.md`)

| FK | Tabela | Coluna | Referência | ON DELETE |
|---|---|---|---|---|
| `fk-user_details-user_id` | `user_details` | `user_id` | `user.id` | CASCADE |
| `fk-event-creator_id` | `event` | `creator_id` | `user.id` | RESTRICT |
| `fk-shift-event_id` | `shift` | `event_id` | `event.id` | CASCADE |
| `fk-application-user_id` | `application` | `user_id` | `user.id` | CASCADE |
| `fk-application-event_id` | `application` | `event_id` | `event.id` | CASCADE |
| `fk-application-shift_id` | `application` | `shift_id` | `shift.id` | CASCADE |
| `fk-attendance-application_id` | `attendance` | `application_id` | `application.id` | CASCADE |
| `fk-attendance-shift_id` | `attendance` | `shift_id` | `shift.id` | CASCADE |
| `fk-attendance-confirmed_by_id` | `attendance` | `confirmed_by_id` | `user.id` | SET NULL |
| `fk-notification-user_id` | `notification` | `user_id` | `user.id` | CASCADE |
| `fk-notification-event_id` | `notification` | `event_id` | `event.id` | SET NULL |

Padrão: **CASCADE** quando o filho não faz sentido sem o pai (turno sem evento, candidatura sem utilizador); **RESTRICT** quando apagar o pai destruiria histórico de negócio importante (eventos de uma empresa); **SET NULL** quando a referência é só informativa e o registo principal deve sobreviver (quem confirmou a presença, a que evento pertence a notificação).

## 5. Leitura real de duas migrações

### `m261022_203230_create_user_details_table.php` (completa)

```php
public function safeUp()
{
    $this->createTable('{{%user_details}}', [
        'id'               => $this->primaryKey(),
        'user_id'          => $this->integer()->notNull()->unique(),
        'name'             => $this->string(100)->notNull(),
        'account_type'     => $this->string(15)->notNull()->defaultValue('VOLUNTEER'),
        'birth_date'       => $this->date(),
        'skills'           => $this->string(255),
        'email_verified'   => $this->boolean()->notNull()->defaultValue(false),
        'account_status'   => $this->string(15)->notNull()->defaultValue('PENDING'),
        'rejection_reason' => $this->string(255),
        'created_at'       => $this->integer()->notNull(),
        'updated_at'       => $this->integer()->notNull(),
    ]);

    $this->addForeignKey(
        'fk-user_details-user_id',
        '{{%user_details}}', 'user_id',
        '{{%user}}', 'id',
        'CASCADE', 'CASCADE'
    );
}

public function safeDown()
{
    $this->dropForeignKey('fk-user_details-user_id', '{{%user_details}}');
    $this->dropTable('{{%user_details}}');
}
```

Repara: `safeDown()` desfaz na **ordem inversa** do `safeUp()` — primeiro remove a FK, só depois apaga a tabela (não se pode apagar uma tabela com uma FK apontada *a partir* dela sem primeiro remover a FK, em alguns motores/configurações; é também a boa prática ensinada em `Docs/estudo/plataformas/03` secção 1.4).

### `m261024_130000_add_core_columns.php` (completa)

```php
public function safeUp()
{
    $this->addColumn('{{%shift}}', 'capacity',
        $this->integer()->notNull()->defaultValue(1)->after('end_time'));

    $this->addColumn('{{%user_details}}', 'suspended_until',
        $this->dateTime()->null()->after('rejection_reason'));
    $this->addColumn('{{%user_details}}', 'last_login_at',
        $this->dateTime()->null()->after('suspended_until'));
    $this->addColumn('{{%user_details}}', 'description',
        $this->string(500)->null()->after('skills'));
    $this->addColumn('{{%user_details}}', 'website',
        $this->string(255)->null()->after('description'));
    $this->addColumn('{{%user_details}}', 'location',
        $this->string(150)->null()->after('website'));
}

public function safeDown()
{
    $this->dropColumn('{{%user_details}}', 'location');
    $this->dropColumn('{{%user_details}}', 'website');
    $this->dropColumn('{{%user_details}}', 'description');
    $this->dropColumn('{{%user_details}}', 'last_login_at');
    $this->dropColumn('{{%user_details}}', 'suspended_until');
    $this->dropColumn('{{%shift}}', 'capacity');
}
```

Esta migração junta **seis alterações relacionadas** numa única classe em vez de seis migrações separadas — é uma decisão de organização (agrupar o que pertence ao mesmo "lote funcional" do MVP), não uma regra obrigatória do Yii2. O `safeDown()` desfaz exatamente as seis operações, na ordem inversa (`drop` de todas as colunas, incluindo `shift.capacity` por último porque foi a primeira a ser criada). Nota o uso de `->after('coluna')` para controlar a posição física da coluna na tabela — só estético, mas ajuda a leitura do schema.

## 6. Regras gerais de migrações no VolLink

1. **Nome**: `m<YYMMDD>_<HHMMSS>_<descricao_snake_case>` — o timestamp ordena cronologicamente a aplicação (`php yii migrate/create <nome>` gera isto automaticamente).
2. **`safeUp()`/`safeDown()` sempre**, nunca `up()`/`down()` sem o prefixo `safe` — os `safe*` correm dentro de uma transação com rollback automático em caso de erro (`Docs/estudo/plataformas/03` secção 1.2). Atenção: em MySQL/MariaDB o DDL (`CREATE`/`ALTER TABLE`) faz *commit* implícito, por isso o rollback pode não desfazer alterações de esquema já aplicadas a meio de uma migração grande — manter cada migração pequena e coerente.
3. **FKs sempre com `ON DELETE` explícito** — nunca deixar ao comportamento por omissão do motor (que seria `RESTRICT` silencioso no InnoDB, mas o projeto exige que a escolha seja deliberada e documentada).
4. **Estados em `VARCHAR`, nunca `ENUM`** — `$this->string(15)->defaultValue('PENDING')`, não `ENUM('PENDING','APPROVED',...)`. A validação do conjunto de valores fica nas constantes PHP do modelo (`in`, `'range' => [...]`), não no schema. Isto significa que adicionar um estado novo é uma alteração de código (constante + regra), não uma migração de schema.
5. **Soft delete, nunca `DELETE` físico nas entidades de negócio**: `user.status = 0` (eliminado) e `user_details.account_status = REJECTED`/`SUSPENDED` marcam o registo sem o remover fisicamente — necessário porque `event.creator_id` é `RESTRICT` (não se pode apagar fisicamente uma empresa com eventos criados) e porque o histórico de participação de voluntários deve persistir.

## 7. Migrações de RBAC

Não ficam em `console/migrations/` do projeto — são as 4 migrações nativas do Yii2 em `@yii/rbac/migrations`, aplicadas separadamente:
```bash
php yii migrate --migrationPath=@yii/rbac/migrations --interactive=0
```
Criam `auth_item`, `auth_item_child`, `auth_assignment`, `auth_rule` (`Docs/src/base-de-dados.md` linhas 197-206). Ver ficheiro `04-rbac-passo-a-passo.md` para o que se constrói em cima destas tabelas.

## 8. FAQ rápido (pair programming)

**P: Porque é que `application` tem `event_id` se já tem `shift_id` e `shift` já sabe o `event_id`?**
R: Redundância deliberada "para consultas" (`Docs/src/base-de-dados.md` linha 155-156) — evita um `JOIN` extra em listagens frequentes (candidaturas por evento). O preço é ter de garantir consistência: o modelo `Application` valida que `shift.event_id === application.event_id` em `validateShiftEvent()` (ver ficheiro 03).

**P: Porque `event.creator_id` é `RESTRICT` e não `CASCADE`?**
R: Porque apagar fisicamente uma empresa não deve destruir o histórico de eventos (e as candidaturas/presenças/notificações ligadas). O soft delete do `user` (`status = 0`) resolve a necessidade de "remover" sem perder integridade referencial.

**P: Os estados podiam ser `ENUM` do MySQL, seria mais rápido?**
R: Tecnicamente sim, mas o projeto proíbe `ENUM` deliberadamente (`Docs/src/arquitetura.md` linha 127-134) para poder adicionar/alterar estados só com código PHP (constantes), sem migração de schema — mais barato em equipa e mais fácil de testar.

**P: Como sei quantas migrações já correram num ambiente?**
R: `php yii migrate/history 100` — deve mostrar o número real de migrações do projeto + RBAC + o marcador `m000000_000000_base`.
