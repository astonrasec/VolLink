<?php

namespace frontend\controllers;

use frontend\models\SampleData;
use yii\data\ArrayDataProvider;
use yii\web\Controller;

class NotificationController extends Controller
{
    public function actionIndex()
    {
        return $this->render('index', [
            'dataProvider' => new ArrayDataProvider(['allModels' => SampleData::notifications()]),
        ]);
    }
}