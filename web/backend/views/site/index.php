<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var array<string, int|string> $totals */
/** @var yii\data\ActiveDataProvider $companies */
/** @var yii\data\ActiveDataProvider $events */

use backend\helpers\Ui;
use common\models\Event;
use common\models\User;
use hail812\adminlte\widgets\InfoBox;
use yii\grid\GridView;
use yii\helpers\Html;

$this->title = 'Dashboard';
$this->params['subtitle'] = 'Visão geral da plataforma';

// [texto, número, ícone, cor]
$stats = [
    ['Utilizadores', $totals['users'], 'fas fa-users', 'teal'],
    ['Empresas pendentes', $totals['pending'], 'fas fa-clipboard-list', 'warning'],
    ['Eventos publicados', $totals['events'], 'fas fa-calendar-check', 'teal'],
    ['Candidaturas', $totals['applications'], 'fas fa-check-square', 'teal'],
];
?>
<div class="row">
    <?php foreach ($stats as [$text, $number, $icon, $color]) : ?>
        <div class="col-md-6 col-xl-3">
            <?= InfoBox::widget([
                'text' => $text,
                'number' => (string) $number,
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
                ['label' => 'Empresa', 'format' => 'raw', 'value' => fn (User $user) => Ui::person($user->name)],
                ['label' => 'Email', 'value' => 'email'],
                ['label' => 'Data', 'value' => fn (User $user) => date('d/m/Y', $user->created_at)],
                ['label' => 'Estado', 'format' => 'raw', 'value' => fn (User $user) => Ui::badge($user->details->account_status)],
                [
                    'label' => 'Ação',
                    'format' => 'raw',
                    'value' => fn (User $user) => Html::a('Validar', ['company/index', 'q' => $user->email], ['class' => 'btn btn-outline-secondary btn-sm']),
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
                ['label' => 'Empresa', 'value' => fn (Event $event) => $event->creator->name],
                ['label' => 'Estado', 'format' => 'raw', 'value' => fn (Event $event) => Ui::badge($event->statusLabel)],
                ['label' => 'Data', 'value' => fn (Event $event) => date('d/m/Y', strtotime($event->start_time))],
                ['label' => 'Ação', 'format' => 'raw', 'value' => fn (Event $event) => Html::a('Ver', ['event/index', 'q' => $event->title])],
            ],
        ]) ?>
    </div>
</div>