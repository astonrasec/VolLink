<?php

declare(strict_types=1);

namespace backend\controllers;

use backend\models\SuspendForm;
use backend\models\UserForm;
use backend\models\UserSearch;
use common\models\User;
use common\models\UserDetails;
use Yii;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\Response;

class UserController extends Controller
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
                    'toggle' => ['POST'],
                    'delete' => ['POST'],
                ],
            ],
        ];
    }

    public function actionIndex(): string
    {
        $searchModel = new UserSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    public function actionCreate(): string|Response
    {
        $model = new UserForm();

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            Yii::$app->session->setFlash('success', 'Utilizador criado.');
            return $this->redirect(['index']);
        }

        return $this->render('create', ['model' => $model]);
    }

    public function actionUpdate(int $id): string|Response
    {
        $model = new UserForm($this->findModel($id));

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            Yii::$app->session->setFlash('success', 'Utilizador atualizado.');
            return $this->redirect(['index']);
        }

        return $this->render('update', ['model' => $model]);
    }

    public function actionSuspend(int $id): string|Response
    {
        $user = $this->findModel($id);

        if ($this->isSelf($user)) {
            return $this->redirect(['index']);
        }

        $model = new SuspendForm();

        if ($model->load(Yii::$app->request->post()) && $model->apply($user)) {
            Yii::$app->session->setFlash('success', 'Utilizador suspenso.');
            return $this->redirect(['index']);
        }

        return $this->render('suspend', ['model' => $model, 'user' => $user]);
    }

    /** Ativa ou desativa uma conta. */
    public function actionToggle(int $id): Response
    {
        $user = $this->findModel($id);

        if ($this->isSelf($user)) {
            return $this->redirect(['index']);
        }

        if ($user->status === User::STATUS_ACTIVE) {
            $user->status = User::STATUS_INACTIVE;
        } else {
            $user->status = User::STATUS_ACTIVE;
            // ativar também levanta a suspensão ou o estado pendente
            UserDetails::updateAll(
                ['account_status' => UserDetails::STATUS_APPROVED, 'suspended_until' => null, 'suspension_reason' => null],
                ['user_id' => $user->id],
            );
        }

        $user->save(false);
        Yii::$app->session->setFlash('success', 'Estado alterado.');

        return $this->redirect(['index']);
    }

    public function actionDelete(int $id): Response
    {
        $user = $this->findModel($id);

        if (!$this->isSelf($user)) {
            $user->delete(); // soft delete, ver common/models/User.php
            Yii::$app->session->setFlash('success', 'Utilizador eliminado.');
        }

        return $this->redirect(['index']);
    }

    /** Impede que mexas no estado da tua própria conta. */
    private function isSelf(User $user): bool
    {
        if ($user->id !== Yii::$app->user->id) {
            return false;
        }

        Yii::$app->session->setFlash('error', 'Não podes fazer isso à tua própria conta.');

        return true;
    }

    protected function findModel(int $id): User
    {
        $model = User::find()
            ->where(['id' => $id])
            ->andWhere(['!=', 'status', User::STATUS_DELETED])
            ->one();

        if ($model === null) {
            throw new NotFoundHttpException('Utilizador não encontrado.');
        }

        return $model;
    }
}