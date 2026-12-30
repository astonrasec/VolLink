<?php

/** @var yii\web\View $this */
/** @var frontend\models\RegisterForm $model */

use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;

$this->title = 'Criar conta';

$types = [
    'volunteer' => ['Voluntário', 'Quero participar', 'person-heart'],
    'company' => ['Empresa', 'Quero organizar', 'building'],
];
?>
<div class="row g-0 vl-split">
    <?= $this->render('_brand') ?>
    <div class="col-lg-6 d-flex align-items-center justify-content-center p-4">
        <div class="vl-card vl-form-card p-4">
            <h1 class="h4">Criar conta</h1>
            <p class="small text-secondary">Escolhe como queres usar a VolLink.</p>

            <?php $form = ActiveForm::begin(['id' => 'signup-form']); ?>
                <div class="row g-2 mb-3">
                    <?php foreach ($types as $value => [$title, $text, $icon]): ?>
                        <div class="col-6">
                            <input type="radio" class="btn-check" name="RegisterForm[type]" id="type-<?= $value ?>"
                                   value="<?= $value ?>" <?= $model->type === $value ? 'checked' : '' ?>>
                            <label class="btn vl-type w-100 p-3" for="type-<?= $value ?>">
                                <i class="bi bi-<?= $icon ?>"></i>
                                <div><?= $title ?></div>
                                <div class="small fw-normal text-secondary"><?= $text ?></div>
                            </label>
                        </div>
                    <?php endforeach ?>
                </div>

                <?= $form->field($model, 'name')->textInput(['placeholder' => 'Nome completo']) ?>
                <?= $form->field($model, 'email')->textInput(['placeholder' => 'email@exemplo.pt']) ?>
                <div class="row g-2">
                    <div class="col-sm-6"><?= $form->field($model, 'password')->passwordInput(['placeholder' => 'Mínimo 8 caracteres']) ?></div>
                    <div class="col-sm-6"><?= $form->field($model, 'passwordRepeat')->passwordInput(['placeholder' => 'Repete a palavra-passe']) ?></div>
                </div>
                <div id="birth-date">
                    <?= $form->field($model, 'birthDate')->input('date') ?>
                </div>
                <?= $form->field($model, 'terms')->checkbox() ?>
                <?= Html::submitButton('Criar conta', ['class' => 'btn btn-primary w-100', 'id' => 'create-account']) ?>
            <?php ActiveForm::end(); ?>

            <p class="text-center small text-secondary mt-3 mb-0">
                Já tens conta? <?= Html::a('Entrar', ['site/login']) ?>
            </p>
        </div>
    </div>
</div>
<?php
// o botão só fica ativo com os termos aceites; a data de nascimento só aparece ao voluntário
$this->registerJs(<<<JS
function updateForm() {
    $('#create-account').prop('disabled', !$('#registerform-terms').is(':checked'));
    $('#birth-date').toggle($('#type-volunteer').is(':checked'));
}
$('#signup-form').on('change', 'input', updateForm);
updateForm();
JS);