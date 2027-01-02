<?php

declare(strict_types=1);

namespace backend\controllers;

use common\models\Application;
use common\models\Event;
use common\models\LoginForm;
use common\models\User;
use common\models\UserDetails;
use Yii;
use yii\data\ActiveDataProvider;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\ErrorAction;
use yii\web\Response;

/**
 * Site controller
 */
class SiteController extends Controller
{
    /**
     * {@inheritdoc}
     */
    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'actions' => ['login', 'error'],
                        'allow' => true,
                    ],
                    [
                        'actions' => ['logout', 'index'],
                        'allow' => true,
                        'roles' => ['@'],
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'logout' => ['post'],
                ],
            ],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function actions(): array
    {
        return [
            'error' => [
                'class' => ErrorAction::class,
                // quem não fez login não vê o menu do back-office
                'layout' => Yii::$app->user->isGuest ? 'blank' : 'main',
            ],
        ];
    }

    /**
     * Dashboard: estatísticas básicas (RF-BO-04).
     */
    public function actionIndex(): string
    {
        $pending = User::find()
            ->joinWith('details')
            ->where([
                'user_details.account_type' => UserDetails::TYPE_COMPANY,
                'user_details.account_status' => UserDetails::STATUS_PENDING,
            ])
            ->andWhere(['!=', 'user.status', User::STATUS_DELETED])
            ->orderBy(['user.created_at' => SORT_ASC]);

        return $this->render('index', [
            'totals' => [
                'users' => User::find()->where(['!=', 'status', User::STATUS_DELETED])->count(),
                'pending' => (clone $pending)->count(),
                'events' => Event::find()->where(['status' => Event::STATUS_PUBLISHED])->count(),
                'applications' => Application::find()->count(),
            ],
            'companies' => new ActiveDataProvider([
                'query' => $pending->limit(5),
                'pagination' => false,
                'sort' => false,
            ]),
            'events' => new ActiveDataProvider([
                'query' => Event::find()->with('creator.details')->orderBy(['id' => SORT_DESC])->limit(3),
                'pagination' => false,
                'sort' => false,
            ]),
        ]);
    }

    /**
     * Login action.
     *
     * @return string|Response
     */
    public function actionLogin(): string|Response
    {
        if (!Yii::$app->user->isGuest) {
            return $this->goHome();
        }

        $this->layout = 'blank';

        $model = new LoginForm();
        $model->rememberMe = false;
        if ($model->load(Yii::$app->request->post()) && $model->login()) {
            return $this->goBack();
        }

        $model->password = '';

        return $this->render('login', [
            'model' => $model,
        ]);
    }

    /**
     * Logout action.
     *
     * @return Response
     */
    public function actionLogout(): Response
    {
        Yii::$app->user->logout();

        return $this->goHome();
    }
}