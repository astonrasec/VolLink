<?php

/** @var array $event */

use frontend\helpers\Ui;
use frontend\models\SampleData;
?>
<div class="row row-cols-2 row-cols-lg-5 g-3">
    <?= Ui::stat('Data e hora', substr($event['date'], 0, 5), 'calendar') ?>
    <?= Ui::stat('Localização', $event['location'], 'geo-alt') ?>
    <?= Ui::stat('Capacidade', $event['places'], 'people') ?>
    <?= Ui::stat('Candidaturas', $event['applications'], 'clipboard') ?>
    <?= Ui::stat('Turnos', count(SampleData::shifts()), 'clock') ?>
</div>