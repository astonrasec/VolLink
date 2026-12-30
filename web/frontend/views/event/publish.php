<?php

/** @var yii\web\View $this */

use yii\helpers\Html;

$this->title = 'Criar evento - Publicar';
?>
<div class="mx-auto" style="max-width: 50rem">
    <h1>Criar evento</h1>
    <?= $this->render('_steps', ['step' => 3]) ?>
    <div class="vl-card p-4">
        <h2>Tudo pronto?</h2>
        <p class="text-secondary">Depois de publicado, o evento fica visível para todos.</p>
        <div class="d-flex justify-content-between">
            <?= Html::a('Voltar', ['shifts'], ['class' => 'btn btn-light']) ?>
            <?= Html::a('Publicar evento', ['site/not-yet'], ['class' => 'btn btn-primary', 'data-method' => 'post']) ?>
        </div>
    </div>
</div>