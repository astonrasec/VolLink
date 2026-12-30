<?php

/** @var yii\web\View $this */
/** @var array $event */
/** @var array $shifts */

use frontend\helpers\Ui;
use yii\helpers\Html;

$this->title = $event['title'];
$role = Yii::$app->session->get('role', 'guest');
?>
<nav class="small mb-3">
    <?= Html::a('Eventos', ['site/index']) ?> <span class="text-secondary">&rsaquo; <?= Html::encode($event['title']) ?></span>
</nav>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="vl-card p-4">
            <span class="vl-badge vl-green"><?= Html::encode($event['category']) ?></span>
            <h1 class="display-6 fw-bold mt-3"><?= Html::encode($event['title']) ?></h1>
            <div class="d-flex align-items-center gap-3 mb-3">
                <?= Ui::avatar($event['company']) ?>
                <div>
                    <div class="fw-semibold"><?= Html::encode($event['company']) ?></div>
                    <?php if ($event['verified']): ?>
                        <span class="small text-success"><i class="bi bi-patch-check"></i> Verificada</span>
                    <?php endif ?>
                </div>
            </div>
            <div class="row border-top border-bottom py-3 mb-4 small">
                <div class="col-md-4"><div class="text-secondary"><i class="bi bi-calendar me-1"></i> Data e hora</div><strong><?= $event['date'] ?>, <?= $event['time'] ?></strong></div>
                <div class="col-md-4"><div class="text-secondary"><i class="bi bi-geo-alt me-1"></i> Localização</div><strong><?= Html::encode($event['location']) ?></strong></div>
                <div class="col-md-4"><div class="text-secondary"><i class="bi bi-people me-1"></i> Capacidade</div><strong><?= $event['places'] ?> vagas</strong></div>
            </div>
            <h2>Sobre o evento</h2>
            <p class="text-secondary">Uma atividade aberta à comunidade, com acompanhamento da organização e todo o material necessário disponibilizado no local.</p>
            <h2 class="mt-4">Turnos</h2>
            <?php foreach ($shifts as $shift): ?>
                <div class="vl-card p-3 mb-2 d-flex align-items-center gap-3">
                    <span class="vl-icon"><i class="bi bi-clock"></i></span>
                    <div class="flex-grow-1">
                        <div class="fw-semibold small"><?= Html::encode($shift['name']) ?></div>
                        <div class="small text-secondary"><?= $shift['time'] ?></div>
                    </div>
                    <span class="small text-secondary"><?= $shift['places'] ?> vagas</span>
                    <?php if ($role === 'volunteer'): ?>
                        <?= Html::a('Candidatar', ['site/not-yet'], ['class' => 'btn btn-primary btn-sm', 'data-method' => 'post']) ?>
                    <?php endif ?>
                </div>
            <?php endforeach ?>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="vl-card p-4 text-center">
            <div class="text-start">
                <div><span class="display-6 fw-bold"><?= $event['places'] ?></span> <span class="text-secondary">vagas</span></div>
                <div class="fw-semibold mt-2"><?= $event['applications'] ?> candidaturas</div>
                <div class="small text-secondary">Prazo: <?= $event['deadline'] ?></div>
            </div>
            <hr>
            <?php if ($role === 'guest'): ?>
                <?= Html::a('Entrar para me candidatar', ['site/login'], ['class' => 'btn btn-primary w-100']) ?>
            <?php elseif ($role === 'volunteer'): ?>
                <p class="small text-secondary">Escolhe um turno e carrega em "Candidatar".</p>
            <?php endif ?>
            <?= Html::a('Ver perfil da empresa', ['company/view'], ['class' => 'btn btn-link mt-2']) ?>
        </div>
    </div>
</div>