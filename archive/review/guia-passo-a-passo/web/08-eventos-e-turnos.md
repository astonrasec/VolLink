# 08 — Eventos e turnos (CRUD pela empresa)

## 🧩 Proposta de implementação (pair programming)

> Fontes: `Docs/src/roadmap.md` (linha 3, `feat/events`: "CRUD de eventos e turnos pela empresa, estados e controlo de capacidade"), `Docs/src/requisitos.md` (RF-FO-02, RF-FO-03, RF-FO-07, RF-FO-08, RF-FO-09), `Docs/src/funcionalidades-web.md` §3 ("Eventos e turnos"), `Docs/src/permissoes.md` (`eventCreate`, `eventManage`, regra `eventOwner`), `Docs/estudo/plataformas/04-basic-advanced-master-detail.md` (padrão Master-Detail), `Docs/estudo/plataformas/08-aplicacao-ao-vollink.md` §4.1 (segurança/transações). Modelos reais lidos: `common/models/Event.php`, `common/models/Shift.php`, `common/rbac/EventOwnerRule.php`.
>
> Este guia é uma **proposta resolvida**, ainda não aplicada ao repositório — a branch `feat/events` do roadmap continua por abrir. O código mostrado é Yii2 real e compilável, coerente com os modelos já existentes; não inventa colunas nem estados fora do que já está em `common/models/Event.php` e `common/models/Shift.php`.

## 1. Estados do evento (confirmados no modelo real)

`common/models/Event.php` já define as cinco constantes exigidas pelo roadmap:

```php
public const STATUS_DRAFT = 'DRAFT';
public const STATUS_PUBLISHED = 'PUBLISHED';
public const STATUS_CANCELLED = 'CANCELLED';
public const STATUS_COMPLETED = 'COMPLETED';
public const STATUS_ARCHIVED = 'ARCHIVED';
```

Transições permitidas (`Docs/src/funcionalidades-web.md` §3, diagrama `mermaid` já documentado):

```text
DRAFT --publicar--> PUBLISHED --cancelar--> CANCELLED
PUBLISHED --concluir--> COMPLETED --arquivar--> ARCHIVED
```

A empresa edita enquanto `DRAFT` ou `PUBLISHED`; só o coordenador (criador) publica/cancela/conclui/arquiva o **seu** evento (RF-FO-09); o SysAdmin usa `moderateEvent` para cancelar/arquivar **qualquer** evento no back-office, mas nunca edita o conteúdo (RF-BO-02).

## 2. ACF do `EventController` (frontend) — `eventCreate` vs `eventManage`

```php
<?php

declare(strict_types=1);

namespace frontend\controllers;

use common\models\Event;
use Yii;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;

final class EventManageController extends Controller
{
    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'actions' => ['create'],
                        'roles' => ['eventCreate'],
                    ],
                    [
                        'allow' => true,
                        'actions' => ['update', 'publish', 'cancel', 'complete', 'archive', 'shifts', 'create-shift'],
                        'roles' => ['@'],
                        'matchCallback' => function ($rule, $action) {
                            $event = $this->findEvent((int) Yii::$app->request->get('id'));

                            return Yii::$app->user->can('eventManage', ['event' => $event]);
                        },
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'publish' => ['post'],
                    'cancel' => ['post'],
                    'complete' => ['post'],
                    'archive' => ['post'],
                ],
            ],
        ];
    }

    // ... actions na secção 3
}
```

**Porquê um controlador novo (`EventManageController`) e não reaproveitar o `EventController` existente?** O `frontend/controllers/EventController.php` atual só tem `actionView` (RF-FO-04, público, sem ACF). Separar o CRUD da empresa num controlador próprio evita misturar uma rota pública (`event/view`) com rotas protegidas por `eventCreate`/`eventManage`, e mantém o ACF legível (uma regra por grupo de ações, como ensinado em `Docs/estudo/plataformas/05-autenticacao-acf-rbac.md` §5.1).

A regra `eventManage` usa `matchCallback` em vez de `roles => ['eventManage']` simples porque a permissão depende do **evento concreto** (precisa do parâmetro `['event' => $event]`), e o `AccessControl` do ACF só suporta `can()` sem parâmetros de contexto na forma direta — por isso o padrão correto é `matchCallback` + `Yii::$app->user->can('eventManage', ['event' => $event])` dentro dele, ou então verificar `can()` manualmente dentro de cada action (ambos aparecem na literatura Yii2; aqui escolhe-se `matchCallback` para manter a verificação centralizada no `behaviors()`).

## 3. CRUD de eventos

```php
public function actionCreate(): string|Response
{
    $event = new Event([
        'creator_id' => Yii::$app->user->id,
        'status' => Event::STATUS_DRAFT,
    ]);

    if ($event->load(Yii::$app->request->post()) && $event->save()) {
        Yii::$app->session->setFlash('success', 'Evento criado em rascunho.');

        return $this->redirect(['update', 'id' => $event->id]);
    }

    return $this->render('create', ['model' => $event]);
}

public function actionUpdate(int $id): string|Response
{
    $event = $this->findEvent($id);

    if (!in_array($event->status, [Event::STATUS_DRAFT, Event::STATUS_PUBLISHED], true)) {
        throw new ForbiddenHttpException('Só é possível editar eventos em rascunho ou publicados.');
    }

    if ($event->load(Yii::$app->request->post()) && $event->save()) {
        Yii::$app->session->setFlash('success', 'Evento atualizado.');

        return $this->redirect(['update', 'id' => $event->id]);
    }

    return $this->render('update', ['model' => $event, 'shifts' => $event->shifts]);
}

public function actionPublish(int $id): Response
{
    $event = $this->findEvent($id);
    $this->transition($event, Event::STATUS_DRAFT, Event::STATUS_PUBLISHED, 'Evento publicado.');

    return $this->redirect(['update', 'id' => $id]);
}

public function actionCancel(int $id): Response
{
    $event = $this->findEvent($id);
    $this->transition($event, Event::STATUS_PUBLISHED, Event::STATUS_CANCELLED, 'Evento cancelado.');

    return $this->redirect(['update', 'id' => $id]);
}

public function actionComplete(int $id): Response
{
    $event = $this->findEvent($id);
    $this->transition($event, Event::STATUS_PUBLISHED, Event::STATUS_COMPLETED, 'Evento concluído.');

    return $this->redirect(['update', 'id' => $id]);
}

public function actionArchive(int $id): Response
{
    $event = $this->findEvent($id);
    $this->transition($event, Event::STATUS_COMPLETED, Event::STATUS_ARCHIVED, 'Evento arquivado.');

    return $this->redirect(['update', 'id' => $id]);
}

private function transition(Event $event, string $from, string $to, string $message): void
{
    if ($event->status !== $from) {
        Yii::$app->session->setFlash('error', 'Transição de estado inválida.');

        return;
    }

    $event->status = $to;
    $event->save(false, ['status']);
    Yii::$app->session->setFlash('success', $message);
}

private function findEvent(int $id): Event
{
    $event = Event::findOne($id);

    if ($event === null) {
        throw new NotFoundHttpException('Evento não encontrado.');
    }

    return $event;
}
```

Notas de desenho:

- `actionCreate` fixa `creator_id = Yii::$app->user->id` **no servidor**, nunca a partir do formulário — mass assignment do `creator_id` seria uma falha grave de segurança (§4.1 de `08-aplicacao-ao-vollink.md`). As `rules()` de `Event` já incluem `creator_id` como `required`+`integer`, mas o controlador é que decide o valor, não o `load()`.
- Cada transição de estado é uma **action própria com `VerbFilter` a exigir `POST`**, em vez de um único `actionUpdate` a aceitar qualquer `status` vindo do formulário — isto impede alguém de forçar `PUBLISHED -> DRAFT` ou saltar diretamente para `ARCHIVED` via manipulação de parâmetros (RF-FO-09 só permite as transições do diagrama).
- `save(false, ['status'])` grava só a coluna `status`, sem revalidar o resto do modelo (evita que uma regra de validação de datas, por exemplo, bloqueie uma simples mudança de estado).

## 4. Turnos: padrão Master-Detail

`Event::getShifts()` (hasMany) e `Shift::getEvent()` (hasOne) já existem em `common/models/`. Seguindo `Docs/estudo/plataformas/04-basic-advanced-master-detail.md` §2.3 (`actionCriarEncomenda($clienteId)`):

```php
public function actionShifts(int $id): string
{
    $event = $this->findEvent($id);

    return $this->render('shifts', [
        'event' => $event,
        'shifts' => $event->getShifts()->orderBy(['start_time' => SORT_ASC])->all(),
    ]);
}

public function actionCreateShift(int $eventId): string|Response
{
    $event = $this->findEvent($eventId);

    $shift = new Shift(['event_id' => $event->id]);

    if ($shift->load(Yii::$app->request->post()) && $shift->save()) {
        Yii::$app->session->setFlash('success', 'Turno criado.');

        return $this->redirect(['shifts', 'id' => $event->id]);
    }

    return $this->render('create-shift', ['model' => $shift, 'event' => $event]);
}

public function actionUpdateShift(int $id): string|Response
{
    $shift = $this->findShift($id);

    if (!Yii::$app->user->can('eventManage', ['event' => $shift->event])) {
        throw new ForbiddenHttpException('Sem permissão para editar este turno.');
    }

    if ($shift->load(Yii::$app->request->post()) && $shift->save()) {
        Yii::$app->session->setFlash('success', 'Turno atualizado.');

        return $this->redirect(['shifts', 'id' => $shift->event_id]);
    }

    return $this->render('update-shift', ['model' => $shift]);
}

public function actionDeleteShift(int $id): Response
{
    $shift = $this->findShift($id);

    if (!Yii::$app->user->can('eventManage', ['event' => $shift->event])) {
        throw new ForbiddenHttpException('Sem permissão para remover este turno.');
    }

    if ($shift->getApplications()->exists()) {
        Yii::$app->session->setFlash('error', 'Não é possível remover um turno com candidaturas.');

        return $this->redirect(['shifts', 'id' => $shift->event_id]);
    }

    $shift->delete();
    Yii::$app->session->setFlash('success', 'Turno removido.');

    return $this->redirect(['shifts', 'id' => $shift->event_id]);
}

private function findShift(int $id): Shift
{
    $shift = Shift::findOne($id);

    if ($shift === null) {
        throw new NotFoundHttpException('Turno não encontrado.');
    }

    return $shift;
}
```

`actionDeleteShift` e `VerbFilter` **('delete-shift' => ['post'])** (a acrescentar ao `behaviors()`) cumprem RF-FO-07: "desde que o turno ainda não tenha presenças registadas" — note-se que o bloqueio real deveria verificar `Attendance`, não só `Application`; como uma `Attendance` só existe associada a uma `Application` aprovada (ver `common/models/Attendance.php`), confirmar `!$shift->getApplications()->andWhere(['status' => Application::STATUS_APPROVED])->exists()` é mais preciso do que bloquear por qualquer candidatura — ver nota na secção 6 ("armadilhas").

`actionUpdateShift`/`actionDeleteShift` verificam `eventManage` **dentro da action** (via `$shift->event`), porque o `id` do pedido é o do turno, não o do evento — o `matchCallback` do `behaviors()` (pensado para `?id=` ser sempre o evento) não cobre estas duas rotas sem ajuste; por isso o guia mostra a verificação explícita nelas, como alternativa válida ao ACF quando o contexto não é uniforme.

### View (ActiveForm) do turno

```php
<?php
/** @var yii\web\View $this */
/** @var common\models\Shift $model */
/** @var common\models\Event $event */

use yii\widgets\ActiveForm;
?>
<?php $form = ActiveForm::begin(); ?>
    <?= $form->field($model, 'name')->textInput(['maxlength' => 50]) ?>
    <?= $form->field($model, 'start_time')->input('datetime-local') ?>
    <?= $form->field($model, 'end_time')->input('datetime-local') ?>
    <?= $form->field($model, 'capacity')->input('number', ['min' => 1]) ?>
    <?= \yii\helpers\Html::submitButton('Guardar turno', ['class' => 'btn btn-primary']) ?>
<?php ActiveForm::end(); ?>
```

`event_id` **não aparece no formulário** — é atribuído no controlador (`$shift->event_id = $event->id` implícito no construtor `new Shift(['event_id' => $event->id])`), exatamente como no exemplo "esconder o campo `book_id`" da aula 04 (`08-aplicacao-ao-vollink.md` §"Mapa matéria → implementação", "Master-Detail").

`ActiveForm` já traz proteção CSRF automática (campo `_csrf` oculto) — cumpre a exigência de segurança de `08-aplicacao-ao-vollink.md` §4.1 sem código adicional.

## 5. Controlo de capacidade

RF-FO-08 ("verificar a disponibilidade de vagas no turno e no evento") já tem os métodos de leitura prontos nos modelos:

```php
// common/models/Event.php
public function getAvailableSeats(): int
{
    return max(0, (int) $this->capacity - $this->getApprovedApplicationsCount());
}

// common/models/Shift.php
public function getAvailableSeats(): int
{
    return max(0, (int) $this->capacity - $this->getApprovedApplicationsCount());
}
```

No CRUD de eventos/turnos propriamente dito (criar/editar), a validação de capacidade **não** é sobre vagas disponíveis (isso é candidaturas, ver [09-candidaturas-e-presencas.md](09-candidaturas-e-presencas.md)) — é sobre **coerência estrutural**: `shift.capacity` não pode ultrapassar `event.capacity` somado a todos os turnos, nem o evento pode reduzir a `capacity` abaixo do total já aprovado. Proposta de regra adicional em `Event`:

```php
// common/models/Event.php — regra adicional a acrescentar em rules()
['capacity', 'validateCapacityNotBelowApproved'],

public function validateCapacityNotBelowApproved(string $attribute): void
{
    if ($this->isNewRecord || $this->hasErrors($attribute)) {
        return;
    }

    if ((int) $this->capacity < $this->getApprovedApplicationsCount()) {
        $this->addError($attribute, 'A capacidade não pode ser inferior às candidaturas já aprovadas.');
    }
}
```

## 6. Armadilhas

1. **Deixar o `status` vir do formulário em `actionUpdate`.** Se `Event::rules()` tiver `status` como atributo "safe" por omissão do `load()`, um pedido manipulado poderia saltar estados. Solução: não incluir `status` nos campos do formulário de edição (`ActiveForm` só desenha os campos explicitamente listados) e gerir o estado só pelas actions de transição.
2. **Bloquear remoção de turno só por `Application`, não por `Attendance`.** RF-FO-07 fala de "presenças registadas"; uma leitura estrita deve verificar a tabela `attendance` (via `$shift->getAttendances()->exists()`), não apenas candidaturas pendentes.
3. **Esquecer que `eventManage` nunca se aplica ao SysAdmin.** `Docs/src/permissoes.md` é explícito: "O SysAdmin não recebe estas permissões. Para intervir em qualquer evento usa `moderateEvent`." Nunca testar `can('eventManage', ...)` no back-office.
4. **Validar período do turno só no cliente.** `Shift::validatePeriod()` já faz a validação no modelo (`common/models/Shift.php`); o formulário nunca deve confiar só em `min`/`max` do HTML5.
5. **Não usar transação ao criar evento + primeiro turno em simultâneo.** Se a view de criação permitir adicionar turnos no mesmo passo (import de Master+Detail), envolver em `Yii::$app->db->beginTransaction()` (padrão da aula 04 §2.1 e da checklist de segurança §4.1 de `08-aplicacao-ao-vollink.md`).

## 7. FAQ

**P: Porque é que `eventCreate` e `eventManage` são permissões diferentes?**
R: `eventCreate` é incondicional (qualquer empresa aprovada pode criar um evento novo, que nasce seu). `eventManage` depende do evento concreto — só o criador o gere — e por isso usa a regra `eventOwner`. Separar as duas permite dar `eventCreate` sem dar automaticamente poder sobre eventos de outras empresas.

**P: Quem pode editar um evento `CANCELLED` ou `ARCHIVED`?**
R: Ninguém, por desenho: `actionUpdate` só aceita `DRAFT` ou `PUBLISHED` (`funcionalidades-web.md` §3: "o coordenador pode editar enquanto estiver em `DRAFT` ou `PUBLISHED`").

**P: Como é que o SysAdmin cancela um evento sem usar `eventOwner`?**
R: No `backend/controllers/EventController.php`, com `AccessControl` a exigir `moderateEvent` (já implementado para `actionIndex`; as ações de moderação ficam descritas em [10-empresa-notificacoes-backoffice-final.md](10-empresa-notificacoes-backoffice-final.md)).

**P: Porque `matchCallback` em vez de `roles => ['eventManage']` direto no `AccessControl`?**
R: Porque `eventManage` exige o parâmetro de contexto `['event' => $event]` para a regra `eventOwner` avaliar o `creator_id`; a forma simples `roles => ['eventManage']` do ACF não passa parâmetros a `can()`. `matchCallback` é o mecanismo documentado do Yii2 para isso.
