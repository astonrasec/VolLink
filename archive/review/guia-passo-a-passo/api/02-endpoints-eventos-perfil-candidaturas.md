# API 02 — Eventos, perfil, candidaturas e notificações

> 🧩 **Proposta de implementação (pair programming) — ainda não existe no repositório.**
> Continuação de [`01-fundacao-e-autenticacao-api.md`](01-fundacao-e-autenticacao-api.md). Cobre os restantes 10 endpoints de `Docs/src/requisitos.md` ("Endpoints da API"), reaproveitando `Event::findPublished()` (lido em `common/models/Event.php`), `ApplicationController`/`ProfileController`/`NotificationController` do `frontend/` (lidos) só como referência de nomes — o código da API é novo, porque os controladores do `frontend` ainda usam `MockData` (ver `TODO(feat/applications)` nos ficheiros reais).

## 1. `GET /api/events` — feed de eventos publicados

### 1.1 Requisito

- `Docs/src/requisitos.md`, RF-FO-04: *"feed de eventos publicados, ordenado por data de início, com paginação"*; RF-FO-06: *"pesquisar e filtrar eventos por texto, categoria, localização e intervalo de datas"*; RF-AM-02 e RF-AM-10 (Android): listagem paginada e filtro por categoria/localização.
- O método a reaproveitar é **`Event::findPublished()`**, já implementado em `common/models/Event.php`, linhas 130-135:

```php
public static function findPublished(): ActiveQuery
{
    return static::find()
        ->where(['status' => self::STATUS_PUBLISHED])
        ->orderBy(['start_time' => SORT_ASC]);
}
```

É exatamente o mesmo método que o feed web (`frontend`) deverá usar quando deixar de ler `MockData` — por isso a API **não** introduz uma segunda forma de "o que é um evento publicado".

### 1.2 Controlador

```php
<?php

declare(strict_types=1);

namespace api\controllers;

use common\models\Event;
use Yii;
use yii\data\ActiveDataProvider;

final class EventController extends ApiController
{
    public function behaviors(): array
    {
        $behaviors = parent::behaviors();
        // O feed e o detalhe do evento são públicos (Docs/src/arquitetura.md,
        // "Autenticação da API": "o feed e o detalhe do evento podem ser públicos").
        $behaviors['authenticator']['optional'] = ['index', 'view'];

        return $behaviors;
    }

    /**
     * GET /api/events?category=&location=&from=&to=&page=
     */
    public function actionIndex(): ActiveDataProvider
    {
        $request = Yii::$app->request;
        $query = Event::findPublished();

        if (($category = $request->get('category')) !== null && $category !== '') {
            $query->andWhere(['category' => $category]);
        }

        if (($location = $request->get('location')) !== null && $location !== '') {
            $query->andWhere(['like', 'location', $location]);
        }

        if (($from = $request->get('from')) !== null && $from !== '') {
            $query->andWhere(['>=', 'start_time', $from]);
        }

        if (($to = $request->get('to')) !== null && $to !== '') {
            $query->andWhere(['<=', 'start_time', $to]);
        }

        return new ActiveDataProvider([
            'query' => $query,
            'pagination' => [
                'pageSize' => 20,
                'pageParam' => 'page',
            ],
            'sort' => false, // a ordenação já vem de findPublished()
        ]);
    }

    /**
     * GET /api/events/{id}
     */
    public function actionView(int $id): array
    {
        $event = Event::find()
            ->where(['id' => $id, 'status' => Event::STATUS_PUBLISHED])
            ->with(['shifts', 'creator.details'])
            ->one();

        if ($event === null) {
            throw new \yii\web\NotFoundHttpException('O evento não existe ou ainda não foi publicado.');
        }

        return [
            'id' => $event->id,
            'title' => $event->title,
            'description' => $event->description,
            'category' => $event->category,
            'location' => $event->location,
            'required_skills' => $event->required_skills,
            'start_time' => $event->start_time,
            'end_time' => $event->end_time,
            'application_deadline' => $event->application_deadline,
            'capacity' => $event->capacity,
            'available_seats' => $event->getAvailableSeats(),
            'organizer_name' => $event->getOrganizerName(),
            'organizer_verified' => $event->isOrganizerVerified(),
            'shifts' => array_map(static fn ($shift): array => [
                'id' => $shift->id,
                'name' => $shift->name,
                'start_time' => $shift->start_time,
                'end_time' => $shift->end_time,
                'capacity' => $shift->capacity,
                'available_seats' => $shift->getAvailableSeats(),
            ], $event->shifts),
        ];
    }
}
```

`['authenticator']['optional'] = ['index', 'view']` deixa o `HttpBearerAuth` tentar ler o token **se vier**, mas não bloqueia o pedido quando não vem — exatamente o que `arquitetura.md` pede ("o feed e o detalhe do evento podem ser públicos"). Se o Android enviar o token mesmo assim (ex. para mostrar "já candidatado" no futuro), o `Yii::$app->user->identity` fica preenchido; sem token, fica `null`, sem erro.

### 1.3 Exemplo de pedido/resposta

```http
GET /vollink-api/events?category=Ambiente&page=1 HTTP/1.1
Accept: application/json
```

```json
{
    "items": [
        {
            "id": 12,
            "title": "Limpeza da Praia da Vagueira",
            "category": "Ambiente",
            "location": "Vagueira, Aveiro",
            "start_time": "2026-03-14 09:00:00",
            "end_time": "2026-03-14 13:00:00",
            "capacity": 40
        }
    ],
    "_meta": { "totalCount": 1, "pageCount": 1, "currentPage": 1, "perPage": 20 }
}
```

> Nota ao Android: `JsonArrayRequest` **não serve aqui** — o `ActiveDataProvider` devolve um objeto com `items`/`_meta` (ver `Docs/estudo/android/10-api-rest-volley.md`, secção 5.1: *"Se a API devolver um objeto com paginação, usar `JsonObjectRequest` e ler `response.getJSONArray("items")`"*).

`GET /vollink-api/events/12`:

```json
{
    "id": 12,
    "title": "Limpeza da Praia da Vagueira",
    "available_seats": 25,
    "organizer_name": "EcoAveiro",
    "organizer_verified": true,
    "shifts": [
        { "id": 30, "name": "Manhã", "start_time": "2026-03-14 09:00:00", "end_time": "2026-03-14 11:00:00", "capacity": 20, "available_seats": 12 },
        { "id": 31, "name": "Tarde", "start_time": "2026-03-14 11:00:00", "end_time": "2026-03-14 13:00:00", "capacity": 20, "available_seats": 13 }
    ]
}
```

## 2. Perfil — `GET`/`PUT /api/profile`

### 2.1 Requisito

RF-FO-05 (consultar/editar perfil), RF-FO-14 (histórico de horas), RF-AM-05 (perfil/histórico/horas no Android). Reaproveita a mesma query que `frontend/controllers/ProfileController.php` já usa (lido, linhas 73-83) para somar horas confirmadas via `Attendance`.

```php
<?php

declare(strict_types=1);

namespace api\controllers;

use common\models\Attendance;
use common\models\User;
use common\models\UserDetails;
use Yii;
use yii\filters\AccessControl;
use yii\web\BadRequestHttpException;

final class ProfileController extends ApiController
{
    public function behaviors(): array
    {
        $behaviors = parent::behaviors();
        $behaviors['access'] = [
            'class' => AccessControl::class,
            'rules' => [
                ['allow' => true, 'roles' => ['@']],
            ],
        ];

        return $behaviors;
    }

    /**
     * GET /api/profile
     */
    public function actionIndex(): array
    {
        /** @var User $user */
        $user = Yii::$app->user->identity;
        $details = $user->details;

        $total = (float) Attendance::find()
            ->innerJoinWith('application')
            ->where(['application.user_id' => $user->id, 'attendance.confirmed' => 1])
            ->sum('attendance.hours_worked') ?: 0.0;

        return $this->serialize($user, $details, $total);
    }

    /**
     * PUT /api/profile
     */
    public function actionUpdate(): array
    {
        /** @var User $user */
        $user = Yii::$app->user->identity;
        $details = $user->details ?? new UserDetails(['user_id' => $user->id]);

        $details->load(Yii::$app->request->bodyParams, '');

        if (!$details->save()) {
            Yii::$app->response->statusCode = 422;

            return ['errors' => $details->getErrors()];
        }

        $total = (float) Attendance::find()
            ->innerJoinWith('application')
            ->where(['application.user_id' => $user->id, 'attendance.confirmed' => 1])
            ->sum('attendance.hours_worked') ?: 0.0;

        return $this->serialize($user, $details, $total);
    }

    private function serialize(User $user, UserDetails|null $details, float $totalHours): array
    {
        return [
            'id' => $user->id,
            'email' => $user->email,
            'name' => $details?->name,
            'skills' => $details?->skills,
            'birth_date' => $details?->birth_date,
            'account_status' => $details?->account_status,
            'total_hours' => $totalHours,
        ];
    }
}
```

Como `PUT` não deve permitir alterar `account_type`, `account_status` nem `user_id` via corpo do pedido, a proposta é restringir os campos aceites com um cenário dedicado em `UserDetails` (`scenarios()`) — alternativa mais segura do que confiar só na validação de `rules()`. Fica assinalado como melhoria a decidir com o `UserDetails` real antes de implementar.

### 2.2 Exemplo

```http
PUT /vollink-api/profile HTTP/1.1
Authorization: Bearer 3f1c9e7b2a5d4c6e8f0a1b2c3d4e5f60
Content-Type: application/json

{ "name": "Maria Silva", "skills": "Primeiros socorros, condução" }
```

```json
{
    "id": 42,
    "email": "maria@exemplo.pt",
    "name": "Maria Silva",
    "skills": "Primeiros socorros, condução",
    "birth_date": "1998-04-02",
    "account_status": "APPROVED",
    "total_hours": 18.5
}
```

## 3. Candidaturas — `POST`/`GET`/`DELETE` (+ `PUT` novo) `/api/applications`

### 3.1 Requisito

RF-FO-08 (validar vagas e prazo), RF-FO-14/RF-FO-15 (histórico e cancelamento), RF-AM-03/06/07 (candidatar, cancelar, escolher turno). Permissão `applicationSubmit` (`Docs/src/permissoes.md`) — só o `voluntario` a tem.

### 3.2 Controlador

```php
<?php

declare(strict_types=1);

namespace api\controllers;

use common\models\Application;
use common\models\Shift;
use common\models\User;
use Yii;
use yii\filters\AccessControl;
use yii\web\BadRequestHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;

final class ApplicationController extends ApiController
{
    public function behaviors(): array
    {
        $behaviors = parent::behaviors();
        $behaviors['access'] = [
            'class' => AccessControl::class,
            'rules' => [
                [
                    'allow' => true,
                    'roles' => ['applicationSubmit'], // RBAC: só quem tem esta permissão (voluntario)
                ],
            ],
        ];

        return $behaviors;
    }

    /**
     * GET /api/applications — candidaturas do voluntário autenticado.
     */
    public function actionIndex(): array
    {
        /** @var User $user */
        $user = Yii::$app->user->identity;

        $applications = Application::find()
            ->where(['user_id' => $user->id])
            ->with(['shift.event'])
            ->orderBy(['id' => SORT_DESC])
            ->all();

        return array_map($this->serialize(...), $applications);
    }

    /**
     * POST /api/applications  { "shift_id": 30 }
     */
    public function actionCreate(): array
    {
        /** @var User $user */
        $user = Yii::$app->user->identity;
        $shiftId = (int) Yii::$app->request->bodyParams['shift_id'] ?? 0;

        $shift = Shift::findOne($shiftId);

        if ($shift === null || $shift->event === null) {
            throw new NotFoundHttpException('Turno não encontrado.');
        }

        $event = $shift->event;

        // RF-FO-08: vagas e prazo.
        if (strtotime((string) $event->application_deadline) < time()) {
            Yii::$app->response->statusCode = 422;

            return ['error' => 'O prazo de candidatura já terminou.'];
        }

        if ($shift->getAvailableSeats() <= 0 || $event->getAvailableSeats() <= 0) {
            Yii::$app->response->statusCode = 422;

            return ['error' => 'Já não há vagas neste turno ou evento.'];
        }

        $application = new Application([
            'user_id' => $user->id,
            'event_id' => $event->id,
            'shift_id' => $shift->id,
        ]);

        if (!$application->save()) {
            // Entre outras, a validação "unique user_id+shift_id" cobre
            // "já candidatado" (common/models/Application.php, linha 83).
            Yii::$app->response->statusCode = 422;

            return ['errors' => $application->getErrors()];
        }

        Yii::$app->response->statusCode = 201;

        return $this->serialize($application);
    }

    /**
     * PUT /api/applications/{id}  { "shift_id": 31 }
     *
     * Proposta nova (ver 03-seguranca-testes-e-checklist.md): muda o voluntário
     * de turno, dentro do mesmo evento, antes do início do turno atual.
     */
    public function actionUpdate(int $id): array
    {
        /** @var User $user */
        $user = Yii::$app->user->identity;
        $application = Application::findOne(['id' => $id, 'user_id' => $user->id]);

        if ($application === null) {
            throw new NotFoundHttpException('Candidatura não encontrada.');
        }

        if (strtotime((string) $application->shift->start_time) <= time()) {
            throw new ForbiddenHttpException('Já não é possível alterar: o turno atual já começou.');
        }

        $newShiftId = (int) (Yii::$app->request->bodyParams['shift_id'] ?? 0);
        $newShift = Shift::findOne($newShiftId);

        if ($newShift === null || (int) $newShift->event_id !== (int) $application->event_id) {
            throw new BadRequestHttpException('O novo turno tem de pertencer ao mesmo evento.');
        }

        if ($newShift->getAvailableSeats() <= 0) {
            Yii::$app->response->statusCode = 422;

            return ['error' => 'O turno escolhido já não tem vagas.'];
        }

        $application->shift_id = $newShift->id;

        if (!$application->save()) {
            Yii::$app->response->statusCode = 422;

            return ['errors' => $application->getErrors()];
        }

        return $this->serialize($application);
    }

    /**
     * DELETE /api/applications/{id} — cancelar candidatura (RF-FO-15/RF-AM-06).
     */
    public function actionDelete(int $id): void
    {
        /** @var User $user */
        $user = Yii::$app->user->identity;
        $application = Application::findOne(['id' => $id, 'user_id' => $user->id]);

        if ($application === null) {
            throw new NotFoundHttpException('Candidatura não encontrada.');
        }

        if (strtotime((string) $application->shift->start_time) <= time()) {
            throw new ForbiddenHttpException('Já não é possível cancelar: o turno já começou.');
        }

        $application->status = Application::STATUS_WITHDRAWN;
        $application->save(false, ['status']);

        Yii::$app->response->statusCode = 204;
    }

    private function serialize(Application $application): array
    {
        return [
            'id' => $application->id,
            'event_id' => $application->event_id,
            'event_title' => $application->event?->title,
            'shift_id' => $application->shift_id,
            'shift_start' => $application->shift?->start_time,
            'status' => $application->status,
            'submitted_at' => $application->submitted_at,
        ];
    }
}
```

`actionDelete` faz **soft-cancel** (`status = WITHDRAWN`), não `->delete()`, porque a candidatura é histórico (RF-FO-14: "histórico das suas participações") — apagar a linha destruiria o registo que o coordenador vê em RF-FO-13.

### 3.3 Exemplos

```http
POST /vollink-api/applications HTTP/1.1
Authorization: Bearer ***
Content-Type: application/json

{ "shift_id": 30 }
```

```json
{ "id": 101, "event_id": 12, "event_title": "Limpeza da Praia da Vagueira", "shift_id": 30, "status": "PENDING", "submitted_at": "2026-02-01 10:00:00" }
```

Erro de vagas esgotadas (422):

```json
{ "error": "Já não há vagas neste turno ou evento." }
```

`DELETE /vollink-api/applications/101` → `204 No Content`.

## 4. Notificações — `GET`/`PUT /api/notifications`

RF-AM-08/09: lembrete de turno e notificação de decisão da candidatura. Reaproveita o modelo `common/models/Notification.php` (lido) e os seus tipos (`TYPE_APPLICATION_APPROVED`, etc.).

```php
<?php

declare(strict_types=1);

namespace api\controllers;

use common\models\Notification;
use common\models\User;
use Yii;
use yii\filters\AccessControl;
use yii\web\NotFoundHttpException;

final class NotificationController extends ApiController
{
    public function behaviors(): array
    {
        $behaviors = parent::behaviors();
        $behaviors['access'] = [
            'class' => AccessControl::class,
            'rules' => [
                ['allow' => true, 'roles' => ['@']],
            ],
        ];

        return $behaviors;
    }

    /**
     * GET /api/notifications
     */
    public function actionIndex(): array
    {
        /** @var User $user */
        $user = Yii::$app->user->identity;

        $notifications = Notification::find()
            ->where(['user_id' => $user->id])
            ->orderBy(['scheduled_at' => SORT_DESC])
            ->all();

        return array_map(static fn (Notification $n): array => [
            'id' => $n->id,
            'event_id' => $n->event_id,
            'type' => $n->type,
            'message' => $n->message,
            'scheduled_at' => $n->scheduled_at,
            'read' => $n->read_at !== null,
        ], $notifications);
    }

    /**
     * PUT /api/notifications/{id} — marcar como lida.
     */
    public function actionUpdate(int $id): array
    {
        /** @var User $user */
        $user = Yii::$app->user->identity;
        $notification = Notification::findOne(['id' => $id, 'user_id' => $user->id]);

        if ($notification === null) {
            throw new NotFoundHttpException('Notificação não encontrada.');
        }

        $notification->read_at = date('Y-m-d H:i:s');
        $notification->save(false, ['read_at']);

        return [
            'id' => $notification->id,
            'read' => true,
            'read_at' => $notification->read_at,
        ];
    }
}
```

> **Nota:** o modelo `Notification` ainda não tem a coluna `read_at` confirmada nas migrações lidas (`@property-read` documenta `scheduled_at`, `sent_at`, `read_at` — já existe no `@property` da classe, linha 21: `@property string|null $read_at`). Se a migração real não tiver esta coluna, é preciso criar a migração `add_read_at_column_to_notification_table` antes deste endpoint funcionar — confirmar com `console/migrations/` antes de implementar.

## 5. `GET /api/info` — endpoint público

```php
<?php

declare(strict_types=1);

namespace api\controllers;

use Yii;

final class SiteController extends ApiController
{
    public function behaviors(): array
    {
        $behaviors = parent::behaviors();
        $behaviors['authenticator']['except'] = ['info'];

        return $behaviors;
    }

    /**
     * GET /api/info — versão e estado da API, sem autenticação.
     */
    public function actionInfo(): array
    {
        return [
            'name' => 'VolLink API',
            'version' => '1.0.0',
            'status' => 'ok',
            'environment' => YII_ENV,
            'server_time' => date(DATE_ATOM),
        ];
    }
}
```

Útil para o Android testar a conectividade ao `server_url` configurado nas `SharedPreferences` (ver `Docs/estudo/android/10-api-rest-volley.md`, secção 2: "Menu de configuração do servidor") antes de tentar login.

## 6. Tabela-resumo de rotas (liga a `api/config/main.php` do documento 01)

| Rota `urlManager` | Controller::action | Autenticação |
|---|---|---|
| `POST auth/register` | `AuthController::actionRegister` | Pública |
| `POST auth/login` | `AuthController::actionLogin` | Pública |
| `POST auth/verify-email` | `AuthController::actionVerifyEmail` | Pública |
| `POST auth/forgot-password` | `AuthController::actionForgotPassword` | Pública |
| `GET events` | `EventController::actionIndex` | Opcional |
| `GET events/<id>` | `EventController::actionView` | Opcional |
| `POST applications` | `ApplicationController::actionCreate` | Bearer + `applicationSubmit` |
| `GET applications` | `ApplicationController::actionIndex` | Bearer + `applicationSubmit` |
| `PUT applications/<id>` | `ApplicationController::actionUpdate` | Bearer + `applicationSubmit` |
| `DELETE applications/<id>` | `ApplicationController::actionDelete` | Bearer + `applicationSubmit` |
| `GET profile` | `ProfileController::actionIndex` | Bearer |
| `PUT profile` | `ProfileController::actionUpdate` | Bearer |
| `GET notifications` | `NotificationController::actionIndex` | Bearer |
| `PUT notifications/<id>` | `NotificationController::actionUpdate` | Bearer |
| `GET info` | `SiteController::actionInfo` | Pública |

## 7. Armadilhas

1. **`sum()` devolve `null` quando não há linhas** — por isso todo `->sum(...) ?: 0.0` acima; sem este `?:`, o total de horas de um voluntário novo (sem presenças) partia com `TypeError` ao tentar devolver `null` como `float`.
2. **`actionDelete` tem de confirmar `user_id`** no `WHERE` da query (`Application::findOne(['id' => $id, 'user_id' => $user->id])`), nunca só `['id' => $id]` — senão um voluntário autenticado poderia cancelar candidaturas de outro, só por adivinhar o `id`. Isto substitui a regra `eventOwner` (que não se aplica aqui, porque o dono da candidatura é o voluntário, não a empresa).
3. **`actionUpdate` de candidaturas tem de validar que o novo turno pertence ao mesmo evento** — sem isso, o voluntário podia "mudar de turno" para um evento completamente diferente, o que não é o espírito do requisito (mudar de turno dentro do mesmo evento, antes do início).
4. **Paginação:** o Volley espera `items`/`_meta` só se soubermos que vai usar `JsonObjectRequest`; documentar isto na API (e no guia Android) evita o erro clássico de usar `JsonArrayRequest` contra uma resposta paginada.
5. **Nunca aceitar `account_status`, `account_type` ou `user_id` no corpo de `PUT /profile`** — são campos geridos pelo sistema (aprovação do SysAdmin, tipo de conta definido no registo).

## 8. FAQ

**P: Porque é que `GET /events` e `GET /events/{id}` não exigem token, mas os restantes sim?**
R: `Docs/src/arquitetura.md` diz explicitamente que "o feed e o detalhe do evento podem ser públicos; candidaturas, perfil e notificações exigem token" — replica a mesma distinção pública/privada que já existe no site (RF-FO-04 é acessível a Visitante na matriz de cruzamento).

**P: Porque `applications` usa `AccessControl` com `roles => ['applicationSubmit']` e não um `if (Yii::$app->user->can(...))` dentro da action?**
R: As duas formas são equivalentes (`Docs/estudo/plataformas/05-autenticacao-acf-rbac.md`, secção 6.4: "Também se verifica via ACF"). Usar o `AccessControl` evita repetir a verificação em `actionIndex`, `actionCreate`, `actionUpdate` e `actionDelete` — e barra o pedido antes mesmo de a action correr, poupando uma query.

**P: Porque é que `DELETE /api/applications/{id}` devolve `204` sem corpo?**
R: Por convenção REST (confirmado em `Docs/estudo/android/10-api-rest-volley.md`, secção 5.3: *"Em DELETE é comum a API responder 204 sem corpo → usar StringRequest"*). Um `JsonObjectRequest` do lado Android falharia a fazer parse de um corpo vazio.

**P: A API usa a mesma regra `eventOwner` do RBAC?**
R: No MVP, não precisa — os únicos dois recursos que a API expõe que têm "dono" são as candidaturas (dono = o próprio voluntário, verificado por `user_id`) e o perfil (dono = o próprio). `eventOwner` só se aplica a `eventManage`, `applicationDecide` e `presenceConfirm`, que são permissões da `empresa`, e a empresa não usa a app Android no MVP (ver `Docs/src/permissoes.md`).

---

Próximo documento: [`03-seguranca-testes-e-checklist.md`](03-seguranca-testes-e-checklist.md).
