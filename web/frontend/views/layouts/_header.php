<?php

/** @var yii\web\View $this */

use frontend\helpers\Ui;
use yii\helpers\Html;
use yii\helpers\Url;

// TEMPORÁRIO: sem login a funcionar, o "papel" vem da sessão (links no rodapé).
$role = Yii::$app->session->get('role', 'guest');

$link = function ($label, $route, $badge = null) {
    $active = Yii::$app->controller->route === $route[0] ? ' active' : '';
    $html = Html::encode($label);
    if ($badge) {
        $html .= ' <span class="badge rounded-pill text-bg-danger align-top">' . $badge . '</span>';
    }
    return '<li class="nav-item">' . Html::a($html, $route, ['class' => 'nav-link' . $active]) . '</li>';
};
?>
<header class="vl-nav">
    <nav class="navbar navbar-expand-lg container py-3">
        <a class="vl-brand" href="<?= Url::home() ?>">VolLink</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu" aria-label="Menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="menu">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-3">
                <?php if ($role === 'guest'): ?>
                    <?= $link('Eventos', ['site/index']) ?>
                    <?= $link('Entrar', ['site/login']) ?>
                    <li class="nav-item"><?= Html::a('Criar conta', ['site/signup'], ['class' => 'btn btn-primary']) ?></li>
                <?php elseif ($role === 'volunteer'): ?>
                    <?= $link('Eventos', ['site/index']) ?>
                    <?= $link('As minhas candidaturas', ['application/index']) ?>
                    <?= $link('Notificações', ['notification/index'], 3) ?>
                    <li class="nav-item"><?= Ui::avatar('Ana Silva') ?></li>
                    <?= $link('Perfil', ['profile/index']) ?>
                    <?= $link('Histórico', ['profile/index', '#' => 'historico']) ?>
                    <?= $link('Sair', ['site/view-as', 'role' => 'guest']) ?>
                <?php else: ?>
                    <?= $link('Dashboard', ['company/dashboard']) ?>
                    <?= $link('Os meus eventos', ['event/mine']) ?>
                    <?= $link('Perfil público', ['company/view']) ?>
                    <?= $link('Notificações', ['notification/index'], 2) ?>
                    <li class="nav-item"><?= Ui::avatar('Associação Horizonte') ?></li>
                    <?= $link('Sair', ['site/view-as', 'role' => 'guest']) ?>
                    <li class="nav-item"><?= Html::a('<i class="bi bi-plus-lg"></i> Criar evento', ['event/create'], ['class' => 'btn btn-primary']) ?></li>
                <?php endif ?>
            </ul>
        </div>
    </nav>
</header>