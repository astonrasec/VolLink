<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var string $q */
/** @var string $status */

use backend\helpers\Ui;
use common\models\Event;
use yii\bootstrap4\LinkPager;
use yii\grid\GridView;
use yii\helpers\Html;
use yii\widgets\DetailView;

$this->title = 'Eventos';
$this->params['subtitle'] = 'Consultar e moderar eventos da plataforma';

$when = fn (string $value) => date('d/m/Y, H:i', strtotime($value));
?>
<div class="card">
    <div class="card-body">
        <?= Html::beginForm(['event/index'], 'get', ['class' => 'form-row']) ?>
        <div class="col-md-8">
            <?= Html::textInput('q', $q, ['class' => 'form-control', 'placeholder' => 'Pesquisar evento']) ?>
        </div>
        <div class="col-md-2">
            <?= Html::dropDownList('status', $status, Event::statusLabels(), ['class' => 'form-control', 'prompt' => 'Todos']) ?>
        </div>
        <div class="col-md-2">
            <?= Html::submitButton('Filtrar', ['class' => 'btn btn-teal btn-block']) ?>
        </div>
        <?= Html::endForm() ?>
    </div>
</div>

<div class="card">
    <div class="card-body p-0 table-responsive">
        <?= GridView::widget([
            'dataProvider' => $dataProvider,
            'layout' => "{items}\n{summary}\n{pager}",
            'summary' => 'A mostrar {begin}–{end} de {totalCount}',
            'emptyText' => 'Nenhum evento encontrado.',
            'tableOptions' => ['class' => 'table table-hover mb-0'],
            'pager' => ['class' => LinkPager::class],
            'columns' => [
                ['label' => 'Evento', 'value' => 'title'],
                ['label' => 'Empresa', 'value' => fn (Event $event) => $event->creator->name],
                ['label' => 'Estado', 'format' => 'raw', 'value' => fn (Event $event) => Ui::badge($event->statusLabel)],
                ['label' => 'Data', 'value' => fn (Event $event) => date('d/m/Y', strtotime($event->start_time))],
                [
                    'label' => 'Ação',
                    'format' => 'raw',
                    'value' => fn (Event $event) => Html::button('Ver', [
                        'class' => 'btn btn-outline-secondary btn-sm',
                        'data' => ['toggle' => 'modal', 'target' => '#event-' . $event->id],
                    ]),
                ],
            ],
        ]) ?>
    </div>
</div>

<?php foreach ($dataProvider->getModels() as $event) : ?>
    <?php
    $shifts = '';
    foreach ($event->shifts as $shift) {
        $shifts .= '<div class="border rounded p-3 mb-2 d-flex justify-content-between align-items-center">'
            . '<div><strong>' . Html::encode($shift->name ?: 'Turno') . '</strong><div class="small text-muted">'
            . date('H:i', strtotime($shift->start_time)) . ' — ' . date('H:i', strtotime($shift->end_time))
            . '</div></div><span class="small text-muted">' . (int) $shift->capacity . ' vagas</span></div>';
    }

    $footer = '';
    if ($event->canArchive()) {
        $footer .= Html::a('Arquivar evento', ['archive', 'id' => $event->id], [
            'class' => 'btn btn-outline-secondary',
            'data' => ['method' => 'post', 'confirm' => 'Arquivar este evento?'],
        ]);
    }
    if ($event->canCancel()) {
        $footer .= Html::a('Cancelar evento', ['cancel', 'id' => $event->id], [
            'class' => 'btn btn-danger',
            'data' => ['method' => 'post', 'confirm' => 'Cancelar este evento?'],
        ]);
    }
    ?>
    <?= $this->render('//layouts/_drawer', [
        'id' => 'event-' . $event->id,
        'header' => '<div class="mr-auto"><h5 class="mb-0">' . Html::encode($event->title) . ' ' . Ui::badge($event->statusLabel) . '</h5>'
            . '<small class="text-muted">' . Html::encode($event->creator->name) . '</small></div>',
        'body' => '<h6 class="font-weight-bold">Descrição</h6>'
            . '<p class="text-muted">' . Html::encode($event->description) . '</p>'
            . DetailView::widget([
                'model' => $event,
                'options' => ['class' => 'table vl-detail'],
                'attributes' => [
                    ['label' => 'Categoria', 'value' => $event->category],
                    ['label' => 'Localização', 'value' => $event->location],
                    ['label' => 'Início', 'value' => $when($event->start_time)],
                    ['label' => 'Fim', 'value' => $when($event->end_time)],
                    ['label' => 'Prazo de candidatura', 'value' => date('d/m/Y', strtotime($event->application_deadline))],
                    ['label' => 'Capacidade', 'value' => $event->capacity . ' voluntários'],
                    ['label' => 'Candidaturas', 'value' => count($event->applications)],
                ],
            ])
            . '<h6 class="font-weight-bold">Turnos</h6>' . ($shifts ?: '<p class="text-muted">Sem turnos.</p>'),
        'footer' => $footer,
    ]) ?>
<?php endforeach ?>