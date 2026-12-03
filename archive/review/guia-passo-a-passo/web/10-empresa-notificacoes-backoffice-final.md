# 10 — Empresa, notificações e ligação final do back-office

## 🧩 Proposta de implementação (pair programming)

> Fontes: `Docs/src/roadmap.md` (linhas 4/6/7, `feat/company`/`feat/attendance`/`feat/backoffice`), `Docs/src/requisitos.md` (RF-FO-11, RF-FO-17, RF-FO-18, RF-FO-19, RF-FO-20, RF-BO-02, RF-BO-04, RF-BO-06), `Docs/src/funcionalidades-web.md` §6-§10, `Docs/estudo/plataformas/06-widgets-dataprovider-softdelete.md` §2.1 (`SqlDataProvider`), `Docs/estudo/plataformas/05-autenticacao-acf-rbac.md` (padrão Yii2 de recuperação de password), `Docs/estudo/plataformas/08-aplicacao-ao-vollink.md`. Código real lido: `backend/controllers/EventController.php`, `backend/controllers/CompanyController.php`, `frontend/controllers/CompanyController.php`, `frontend/controllers/NotificationController.php`, `common/models/Notification.php`, `common/models/UserDetails.php`.

## 1. Perfil público da empresa (RF-FO-19, RF-FO-20)

`frontend/controllers/CompanyController.php` **já tem** `actionProfile()` e `actionEditProfile()`, mas lêem `MockData::company()`. Substituição real:

```php
public function actionProfile(int $id): string
{
    $company = User::find()
        ->joinWith('details')
        ->where(['user.id' => $id, 'user_details.account_type' => UserDetails::TYPE_COMPANY])
        ->andWhere(['!=', 'user.status', User::STATUS_DELETED])
        ->one();

    if ($company === null) {
        throw new NotFoundHttpException('Empresa não encontrada.');
    }

    $events = Event::find()
        ->where(['creator_id' => $company->id, 'status' => Event::STATUS_PUBLISHED])
        ->orderBy(['start_time' => SORT_DESC])
        ->all();

    return $this->render('profile', ['company' => $company, 'events' => $events]);
}

public function actionEditProfile(): string|Response
{
    $user = Yii::$app->user->identity;
    $details = $user->details;

    if ($details === null || !$details->isCompany()) {
        throw new ForbiddenHttpException('Só empresas têm perfil público.');
    }

    if ($details->load(Yii::$app->request->post(), '') && $details->save()) {
        Yii::$app->session->setFlash('success', 'Perfil da empresa atualizado.');

        return $this->redirect(['profile', 'id' => $user->id]);
    }

    return $this->render('edit-profile', ['model' => $details]);
}
```

O ACF deste controlador exige `['allow' => true, 'actions' => ['edit-profile'], 'roles' => ['eventCreate']]` (só empresas têm `eventCreate`); `actionProfile` fica pública (`roles => ['?', '@']`), porque RF-FO-19 diz "o perfil é visível para visitantes, voluntários e SysAdmin" (`funcionalidades-web.md` §8).

O **selo de verificação** já tem o método pronto no modelo: `Event::isOrganizerVerified()` e, de forma equivalente, `UserDetails::isApproved()` (`account_status === APPROVED`). A view usa:

```php
<?= $company->details->isApproved() ? Icon::get('badge-check') . ' Verificada' : '' ?>
```

Campos editáveis em `actionEditProfile`: `description`, `website`, `location` — exatamente as três colunas de `user_details` já migradas para este fim (`Docs/src/base-de-dados.md`). `name` não se edita aqui (é o nome legal da conta, gerido pelo SysAdmin/registo).

## 2. Dashboard de impacto da empresa (RF-FO-18)

`Docs/estudo/plataformas/06-widgets-dataprovider-softdelete.md` §2.1 recomenda `SqlDataProvider` para "relatórios complexos, dashboards" por ser mais eficiente do que instanciar `ActiveRecord` para agregações. Aplicado ao VolLink:

```php
use yii\data\SqlDataProvider;

public function actionDashboard(): string
{
    $companyId = Yii::$app->user->id;

    $stats = [
        'activeEvents' => Event::find()->where(['creator_id' => $companyId, 'status' => Event::STATUS_PUBLISHED])->count(),
        'completedEvents' => Event::find()->where(['creator_id' => $companyId, 'status' => Event::STATUS_COMPLETED])->count(),
        'pendingApplications' => Application::find()
            ->innerJoinWith('event')
            ->where(['event.creator_id' => $companyId, 'application.status' => Application::STATUS_PENDING])
            ->count(),
        'volunteersRecruited' => Application::find()
            ->innerJoinWith('event')
            ->where(['event.creator_id' => $companyId, 'application.status' => Application::STATUS_APPROVED])
            ->select('application.user_id')
            ->distinct()
            ->count(),
        'totalHours' => (float) Attendance::find()
            ->innerJoinWith('application.event')
            ->where(['event.creator_id' => $companyId, 'attendance.confirmed' => 1])
            ->sum('attendance.hours_worked'),
    ];

    $approvalRateSql = <<<SQL
        SELECT
            SUM(status = 'APPROVED') AS approved,
            SUM(status IN ('APPROVED', 'REJECTED')) AS decided
        FROM application
        INNER JOIN event ON event.id = application.event_id
        WHERE event.creator_id = :companyId
        SQL;

    $decision = Yii::$app->db->createCommand($approvalRateSql, [':companyId' => $companyId])->queryOne();
    $stats['approvalRate'] = ((int) $decision['decided']) > 0
        ? round(100 * (int) $decision['approved'] / (int) $decision['decided'])
        : 0;

    $pendingApplications = new SqlDataProvider([
        'sql' => <<<SQL
            SELECT application.id, application.submitted_at, user_details.name AS volunteer_name,
                   event.title AS event_title, shift.start_time
            FROM application
            INNER JOIN event ON event.id = application.event_id
            INNER JOIN shift ON shift.id = application.shift_id
            INNER JOIN user_details ON user_details.user_id = application.user_id
            WHERE event.creator_id = :companyId AND application.status = 'PENDING'
            SQL,
        'params' => [':companyId' => $companyId],
        'sort' => ['attributes' => ['submitted_at']],
        'pagination' => ['pageSize' => 10],
    ]);

    return $this->render('dashboard', ['stats' => $stats, 'pendingApplications' => $pendingApplications]);
}
```

Nota de desenho: as **contagens simples** (`activeEvents`, `pendingApplications`, etc.) usam `ActiveQuery::count()`/`sum()` — mais legível e já type-safe; só a **listagem paginável de candidaturas pendentes** usa `SqlDataProvider`, porque junta 4 tabelas e vai para um widget `GridView`/`ListView`, cenário em que o estudo recomenda SQL direto em vez de materializar `ActiveRecord`. Isto não contraria a regra "SQL só por ActiveRecord/Query Builder" de `desenvolvimento.md`, porque `createCommand()` com parâmetros nomeados (`:companyId`) continua a ser a API de acesso a dados do Yii2 (Query Builder/DAO), não concatenação de strings — RNF-04 (prevenção de SQL injection) está garantido pelo *binding*.

## 3. Notificações in-app + email transacional

`frontend/controllers/NotificationController.php` já existe, mas lê `MockData::notifications()`. Versão real:

```php
public function actionIndex(): string
{
    $notifications = Notification::find()
        ->where(['user_id' => Yii::$app->user->id])
        ->orderBy(['scheduled_at' => SORT_DESC])
        ->all();

    return $this->render('index', ['notifications' => $notifications]);
}

public function actionMarkRead(int $id): Response
{
    $notification = Notification::findOne(['id' => $id, 'user_id' => Yii::$app->user->id]);

    if ($notification !== null && $notification->read_at === null) {
        $notification->read_at = date('Y-m-d H:i:s');
        $notification->save(false, ['read_at']);
    }

    return $this->redirect(['index']);
}
```

### Criação de notificações a partir do fluxo (ligação ao guia 09)

Proposta de um *helper* de domínio para não repetir código em cada controlador:

```php
// common/services/NotificationService.php (proposta nova)
namespace common\services;

use common\models\Notification;
use Yii;

final class NotificationService
{
    public static function notify(int $userId, string $type, string $message, ?int $eventId = null): Notification
    {
        $notification = new Notification([
            'user_id' => $userId,
            'event_id' => $eventId,
            'type' => $type,
            'message' => $message,
            'scheduled_at' => date('Y-m-d H:i:s'),
        ]);

        if ($notification->save()) {
            self::sendEmail($notification);
        }

        return $notification;
    }

    private static function sendEmail(Notification $notification): void
    {
        $user = $notification->user;

        if ($user === null) {
            return;
        }

        $sent = Yii::$app->mailer->compose(
            ['html' => 'notification-html', 'text' => 'notification-text'],
            ['notification' => $notification],
        )
            ->setTo($user->email)
            ->setSubject('VolLink — ' . $notification->message)
            ->send();

        $notification->status = $sent ? Notification::STATUS_SENT : Notification::STATUS_FAILED;
        $notification->sent_at = $sent ? date('Y-m-d H:i:s') : null;
        $notification->save(false, ['status', 'sent_at']);
    }
}
```

Chamada a partir de `ApplicationManageController::actionSubmit` (guia 09):

```php
if ($application->save()) {
    NotificationService::notify(
        $event->creator_id,
        Notification::TYPE_APPLICATION_SUBMITTED,
        sprintf('Nova candidatura de %s ao turno de %s.', Yii::$app->user->identity->details?->name, $event->title),
        $event->id,
    );
}
```

Isto reaproveita o padrão já existente para `VerifyEmailForm`/email de registo (`common/mail/emailVerify-html.php` + `emailVerify-text.php`), mas generalizado: views `common/mail/notification-html.php` e `notification-text.php` ficam por criar seguindo o mesmo modelo das de verificação de email.

## 4. Recuperação e alteração de password (padrão Yii2 standard)

RF-FO-11. O template Yii2 Advanced já traz o esqueleto (`PasswordResetRequestForm`, `ResetPasswordForm`) — confirma-se em `frontend/tests/Unit/Models/PasswordResetRequestFormTest.php` e `ResetPasswordFormTest.php`, que já existem no repositório (ver [11-testes-e-qualidade.md](11-testes-e-qualidade.md)). O fluxo documentado em `Docs/estudo/plataformas/05-autenticacao-acf-rbac.md` aplica-se tal e qual:

```php
// frontend/controllers/SiteController.php — ações já previstas no esqueleto Yii2 Advanced
public function actionRequestPasswordReset(): string|Response
{
    $form = new PasswordResetRequestForm();

    if ($form->load(Yii::$app->request->post()) && $form->validate()) {
        if ($form->sendEmail()) {
            Yii::$app->session->setFlash('success', 'Verifica o teu email para redefinir a palavra-passe.');

            return $this->goHome();
        }

        Yii::$app->session->setFlash('error', 'Não foi possível enviar o email.');
    }

    return $this->render('requestPasswordResetToken', ['model' => $form]);
}

public function actionResetPassword(string $token): string|Response
{
    try {
        $form = new ResetPasswordForm($token);
    } catch (\yii\base\InvalidArgumentException $e) {
        throw new \yii\web\BadRequestHttpException($e->getMessage());
    }

    if ($form->load(Yii::$app->request->post()) && $form->validate() && $form->resetPassword()) {
        Yii::$app->session->setFlash('success', 'Palavra-passe alterada. Podes entrar.');

        return $this->goHome();
    }

    return $this->render('resetPassword', ['model' => $form]);
}
```

Uso de `User::generatePasswordResetToken()` / `isPasswordResetTokenValid()` / `removePasswordResetToken()` — todos **já implementados** em `common/models/User.php` (ver código lido nesta investigação), por isso esta funcionalidade é sobretudo **ligação de views e rotas**, não lógica nova.

## 5. Ligar `backend/controllers/EventController.php` e `CompanyController.php` aos modelos reais

### Moderação de eventos (RF-BO-02) — `moderateEvent`, nunca `eventOwner`

```php
// backend/controllers/EventController.php (atual: só actionIndex com MockData)
final class EventController extends Controller
{
    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    ['allow' => true, 'roles' => ['moderateEvent']],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => ['cancel' => ['post'], 'archive' => ['post']],
            ],
        ];
    }

    public function actionIndex(): string
    {
        $events = Event::find()->with('creator.details')->orderBy(['created_at' => SORT_DESC])->all();

        return $this->render('index', ['events' => $events]);
    }

    public function actionCancel(int $id): Response
    {
        $event = $this->findEvent($id);
        $event->status = Event::STATUS_CANCELLED;
        $event->save(false, ['status']);
        Yii::$app->session->setFlash('success', 'Evento cancelado pela moderação.');

        return $this->redirect(['index']);
    }

    public function actionArchive(int $id): Response
    {
        $event = $this->findEvent($id);
        $event->status = Event::STATUS_ARCHIVED;
        $event->save(false, ['status']);
        Yii::$app->session->setFlash('success', 'Evento arquivado pela moderação.');

        return $this->redirect(['index']);
    }

    private function findEvent(int $id): Event
    {
        $event = Event::findOne($id);

        if ($event === null) {
            throw new NotFoundHttpException('Evento não encontrado.');
        }

        return $event;
    }
}
```

Note-se que **nenhuma action aqui chama `Yii::$app->user->can('eventManage', ...)`** — toda a proteção é `moderateEvent` a nível de controlador (ACF simples), exatamente a regra de ouro de `permissoes.md`: "o SysAdmin não usa a regra `eventOwner`".

### Validação de empresas (RF-BO-06) — `backend/controllers/CompanyController.php`

```php
final class CompanyController extends Controller
{
    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [['allow' => true, 'roles' => ['userModerate']]],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => ['approve' => ['post'], 'reject' => ['post']],
            ],
        ];
    }

    public function actionIndex(): string
    {
        $companies = User::find()
            ->joinWith('details')
            ->where(['user_details.account_type' => UserDetails::TYPE_COMPANY])
            ->orderBy(['user_details.created_at' => SORT_DESC])
            ->all();

        return $this->render('index', ['companies' => $companies]);
    }

    public function actionApprove(int $id): Response
    {
        $details = $this->findCompanyDetails($id);
        $details->account_status = UserDetails::STATUS_APPROVED;
        $details->rejection_reason = null;
        $details->save(false, ['account_status', 'rejection_reason']);

        $user = $details->user;
        $user->status = User::STATUS_ACTIVE;
        $user->save(false, ['status']);

        Yii::$app->session->setFlash('success', 'Empresa aprovada.');

        return $this->redirect(['index']);
    }

    public function actionReject(int $id, string $reason): Response
    {
        $details = $this->findCompanyDetails($id);
        $details->account_status = UserDetails::STATUS_REJECTED;
        $details->rejection_reason = $reason;
        $details->save(false, ['account_status', 'rejection_reason']);

        Yii::$app->session->setFlash('success', 'Empresa rejeitada.');

        return $this->redirect(['index']);
    }

    private function findCompanyDetails(int $userId): UserDetails
    {
        $details = UserDetails::findOne(['user_id' => $userId, 'account_type' => UserDetails::TYPE_COMPANY]);

        if ($details === null) {
            throw new NotFoundHttpException('Empresa não encontrada.');
        }

        return $details;
    }
}
```

Isto fecha exatamente a lacuna descrita em `Docs/src/funcionalidades-web.md` §1 passo 4: "a validação no back-office é a US8 (ainda não implementada)... atualizar manualmente na base de dados". Com este controlador, a aprovação passa a ser feita pela UI, sem SQL manual.

## 6. Armadilhas

1. **Aprovar empresa sem reativar `user.status`.** `account_status = APPROVED` sozinho não chega — `User::canLogin()` exige também `user.status === STATUS_ACTIVE`. As duas colunas têm de mudar na mesma operação.
2. **Dashboard sem filtrar por `creator_id`.** Todas as queries de impacto da empresa têm de restringir a `Yii::$app->user->id` — nunca mostrar números agregados de todas as empresas a uma empresa individual.
3. **Enviar email de notificação de forma síncrona e bloqueante.** Para o MVP académico é aceitável (`Yii::$app->mailer` síncrono), mas deve ficar isolado em `NotificationService` para facilmente mover para fila/job mais tarde sem tocar nos controladores.
4. **Esquecer `rejection_reason` ao rejeitar.** RF-BO-06 exige "indicando o motivo da rejeição" — campo já existe em `user_details.rejection_reason`.

## 7. FAQ

**P: O SysAdmin pode editar o conteúdo de um evento (título, descrição)?**
R: Não — RF-BO-02 só permite "cancelar ou arquivar"; o back-office nunca expõe `actionUpdate` para o conteúdo do evento.

**P: Porque é que o dashboard da empresa mistura `ActiveQuery` e SQL direto (`createCommand`)?**
R: Contagens simples ficam mais legíveis com `ActiveQuery`; agregações multi-tabela (taxa de aprovação, listagem paginável) seguem a recomendação do estudo 06 (`SqlDataProvider`) para evitar materializar objetos desnecessários.

**P: Como é que a notificação por email reaproveita a infraestrutura de `VerifyEmailForm`?**
R: Usa o mesmo componente `Yii::$app->mailer` e o mesmo padrão de views duplas (`-html`/`-text`) em `common/mail/`, só muda o par de templates e os dados passados a `compose()`.

**P: A recuperação de password exige modelo novo?**
R: Não — `PasswordResetRequestForm`/`ResetPasswordForm` e os métodos de token em `User` já existem no esqueleto Yii2 Advanced; falta ligar as rotas/views do `SiteController`, o que já está parcialmente coberto pelos testes unitários existentes (ver guia 11).
