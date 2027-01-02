<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var string $content */

use backend\assets\AppAsset;
use backend\helpers\Ui;
use hail812\adminlte\widgets\FlashAlert;
use hail812\adminlte\widgets\Menu;
use yii\helpers\Html;

AppAsset::register($this);
$this->registerCsrfMetaTags();

$controller = $this->context->id;
?>
<?php $this->beginPage() ?>
<!DOCTYPE html>
<html lang="<?= Yii::$app->language ?>">
<head>
    <meta charset="<?= Yii::$app->charset ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= Html::encode($this->title) ?> · VolLink Back-office</title>
    <?php $this->head() ?>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<?php $this->beginBody() ?>
<div class="wrapper">

    <nav class="main-header navbar navbar-expand navbar-white navbar-light">
        <a class="nav-link d-lg-none" data-widget="pushmenu" href="#" role="button"><i class="fas fa-bars"></i></a>
        <div class="px-2">
            <h1 class="h5 font-weight-bold mb-0"><?= Html::encode($this->title) ?></h1>
            <small class="text-muted"><?= Html::encode($this->params['subtitle'] ?? '') ?></small>
        </div>
        <div class="ml-auto d-flex align-items-center">
            <?= Ui::avatar('Sys Admin') ?>
            <div class="small d-none d-sm-block">
                <div class="font-weight-bold">Sys Admin</div>
                <div class="text-muted">Administrador</div>
            </div>
        </div>
    </nav>

    <aside class="main-sidebar sidebar-light-teal">
        <a href="<?= Yii::$app->homeUrl ?>" class="brand-link">
            <span class="brand-text font-weight-bold text-teal-vl ml-2">VolLink <small class="text-muted">Back-office</small></span>
        </a>
        <div class="sidebar">
            <nav class="mt-2">
                <?= Menu::widget([
                    'items' => [
                        ['label' => 'Dashboard', 'icon' => 'th-large', 'url' => ['/site/index'], 'active' => $controller === 'site'],
                        ['label' => 'Utilizadores', 'icon' => 'users', 'url' => ['/user/index'], 'active' => $controller === 'user'],
                        ['label' => 'Empresas', 'icon' => 'building', 'url' => ['/company/index'], 'active' => $controller === 'company'],
                        ['label' => 'Eventos', 'icon' => 'calendar-alt', 'url' => ['/event/index'], 'active' => $controller === 'event'],
                    ],
                ]) ?>
            </nav>
        </div>
        <div class="vl-sidebar-user d-flex align-items-center p-3">
            <?= Ui::avatar('Sys Admin') ?>
            <div class="small">
                <div class="font-weight-bold">Sys Admin</div>
                <?= Html::a('Sair', ['/site/logout'], ['data-method' => 'post', 'class' => 'text-muted']) ?>
            </div>
        </div>
    </aside>

    <div class="content-wrapper">
        <section class="content pt-3">
            <div class="container-fluid">
                <?= FlashAlert::widget() ?>
                <?= $content ?>
            </div>
        </section>
    </div>

</div>
<?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage();