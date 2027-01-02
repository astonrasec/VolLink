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

$this->title = 'Empresas';
$this->params['subtitle'] = 'Validar organizações e consultar contas';

$states = ['PENDING' => 'PENDING', 'APPROVED' => 'APPROVED', 'REJECTED' => 'REJECTED', 'SUSPENDED' => 'SUSPENDED'];
?>
<div class="card">
    <div class="card-body">
        <?= Html::beginForm(['company/index'], 'get', ['class' => 'form-row']) ?>
        <div class="col-md-8">
            <?= Html::textInput('q', $q, ['class' => 'form-control', 'placeholder' => 'Pesquisar empresa ou email']) ?>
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
            'emptyText' => 'Nenhuma empresa encontrada.',
            'tableOptions' => ['class' => 'table table-hover mb-0'],
            'pager' => ['class' => LinkPager::class],
            'columns' => [
                ['label' => 'Empresa', 'format' => 'raw', 'value' => fn ($m) => Ui::person($m['name'])],
                ['label' => 'Email', 'value' => 'email'],
                ['label' => 'Estado', 'format' => 'raw', 'value' => fn ($m) => Ui::badge($m['status'])],
                [
                    'label' => 'Ação',
                    'format' => 'raw',
                    'value' => fn ($m) => Html::button('Ver', [
                        'class' => 'btn btn-outline-secondary btn-sm',
                        'data' => ['toggle' => 'modal', 'target' => '#company-' . $m['id']],
                    ]),
                ],
            ],
        ]) ?>
    </div>
</div>

<?php foreach ($dataProvider->getModels() as $company) : ?>
    <?= $this->render('//layouts/_drawer', [
        'id' => 'company-' . $company['id'],
        'header' => Ui::avatar($company['name'])
            . '<div class="mr-auto ml-2"><h5 class="mb-1">' . Html::encode($company['name']) . '</h5>'
            . Ui::badge($company['status'])
            . '<div class="small text-muted">' . Html::encode($company['email']) . '</div></div>',
        'body' => '<h6 class="font-weight-bold">Informação da empresa</h6>'
            . '<p class="text-muted">' . Html::encode($company['description']) . '</p>'
            . DetailView::widget([
                'model' => $company,
                'options' => ['class' => 'table vl-detail'],
                'attributes' => [
                    ['label' => 'Website', 'format' => 'raw', 'value' => Html::a(Html::encode($company['website']), 'https://' . $company['website'], ['target' => '_blank', 'rel' => 'noopener'])],
                    ['label' => 'Localização', 'value' => $company['location']],
                    ['label' => 'Data de registo', 'value' => $company['date']],
                    ['label' => 'Estado', 'format' => 'raw', 'value' => Ui::badge($company['status'])],
                ],
            ]),
        'footer' => Html::a('Rejeitar', ['site/not-yet'], ['class' => 'btn btn-danger', 'data' => ['method' => 'post']])
            . Html::a('Validar', ['site/not-yet'], ['class' => 'btn btn-teal', 'data' => ['method' => 'post']]),
    ]) ?>
<?php endforeach ?>