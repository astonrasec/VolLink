<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var backend\models\SuspendForm $model */
/** @var common\models\User $user */

use yii\bootstrap4\ActiveForm;
use yii\helpers\Html;

$this->title = 'Suspender utilizador';
$this->params['subtitle'] = $user->name . ' (' . $user->email . ')';
?>
<div class="card">
    <div class="card-body">
        <?php $form = ActiveForm::begin(); ?>

        <?= $form->field($model, 'reason')->textarea(['rows' => 3, 'maxlength' => 255]) ?>
        <?= $form->field($model, 'days')->input('number', ['min' => 1, 'max' => 365]) ?>

        <?= Html::submitButton('Suspender', ['class' => 'btn btn-danger']) ?>
        <?= Html::a('Cancelar', ['index'], ['class' => 'btn btn-link']) ?>

        <?php ActiveForm::end(); ?>
    </div>
</div>