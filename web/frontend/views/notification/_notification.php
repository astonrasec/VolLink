<?php

/** @var array $model uma notificação */

use yii\helpers\Html;
?>
<div class="d-flex gap-3 p-3 border-bottom" <?= $model['unread'] ? 'style="background: #f0fdfa"' : '' ?>>
    <span class="vl-icon"><i class="bi bi-<?= $model['icon'] ?>"></i></span>
    <div class="flex-grow-1">
        <div class="fw-semibold"><?= Html::encode($model['title']) ?></div>
        <div class="text-secondary small"><?= Html::encode($model['text']) ?></div>
        <div class="text-secondary small mt-1"><?= $model['when'] ?></div>
    </div>
    <?php if ($model['unread']): ?>
        <span class="text-success" title="Não lida">●</span>
    <?php endif ?>
</div>
