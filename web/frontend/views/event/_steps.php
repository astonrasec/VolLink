<?php

/** @var int $step passo atual (1, 2 ou 3) */
?>
<div class="d-flex justify-content-center align-items-center gap-3 mb-4 small">
    <?php foreach ([1 => 'Detalhes', 2 => 'Turnos', 3 => 'Publicar'] as $number => $label): ?>
        <span class="vl-avatar" <?= $number === $step ? 'style="background: var(--vl-teal); color: #fff"' : '' ?>><?= $number ?></span>
        <span class="fw-semibold"><?= $label ?></span>
        <?php if ($number < 3): ?><span class="flex-grow-1 border-top" style="max-width: 8rem"></span><?php endif ?>
    <?php endforeach ?>
</div>