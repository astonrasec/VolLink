# 03 — Modelos ActiveRecord

> ✅ Já implementado no repositório.
> Fontes de verdade: `common/models/*.php` (código real), `Docs/src/base-de-dados.md` (secção "Modelos ActiveRecord"), `Docs/estudo/plataformas/02-core-componentes-routing.md` secção 6, `Docs/estudo/plataformas/08-aplicacao-ao-vollink.md`.

## 1. Teoria: ActiveRecord no Yii2

`Docs/estudo/plataformas/02` secção 6 compara Eloquent (Laravel) com ActiveRecord (Yii2): no Yii2, `rules()` substitui o `$fillable` do Eloquent **e** faz validação ao mesmo tempo (mass assignment seguro + validação de dados na mesma declaração). As relações 1:N exigem um método prefixado com `get` (`getAnswers()` → propriedade virtual `$answers`), com o mapeamento de chaves **explícito**: `$this->hasMany(Answer::class, ['question_id' => 'id'])`.

Todos os modelos de domínio do VolLink seguem o mesmo esqueleto:
```php
class X extends ActiveRecord
{
    public const STATUS_... = '...';     // nunca ENUM do MySQL
    public static function tableName(): string { return '{{%tabela}}'; }
    public function behaviors(): array { return [TimestampBehavior::class]; }
    public function rules(): array { ... }
    public function getRelacao(): ActiveQuery { return $this->hasOne/hasMany(...); }
}
```

## 2. `User.php` (`common/models/User.php`)

Implementa `yii\web\IdentityInterface` (os 5 métodos exigidos por `Docs/estudo/plataformas/05` secção 3.1: `findIdentity`, `findIdentityByAccessToken`, `getId`, `getAuthKey`, `validateAuthKey`).

**Constantes** (linhas 37-39): `STATUS_DELETED = 0`, `STATUS_INACTIVE = 9`, `STATUS_ACTIVE = 10`.

**Relações declaradas** (linhas 82-117):
- `getDetails()` → `hasOne(UserDetails::class, ['user_id' => 'id'])` — 1:1.
- `getCreatedEvents()` → `hasMany(Event::class, ['creator_id' => 'id'])`.
- `getApplications()` → `hasMany(Application::class, ['user_id' => 'id'])`.
- `getConfirmedAttendances()` → `hasMany(Attendance::class, ['confirmed_by_id' => 'id'])`.
- `getNotifications()` → `hasMany(Notification::class, ['user_id' => 'id'])`.

**`findIdentityByAccessToken()`** (linhas 158-161) lança `NotSupportedException` — o VolLink web **não usa tokens de acesso**, só sessão/cookie (`validateAuthKey`). Isto vai mudar quando a API Android existir (ela precisa de autenticação stateless por token).

**Soft delete** (linhas 72-77): `softDelete()` grava só `deleted_at = time()` com `save(false, ['deleted_at'])` — não apaga a linha. Repara que `findIdentity()` (linha 150-153) e `findByUsername()`/`findByLogin()` filtram sempre `deleted_at === null` e `status = STATUS_ACTIVE`, para que um utilizador eliminado deixe de conseguir autenticar-se mesmo que a linha física continue a existir.

**Regra de login cruzada** (linhas 132-137, `canLogin()`):
```php
public function canLogin(): bool
{
    $details = $this->details;
    return $this->status === self::STATUS_ACTIVE && ($details === null || $details->isApproved());
}
```
Isto implementa exatamente o aviso de `Docs/src/base-de-dados.md` linha 90-91: não basta `status = 10`, uma empresa `PENDING` tem de continuar bloqueada mesmo com `status` ativo. `$details === null` cobre contas sem perfil (por exemplo, um SysAdmin criado à mão sem `user_details`).

**`canCreateEvents()`** (linhas 142-145): `$this->isCompany() && $this->details?->isApproved() === true` — só uma empresa **aprovada** pode criar eventos. Isto é uma verificação de modelo que complementa (não substitui) o RBAC: o RBAC decide *se a role pode*, este método decide *se o estado da conta permite*.

**Password/auth**: `setPassword()` usa `Yii::$app->security->generatePasswordHash()` (bcrypt), `validatePassword()` usa `Yii::$app->security->validatePassword()`, `generateAuthKey()` usa `generateRandomString()` — tudo delegado ao componente `security` do Yii2, nunca hashing manual.

## 3. `UserDetails.php` (`common/models/UserDetails.php`)

Perfil 1:1 com `User`. **Constantes**: `TYPE_VOLUNTEER`/`TYPE_COMPANY`/`TYPE_ADMIN` (linhas 35-37) e `STATUS_PENDING`/`STATUS_APPROVED`/`STATUS_REJECTED`/`STATUS_SUSPENDED` (linhas 39-42).

**Regras** (linhas 65-87): `user_id` e `name` obrigatórios; `user_id` com validador `unique` (impõe a relação 1:1 ao nível da aplicação, complementando o índice `UNIQUE` da BD); `account_type`/`account_status` restritos por `in`/`range` às constantes — nunca strings soltas.

**Relação**: `getUser()` → `hasOne(User::class, ['id' => 'user_id'])` (inversa de `User::getDetails()`).

**Métodos de negócio**: `isCompany()` (linha 129-132) e `isApproved()` (linha 137-140), ambos usados por `User::canLogin()`/`canCreateEvents()` e por `Event::isOrganizerVerified()`.

## 4. `Event.php` (`common/models/Event.php`)

**Constantes de estado** (linhas 35-39): `STATUS_DRAFT`, `STATUS_PUBLISHED`, `STATUS_CANCELLED`, `STATUS_COMPLETED`, `STATUS_ARCHIVED`.

**Regras** (linhas 62-97): campos obrigatórios (`creator_id`, `title`, `description`, `category`, `location`, `start_time`, `end_time`, `application_deadline`, `capacity`); `capacity` inteiro ≥ 1; `status` restrito às 5 constantes com default `DRAFT`; `creator_id` validado com `exist` contra `User::class`; e uma validação inline customizada `end_time → validatePeriod`.

**`validatePeriod()`** (linhas 104-125) — validação cruzada de datas **dentro do próprio modelo**:
```php
if ($start >= $end) {
    $this->addError($attribute, 'A data de início tem de ser anterior à data de fim.');
}
if ($deadline > $start) {
    $this->addError('application_deadline', 'O prazo de candidatura tem de terminar até ao início do evento.');
}
```
Confirma `start_time < end_time` e `application_deadline <= start_time`, exatamente como documentado em `Docs/src/base-de-dados.md` linha 281.

**Relações** (linhas 199-226): `getCreator()` → `hasOne(User::class, ['id' => 'creator_id'])`; `getShifts()` → `hasMany(Shift::class, ['event_id' => 'id'])`; `getApplications()` → `hasMany(Application::class, ['event_id' => 'id'])`; `getNotifications()` → `hasMany(Notification::class, ['event_id' => 'id'])`.

**Métodos auxiliares**: `findPublished()` (query scope estático), `getOrganizerName()`/`isOrganizerVerified()` (delegam para `creator->details`), `getApprovedApplicationsCount()`/`getAvailableSeats()` (capacidade do evento menos candidaturas `APPROVED`).

## 5. `Shift.php` (`common/models/Shift.php`)

Sem constantes de estado (um turno não tem `status` próprio — herda o do evento).

**Regras** (linhas 49-60): `event_id`, `start_time`, `end_time`, `capacity` obrigatórios; `capacity` ≥ 1; `event_id` validado com `exist` contra `Event::class`; `end_time → validatePeriod`.

**`validatePeriod()` (linhas 65-100) — a validação cruzada "turno dentro do evento" EXISTE e está implementada:**
```php
$event = $this->event;
...
if ($start < $eventStart || $end > $eventEnd) {
    $this->addError($attribute, 'O turno tem de estar dentro das datas do evento.');
}
```
Isto confirma, com código real, o requisito de `Docs/src/base-de-dados.md` linha 282 ("turno **dentro das datas do evento**") e o apontamento de `Docs/estudo/plataformas/08` linha 89 ("validações cruzadas nos modelos (turno dentro do evento...)"). **Não é uma lacuna** — está feito.

**Relações**: `getEvent()` → `hasOne(Event::class, ['id' => 'event_id'])`; `getApplications()` → `hasMany(Application::class, ['shift_id' => 'id'])`; `getAttendances()` → `hasMany(Attendance::class, ['shift_id' => 'id'])`.

## 6. `Application.php` (`common/models/Application.php`)

**Constantes**: `STATUS_PENDING`, `STATUS_APPROVED`, `STATUS_REJECTED`, `STATUS_WITHDRAWN` (linhas 29-32).

**`beforeValidate()`** (linhas 55-62) preenche `submitted_at = date('Y-m-d H:i:s')` automaticamente em registos novos sem data definida — evita que o formulário tenha de enviar esse campo.

**Regras** (linhas 67-86): obrigatórios + `exist` para `user_id`/`event_id`/`shift_id`; índice único aplicacional `[['user_id', 'shift_id'], 'unique', ...]` (espelha o `uq-application-user-shift` da BD, com mensagem amigável em português); e `event_id → validateShiftEvent`.

**`validateShiftEvent()` (linhas 91-106) — a validação cruzada "candidatura no evento do turno" EXISTE e está implementada:**
```php
$shift = $this->shift;
...
if ((int) $shift->event_id !== (int) $this->event_id) {
    $this->addError($attribute, 'O evento da candidatura tem de coincidir com o evento do turno.');
}
```
Confirma `Docs/src/base-de-dados.md` linha 156 ("o modelo deve garantir que `shift.event_id = application.event_id`") e `Docs/estudo/plataformas/08` linha 89. **Implementado**, não é uma lacuna.

**Relações**: `getUser()`, `getEvent()`, `getShift()` (todas `hasOne`), e `getAttendance()` → `hasOne(Attendance::class, ['application_id' => 'id'])`.

## 7. `Attendance.php` (`common/models/Attendance.php`)

Sem constantes de estado próprias (tem o booleano `confirmed`, não um `VARCHAR` de estado — é o único modelo de domínio sem constantes `STATUS_*`, porque "confirmado/não confirmado" é binário, não um ciclo de estados).

**Regras** (linhas 50-82): `application_id`/`shift_id` obrigatórios; `hours_worked` numérico ≥ 0 (default 0); `confirmed` booleano (default `false`); quando `confirmed === true`, `confirmed_by_id` e `confirmed_at` tornam-se **obrigatórios** via `'when' => fn(): bool => (bool) $this->confirmed` — uma validação condicional elegante que evita um registo "confirmado" sem quem confirmou nem quando; índice único aplicacional `[application_id, shift_id]`; e `shift_id → validateApplicationShift`.

**`validateApplicationShift()` (linhas 87-102) — a validação cruzada "presença no turno da candidatura" EXISTE e está implementada:**
```php
$application = $this->application;
...
if ((int) $application->shift_id !== (int) $this->shift_id) {
    $this->addError($attribute, 'O turno da presença tem de coincidir com o turno da candidatura.');
}
```
Confirma `Docs/src/base-de-dados.md` linha 174 ("o `shift_id` da presença deve ser o mesmo da candidatura") e `Docs/estudo/plataformas/08` linha 89. **Implementado.**

**Relações**: `getApplication()`, `getShift()`, `getConfirmedBy()` → `hasOne(User::class, ['id' => 'confirmed_by_id'])`.

## 8. `Notification.php` (`common/models/Notification.php`)

**Constantes de estado**: `STATUS_PENDING`/`STATUS_SENT`/`STATUS_FAILED` (linhas 30-32). **Constantes de tipo**: `TYPE_APPLICATION_SUBMITTED`, `TYPE_APPLICATION_APPROVED`, `TYPE_APPLICATION_REJECTED`, `TYPE_APPLICATION_WITHDRAWN`, `TYPE_EVENT_CANCELLED`, `TYPE_EVENT_REMINDER` (linhas 34-39) — mais específicas do que o `NEW_EVENT`/`APPLICATION_APPROVED` genéricos que `Docs/src/base-de-dados.md` linha 188 usa só como exemplo ilustrativo; o código real tem uma lista fechada maior, confirma sempre no ficheiro antes de assumir os nomes exatos.

**Regras** (linhas 65-91): `user_id`/`type`/`message`/`scheduled_at` obrigatórios; `type` e `status` restritos por `in`; `event_id` opcional com `exist`+`skipOnEmpty`.

**Relações**: `getUser()`, `getEvent()` (ambas `hasOne`, `event_id` pode ser `null`).

## 9. Resumo das validações cruzadas (estado real confirmado no código)

| Validação cruzada mencionada em `Docs/estudo/plataformas/08` | Onde está no código | Estado |
|---|---|---|
| Turno dentro das datas do evento | `Shift::validatePeriod()` | ✅ implementada |
| Candidatura no evento do turno escolhido | `Application::validateShiftEvent()` | ✅ implementada |
| Presença no turno da candidatura | `Attendance::validateApplicationShift()` | ✅ implementada |

As três validações pedidas pela literatura de estudo e pela documentação da BD **já estão escritas no código real**. Se um professor perguntar "falta alguma?", a resposta honesta é **não, as três estão implementadas** — não inventes lacunas nem digas que faltam só para parecer que há trabalho pendente.

## 10. Relações nos dois sentidos (tabela cruzada, confirmada no código)

| Par | Sentido A → B | Sentido B → A |
|---|---|---|
| User ↔ UserDetails | `User::getDetails()` hasOne | `UserDetails::getUser()` hasOne |
| User ↔ Event | `User::getCreatedEvents()` hasMany | `Event::getCreator()` hasOne |
| Event ↔ Shift | `Event::getShifts()` hasMany | `Shift::getEvent()` hasOne |
| Shift ↔ Application | `Shift::getApplications()` hasMany | `Application::getShift()` hasOne |
| Event ↔ Application | `Event::getApplications()` hasMany | `Application::getEvent()` hasOne |
| Application ↔ Attendance | `Application::getAttendance()` hasOne | `Attendance::getApplication()` hasOne |
| Shift ↔ Attendance | `Shift::getAttendances()` hasMany | `Attendance::getShift()` hasOne |
| User ↔ Notification | `User::getNotifications()` hasMany | `Notification::getUser()` hasOne |
| Event ↔ Notification | `Event::getNotifications()` hasMany | `Notification::getEvent()` hasOne |
| User ↔ Attendance (coordenador) | `User::getConfirmedAttendances()` hasMany | `Attendance::getConfirmedBy()` hasOne |

Todas estão nos dois sentidos — padrão **Master-Detail** ensinado em `Docs/estudo/plataformas/04-basic-advanced-master-detail.md` secção 2, com mapeamento explícito de chaves em ambos os métodos (nunca inferência automática).

## 11. FAQ rápido (pair programming)

**P: Porque é que `Attendance` não tem constantes `STATUS_*` como os outros modelos?**
R: Porque o estado de uma presença é binário (`confirmed` booleano), não um ciclo de vários estados textuais. Usar `VARCHAR`+constantes faria sentido só se houvesse mais de dois estados possíveis.

**P: As 3 validações cruzadas (turno/evento, candidatura/turno, presença/candidatura) estão todas feitas?**
R: Sim, as três — `Shift::validatePeriod()`, `Application::validateShiftEvent()`, `Attendance::validateApplicationShift()`. Todas confirmadas lendo o código real, linha a linha.

**P: Porque `Attendance::rules()` usa `'when' => fn(): bool => (bool) $this->confirmed` em vez de duas regras separadas?**
R: Para tornar `confirmed_by_id`/`confirmed_at` condicionalmente obrigatórios só quando `confirmed = true`, sem duplicar a regra `required` incondicional (que rejeitaria presenças ainda não confirmadas, que legitimamente não têm essas colunas preenchidas).

**P: `User::findIdentityByAccessToken()` lança exceção — é um bug?**
R: Não, é intencional: o VolLink web usa autenticação por sessão/cookie, não por token. A exceção documenta que esse caminho não está (ainda) implementado — será preciso quando a API Android (`accessMobile`) existir.

**P: Onde é que `Event::getAvailableSeats()` é usado?**
R: Calcula `capacity - candidaturas aprovadas`, usado para mostrar vagas disponíveis no feed público sem ter de repetir a subquery em cada vista — é o tipo de método de conveniência que o ActiveRecord permite colocar junto ao modelo (lógica de negócio, não só dados).
