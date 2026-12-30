<?php

/** @var frontend\models\ShiftForm $shiftForm */

use frontend\models\SampleData;
?>
<?= $this->render('_shifts', ['shifts' => SampleData::shifts(), 'shiftForm' => $shiftForm]) ?>