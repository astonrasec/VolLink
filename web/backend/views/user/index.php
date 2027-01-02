<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var backend\models\UserSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

use backend\helpers\Ui;
use backend\models\UserSearch;
use common\models\User;
use common\models\UserDetails;
use yii\bootstrap4\LinkPager;
use yii\grid\GridView;
use yii\helpers\Html;
use yii\widgets\DetailView;

$this->title = 'Utilizadores';
$this->params['subtitle'] = 'Gerir contas de voluntários e empresas';

$type = fn (User $user) => UserDetails::typeLabels()[$user->details?->account_type] ?? '—';
$when = fn (?string $value) => $value === null ? '—' : date('d/m/Y H:i', strtotime($value));
?>
<div class="card">
    <div class="card-body">
        <?= Html::beginForm(['user/index'], 'get', ['class' => 'form-row']) ?>
        <div class="col-md-6">
            <?= Html::textInput('q', $searchModel->q, ['class' => 'form-control', 'placeholder' => 'Pesquisar por nome ou email']) ?>
        </div>
        <div class="col-md-2">
            <?= Html::dropDownList('state', $searchModel->state, UserSearch::states(), ['class' => 'form-control', 'prompt' => 'Todos']) ?>
        </div>
        <div class="col-md-2">
            <?= Html::submitButton('Filtrar', ['class' => 'btn btn-teal btn-block']) ?>
        </div>
        <div class="col-md-2">
            <?= Html::a('Novo utilizador', ['create'], ['class' => 'btn btn-outline-secondary btn-block']) ?>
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
            'emptyText' => 'Nenhum utilizador encontrado.',
            'tableOptions' => ['class' => 'table table-hover mb-0'],
            'pager' => ['class' => LinkPager::class],
            'columns' => [
                ['label' => 'Nome', 'format' => 'raw', 'value' => fn (User $user) => Ui::person($user->name)],
                ['label' => 'Email', 'value' => 'email'],
                ['label' => 'Tipo', 'value' => $type],
                ['label' => 'Estado', 'format' => 'raw', 'value' => fn (User $user) => Ui::badge($user->stateLabel)],
                [
                    'label' => 'Ação',
                    'format' => 'raw',
                    'value' => fn (User $user) => Html::button('Ver', [
                        'class' => 'btn btn-outline-secondary btn-sm',
                        'data' => ['toggle' => 'modal', 'target' => '#user-' . $user->id],
                    ]),
                ],
            ],
        ]) ?>
    </div>
</div>

<?php foreach ($dataProvider->getModels() as $user) : ?>
    <?php
    $suspended = $user->stateLabel === 'Suspenso';
    $footer = Html::a('Editar', ['update', 'id' => $user->id], ['class' => 'btn btn-outline-secondary']);

    if ($user->id !== Yii::$app->user->id) {
        $footer = Html::a('Eliminar', ['delete', 'id' => $user->id], [
                'class' => 'btn btn-link text-danger mr-auto',
                'data' => ['method' => 'post', 'confirm' => 'Eliminar este utilizador?'],
            ])
            . $footer
            . Html::a($user->status === User::STATUS_ACTIVE ? 'Desativar' : 'Ativar', ['toggle', 'id' => $user->id], [
                'class' => 'btn btn-outline-secondary',
                'data' => ['method' => 'post'],
            ])
            . ($suspended ? '' : Html::a('Suspender', ['suspend', 'id' => $user->id], ['class' => 'btn btn-danger']));
    }
    ?>
    <?= $this->render('//layouts/_drawer', [
        'id' => 'user-' . $user->id,
        'header' => Ui::avatar($user->name)
            . '<div class="mr-auto ml-2"><h5 class="mb-0">' . Html::encode($user->name) . ' ' . Ui::badge($user->stateLabel) . '</h5>'
            . '<small class="text-muted">' . Html::encode($user->email) . '</small></div>',
        'body' => DetailView::widget([
            'model' => $user,
            'options' => ['class' => 'table vl-detail'],
            'attributes' => [
                ['label' => 'Tipo', 'value' => $type($user)],
                ['label' => 'Data de registo', 'value' => date('d/m/Y', $user->created_at)],
                ['label' => 'Último login', 'value' => $when($user->details?->last_login_at)],
                ['label' => 'Estado', 'format' => 'raw', 'value' => Ui::badge($user->stateLabel)],
                ['label' => 'Motivo', 'value' => $user->details?->suspension_reason, 'visible' => $suspended],
                ['label' => 'Suspenso até', 'value' => $when($user->details?->suspended_until), 'visible' => $suspended],
            ],
        ]),
        'footer' => $footer,
    ]) ?>
<?php endforeach ?>