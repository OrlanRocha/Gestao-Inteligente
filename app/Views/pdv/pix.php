<?php if (\App\Services\MercadoPagoService::habilitado() && \App\Core\Auth::canEdit('caixa')): ?>
    <form class="gein-form-stack pix-dinamico" method="post" action="/pos/<?= (int)$conta['id'] ?>/pix">
        <input type="hidden" name="csrf" value="<?= $csrfToken ?>">
        <?php if ($conta['pix_estado']): ?><input type="hidden" name="consulta" value="1"><?php endif ?>
        <div class="gein-inline">
            <?php if ($conta['pix_estado'] !== 'pendente'): ?>
                <label>E-mail do pagador para o Mercado Pago<input type="email" name="email" required></label>
            <?php endif ?>
            <button class="gein-btn" type="submit"><?= $conta['pix_estado'] ? 'Retomar Pix' : 'Gerar Pix do saldo' ?></button>
        </div>
        <output aria-live="polite"></output>
        <img hidden width="240" alt="QR Code Pix">
        <textarea hidden readonly aria-label="Pix Copia e Cola"></textarea>
        <p class="gein-muted">Mantenha a tela aberta até confirmar. Se sair, retome o Pix no mesmo pedido. Para desistir, cancele no provedor e consulte novamente.</p>
    </form>
<?php elseif ($conta['pix_estado']): ?>
    <p>Existe um Pix em aberto. Verifique a configuração do provedor e a permissão de caixa.</p>
<?php endif ?>
