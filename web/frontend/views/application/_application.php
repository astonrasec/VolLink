<?php

/** @var array $model uma candidatura */

use frontend\helpers\Ui;
use yii\helpers\Html;
?>
<div class="vl-card p-3 mb-3 d-flex flex-wrap align-items-center gap-3">
    <div class="flex-grow-1">
        <div><?= Html::encode($model['title']) ?></div>
        <div class="small text-secondary"><?= Html::encode($model['company']) ?> · <?= $model['date'] ?></div>
    </div>
    <?= Ui::badge($model['status']) ?>
    <?= Html::a('Ver evento', ['event/view', 'id' => $model['eventId']], ['class' => 'btn btn-link']) ?>
    <?php if (in_array($model['status'], ['Aprovada', 'Pendente'])): ?>
        <?= Html::a('Cancelar', ['site/not-yet'], [
            'class' => 'btn btn-light',
            'data' => ['method' => 'post', 'confirm' => 'Cancelar esta candidatura?'],
        ]) ?>
    <?php endif ?>
</div>