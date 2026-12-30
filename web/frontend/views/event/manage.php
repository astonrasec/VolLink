<?php

/** @var yii\web\View $this */
/** @var array $event */
/** @var string $tab */
/** @var frontend\models\ShiftForm|null $shiftForm */

use frontend\helpers\Ui;
use yii\helpers\Html;

$this->title = 'Gerir ' . $event['title'];
$tabs = ['summary' => 'Resumo', 'shifts' => 'Turnos', 'submissions' => 'Candidaturas', 'presences' => 'Presenças', 'reports' => 'Relatório'];
?>
<nav class="small mb-2">
    <?= Html::a('Os meus eventos', ['mine']) ?> <span class="text-secondary">&rsaquo; <?= Html::encode($event['title']) ?></span>
</nav>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1><?= Html::encode($event['title']) ?></h1>
        <span class="small text-secondary"><?= Html::encode($event['company']) ?> ·</span> <?= Ui::badge($event['status']) ?>
    </div>
    <div class="d-flex gap-2">
        <?= Html::a('Editar', ['create'], ['class' => 'btn btn-light']) ?>
        <?= Html::a('Cancelar', ['site/not-yet'], ['class' => 'btn btn-danger', 'data' => ['method' => 'post', 'confirm' => 'Cancelar o evento?']]) ?>
        <?= Html::a('Concluir', ['site/not-yet'], ['class' => 'btn btn-primary', 'data-method' => 'post']) ?>
    </div>
</div>

<ul class="nav vl-tabs mb-4">
    <?php foreach ($tabs as $value => $label): ?>
        <li class="nav-item">
            <?= Html::a($label, ['manage', 'id' => $event['id'], 'tab' => $value], ['class' => 'nav-link' . ($tab === $value ? ' active' : '')]) ?>
        </li>
    <?php endforeach ?>
</ul>

<?= $this->render('_tab_' . $tab, ['event' => $event, 'shiftForm' => $shiftForm]) ?>