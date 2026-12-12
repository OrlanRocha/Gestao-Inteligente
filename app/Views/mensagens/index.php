<?php use App\Core\Icon; ?>

<section class="gein-card" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem;">
    <div>
        <h2 style="margin:0;">Caixa de Mensagens</h2>
        <p class="gein-muted" style="margin:0.2rem 0 0 0;">
            Mensagens recebidas pelo formulário de contato da Página Inicial.
            <span class="gein-badge <?= ($naoLidas ?? 0) > 0 ? 'warning' : 'success'; ?>"><?= (int) ($naoLidas ?? 0); ?> não lidas</span>
        </p>
    </div>
    <div class="gein-inline">
        <a href="/mensagens" class="gein-btn sm <?= ($filtro ?? 'todas') !== 'nao_lidas' ? '' : 'secondary'; ?>">Todas</a>
        <a href="/mensagens?filtro=nao_lidas" class="gein-btn sm <?= ($filtro ?? '') === 'nao_lidas' ? '' : 'secondary'; ?>">Não lidas</a>
    </div>
</section>

<?php if (empty($mensagens)): ?>
    <section class="gein-card">
        <p class="gein-muted">Nenhuma mensagem encontrada.</p>
    </section>
<?php else: ?>
    <?php foreach ($mensagens as $msg): ?>
        <section class="gein-card" style="border-left: 4px solid <?= empty($msg['lida']) ? '#eab308' : '#3DBFA7'; ?>;">
            <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:0.75rem; margin-bottom:0.65rem;">
                <div>
                    <strong style="font-size:1.02rem;"><?= htmlspecialchars((string) $msg['assunto'], ENT_QUOTES, 'UTF-8'); ?></strong>
                    <span class="gein-badge <?= empty($msg['lida']) ? 'warning' : 'success'; ?>" style="margin-left:0.4rem;">
                        <?= empty($msg['lida']) ? 'Não lida' : 'Lida'; ?>
                    </span>
                    <div class="gein-muted" style="font-size:0.84rem; margin-top:0.2rem;">
                        De: <strong><?= htmlspecialchars((string) $msg['remetente_nome'], ENT_QUOTES, 'UTF-8'); ?></strong>
                        (&lt;<?= htmlspecialchars((string) $msg['remetente_email'], ENT_QUOTES, 'UTF-8'); ?>&gt;) &middot;
                        <?= htmlspecialchars((string) $msg['created_at'], ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                </div>
                <div class="gein-inline">
                    <form method="post" action="/mensagens/<?= (int) $msg['id']; ?>/lida" style="margin:0;">
                        <input type="hidden" name="lida" value="<?= empty($msg['lida']) ? '1' : '0'; ?>">
                        <button type="submit" class="gein-btn sm secondary">
                            <?= empty($msg['lida']) ? 'Marcar como lida' : 'Marcar não lida'; ?>
                        </button>
                    </form>
                    <form method="post" action="/mensagens/<?= (int) $msg['id']; ?>" class="msg-del-form" style="margin:0;">
                        <input type="hidden" name="_method" value="DELETE">
                        <button type="submit" class="gein-icon-btn delete" title="Excluir mensagem" aria-label="Excluir mensagem">
                            <?= Icon::svg('trash'); ?>
                        </button>
                    </form>
                </div>
            </div>

            <p style="margin: 0.4rem 0 0.9rem 0; white-space: pre-line;"><?= htmlspecialchars((string) $msg['mensagem'], ENT_QUOTES, 'UTF-8'); ?></p>

            <?php if (!empty($msg['resposta'])): ?>
                <div class="gein-hint" style="margin-bottom:0.75rem;">
                    <strong>Resposta registrada (<?= htmlspecialchars((string) ($msg['respondida_em'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>):</strong><br>
                    <?= nl2br(htmlspecialchars((string) $msg['resposta'], ENT_QUOTES, 'UTF-8')); ?>
                </div>
            <?php endif; ?>

            <details class="gein-edit-details">
                <summary class="gein-btn sm"><?= Icon::svg('chat'); ?> <?= empty($msg['resposta']) ? 'Responder' : 'Editar resposta'; ?></summary>
                <form method="post" action="/mensagens/<?= (int) $msg['id']; ?>/responder" class="gein-form" style="margin-top:0.65rem;">
                    <textarea name="resposta" rows="3" placeholder="Escreva sua resposta..." required><?= htmlspecialchars((string) ($msg['resposta'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></textarea>
                    <div>
                        <button type="submit" class="gein-btn sm">Salvar Resposta</button>
                    </div>
                </form>
            </details>
        </section>
    <?php endforeach; ?>
<?php endif; ?>

<script>
document.querySelectorAll('.msg-del-form').forEach((form) => {
    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const ok = await window.GeinModal.confirm('Excluir mensagem?', 'Deseja remover permanentemente esta mensagem?', 'Excluir', true);
        if (ok) form.submit();
    });
});
</script>
