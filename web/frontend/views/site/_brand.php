<?php

use yii\helpers\Html;
?>
<div class="col-lg-6 vl-split-brand d-none d-lg-flex flex-column justify-content-between p-5">
    <?= Html::a('VolLink', ['site/index'], ['class' => 'fs-4 fw-bold text-white']) ?>
    <div>
        <h2 class="display-5 fw-bold">Voluntariado que liga<br>pessoas e causas</h2>
        <p class="lead opacity-75">Encontra uma causa, candidata-te e acompanha o teu impacto.</p>
    </div>
    <div class="small opacity-75">VolLink · <?= date('Y') ?></div>
</div>