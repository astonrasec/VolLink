<?php

declare(strict_types=1);

namespace backend\controllers;

use backend\models\RejectForm;
use common\models\User;
use common\models\UserDetails;
use Yii;
use yii\data\ActiveDataProvider;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\Response;

class CompanyController extends Controller
{
    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    ['allow' => true, 'roles' => ['@']],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'approve' => ['POST'],
                ],
            ],
        ];
    }

    public function actionIndex(): string
    {
        $q = trim((string) Yii::$app->request->get('q', ''));
        $status = (string) Yii::$app->request->get('status', '');

        $query = $this->companies()
            ->andFilterWhere(['or', ['like', 'user_details.name', $q], ['like', 'user.email', $q]])
            ->andFilterWhere(['user_details.account_status' => $status])
            ->orderBy(['user_details.name' => SORT_ASC]);

        return $this->render('index', [
            'dataProvider' => new ActiveDataProvider([
                'query' => $query,
                'pagination' => ['pageSize' => 10],
                'sort' => false,
            ]),
            'q' => $q,
            'status' => $status,
        ]);
    }

    /** Valida uma conta de empresa pendente (ou antes rejeitada). */
    public function actionApprove(int $id): Response
    {
        $user = $this->findModel($id);
        $allowed = [UserDetails::STATUS_PENDING, UserDetails::STATUS_REJECTED];

        if (!in_array($user->details->account_status, $allowed, true)) {
            Yii::$app->session->setFlash('error', 'Esta empresa não está à espera de validação.');
            return $this->redirect(['index']);
        }

        $user->status = User::STATUS_ACTIVE;
        $user->save(false);

        $user->details->account_status = UserDetails::STATUS_APPROVED;
        $user->details->rejection_reason = null;
        $user->details->save(false);

        $this->notify($user, 'A tua conta foi aprovada', 'A conta da tua organização no VolLink foi aprovada.');
        Yii::$app->session->setFlash('success', 'Empresa validada.');

        return $this->redirect(['index']);
    }

    public function actionReject(int $id): string|Response
    {
        $user = $this->findModel($id);

        if ($user->details->account_status !== UserDetails::STATUS_PENDING) {
            Yii::$app->session->setFlash('error', 'Só se rejeitam empresas pendentes.');
            return $this->redirect(['index']);
        }

        $model = new RejectForm();

        if ($model->load(Yii::$app->request->post()) && $model->apply($user)) {
            $this->notify($user, 'A tua conta foi rejeitada', 'Motivo: ' . $model->reason);
            Yii::$app->session->setFlash('success', 'Empresa rejeitada.');
            return $this->redirect(['index']);
        }

        return $this->render('reject', ['model' => $model, 'user' => $user]);
    }

    /** Em desenvolvimento o email fica guardado em backend/runtime/mail. */
    private function notify(User $user, string $subject, string $body): void
    {
        Yii::$app->mailer->compose()
            ->setFrom([Yii::$app->params['senderEmail'] => 'VolLink'])
            ->setTo($user->email)
            ->setSubject($subject)
            ->setTextBody($body)
            ->send();
    }

    /** Contas de empresa que não foram eliminadas. */
    private function companies(): \yii\db\ActiveQuery
    {
        return User::find()
            ->joinWith('details')
            ->where(['user_details.account_type' => UserDetails::TYPE_COMPANY])
            ->andWhere(['!=', 'user.status', User::STATUS_DELETED]);
    }

    protected function findModel(int $id): User
    {
        $model = $this->companies()->andWhere(['user.id' => $id])->one();

        if ($model === null) {
            throw new NotFoundHttpException('Empresa não encontrada.');
        }

        return $model;
    }
}
