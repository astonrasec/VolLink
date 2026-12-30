<?php

/** @var yii\web\View $this */
/** @var frontend\models\CompanyForm $model */

use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;

$this->title = 'Editar perfil público';
?>
<div class="mx-auto" style="max-width: 57rem">
    <h1>Editar perfil público</h1>
    <p class="text-secondary">Atualiza a informação visível para os voluntários.</p>
    <div class="vl-card p-4">
        <?php $form = ActiveForm::begin(); ?>
            <?= $form->field($model, 'name') ?>
            <?= $form->field($model, 'description')->textarea(['rows' => 4, 'placeholder' => 'Descreve a organização']) ?>
            <?= $form->field($model, 'website') ?>
            <?= $form->field($model, 'location') ?>
            <div class="d-flex justify-content-end gap-2">
                <?= Html::a('Cancelar', ['view'], ['class' => 'btn btn-light']) ?>
                <?= Html::submitButton('Guardar alterações', ['class' => 'btn btn-primary']) ?>
            </div>
        <?php ActiveForm::end(); ?>
    </div>
</div>