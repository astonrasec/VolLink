<?php

declare(strict_types=1);

namespace backend\controllers;

use backend\models\SampleData;
use Yii;
use yii\data\ArrayDataProvider;
use yii\filters\AccessControl;
use yii\web\Controller;

class EventController extends Controller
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
        ];
    }

    public function actionIndex(): string
    {
        $q = trim((string) Yii::$app->request->get('q', ''));
        $status = (string) Yii::$app->request->get('status', '');

        $events = array_filter(SampleData::events(), function (array $e) use ($q, $status) {
            return ($q === '' || mb_stripos($e['title'], $q) !== false)
                && ($status === '' || $e['status'] === $status);
        });

        return $this->render('index', [
            'dataProvider' => new ArrayDataProvider([
                'allModels' => array_values($events),
                'pagination' => ['pageSize' => 10],
            ]),
            'q' => $q,
            'status' => $status,
        ]);
    }
}