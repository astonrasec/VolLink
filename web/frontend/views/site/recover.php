<?php

/** @var yii\web\View $this */
/** @var frontend\models\RecoverForm $model */

use common\widgets\Alert;
use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;

$this->title = 'Recuperar palavra-passe';
?>
<div class="vl-split d-flex align-items-center justify-content-center p-4">
    <div class="vl-card vl-form-card p-4 text-center">
        <h1 class="h4">Recuperar palavra-passe</h1>
        <p class="small text-secondary">Indica o teu email e enviamos um link.</p>
        <?= Alert::widget() ?>

        <?php $form = ActiveForm::begin(['id' => 'recover-form']); ?>
            <?= $form->field($model, 'email')->textInput(['placeholder' => 'ana.silva@email.pt']) ?>
            <?= Html::submitButton('Enviar link', ['class' => 'btn btn-primary w-100']) ?>
        <?php ActiveForm::end(); ?>

        <?= Html::a('Voltar ao login', ['site/login'], ['class' => 'd-inline-block small mt-3']) ?>
    </div>
</div>