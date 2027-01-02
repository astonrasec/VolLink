<?php

declare(strict_types=1);

/** Painel de detalhe que abre à direita. */
/** @var string $id */
/** @var string $header HTML do cabeçalho */
/** @var string $body HTML do conteúdo */
/** @var string $footer HTML dos botões */
?>
<div class="modal fade vl-drawer" id="<?= $id ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <?= $header ?>
                <button type="button" class="close" data-dismiss="modal" aria-label="Fechar">&times;</button>
            </div>
            <div class="modal-body"><?= $body ?></div>
            <div class="modal-footer"><?= $footer ?></div>
        </div>
    </div>
</div>