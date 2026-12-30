<?php

/** @var yii\web\View $this */
/** @var frontend\models\ProfileForm $model */

use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;

$this->title = 'Editar perfil';
?>
<div class="mx-auto" style="max-width: 57rem">
    <h1>Editar perfil</h1>
    <p class="text-secondary">Atualiza os teus dados.</p>
    <div class="vl-card p-4">
        <?php $form = ActiveForm::begin(); ?>
            <?= $form->field($model, 'name') ?>
            <?= $form->field($model, 'skills') ?>
            <?= $form->field($model, 'birthDate')->input('date') ?>
            <div class="d-flex justify-content-end gap-2">
                <?= Html::a('Cancelar', ['index'], ['class' => 'btn btn-light']) ?>
                <?= Html::submitButton('Guardar alterações', ['class' => 'btn btn-primary']) ?>
            </div>
        <?php ActiveForm::end(); ?>
    </div>
</div>