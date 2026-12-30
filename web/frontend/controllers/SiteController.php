<?php


/*
actionIndex recebe os filtros pelo endereço, filtra a lista e põe-na num 
ArrayDataProvider com 3 por página.

actionViewAs e actionNotYet são temporárias.

As ações do template que enviam emails (repor palavra-passe, verificar email) 
saem por agora e voltam com a base de dados. 
Ficam guardadas no commit do passo 0.
*/

namespace frontend\controllers;

use frontend\models\LoginEmailForm;
use frontend\models\RecoverForm;
use frontend\models\RegisterForm;
use frontend\models\SampleData;
use Yii;
use yii\data\ArrayDataProvider;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\ErrorAction;

class SiteController extends Controller
{
    public function behaviors()
    {
        return [
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => ['not-yet' => ['post']],
            ],
        ];
    }

    public function actions()
    {
        return [
            'error' => ['class' => ErrorAction::class],
        ];
    }

    /** Página inicial: lista de eventos com filtros. */
    public function actionIndex($q = '', $category = '', $location = '', $date = '')
    {
        $events = array_filter(SampleData::events(), function ($e) use ($q, $category, $location, $date) {
            return $e['status'] === 'Publicado'
                && ($q === '' || mb_stripos($e['title'], $q) !== false)
                && ($category === '' || $e['category'] === $category)
                && ($location === '' || mb_stripos($e['location'], $location) !== false)
                && ($date === '' || $e['isoDate'] === $date);
        });

        $dataProvider = new ArrayDataProvider([
            'allModels' => array_values($events),
            'pagination' => ['pageSize' => 3],
        ]);

        return $this->render('index', [
            'dataProvider' => $dataProvider,
            'filters' => compact('q', 'category', 'location', 'date'),
        ]);
    }

    public function actionLogin()
    {
        $this->layout = 'auth';
        $model = new LoginEmailForm();

        if ($model->load(Yii::$app->request->post()) && $model->validate()) {
            Yii::$app->session->setFlash('info', 'Dados válidos. O login verdadeiro precisa da base de dados.');
        }

        return $this->render('login', ['model' => $model]);
    }

    public function actionSignup()
    {
        $this->layout = 'auth';
        $model = new RegisterForm();

        if ($model->load(Yii::$app->request->post()) && $model->validate()) {
            return $this->redirect(['check-email', 'email' => $model->email]);
        }

        return $this->render('signup', ['model' => $model]);
    }

    public function actionRequestPasswordReset()
    {
        $this->layout = 'auth';
        $model = new RecoverForm();

        if ($model->load(Yii::$app->request->post()) && $model->validate()) {
            Yii::$app->session->setFlash('info', 'O envio do link precisa da base de dados.');
        }

        return $this->render('recover', ['model' => $model]);
    }

    public function actionCheckEmail($email = 'ana.silva@email.pt')
    {
        $this->layout = 'auth';
        return $this->render('checkEmail', ['email' => $email]);
    }

    /** TEMPORÁRIO: troca o menu entre visitante, voluntário e empresa. */
    public function actionViewAs($role)
    {
        Yii::$app->session->set('role', $role);

        if ($role === 'company') {
            return $this->redirect(['company/dashboard']);
        }
        return $this->goHome();
    }

    /** TEMPORÁRIO: destino dos botões que ainda precisam da base de dados. */
    public function actionNotYet()
    {
        Yii::$app->session->setFlash('info', 'Este botão só faz alguma coisa quando houver base de dados.');
        return $this->redirect(Yii::$app->request->referrer ?: ['index']);
    }
}