<?php

/** @var yii\web\View $this */
/** @var yii\data\ArrayDataProvider $dataProvider */
/** @var string $status */

use yii\helpers\Html;
use yii\widgets\ListView;

$this->title = 'As minhas candidaturas';
$tabs = ['' => 'Todas', 'Pendente' => 'Pendentes', 'Aprovada' => 'Aprovadas', 'Rejeitada' => 'Rejeitadas', 'Cancelada' => 'Canceladas'];
?>
<h1>As minhas candidaturas</h1>
<p class="text-secondary">Acompanha o estado das tuas candidaturas.</p>

<ul class="nav vl-tabs mb-4">
    <?php foreach ($tabs as $value => $label): ?>
        <li class="nav-item">
            <?= Html::a($label, ['index', 'status' => $value], ['class' => 'nav-link' . ($status === $value ? ' active' : '')]) ?>
        </li>
    <?php endforeach ?>
</ul>

<?= ListView::widget([
    'dataProvider' => $dataProvider,
    'itemView' => '_application',
    'layout' => '{items}',
    'emptyText' => 'Não há candidaturas neste estado.',
]) ?>