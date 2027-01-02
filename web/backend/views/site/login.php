<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var common\models\LoginForm $model */

use yii\bootstrap4\ActiveForm;
use yii\helpers\Html;

$this->title = 'Entrar no back-office';

$eye = '<div class="input-group-append"><button type="button" class="btn btn-outline-secondary" id="toggle-password"'
    . ' aria-label="Mostrar palavra-passe"><i class="fas fa-eye"></i></button></div>';

$this->registerJs(<<<JS
$('#toggle-password').on('click', function () {
    const input = $('#loginform-password');
    input.attr('type', input.attr('type') === 'password' ? 'text' : 'password');
});
JS);
?>
<div class="vl-login">
    <div class="vl-login-brand">
        <div class="d-flex align-items-center">
            <span class="h3 font-weight-bold mb-0">VolLink</span>
            <span class="vl-tag ml-3">Back-office</span>
        </div>
        <div>
            <h1 class="font-weight-bold">Gestão de voluntariado</h1>
            <p class="lead">Acesso reservado à equipa de administração.</p>
        </div>
        <small>VolLink · Back-office · <?= date('Y') ?></small>
    </div>

    <div class="vl-login-form">
        <div class="card">
            <div class="card-body p-5">
                <h2 class="h4 font-weight-bold"><?= Html::encode($this->title) ?></h2>
                <p class="text-muted">Use a conta de SysAdmin.</p>

                <?php $form = ActiveForm::begin(['id' => 'login-form']) ?>

                <?= $form->field($model, 'username')->input('email', ['placeholder' => 'admin@vollink.pt', 'autofocus' => true]) ?>

                <?= $form->field($model, 'password', [
                    'template' => '{label}<div class="input-group">{input}' . $eye . '</div>{error}',
                    'errorOptions' => ['class' => 'invalid-feedback d-block'],
                ])->passwordInput(['placeholder' => 'Introduza a palavra-passe']) ?>

                <?= Html::submitButton('Entrar', ['class' => 'btn btn-teal btn-block btn-lg']) ?>

                <?php ActiveForm::end() ?>

                <p class="text-muted text-center small mt-4 mb-0">
                    <i class="fas fa-shield-alt mr-1"></i> Acesso monitorizado.
                </p>
            </div>
        </div>
    </div>
</div>