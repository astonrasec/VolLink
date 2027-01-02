<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var backend\models\UserSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

use backend\helpers\Ui;
use common\models\User;
use yii\bootstrap4\LinkPager;
use yii\grid\GridView;
use yii\helpers\Html;
use yii\widgets\DetailView;

$this->title = 'Utilizadores';
$this->params['subtitle'] = 'Gerir contas de voluntários e empresas';

$states = [User::STATUS_ACTIVE => 'Ativo', User::STATUS_INACTIVE => 'Inativo'];
$badge = fn (User $user) => Ui::badge($states[$user->status] ?? 'Eliminado');
?>
<div class="card">
    <div class="card-body">
        <?= Html::beginForm(['user/index'], 'get', ['class' => 'form-row']) ?>
        <div class="col-md-8">
            <?= Html::textInput('q', $searchModel->q, ['class' => 'form-control', 'placeholder' => 'Pesquisar por nome ou email']) ?>
        </div>
        <div class="col-md-2">
            <?= Html::dropDownList('status', $searchModel->status, $states, ['class' => 'form-control', 'prompt' => 'Todos']) ?>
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
            'emptyText' => 'Nenhum utilizador encontrado.',
            'tableOptions' => ['class' => 'table table-hover mb-0'],
            'pager' => ['class' => LinkPager::class],
            'columns' => [
                ['label' => 'Nome', 'format' => 'raw', 'value' => fn (User $user) => Ui::person($user->username)],
                'email:email:Email',
                // o tipo (voluntário/empresa) vem com a tabela de perfil
                ['label' => 'Tipo', 'value' => fn () => '—'],
                ['label' => 'Estado', 'format' => 'raw', 'value' => $badge],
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
    <?= $this->render('//layouts/_drawer', [
        'id' => 'user-' . $user->id,
        'header' => Ui::avatar($user->username)
            . '<div class="mr-auto ml-2"><h5 class="mb-0">' . Html::encode($user->username) . ' ' . $badge($user) . '</h5>'
            . '<small class="text-muted">' . Html::encode($user->email) . '</small></div>',
        'body' => DetailView::widget([
            'model' => $user,
            'options' => ['class' => 'table vl-detail'],
            'attributes' => [
                ['label' => 'Tipo', 'value' => '—'],
                ['label' => 'Data de registo', 'value' => date('d/m/Y', $user->created_at)],
                ['label' => 'Último login', 'value' => '—'],
                ['label' => 'Estado', 'format' => 'raw', 'value' => $badge($user)],
            ],
        ]),
        'footer' => Html::a('Eliminar', ['delete', 'id' => $user->id], [
                'class' => 'btn btn-link text-danger mr-auto',
                'data' => ['method' => 'post', 'confirm' => 'Eliminar este utilizador?'],
            ])
            . Html::a($user->status === User::STATUS_ACTIVE ? 'Desativar' : 'Ativar', ['toggle', 'id' => $user->id], [
                'class' => 'btn btn-outline-secondary',
                'data' => ['method' => 'post'],
            ])
            . Html::a('Suspender', ['site/not-yet'], ['class' => 'btn btn-danger', 'data' => ['method' => 'post']]),
    ]) ?>
<?php endforeach ?>