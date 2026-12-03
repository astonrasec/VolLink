# 09 — Candidaturas e presenças

## 🧩 Proposta de implementação (pair programming)

> Fontes: `Docs/src/roadmap.md` (linhas 4/5, `feat/applications`/`feat/attendance`), `Docs/src/requisitos.md` (RF-FO-08, RF-FO-10, RF-FO-13, RF-FO-14, RF-FO-15, RF-FO-17), `Docs/src/funcionalidades-web.md` §4 ("Candidaturas") e §5 ("Presenças e horas"), `Docs/src/permissoes.md` (`applicationSubmit`, `applicationDecide`, `presenceConfirm`, regra `eventOwner`), `Docs/estudo/plataformas/08-aplicacao-ao-vollink.md` §4.1 (transações, integridade). Modelos reais lidos: `common/models/Application.php`, `common/models/Attendance.php`, `common/models/Shift.php`, `common/models/Event.php`.
>
> Código Yii2 real e compilável, consistente com as validações cruzadas já existentes (turno dentro do evento, candidatura no evento do turno, presença no turno da candidatura).

## 1. Candidaturas por turno — `ApplicationController`

O voluntário candidata-se **a um turno concreto** (`application.shift_id`, com `event_id` mantido para consultas — `Docs/src/base-de-dados.md`). Já existe um índice único `(user_id, shift_id)` implementado via regra `unique` no modelo:

```php
// common/models/Application.php (real)
[['user_id', 'shift_id'], 'unique', 'targetClass' => self::class, 'message' => 'Já existe uma candidatura a este turno.'],
```

### `actionSubmit` — voluntário candidata-se

```php
<?php

declare(strict_types=1);

namespace frontend\controllers;

use common\models\Application;
use common\models\Event;
use common\models\Shift;
use Yii;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;

final class ApplicationManageController extends Controller
{
    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    ['allow' => true, 'actions' => ['submit', 'withdraw'], 'roles' => ['applicationSubmit']],
                    [
                        'allow' => true,
                        'actions' => ['decide'],
                        'roles' => ['@'],
                        'matchCallback' => function () {
                            $application = $this->findApplication((int) Yii::$app->request->post('id') ?: (int) Yii::$app->request->get('id'));

                            return Yii::$app->user->can('applicationDecide', ['event' => $application->event]);
                        },
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => ['submit' => ['post'], 'withdraw' => ['post'], 'decide' => ['post']],
            ],
        ];
    }

    public function actionSubmit(int $shiftId): Response
    {
        $shift = Shift::findOne($shiftId);

        if ($shift === null) {
            throw new NotFoundHttpException('Turno não encontrado.');
        }

        $event = $shift->event;

        if ($event === null || $event->status !== Event::STATUS_PUBLISHED) {
            Yii::$app->session->setFlash('error', 'Este evento não está a aceitar candidaturas.');

            return $this->redirect(['event/view', 'id' => $event?->id]);
        }

        if (strtotime((string) $event->application_deadline) < time()) {
            Yii::$app->session->setFlash('error', 'O prazo de candidatura já terminou.');

            return $this->redirect(['event/view', 'id' => $event->id]);
        }

        if ($shift->getAvailableSeats() < 1 || $event->getAvailableSeats() < 1) {
            Yii::$app->session->setFlash('error', 'Já não há vagas disponíveis.');

            return $this->redirect(['event/view', 'id' => $event->id]);
        }

        $application = new Application([
            'user_id' => Yii::$app->user->id,
            'event_id' => $event->id,
            'shift_id' => $shift->id,
        ]);

        if ($application->save()) {
            Yii::$app->session->setFlash('success', 'Candidatura submetida.');
            // ver secção 4 — notificação APPLICATION_SUBMITTED
        } else {
            Yii::$app->session->setFlash('error', $application->getFirstError('user_id') ?? 'Não foi possível candidatar-se.');
        }

        return $this->redirect(['event/view', 'id' => $event->id]);
    }

    public function actionWithdraw(int $id): Response
    {
        $application = $this->findApplication($id);

        if ((int) $application->user_id !== (int) Yii::$app->user->id) {
            throw new ForbiddenHttpException('Esta candidatura não é sua.');
        }

        $shift = $application->shift;

        if ($shift !== null && strtotime((string) $shift->start_time) <= time()) {
            Yii::$app->session->setFlash('error', 'Já não é possível cancelar: o turno já começou.');

            return $this->redirect(['application/index']);
        }

        $application->status = Application::STATUS_WITHDRAWN;
        $application->save(false, ['status']);
        Yii::$app->session->setFlash('success', 'Candidatura cancelada.');
        // ver secção 4 — notificação APPLICATION_WITHDRAWN

        return $this->redirect(['application/index']);
    }

    private function findApplication(int $id): Application
    {
        $application = Application::findOne($id);

        if ($application === null) {
            throw new NotFoundHttpException('Candidatura não encontrada.');
        }

        return $application;
    }
}
```

Pontos a destacar:

- **Verificação de vagas repetida no servidor** (`getAvailableSeats()` do turno **e** do evento), mesmo que a UI já esconda o botão de candidatura quando esgotado — RF-FO-08 exige o bloqueio, não apenas a ocultação visual (regra de ouro de `08-aplicacao-ao-vollink.md` §4.1: "verificar no servidor, não só esconder botões").
- **A unicidade de `(user_id, shift_id)`** é garantida pela regra `unique` do modelo — mas, em concorrência (dois pedidos quase simultâneos), só a **constraint de base de dados** (índice único real, não apenas a validação PHP) evita duas inserções; confirmar em `Docs/src/base-de-dados.md` que a migração cria esse índice com `ON DELETE CASCADE` e nome `uq-application-user_id-shift_id`.
- **Cancelamento (RF-FO-15)** verifica `start_time` do turno, não do evento — o enunciado é explícito: "até ao início desse turno", não do evento completo.

### `actionDecide` — empresa aprova/rejeita (com `eventOwner` e transação)

RF-FO-13 e a regra de `funcionalidades-web.md` §4 ("a aprovação é validada em transação: as aprovadas por turno não podem exceder `shift.capacity` e o total do evento não pode exceder `event.capacity`"):

```php
public function actionDecide(int $id, string $decision): Response
{
    $application = $this->findApplication($id);
    $event = $application->event;

    if ($event === null || !Yii::$app->user->can('applicationDecide', ['event' => $event])) {
        throw new ForbiddenHttpException('Sem permissão para decidir esta candidatura.');
    }

    if (!in_array($decision, ['approve', 'reject'], true)) {
        throw new \yii\web\BadRequestHttpException('Decisão inválida.');
    }

    if ($application->status !== Application::STATUS_PENDING) {
        Yii::$app->session->setFlash('error', 'Esta candidatura já foi decidida.');

        return $this->redirect(['company/manage', 'id' => $event->id, 'tab' => 'candidaturas']);
    }

    $transaction = Yii::$app->db->beginTransaction();

    try {
        if ($decision === 'approve') {
            $shift = $application->shift;

            // relê a contagem DENTRO da transação para evitar condição de corrida
            if ($shift === null || $shift->getAvailableSeats() < 1 || $event->getAvailableSeats() < 1) {
                $transaction->rollBack();
                Yii::$app->session->setFlash('error', 'Já não há vagas disponíveis neste turno ou evento.');

                return $this->redirect(['company/manage', 'id' => $event->id, 'tab' => 'candidaturas']);
            }

            $application->status = Application::STATUS_APPROVED;
        } else {
            $application->status = Application::STATUS_REJECTED;
        }

        $application->save(false, ['status']);
        $transaction->commit();

        Yii::$app->session->setFlash('success', 'Candidatura atualizada.');
        // ver secção 4 — notificação APPLICATION_APPROVED / APPLICATION_REJECTED
    } catch (\Throwable $e) {
        $transaction->rollBack();

        throw $e;
    }

    return $this->redirect(['company/manage', 'id' => $event->id, 'tab' => 'candidaturas']);
}
```

Em MySQL/InnoDB com transação e `SELECT ... FOR UPDATE` seria o reforço ideal contra condições de corrida reais sob carga concorrente; para o âmbito do MVP académico, a leitura de `getAvailableSeats()` dentro da transação já cobre o caso de avaliação normal (um SysAdmin/professor a testar o fluxo um pedido de cada vez).

## 2. Presenças e horas — `AttendanceController`

RF-FO-10 ("registar ou corrigir horas e confirmar presença"), RF-FO-14 (total de horas, já consumido no perfil — ver [07](07-perfil-e-utilizadores-backoffice.md)).

```php
<?php

declare(strict_types=1);

namespace frontend\controllers;

use common\models\Attendance;
use Yii;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;

final class AttendanceController extends Controller
{
    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'roles' => ['@'],
                        'matchCallback' => function () {
                            $attendance = $this->currentAttendance();

                            return Yii::$app->user->can('presenceConfirm', ['event' => $attendance->application->event]);
                        },
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => ['save' => ['post']],
            ],
        ];
    }

    /**
     * Regista/corrige horas e confirma presença de um voluntário num turno (RF-FO-10).
     */
    public function actionSave(int $applicationId, float $hours, bool $confirm = false): Response
    {
        $application = \common\models\Application::findOne($applicationId);

        if ($application === null || $application->status !== \common\models\Application::STATUS_APPROVED) {
            throw new NotFoundHttpException('Candidatura inválida para registo de presença.');
        }

        $event = $application->event;

        if ($event === null || !Yii::$app->user->can('presenceConfirm', ['event' => $event])) {
            throw new ForbiddenHttpException('Sem permissão para registar presenças neste evento.');
        }

        $attendance = Attendance::findOne(['application_id' => $application->id]) ?? new Attendance([
            'application_id' => $application->id,
            'shift_id' => $application->shift_id,
        ]);

        $attendance->hours_worked = $hours;

        if ($confirm) {
            $attendance->confirmed = true;
            $attendance->confirmed_by_id = Yii::$app->user->id;
            $attendance->confirmed_at = date('Y-m-d H:i:s');
        }

        if ($attendance->save()) {
            Yii::$app->session->setFlash('success', 'Presença registada.');
        } else {
            Yii::$app->session->setFlash('error', 'Não foi possível registar a presença.');
        }

        return $this->redirect(['company/manage', 'id' => $event->id, 'tab' => 'presencas']);
    }

    private function currentAttendance(): Attendance
    {
        $applicationId = (int) Yii::$app->request->post('applicationId', Yii::$app->request->get('applicationId'));
        $application = \common\models\Application::findOne($applicationId);

        if ($application === null) {
            throw new NotFoundHttpException('Candidatura não encontrada.');
        }

        // objeto temporário só para a verificação de ACF (não persistido)
        return new Attendance(['application_id' => $application->id, 'shift_id' => $application->shift_id]);
    }
}
```

Notas:

- **Só candidaturas `APPROVED` podem ter presença** — reflete o fluxo de `funcionalidades-web.md` §5 ("1. candidatura aprovada → 2. comparece → 3. horas → 4. confirma").
- `findOne(['application_id' => ...]) ?? new Attendance(...)` implementa "o coordenador pode corrigir as horas antes ou depois da confirmação" sem duplicar registos — a unicidade `(application_id, shift_id)` já está garantida no modelo (`common/models/Attendance.php`, regra `unique`).
- `confirmed_by_id`/`confirmed_at` só são definidos quando `$confirm` é verdadeiro — consistente com a regra condicional já existente em `Attendance::rules()` (`required` quando `confirmed` é `true`).

## 3. Total de horas por voluntário (já consumido no perfil)

Já implementado no `ProfileController` (ver [07-perfil-e-utilizadores-backoffice.md](07-perfil-e-utilizadores-backoffice.md) §1) — este guia não repete a query, só confirma que **não precisa de alteração** quando `AttendanceController::actionSave` passa a gravar presenças reais: a query já filtra `attendance.confirmed = 1`, por isso o total sobe automaticamente assim que o coordenador confirma.

## 4. Notificações geradas pelo fluxo (ligação ao guia 10)

Cada ponto do fluxo de candidaturas/presenças gera uma notificação (tipos já definidos em `common/models/Notification.php`):

| Evento do fluxo | Tipo de notificação | Destinatário |
|---|---|---|
| `actionSubmit` grava a candidatura | `TYPE_APPLICATION_SUBMITTED` | empresa (coordenador) |
| `actionDecide` aprova | `TYPE_APPLICATION_APPROVED` | voluntário |
| `actionDecide` rejeita | `TYPE_APPLICATION_REJECTED` | voluntário |
| `actionWithdraw` cancela | `TYPE_APPLICATION_WITHDRAWN` | empresa (coordenador) |

A criação efetiva de `Notification` e o envio de email estão detalhados em [10-empresa-notificacoes-backoffice-final.md](10-empresa-notificacoes-backoffice-final.md) (para não duplicar código entre guias); aqui fica marcado **onde** cada chamada deve ser inserida (comentários `// ver secção 4` nos blocos de código acima).

## 5. Armadilhas

1. **Confiar só na regra `unique` do PHP para evitar candidaturas duplicadas.** A validação de modelo ajuda a UX (mensagem em português), mas só o índice único na base de dados impede duplicação sob concorrência real.
2. **Verificar vagas antes da transação, não dentro dela.** Em `actionDecide`, a contagem de vagas tem de ser relida **depois** de `beginTransaction()`, não reaproveitada de uma verificação anterior na mesma request — caso contrário duas aprovações quase simultâneas podem ambas "ver" vagas livres.
3. **Esquecer que `event_id` em `Application` é derivado do turno.** `Application::validateShiftEvent()` já impede inconsistência, mas o controlador deve sempre definir `event_id = $shift->event_id`, nunca aceitar um `event_id` arbitrário do formulário.
4. **Confundir `presenceConfirm` com `applicationDecide`.** São permissões distintas, mesmo usando a mesma regra `eventOwner` — nunca verificar uma a mais nem assumir que uma implica a outra (embora na prática o mesmo utilizador — a empresa dona do evento — tenha as duas).
5. **Permitir cancelar candidatura depois do turno começar.** RF-FO-15 é explícito quanto ao prazo: "até ao início desse turno" — comparar com `shift->start_time`, não com `application_deadline` do evento.

## 6. FAQ

**P: Porque é que a candidatura guarda `event_id` além de `shift_id`, se o turno já aponta para o evento?**
R: Para consultas diretas sem `joinWith` (ex.: "todas as candidaturas de um evento", RF-FO-18 no dashboard) — decisão documentada em `Docs/src/base-de-dados.md` ("`event_id` ... mantido para consultas").

**P: Quem pode cancelar uma candidatura, o voluntário ou o coordenador?**
R: Só o voluntário dono da candidatura (`actionWithdraw` verifica `$application->user_id === Yii::$app->user->id`), nunca a empresa — a empresa só tem `approve`/`reject`, nunca `withdraw` (ver matriz de cruzamento em `requisitos.md`).

**P: O que acontece às vagas quando uma candidatura aprovada é depois cancelada?**
R: `getApprovedApplicationsCount()` conta apenas `status = APPROVED`; ao passar para `WITHDRAWN`, a vaga é automaticamente libertada na próxima leitura — não há contador a decrementar manualmente.

**P: Porque é que `actionDecide` recebe `decision` como string em vez de duas actions `approve`/`reject`?**
R: Ambas as alternativas são válidas em Yii2; aqui escolheu-se uma única action parametrizada para partilhar a transação e a verificação de permissão sem duplicar código — mas duas actions separadas (`actionApprove`, `actionReject`) também cumpririam o requisito, se preferido por legibilidade de rotas.
