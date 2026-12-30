<?php

/** @var yii\web\View $this */
/** @var yii\data\ArrayDataProvider $dataProvider */

use yii\helpers\Html;
use yii\widgets\ListView;

$this->title = 'Notificações';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
    <div>
        <h1 class="mb-1">Notificações</h1>
        <p class="text-secondary mb-0">Mantém-te a par das tuas candidaturas e eventos.</p>
    </div>
    <?= Html::a('Marcar todas como lidas', ['site/not-yet'], ['class' => 'btn btn-light', 'data-method' => 'post']) ?>
</div>

<div class="vl-card overflow-hidden">
    <?= ListView::widget([
        'dataProvider' => $dataProvider,
        'itemView' => '_notification',
        'layout' => '{items}',
        'emptyText' => 'Não tens notificações.',
    ]) ?>
</div>