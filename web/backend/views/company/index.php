<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var string $q */
/** @var string $status */

use backend\helpers\Ui;
use common\models\User;
use common\models\UserDetails;
use yii\bootstrap4\LinkPager;
use yii\grid\GridView;
use yii\helpers\Html;
use yii\widgets\DetailView;

$this->title = 'Empresas';
$this->params['subtitle'] = 'Validar organizações e consultar contas';

$states = ['PENDING' => 'PENDING', 'APPROVED' => 'APPROVED', 'REJECTED' => 'REJECTED', 'SUSPENDED' => 'SUSPENDED'];

$website = function (?string $url): string {
    if ($url === null || $url === '') {
        return '—';
    }
    $href = preg_match('#^https?://#i', $url) ? $url : 'https://' . $url;

    return Html::a(Html::encode($url), $href, ['target' => '_blank', 'rel' => 'noopener']);
};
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
                ['label' => 'Empresa', 'format' => 'raw', 'value' => fn (User $user) => Ui::person($user->name)],
                ['label' => 'Email', 'value' => 'email'],
                ['label' => 'Estado', 'format' => 'raw', 'value' => fn (User $user) => Ui::badge($user->details->account_status)],
                [
                    'label' => 'Ação',
                    'format' => 'raw',
                    'value' => fn (User $user) => Html::button('Ver', [
                        'class' => 'btn btn-outline-secondary btn-sm',
                        'data' => ['toggle' => 'modal', 'target' => '#company-' . $user->id],
                    ]),
                ],
            ],
        ]) ?>
    </div>
</div>

<?php foreach ($dataProvider->getModels() as $user) : ?>
    <?php
    $details = $user->details;
    $footer = '';

    if ($details->account_status === UserDetails::STATUS_PENDING) {
        $footer .= Html::a('Rejeitar', ['reject', 'id' => $user->id], ['class' => 'btn btn-danger']);
    }

    if (in_array($details->account_status, [UserDetails::STATUS_PENDING, UserDetails::STATUS_REJECTED], true)) {
        $footer .= Html::a('Validar', ['approve', 'id' => $user->id], [
            'class' => 'btn btn-teal',
            'data' => ['method' => 'post'],
        ]);
    }
    ?>
    <?= $this->render('//layouts/_drawer', [
        'id' => 'company-' . $user->id,
        'header' => Ui::avatar($user->name)
            . '<div class="mr-auto ml-2"><h5 class="mb-1">' . Html::encode($user->name) . '</h5>'
            . Ui::badge($details->account_status)
            . '<div class="small text-muted">' . Html::encode($user->email) . '</div></div>',
        'body' => '<h6 class="font-weight-bold">Informação da empresa</h6>'
            . '<p class="text-muted">' . Html::encode($details->description) . '</p>'
            . DetailView::widget([
                'model' => $user,
                'options' => ['class' => 'table vl-detail'],
                'attributes' => [
                    ['label' => 'Website', 'format' => 'raw', 'value' => $website($details->website)],
                    ['label' => 'Localização', 'value' => $details->location ?: '—'],
                    ['label' => 'Data de registo', 'value' => date('d/m/Y', $user->created_at)],
                    ['label' => 'Estado', 'format' => 'raw', 'value' => Ui::badge($details->account_status)],
                    [
                        'label' => 'Motivo',
                        'value' => $details->rejection_reason,
                        'visible' => $details->account_status === UserDetails::STATUS_REJECTED,
                    ],
                ],
            ]),
        'footer' => $footer,
    ]) ?>
<?php endforeach ?>
