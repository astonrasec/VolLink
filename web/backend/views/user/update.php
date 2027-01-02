<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var backend\models\UserForm $model */

$this->title = 'Editar utilizador';
$this->params['subtitle'] = $model->email;
?>
<?= $this->render('_form', ['model' => $model, 'hint' => 'Deixa vazio para manter a atual.']) ?>