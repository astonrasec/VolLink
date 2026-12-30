<?php

/** @var yii\web\View $this */
/** @var array $event */

use frontend\helpers\Ui;
use frontend\models\SampleData;
use yii\data\ArrayDataProvider;
use yii\grid\GridView;
use yii\helpers\Html;

$volunteers = SampleData::volunteers();
?>
<div class="vl-card overflow-hidden">
    <div class="p-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h2 class="mb-0">Candidaturas</h2>
            <span class="small text-secondary">Analisa as candidaturas ao evento.</span>
        </div>
        <label class="small">Estado
            <?= Html::dropDownList('estado', null, ['Pendente' => 'Pendentes', 'Aprovada' => 'Aprovadas', 'Rejeitada' => 'Rejeitadas'],
                ['class' => 'form-select', 'prompt' => 'Todas']) ?>
        </label>
    </div>
    <?= GridView::widget([
        'dataProvider' => new ArrayDataProvider(['allModels' => $volunteers]),
        'layout' => '{items}',
        'options' => ['class' => 'table-responsive'],
        'tableOptions' => ['class' => 'table vl-table mb-0'],
        'columns' => [
            ['label' => 'Voluntário', 'format' => 'raw', 'value' => function ($v) {
                return Ui::avatar($v['name']) . ' <span class="ms-2">' . Html::encode($v['name']) . '</span>';
            }],
            ['attribute' => 'email', 'label' => 'Email', 'enableSorting' => false],
            ['attribute' => 'skills', 'label' => 'Competências', 'enableSorting' => false],
            ['label' => 'Estado', 'format' => 'raw', 'value' => function ($v) {
                return Ui::badge($v['status']);
            }],
            ['label' => 'Ações', 'format' => 'raw', 'value' => function () {
                return Html::button('Decidir', ['class' => 'btn btn-light btn-sm', 'data-bs-toggle' => 'modal', 'data-bs-target' => '#decide']);
            }],
        ],
    ]) ?>
</div>

<!-- Janela "Aprovar ou rejeitar" (modal do Bootstrap) -->
<div class="modal fade" id="decide" tabindex="-1" aria-labelledby="decide-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title" id="decide-title">Aprovar ou rejeitar candidatura</h5>
                    <div class="small text-secondary">Confirma a decisão para esta candidatura.</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>
            <div class="modal-body">
                <div class="vl-card p-3 d-flex gap-3 align-items-center">
                    <span class="vl-icon"><i class="bi bi-calendar-event"></i></span>
                    <div>
                        <div class="fw-semibold"><?= Html::encode($volunteers[0]['name']) ?></div>
                        <div class="small text-secondary"><?= Html::encode($event['title']) ?> · <?= Html::encode($volunteers[0]['skills']) ?></div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <?= Html::a('Rejeitar', ['site/not-yet'], ['class' => 'btn btn-danger', 'data-method' => 'post']) ?>
                <?= Html::a('Aprovar', ['site/not-yet'], ['class' => 'btn btn-primary', 'data-method' => 'post']) ?>
            </div>
        </div>
    </div>
</div>