<?php

/** @var yii\web\View $this */

use yii\helpers\Html;
?>
<footer class="bg-white border-top py-4 text-center text-secondary small">
    VolLink · <?= date('Y') ?>
    <!-- TEMPORÁRIO: apagar quando o login funcionar -->
    <div class="mt-2">
        Ver como:
        <?= Html::a('visitante', ['site/view-as', 'role' => 'guest']) ?> ·
        <?= Html::a('voluntário', ['site/view-as', 'role' => 'volunteer']) ?> ·
        <?= Html::a('empresa', ['site/view-as', 'role' => 'company']) ?>
    </div>
</footer>