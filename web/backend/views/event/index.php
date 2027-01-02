<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var yii\data\ArrayDataProvider $dataProvider */
/** @var string $q */
/** @var string $status */

use backend\helpers\Ui;
use yii\bootstrap4\LinkPager;
use yii\grid\GridView;
use yii\helpers\Html;
use yii\widgets\DetailView;

$this->title = 'Eventos';
$this->params['subtitle'] = 'Consultar e moderar eventos da plataforma';

$names = ['Publicado', 'Rascunho', 'Cancelado', 'Concluído', 'Arquivado'];
$states = array_combine($names, $names);
?>
<div class="card">
    <div class="card-body">
        <?= Html::beginForm(['event/index'], 'get', ['class' => 'form-row']) ?>
        <div class="col-md-8">
            <?= Html::textInput('q', $q, ['class' => 'form-control', 'placeholder' => 'Pesquisar evento']) ?>
        </div>
        <div class="col-md-2">
            <?= Html::dropDownList('status', $status, $states, ['class' => 'form-control', 'prompt' => 'Todos']) ?>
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
                ['label' => 'Empresa', 'value' => 'company'],
                ['label' => 'Estado', 'format' => 'raw', 'value' => fn ($m) => Ui::badge($m['status'])],
                ['label' => 'Data', 'value' => 'date'],
                [
                    'label' => 'Ação',
                    'format' => 'raw',
                    'value' => fn ($m) => Html::button('Ver', [
                        'class' => 'btn btn-outline-secondary btn-sm',
                        'data' => ['toggle' => 'modal', 'target' => '#event-' . $m['id']],
                    ]),
                ],
            ],
        ]) ?>
    </div>
</div>

<?php foreach ($dataProvider->getModels() as $event) : ?>
    <?= $this->render('//layouts/_drawer', [
        'id' => 'event-' . $event['id'],
        'header' => '<div class="mr-auto"><h5 class="mb-0">' . Html::encode($event['title']) . ' ' . Ui::badge($event['status']) . '</h5>'
            . '<small class="text-muted">' . Html::encode($event['company']) . '</small></div>',
        'body' => '<h6 class="font-weight-bold">Descrição</h6>'
            . '<p class="text-muted">Atividade de voluntariado aberta à comunidade, organizada por '
            . Html::encode($event['company']) . '.</p>'
            . DetailView::widget([
                'model' => $event,
                'options' => ['class' => 'table vl-detail'],
                'attributes' => [
                    ['label' => 'Categoria', 'value' => 'Apoio comunitário'],
                    ['label' => 'Localização', 'value' => 'Leiria'],
                    ['label' => 'Início', 'value' => $event['date'] . ', 09:00'],
                    ['label' => 'Fim', 'value' => $event['date'] . ', 13:00'],
                    ['label' => 'Prazo de candidatura', 'value' => '22/11/2026'],
                    ['label' => 'Capacidade', 'value' => '50 voluntários'],
                    ['label' => 'Candidaturas', 'value' => '42'],
                ],
            ])
            . '<h6 class="font-weight-bold">Turnos</h6>'
            . '<div class="border rounded p-3 d-flex justify-content-between align-items-center">'
            . '<div><strong>Turno da manhã</strong><div class="small text-muted">09:00 — 13:00</div></div>'
            . '<span class="small text-muted">24 vagas</span></div>',
        'footer' => Html::a('Arquivar evento', ['site/not-yet'], ['class' => 'btn btn-outline-secondary', 'data' => ['method' => 'post']])
            . Html::a('Cancelar evento', ['site/not-yet'], ['class' => 'btn btn-danger', 'data' => ['method' => 'post']]),
    ]) ?>
<?php endforeach ?>