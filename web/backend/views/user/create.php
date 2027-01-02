<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var backend\models\UserForm $model */

$this->title = 'Novo utilizador';
$this->params['subtitle'] = 'Criar uma conta';
?>
<?= $this->render('_form', ['model' => $model, 'hint' => 'Pelo menos 8 caracteres.']) ?>