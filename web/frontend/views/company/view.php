<?php

/** @var yii\web\View $this */
/** @var yii\data\ArrayDataProvider $events */

use common\widgets\Alert;
use frontend\helpers\Ui;
use yii\helpers\Html;
use yii\widgets\ListView;

$this->title = 'Associação Horizonte';
$this->params['fullWidth'] = true;
?>
<section class="vl-hero py-5">
    <div class="container d-flex flex-wrap align-items-center gap-4">
        <?= Ui::avatar('Associação Horizonte', 'vl-avatar-lg') ?>
        <div class="flex-grow-1">
            <h1 class="mb-1">Associação Horizonte</h1>
            <span class="small text-success"><i class="bi bi-patch-check"></i> Verificada</span>
        </div>
        <?php if (Yii::$app->session->get('role') === 'company'): ?>
            <?= Html::a('Editar perfil', ['update'], ['class' => 'btn btn-light']) ?>
        <?php endif ?>
    </div>
</section>

<div class="container py-4">
    <?= Alert::widget() ?>
    <div class="d-flex justify-content-between gap-3 border-bottom pb-4 mb-4">
        <div style="max-width: 45rem">
            <h2>Sobre</h2>
            <p class="text-secondary mb-2">A Associação Horizonte promove a inclusão social e o envolvimento da comunidade através de projetos de voluntariado.</p>
            <div class="small text-secondary">
                <span class="me-3"><i class="bi bi-globe"></i> www.horizonte.pt</span>
                <span><i class="bi bi-geo-alt"></i> Leiria</span>
            </div>
        </div>
        <div><?= Html::a('Website', 'https://www.horizonte.pt', ['class' => 'btn btn-light', 'target' => '_blank', 'rel' => 'noopener']) ?></div>
    </div>

    <h2>Eventos publicados</h2>
    <p class="text-secondary">Próximas oportunidades desta organização.</p>
    <?= ListView::widget([
        'dataProvider' => $events,
        'itemView' => '/event/_card',
        'layout' => '<div class="row g-4">{items}</div>',
        'itemOptions' => ['class' => 'col-md-6 col-lg-4'],
    ]) ?>
</div>