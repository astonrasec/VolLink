<?php

/** @var yii\web\View $this */
/** @var frontend\models\LoginEmailForm $model */

use common\widgets\Alert;
use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;

$this->title = 'Entrar';
?>
<div class="row g-0 vl-split">
    <?= $this->render('_brand') ?>
    <div class="col-lg-6 d-flex align-items-center justify-content-center p-4">
        <div class="vl-card vl-form-card p-4">
            <h1 class="h4">Entrar</h1>
            <p class="small text-secondary">Bem-vindo de volta.</p>
            <?= Alert::widget() ?>

            <?php $form = ActiveForm::begin(['id' => 'login-form']); ?>
                <?= $form->field($model, 'email')->textInput(['placeholder' => 'ana.silva@email.pt']) ?>
                <?= $form->field($model, 'password')->passwordInput(['placeholder' => 'Introduz a tua palavra-passe']) ?>
                <div class="text-end mb-3 small">
                    <?= Html::a('Esqueci-me da palavra-passe', ['site/request-password-reset']) ?>
                </div>
                <?= Html::submitButton('Entrar', ['class' => 'btn btn-primary w-100']) ?>
            <?php ActiveForm::end(); ?>

            <p class="text-center small text-secondary mt-3 mb-0">
                Ainda não tens conta? <?= Html::a('Criar conta', ['site/signup']) ?>
            </p>
        </div>
    </div>
</div>