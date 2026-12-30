<?php

/** @var array $shifts */
/** @var frontend\models\ShiftForm $shiftForm */

use yii\bootstrap5\ActiveForm;
use yii\data\ArrayDataProvider;
use yii\grid\GridView;
use yii\helpers\Html;
?>
<div class="vl-card overflow-hidden mb-3">
    <h2 class="p-3 mb-0">Turnos</h2>
    <?= GridView::widget([
        'dataProvider' => new ArrayDataProvider(['allModels' => $shifts]),
        'layout' => '{items}',
        'options' => ['class' => 'table-responsive'],
        'tableOptions' => ['class' => 'table vl-table mb-0'],
        'columns' => [
            ['attribute' => 'name', 'label' => 'Turno', 'enableSorting' => false],
            ['attribute' => 'time', 'label' => 'Horário', 'enableSorting' => false],
            ['attribute' => 'places', 'label' => 'Vagas', 'enableSorting' => false],
            ['label' => 'Ações', 'format' => 'raw', 'value' => function () {
                return Html::a('Remover', ['site/not-yet'], ['class' => 'btn btn-light btn-sm', 'data-method' => 'post']);
            }],
        ],
    ]) ?>
</div>

<div class="vl-card p-3">
    <h2>Adicionar turno</h2>
    <?php $form = ActiveForm::begin(['id' => 'shift-form']); ?>
        <div class="row g-3">
            <div class="col-md-4"><?= $form->field($shiftForm, 'name') ?></div>
            <div class="col-md-3"><?= $form->field($shiftForm, 'start')->input('time') ?></div>
            <div class="col-md-3"><?= $form->field($shiftForm, 'end')->input('time') ?></div>
            <div class="col-md-2"><?= $form->field($shiftForm, 'places')->input('number', ['min' => 1]) ?></div>
        </div>
        <?= Html::submitButton('Adicionar', ['class' => 'btn btn-primary']) ?>
    <?php ActiveForm::end(); ?>
</div>