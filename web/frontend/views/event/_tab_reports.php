<?php

/** @var yii\web\View $this */
/** @var array $event */

use frontend\helpers\Ui;
use frontend\models\SampleData;
use yii\data\ArrayDataProvider;
use yii\grid\GridView;
use yii\helpers\Html;
?>
<div class="row row-cols-2 row-cols-lg-4 g-3 mb-4">
    <?= Ui::stat('Candidaturas', $event['applications'], 'clipboard') ?>
    <?= Ui::stat('Aprovadas', 38, 'check-circle') ?>
    <?= Ui::stat('Presenças', 35, 'person-check') ?>
    <?= Ui::stat('Horas', '124,5', 'clock') ?>
</div>
<div class="vl-card overflow-hidden mb-3">
    <h2 class="p-3 mb-0">Resumo por turno</h2>
    <?= GridView::widget([
        'dataProvider' => new ArrayDataProvider(['allModels' => SampleData::shifts()]),
        'layout' => '{items}',
        'options' => ['class' => 'table-responsive'],
        'tableOptions' => ['class' => 'table vl-table mb-0'],
        'columns' => [
            ['attribute' => 'name', 'label' => 'Turno', 'enableSorting' => false],
            ['attribute' => 'places', 'label' => 'Vagas', 'enableSorting' => false],
            ['attribute' => 'present', 'label' => 'Presenças', 'enableSorting' => false],
            ['attribute' => 'hours', 'label' => 'Horas', 'enableSorting' => false],
        ],
    ]) ?>
</div>
<div class="text-end"><?= Html::a('Voltar ao evento', ['manage', 'id' => $event['id']], ['class' => 'btn btn-light']) ?></div>