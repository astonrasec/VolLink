<?php

/** @var yii\web\View $this */
/** @var array $model um evento */

use frontend\helpers\Ui;
use frontend\models\SampleData;
use yii\helpers\Html;

$styles = [
    'Ambiente' => ['vl-ambiente', 'tree'],
    'Social' => ['vl-social', 'people'],
    'Educação' => ['vl-educacao', 'mortarboard'],
];
[$class, $icon] = $styles[$model['category']];

// o voluntário vê o estado da sua candidatura no cartão
$myStatus = null;
if (Yii::$app->session->get('role') === 'volunteer') {
    foreach (SampleData::applications() as $application) {
        if ($application['eventId'] == $model['id']) {
            $myStatus = $application['status'];
        }
    }
}
?>
<div class="vl-card overflow-hidden h-100">
    <div class="vl-card-head <?= $class ?>">
        <i class="bi bi-<?= $icon ?> me-2"></i><?= Html::encode($model['category']) ?>
    </div>
    <div class="p-3">
        <?php if ($myStatus): ?>
            <div class="mb-2"><?= Ui::badge($myStatus) ?></div>
        <?php endif ?>
        <h3 class="h5 fw-semibold mb-1"><?= Html::encode($model['title']) ?></h3>
        <div class="small text-secondary mb-3">
            <?= Html::encode($model['company']) ?>
            <?php if ($model['verified']): ?>
                <span class="text-success ms-1"><i class="bi bi-patch-check"></i> Verificada</span>
            <?php endif ?>
        </div>
        <div class="small text-secondary">
            <div class="mb-1"><i class="bi bi-calendar me-2"></i><?= $model['date'] ?> · <?= $model['time'] ?></div>
            <div class="mb-1"><i class="bi bi-geo-alt me-2"></i><?= Html::encode($model['location']) ?></div>
            <div class="mb-3"><i class="bi bi-people me-2"></i><?= $model['places'] ?> vagas</div>
        </div>
        <?= Html::a('Ver evento', ['event/view', 'id' => $model['id']], ['class' => 'btn btn-light w-100']) ?>
    </div>
</div>