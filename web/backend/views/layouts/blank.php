<?php

 declare(strict_types=1);

 /** @var yii\web\View $this */
 /** @var string $content */

 use backend\assets\AppAsset;
 use yii\helpers\Html;

 AppAsset::register($this);
 $this->registerCsrfMetaTags();
 ?>
 <?php $this->beginPage() ?>
 <!DOCTYPE html>
 <html lang="<?= Yii::$app->language ?>">
 <head>
     <meta charset="<?= Yii::$app->charset ?>">
     <meta name="viewport" content="width=device-width, initial-scale=1">
     <title><?= Html::encode($this->title) ?> · VolLink</title>
     <?php $this->head() ?>
 </head>
 <body>
 <?php $this->beginBody() ?>
 <?= $content ?>
 <?php $this->endBody() ?>
 </body>
 </html>
 <?php $this->endPage();