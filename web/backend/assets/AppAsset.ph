 <?php

 declare(strict_types=1);

 namespace backend\assets;

 use hail812\adminlte3\assets\AdminLteAsset;
 use hail812\adminlte3\assets\FontAwesomeAsset;
 use yii\web\AssetBundle;

 class AppAsset extends AssetBundle
 {
     public $basePath = '@webroot';
     public $baseUrl = '@web';
     public $css = [
         'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap',
         'css/site.css',
     ];
     public $depends = [
         FontAwesomeAsset::class,
         AdminLteAsset::class,
     ];
 }