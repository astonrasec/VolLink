<?php

namespace frontend\controllers;

use frontend\models\SampleData;
use yii\data\ArrayDataProvider;
use yii\web\Controller;

class ApplicationController extends Controller
{
    /** "As minhas candidaturas" (voluntário). */
    public function actionIndex($status = '')
    {
        $applications = array_filter(SampleData::applications(), function ($a) use ($status) {
            return $status === '' || $a['status'] === $status;
        });

        return $this->render('index', [
            'dataProvider' => new ArrayDataProvider(['allModels' => array_values($applications)]),
            'status' => $status,
        ]);
    }
}