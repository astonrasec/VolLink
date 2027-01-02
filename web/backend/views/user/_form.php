<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var backend\models\UserForm $model */
/** @var string $hint ajuda do campo da palavra-passe */

use common\models\UserDetails;
use yii\bootstrap4\ActiveForm;
use yii\helpers\Html;

?>
<div class="card">
    <div class="card-body">
        <?php $form = ActiveForm::begin(); ?>

        <?= $form->field($model, 'name')->textInput(['maxlength' => 100]) ?>
        <?= $form->field($model, 'email')->input('email') ?>
        <?= $form->field($model, 'account_type')->dropDownList(UserDetails::typeLabels()) ?>
        <?= $form->field($model, 'password')->passwordInput(['value' => ''])->hint($hint) ?>

        <?= Html::submitButton('Guardar', ['class' => 'btn btn-teal']) ?>
        <?= Html::a('Cancelar', ['index'], ['class' => 'btn btn-link']) ?>

        <?php ActiveForm::end(); ?>
    </div>
</div>