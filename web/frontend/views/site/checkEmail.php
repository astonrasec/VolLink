<?php

/** @var yii\web\View $this */
/** @var string $email */

use common\widgets\Alert;
use yii\helpers\Html;

$this->title = 'Confirma o teu email';
?>
<div class="vl-split d-flex align-items-center justify-content-center p-4">
    <div class="vl-card vl-form-card p-4 text-center">
        <h1 class="h4">Confirma o teu email</h1>
        <p class="small text-secondary">Enviámos um link para <?= Html::encode($email) ?>.</p>
        <?= Alert::widget() ?>
        <div class="my-3"><span class="vl-avatar vl-avatar-lg"><i class="bi bi-envelope-check fs-3"></i></span></div>
        <?= Html::a('Reenviar email', ['site/not-yet'], ['class' => 'btn btn-light w-100', 'data-method' => 'post']) ?>
        <?= Html::a('Voltar ao login', ['site/login'], ['class' => 'd-inline-block small mt-3']) ?>
        <div class="alert alert-info small mt-3 mb-0">A conta de empresa será validada pelo SysAdmin depois da confirmação.</div>
    </div>
</div>