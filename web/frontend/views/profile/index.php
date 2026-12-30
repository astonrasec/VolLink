<?php

/** @var yii\web\View $this */
/** @var array $history */
/** @var frontend\models\PasswordForm $passwordForm */

use frontend\helpers\Ui;
use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;

$this->title = 'Perfil e histórico';
?>
<h1>Perfil e histórico</h1>
<p class="text-secondary">Consulta os teus dados e impacto.</p>

<div class="row g-4 mb-4">
    <div class="col-lg-4">
        <div class="vl-card p-4 text-center h-100">
            <?= Ui::avatar('Ana Silva', 'vl-avatar-lg') ?>
            <h2 class="mt-3 mb-0">Ana Silva</h2>
            <div class="text-secondary small">ana.silva@email.pt</div>
            <hr>
            <div class="text-start">
                <div class="small text-secondary">Competências</div>
                <div>Primeiros socorros, Comunicação</div>
                <hr>
                <div class="small text-secondary">Data de nascimento</div>
                <div>12/04/1998</div>
            </div>
            <?= Html::a('Editar perfil', ['update'], ['class' => 'btn btn-light mt-4']) ?>
        </div>
    </div>
    <div class="col-lg-8" id="historico">
        <div class="vl-card overflow-hidden h-100">
            <div class="vl-split-brand p-4 d-flex justify-content-between align-items-center">
                <div>
                    <div class="fw-semibold">Histórico</div>
                    <div class="small opacity-75">Total de voluntariado</div>
                </div>
                <div class="fs-1 fw-bold">12,5 h</div>
            </div>
            <div class="px-4">
                <?php foreach ($history as $item): ?>
                    <div class="d-flex align-items-center gap-3 py-3 border-bottom">
                        <span class="text-success">●</span>
                        <div class="flex-grow-1">
                            <div class="fw-semibold small"><?= Html::encode($item['title']) ?></div>
                            <div class="small text-secondary"><?= Html::encode($item['info']) ?></div>
                        </div>
                        <strong><?= $item['hours'] ?></strong>
                    </div>
                <?php endforeach ?>
            </div>
        </div>
    </div>
</div>

<div class="vl-card p-4">
    <h2>Segurança</h2>
    <?php $form = ActiveForm::begin(['id' => 'password-form']); ?>
    <div class="row g-3">
        <div class="col-md"><?= $form->field($passwordForm, 'current')->passwordInput(['placeholder' => 'Palavra-passe atual']) ?></div>
        <div class="col-md"><?= $form->field($passwordForm, 'new')->passwordInput(['placeholder' => 'Nova palavra-passe']) ?></div>
        <div class="col-md"><?= $form->field($passwordForm, 'repeat')->passwordInput(['placeholder' => 'Confirmar']) ?></div>
        <div class="col-md-auto pt-md-4 mt-md-4"><?= Html::submitButton('Guardar', ['class' => 'btn btn-primary']) ?></div>
    </div>
    <?php ActiveForm::end(); ?>
</div>