<?php

/** @var yii\web\View $this */
/** @var yii\data\ArrayDataProvider $events */
/** @var yii\data\ArrayDataProvider $pending */

use frontend\helpers\Ui;
use yii\grid\GridView;
use yii\helpers\Html;

$this->title = 'Dashboard';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h1 class="mb-1">Dashboard</h1>
        <p class="text-secondary mb-0">Visão geral da tua organização.</p>
    </div>
    <?= Html::a('<i class="bi bi-plus-lg"></i> Criar evento', ['event/create'], ['class' => 'btn btn-primary']) ?>
</div>

<div class="row row-cols-2 row-cols-lg-5 g-3 mb-4">
    <?= Ui::stat('Eventos ativos', '4', 'calendar-check') ?>
    <?= Ui::stat('Candidaturas pendentes', '6', 'clipboard') ?>
    <?= Ui::stat('Voluntários', '38', 'people') ?>
    <?= Ui::stat('Horas geradas', '124,5', 'clock') ?>
    <?= Ui::stat('Taxa de aprovação', '78%', 'graph-up-arrow') ?>
</div>

<div class="vl-card overflow-hidden mb-4">
    <h2 class="p-3 mb-0">Próximos eventos</h2>
    <?= GridView::widget([
        'dataProvider' => $events,
        'layout' => '{items}',
        'options' => ['class' => 'table-responsive'],
        'tableOptions' => ['class' => 'table vl-table mb-0'],
        'columns' => [
            ['attribute' => 'title', 'label' => 'Evento', 'enableSorting' => false],
            ['attribute' => 'date', 'label' => 'Data', 'enableSorting' => false],
            ['label' => 'Estado', 'format' => 'raw', 'value' => function ($e) {
                return Ui::badge($e['status']);
            }],
            ['attribute' => 'applications', 'label' => 'Candidaturas', 'enableSorting' => false],
            ['label' => 'Ação', 'format' => 'raw', 'value' => function ($e) {
                return Html::a('Gerir', ['event/manage', 'id' => $e['id']], ['class' => 'fw-semibold']);
            }],
        ],
    ]) ?>
</div>

<div class="vl-card overflow-hidden">
    <h2 class="p-3 mb-0">Candidaturas pendentes</h2>
    <?= GridView::widget([
        'dataProvider' => $pending,
        'layout' => '{items}',
        'options' => ['class' => 'table-responsive'],
        'tableOptions' => ['class' => 'table vl-table mb-0'],
        'columns' => [
            ['label' => 'Voluntário', 'format' => 'raw', 'value' => function ($v) {
                return Ui::avatar($v['name']) . ' <span class="ms-2">' . Html::encode($v['name']) . '</span>';
            }],
            ['attribute' => 'event', 'label' => 'Evento', 'enableSorting' => false],
            ['attribute' => 'date', 'label' => 'Data', 'enableSorting' => false],
            ['label' => 'Ações', 'format' => 'raw', 'value' => function () {
                return Html::a('Rejeitar', ['site/not-yet'], ['class' => 'btn btn-light btn-sm me-2', 'data-method' => 'post'])
                    . Html::a('Aprovar', ['site/not-yet'], ['class' => 'btn btn-primary btn-sm', 'data-method' => 'post']);
            }],
        ],
    ]) ?>
</div>