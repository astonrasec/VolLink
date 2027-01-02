<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var backend\models\RejectForm $model */
/** @var common\models\User $user */

use yii\bootstrap4\ActiveForm;
use yii\helpers\Html;

$this->title = 'Rejeitar empresa';
$this->params['subtitle'] = $user->name . ' (' . $user->email . ')';
?>
<div class="card">
    <div class="card-body">
        <?php $form = ActiveForm::begin(); ?>

        <?= $form->field($model, 'reason')->textarea(['rows' => 3, 'maxlength' => 255]) ?>

        <?= Html::submitButton('Rejeitar', ['class' => 'btn btn-danger']) ?>
        <?= Html::a('Cancelar', ['index'], ['class' => 'btn btn-link']) ?>

        <?php ActiveForm::end(); ?>
    </div>
</div>