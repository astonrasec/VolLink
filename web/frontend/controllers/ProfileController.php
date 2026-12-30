<?php

namespace frontend\controllers;

use frontend\models\PasswordForm;
use frontend\models\ProfileForm;
use frontend\models\SampleData;
use Yii;
use yii\web\Controller;

class ProfileController extends Controller
{
    /** Perfil, histórico e alteração da palavra-passe. */
    public function actionIndex()
    {
        $passwordForm = new PasswordForm();

        if ($passwordForm->load(Yii::$app->request->post()) && $passwordForm->validate()) {
            Yii::$app->session->setFlash('info', 'Dados válidos. A alteração precisa da base de dados.');
            return $this->refresh();
        }

        return $this->render('index', [
            'history' => SampleData::history(),
            'passwordForm' => $passwordForm,
        ]);
    }

    public function actionUpdate()
    {
        $model = new ProfileForm();
        $model->name = 'Ana Silva';
        $model->skills = 'Primeiros socorros, Comunicação';
        $model->birthDate = '1998-04-12';

        if ($model->load(Yii::$app->request->post()) && $model->validate()) {
            Yii::$app->session->setFlash('info', 'Perfil válido. A gravação precisa da base de dados.');
            return $this->redirect(['index']);
        }

        return $this->render('update', ['model' => $model]);
    }
}