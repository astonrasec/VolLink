<?php

/** @var yii\web\View $this */
/** @var yii\data\ArrayDataProvider $dataProvider */
/** @var array $filters */

use common\widgets\Alert;
use yii\helpers\Html;
use yii\widgets\ListView;

$this->title = 'Eventos';
$this->params['fullWidth'] = true;
$total = $dataProvider->getTotalCount();
?>
<?= Html::beginForm(['site/index'], 'get') ?>

<section class="vl-hero text-center py-5">
    <div class="container py-4">
        <h1 class="display-6 fw-bold">Encontra a tua próxima causa</h1>
        <p class="text-secondary">Eventos de voluntariado perto de ti.</p>
        <div class="vl-card p-2 d-flex gap-2 mx-auto mt-4" style="max-width: 40rem">
            <?= Html::textInput('q', $filters['q'], ['class' => 'form-control border-0', 'placeholder' => 'Pesquisar eventos', 'aria-label' => 'Pesquisar eventos']) ?>
            <?= Html::submitButton('Pesquisar', ['class' => 'btn btn-primary']) ?>
        </div>
    </div>
</section>

<div class="container pt-4">
    <?= Alert::widget() ?>

    <div class="vl-card p-3 mb-4">
        <div class="row g-3 align-items-end">
            <div class="col-md">
                <label class="form-label small" for="category">Categoria</label>
                <?= Html::dropDownList('category', $filters['category'],
                    ['Ambiente' => 'Ambiente', 'Social' => 'Social', 'Educação' => 'Educação'],
                    ['id' => 'category', 'class' => 'form-select', 'prompt' => 'Todas', 'onchange' => 'this.form.submit()']) ?>
            </div>
            <div class="col-md">
                <label class="form-label small" for="location">Localização</label>
                <?= Html::textInput('location', $filters['location'], ['id' => 'location', 'class' => 'form-control', 'placeholder' => 'Leiria']) ?>
            </div>
            <div class="col-md">
                <label class="form-label small" for="date">Data</label>
                <?= Html::input('date', 'date', $filters['date'], ['id' => 'date', 'class' => 'form-control', 'onchange' => 'this.form.submit()']) ?>
            </div>
            <div class="col-md-auto">
                <?= Html::a('Limpar', ['site/index'], ['class' => 'btn btn-link']) ?>
            </div>
        </div>
    </div>
</div>
<?= Html::endForm() ?>

<div class="container pb-4">
    <div class="d-flex justify-content-between align-items-end mb-3">
        <div>
            <h2 class="mb-0">Eventos disponíveis</h2>
            <span class="small text-secondary">Escolhe uma causa e participa.</span>
        </div>
        <span class="small text-secondary"><?= $total ?> <?= $total === 1 ? 'evento' : 'eventos' ?></span>
    </div>

    <?= ListView::widget([
        'dataProvider' => $dataProvider,
        'itemView' => '/event/_card',
        'layout' => "<div class=\"row g-4\">{items}</div>\n<div class=\"d-flex justify-content-center mt-4\">{pager}</div>",
        'itemOptions' => ['class' => 'col-md-6 col-lg-4'],
        'pager' => ['class' => \yii\bootstrap5\LinkPager::class],
        'emptyText' => 'Não há eventos com esses filtros.',
    ]) ?>
</div>