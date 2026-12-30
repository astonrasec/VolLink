<?php

/** @var yii\web\View $this */
/** @var yii\data\ArrayDataProvider $dataProvider */
/** @var string $status */

use frontend\helpers\Ui;
use yii\grid\GridView;
use yii\helpers\Html;

$this->title = 'Os meus eventos';
$tabs = ['' => 'Todos', 'Rascunho' => 'Rascunho', 'Publicado' => 'Publicado', 'Cancelado' => 'Cancelado', 'Concluído' => 'Concluído', 'Arquivado' => 'Arquivado'];
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h1 class="mb-1">Os meus eventos</h1>
        <p class="text-secondary mb-0">Cria e gere os eventos da tua organização.</p>
    </div>
    <?= Html::a('<i class="bi bi-plus-lg"></i> Criar evento', ['create'], ['class' => 'btn btn-primary']) ?>
</div>

<ul class="nav vl-tabs mb-3">
    <?php foreach ($tabs as $value => $label): ?>
        <li class="nav-item">
            <?= Html::a($label, ['mine', 'status' => $value], ['class' => 'nav-link' . ($status === $value ? ' active' : '')]) ?>
        </li>
    <?php endforeach ?>
</ul>

<div class="vl-card overflow-hidden">
    <h2 class="p-3 mb-0">Eventos</h2>
    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'layout' => '{items}',
        'options' => ['class' => 'table-responsive'],
        'tableOptions' => ['class' => 'table vl-table mb-0'],
        'emptyText' => 'Não há eventos neste estado.',
        'columns' => [
            ['attribute' => 'title', 'label' => 'Evento', 'enableSorting' => false],
            ['attribute' => 'date', 'label' => 'Data', 'enableSorting' => false],
            ['label' => 'Estado', 'format' => 'raw', 'value' => function ($e) {
                return Ui::badge($e['status']);
            }],
            ['attribute' => 'applications', 'label' => 'Candidaturas', 'enableSorting' => false],
            ['label' => 'Ações', 'format' => 'raw', 'value' => function ($e) {
                return Html::a('Gerir', ['manage', 'id' => $e['id']], ['class' => 'fw-semibold me-3'])
                    . Html::a('Ver', ['view', 'id' => $e['id']], ['class' => 'btn btn-light btn-sm']);
            }],
        ],
    ]) ?>
</div>