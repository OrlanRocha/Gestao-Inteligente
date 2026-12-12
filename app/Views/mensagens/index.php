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

            <button
                type="button"
                class="gein-btn sm btn-reply-msg"
                data-msg="<?= htmlspecialchars(json_encode([
                    'id' => (int) $msg['id'],
                    'assunto' => (string) $msg['assunto'],
                    'remetente' => (string) $msg['remetente_nome'] . ' <' . (string) $msg['remetente_email'] . '>',
                    'mensagem' => (string) $msg['mensagem'],
                    'resposta' => (string) ($msg['resposta'] ?? ''),
                ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>"
            >
                <?= Icon::svg('chat'); ?> <?= empty($msg['resposta']) ? 'Responder' : 'Editar resposta'; ?>
            </button>
        </section>
    <?php endforeach; ?>
<?php endif; ?>

<script>
(() => {
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

    document.querySelectorAll('.btn-reply-msg').forEach((btn) => {
        btn.addEventListener('click', () => {
            const m = JSON.parse(btn.dataset.msg || '{}');
            const html = `
                <div class="gein-hint" style="margin-bottom:1rem; white-space:pre-line;">
                    <strong>Mensagem original:</strong><br>${esc(m.mensagem)}
                </div>
                <form method="post" action="/mensagens/${m.id}/responder" class="gein-form-stack">
                    <div>
                        <label for="side-resposta">Sua resposta</label>
                        <textarea id="side-resposta" name="resposta" rows="6" required placeholder="Escreva a resposta para o cliente...">${esc(m.resposta)}</textarea>
                    </div>
                    <div class="gein-inline" style="justify-content:flex-end; margin-top:0.5rem;">
                        <button type="button" class="gein-btn secondary" onclick="window.GeinSideModal.close()">Cancelar</button>
                        <button type="submit" class="gein-btn">Enviar resposta</button>
                    </div>
                </form>
            `;
            window.GeinSideModal.open({
                title: m.resposta ? 'Editar Resposta' : 'Responder Mensagem',
                subtitle: `${m.assunto} • ${m.remetente}`,
                html
            });
        });
    });

    document.querySelectorAll('.msg-del-form').forEach((form) => {
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const ok = await window.GeinModal.confirm('Excluir mensagem?', 'Deseja remover permanentemente esta mensagem?', 'Excluir', true);
            if (ok) form.submit();
        });
    });
})();
</script>
