<?php

declare(strict_types=1);

namespace backend\controllers;

use backend\models\SampleData;
use common\models\LoginForm;
use Yii;
use yii\data\ArrayDataProvider;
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
                        'actions' => ['logout', 'index', 'not-yet'],
                        'allow' => true,
                        'roles' => ['@'],
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'logout' => ['post'],
                    'not-yet' => ['post'],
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
     * Displays homepage.
     *
     * @return string
     */
    public function actionIndex(): string
    {
        $pending = array_filter(SampleData::companies(), fn (array $c) => $c['status'] === 'PENDING');

        return $this->render('index', [
            'companies' => new ArrayDataProvider(['allModels' => array_values($pending)]),
            'events' => new ArrayDataProvider(['allModels' => array_slice(SampleData::events(), 0, 3)]),
        ]);
    }

    /**
     * Botões que só vão funcionar com a base de dados.
     */
    public function actionNotYet(): Response
    {
        Yii::$app->session->setFlash('info', 'Disponível depois de criarmos as tabelas.');

        return $this->redirect(Yii::$app->request->referrer ?: ['site/index']);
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