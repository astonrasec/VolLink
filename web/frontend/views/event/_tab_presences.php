<?php

/** @var yii\web\View $this */

use frontend\helpers\Ui;
use frontend\models\SampleData;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;

$shiftNames = ArrayHelper::getColumn(SampleData::shifts(), 'name');
?>
<?= Html::beginForm(['site/not-yet'], 'post') ?>
<div class="vl-card">
    <div class="p-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h2 class="mb-0">Presenças</h2>
            <span class="small text-secondary">As horas são registadas pelo coordenador.</span>
        </div>
        <label class="small">Turno
            <?= Html::dropDownList('shift', null, $shiftNames, ['class' => 'form-select']) ?>
        </label>
    </div>
    <div class="p-3">
        <span class="badge text-bg-light me-2 p-2">1 presente</span>
        <span class="badge text-bg-light p-2">4 horas totais</span>
        <?php foreach (SampleData::volunteers() as $i => $v): ?>
            <div class="vl-card p-3 my-3 d-flex flex-wrap align-items-center gap-3">
                <?= Ui::avatar($v['name']) ?>
                <div class="flex-grow-1">
                    <div class="fw-semibold"><?= Html::encode($v['name']) ?></div>
                    <div class="small text-secondary"><?= Html::encode($v['email']) ?></div>
                </div>
                <label><?= Html::checkbox("present[$i]", true, ['class' => 'form-check-input']) ?> Presente</label>
                <label class="small">Horas
                    <?= Html::input('number', "hours[$i]", $v['hours'], ['class' => 'form-control', 'min' => 0, 'step' => 0.5, 'style' => 'width: 7rem']) ?>
                </label>
            </div>
        <?php endforeach ?>
        <div class="text-end"><?= Html::submitButton('Confirmar presenças', ['class' => 'btn btn-primary']) ?></div>
    </div>
</div>
<?= Html::endForm() ?>