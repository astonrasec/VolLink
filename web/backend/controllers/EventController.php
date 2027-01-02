<?php

declare(strict_types=1);

namespace backend\controllers;

use common\models\Event;
use Yii;
use yii\data\ActiveDataProvider;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\Response;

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
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'cancel' => ['POST'],
                    'archive' => ['POST'],
                ],
            ],
        ];
    }

    public function actionIndex(): string
    {
        $q = trim((string) Yii::$app->request->get('q', ''));
        $status = (string) Yii::$app->request->get('status', '');

        $query = Event::find()
            ->with(['creator.details', 'shifts', 'applications']) // evita uma consulta por linha
            ->andFilterWhere(['like', 'title', $q])
            ->andFilterWhere(['status' => $status])
            ->orderBy(['id' => SORT_ASC]);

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

    /** Moderação: cancela um evento publicado (RF-BO-02). */
    public function actionCancel(int $id): Response
    {
        $event = $this->findModel($id);

        if (!$event->canCancel()) {
            Yii::$app->session->setFlash('error', 'Só se cancelam eventos publicados.');
        } else {
            $event->status = Event::STATUS_CANCELLED;
            $event->save(false);
            Yii::$app->session->setFlash('success', 'Evento cancelado.');
        }

        return $this->redirect(['index']);
    }

    public function actionArchive(int $id): Response
    {
        $event = $this->findModel($id);

        if (!$event->canArchive()) {
            Yii::$app->session->setFlash('error', 'Este evento não pode ser arquivado.');
        } else {
            $event->status = Event::STATUS_ARCHIVED;
            $event->save(false);
            Yii::$app->session->setFlash('success', 'Evento arquivado.');
        }

        return $this->redirect(['index']);
    }

    protected function findModel(int $id): Event
    {
        $model = Event::findOne($id);

        if ($model === null) {
            throw new NotFoundHttpException('Evento não encontrado.');
        }

        return $model;
    }
}