<?php

namespace frontend\controllers;

use frontend\models\EventForm;
use frontend\models\SampleData;
use frontend\models\ShiftForm;
use Yii;
use yii\data\ArrayDataProvider;
use yii\web\Controller;
use yii\web\NotFoundHttpException;

class EventController extends Controller
{
    /** Detalhe público do evento. */
    public function actionView($id)
    {
        return $this->render('view', [
            'event' => $this->findEvent($id),
            'shifts' => SampleData::shifts(),
        ]);
    }

    /** "Os meus eventos" (empresa). */
    public function actionMine($status = '')
    {
        $events = array_filter(SampleData::companyEvents(), function ($e) use ($status) {
            return $status === '' || $e['status'] === $status;
        });

        return $this->render('mine', [
            'dataProvider' => new ArrayDataProvider(['allModels' => array_values($events)]),
            'status' => $status,
        ]);
    }

    /** Criar evento, passo 1: detalhes. */
    public function actionCreate()
    {
        $model = new EventForm();

        if ($model->load(Yii::$app->request->post()) && $model->validate()) {
            return $this->redirect(['shifts']);
        }

        return $this->render('create', ['model' => $model]);
    }

    /** Criar evento, passo 2: turnos. */
    public function actionShifts()
    {
        return $this->render('shifts', [
            'shiftForm' => $this->handleShiftForm(),
            'shifts' => SampleData::shifts(),
        ]);
    }

    /** Criar evento, passo 3: publicar. */
    public function actionPublish()
    {
        return $this->render('publish');
    }

    public function actionManage($id, $tab = 'summary')
    {
        $tabs = ['summary', 'shifts', 'submissions', 'presences', 'reports'];
        if (!in_array($tab, $tabs)) {
            throw new NotFoundHttpException('Separador desconhecido.');
        }

        return $this->render('manage', [
            'event' => $this->findEvent($id),
            'tab' => $tab,
            'shiftForm' => $tab === 'shifts' ? $this->handleShiftForm() : null,
        ]);
    }

    private function handleShiftForm()
    {
        $model = new ShiftForm();

        if ($model->load(Yii::$app->request->post()) && $model->validate()) {
            Yii::$app->session->setFlash('info', 'Turno válido. A gravação precisa da base de dados.');
        }

        return $model;
    }

    private function findEvent($id)
    {
        $event = SampleData::event($id);
        if ($event === null) {
            throw new NotFoundHttpException('Evento não encontrado.');
        }
        return $event;
    }
}