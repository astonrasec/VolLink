<?php

/** @var yii\web\View $this */
/** @var frontend\models\EventForm $model */

use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;

$this->title = 'Criar evento';
?>
<div class="mx-auto" style="max-width: 50rem">
    <h1 class="mb-1">Criar evento</h1>
    <p class="text-secondary">Preenche os detalhes e publica quando estiver pronto.</p>
    <?= $this->render('_steps', ['step' => 1]) ?>

    <div class="vl-card p-4">
        <?php $form = ActiveForm::begin(['id' => 'event-form']); ?>
            <?= $form->field($model, 'title')->textInput(['placeholder' => 'Nome do evento']) ?>
            <?= $form->field($model, 'description')->textarea(['rows' => 4, 'placeholder' => 'Descreve o objetivo e as atividades']) ?>
            <div class="row g-3">
                <div class="col-md-6"><?= $form->field($model, 'category')->dropDownList(['Ambiente' => 'Ambiente', 'Social' => 'Social', 'Educação' => 'Educação']) ?></div>
                <div class="col-md-6"><?= $form->field($model, 'location')->textInput(['placeholder' => 'Local do evento']) ?></div>
                <div class="col-md-6"><?= $form->field($model, 'startAt')->input('datetime-local') ?></div>
                <div class="col-md-6"><?= $form->field($model, 'endAt')->input('datetime-local') ?></div>
                <div class="col-md-6"><?= $form->field($model, 'deadline')->input('date') ?></div>
                <div class="col-md-6"><?= $form->field($model, 'capacity')->input('number', ['min' => 1, 'placeholder' => '50']) ?></div>
            </div>
            <?= $form->field($model, 'skills')->textInput(['placeholder' => 'Ex.: Comunicação, Primeiros socorros']) ?>
            <hr>
            <div class="d-flex justify-content-between">
                <?= Html::a('Voltar', ['mine'], ['class' => 'btn btn-light']) ?>
                <?= Html::submitButton('Continuar', ['class' => 'btn btn-primary']) ?>
            </div>
        <?php ActiveForm::end(); ?>
    </div>
</div>