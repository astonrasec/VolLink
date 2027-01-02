<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var yii\data\ArrayDataProvider $companies */
/** @var yii\data\ArrayDataProvider $events */

use backend\helpers\Ui;
use hail812\adminlte\widgets\InfoBox;
use yii\grid\GridView;
use yii\helpers\Html;

$this->title = 'Dashboard';
$this->params['subtitle'] = 'Visão geral da plataforma';

// [texto, número, ícone, cor]
$stats = [
    ['Utilizadores', '128', 'fas fa-users', 'teal'],
    ['Empresas pendentes', '6', 'fas fa-clipboard-list', 'warning'],
    ['Eventos publicados', '24', 'fas fa-calendar-check', 'teal'],
    ['Candidaturas', '312', 'fas fa-check-square', 'teal'],
];
?>
<div class="row">
    <?php foreach ($stats as [$text, $number, $icon, $color]) : ?>
        <div class="col-md-6 col-xl-3">
            <?= InfoBox::widget([
                'text' => $text,
                'number' => $number,
                'icon' => $icon,
                'iconTheme' => $color,
                'options' => ['class' => 'info-box vl-stat'],
            ]) ?>
        </div>
    <?php endforeach ?>
</div>

<div class="card">
    <div class="card-header d-flex align-items-center">
        <h3 class="card-title">Empresas pendentes</h3>
        <?= Html::a('Ver todas <i class="fas fa-arrow-right"></i>', ['company/index'], ['class' => 'ml-auto']) ?>
    </div>
    <div class="card-body p-0 table-responsive">
        <?= GridView::widget([
            'dataProvider' => $companies,
            'summary' => '',
            'tableOptions' => ['class' => 'table mb-0'],
            'columns' => [
                ['label' => 'Empresa', 'format' => 'raw', 'value' => fn ($m) => Ui::person($m['name'])],
                ['label' => 'Email', 'value' => 'email'],
                ['label' => 'Data', 'value' => 'date'],
                ['label' => 'Estado', 'format' => 'raw', 'value' => fn ($m) => Ui::badge($m['status'])],
                [
                    'label' => 'Ação',
                    'format' => 'raw',
                    'value' => fn ($m) => Html::a('Validar', ['company/index', 'q' => $m['name']], ['class' => 'btn btn-outline-secondary btn-sm']),
                ],
            ],
        ]) ?>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex align-items-center">
        <h3 class="card-title">Eventos recentes</h3>
        <?= Html::a('Ver todos <i class="fas fa-arrow-right"></i>', ['event/index'], ['class' => 'ml-auto']) ?>
    </div>
    <div class="card-body p-0 table-responsive">
        <?= GridView::widget([
            'dataProvider' => $events,
            'summary' => '',
            'tableOptions' => ['class' => 'table mb-0'],
            'columns' => [
                ['label' => 'Evento', 'value' => 'title'],
                ['label' => 'Empresa', 'value' => 'company'],
                ['label' => 'Estado', 'format' => 'raw', 'value' => fn ($m) => Ui::badge($m['status'])],
                ['label' => 'Data', 'value' => 'date'],
                ['label' => 'Ação', 'format' => 'raw', 'value' => fn ($m) => Html::a('Ver', ['event/index', 'q' => $m['title']])],
            ],
        ]) ?>
    </div>
</div>