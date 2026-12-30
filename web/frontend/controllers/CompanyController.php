<?php

namespace frontend\controllers;

use frontend\models\CompanyForm;
use frontend\models\SampleData;
use Yii;
use yii\data\ArrayDataProvider;
use yii\web\Controller;

class CompanyController extends Controller
{
    public function actionDashboard()
    {
        return $this->render('dashboard', [
            'events' => new ArrayDataProvider(['allModels' => SampleData::companyEvents()]),
            'pending' => new ArrayDataProvider(['allModels' => SampleData::volunteers()]),
        ]);
    }

    /** Perfil público da empresa. */
    public function actionView()
    {
        return $this->render('view', [
            'events' => new ArrayDataProvider(['allModels' => SampleData::companyEvents()]),
        ]);
    }

    public function actionUpdate()
    {
        $model = new CompanyForm();

        if ($model->load(Yii::$app->request->post()) && $model->validate()) {
            Yii::$app->session->setFlash('info', 'Perfil válido. A gravação precisa da base de dados.');
            return $this->redirect(['view']);
        }

        return $this->render('update', ['model' => $model]);
    }
}