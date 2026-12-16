<?php use App\Core\Auth; use App\Core\Icon; ?>
<section class="gein-card" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem;">
    <div>
        <h2 style="margin-bottom:0.25rem;">Central de Notificações</h2>
        <p class="gein-muted" style="margin:0;">Acompanhe em tempo real alertas de pedidos, delivery, cozinha (KDS), estoque e comunicados internos.</p>
    </div>
    <div class="gein-inline" style="flex-wrap:wrap;">
        <?php if (!empty($naoLidas)): ?>
            <form method="post" action="/notificacoes/ler-todas">
                <button type="submit" class="gein-btn sm secondary"><?= Icon::svg('check-square'); ?> Marcar todas como lidas</button>
            </form>
        <?php endif; ?>
        <?php if (Auth::canEdit('mensagens')): ?>
        <button type="button" class="gein-btn sm" id="btn-nova-notif"><?= Icon::svg('plus'); ?> Novo Aviso Interno</button>
        <?php endif; ?>
        <?php if (Auth::can('integracoes')): ?>
            <a href="/integracoes" class="gein-btn sm secondary"><?= Icon::svg('settings'); ?> E-mail &amp; WhatsApp</a>
        <?php endif; ?>
    </div>
</section>

<div class="gein-tabs" role="tablist">
    <button type="button" class="gein-tab-btn active" role="tab" data-tab-target="notif-tab-nao-lidas">
        <?= Icon::svg('bell'); ?> Não Lidas
        <span class="gein-tab-count"><?= count($naoLidas ?? []); ?></span>
    </button>
    <button type="button" class="gein-tab-btn" role="tab" data-tab-target="notif-tab-todas">
        <?= Icon::svg('list'); ?> Todas as Notificações
        <span class="gein-tab-count"><?= count($todas ?? []); ?></span>
    </button>
</div>

<?php
$renderLista = static function (array $lista): void {
    if (empty($lista)) {
        echo '<p class="gein-muted">Nenhuma notificação por aqui.</p>';
        return;
    }
    echo '<div style="display:flex; flex-direction:column; gap:0.65rem;">';
    foreach ($lista as $n) {
        $lida = !empty($n['lida']);
        $tipo = (string) ($n['tipo'] ?? 'sistema');
        $badge = match ($tipo) {
            'pedido' => 'info',
            'delivery' => 'warning',
            'kds' => 'success',
            'estoque' => 'danger',
            default => 'info',
        };
        ?>
        <div class="gein-notif-row <?= $lida ? 'is-read' : 'is-unread'; ?>">
            <div style="flex:1; min-width:0;">
                <div class="gein-inline" style="gap:0.5rem; margin-bottom:0.2rem; flex-wrap:wrap;">
                    <span class="gein-badge <?= $badge; ?>"><?= htmlspecialchars(strtoupper($tipo), ENT_QUOTES, 'UTF-8'); ?></span>
                    <strong><?= htmlspecialchars((string) $n['titulo'], ENT_QUOTES, 'UTF-8'); ?></strong>
                    <?php if (!$lida): ?>
                        <span class="gein-badge danger" style="font-size:0.68rem;">Nova</span>
                    <?php endif; ?>
                </div>
                <p style="margin:0.15rem 0 0.25rem; font-size:0.88rem;"><?= htmlspecialchars((string) $n['mensagem'], ENT_QUOTES, 'UTF-8'); ?></p>
                <small class="gein-muted"><?= htmlspecialchars((string) $n['created_at'], ENT_QUOTES, 'UTF-8'); ?></small>
            </div>
            <div class="gein-inline" style="flex-shrink:0;">
                <?php if (!empty($n['link'])): ?>
                    <a href="<?= htmlspecialchars((string) $n['link'], ENT_QUOTES, 'UTF-8'); ?>" class="gein-btn sm secondary">Abrir</a>
                <?php endif; ?>
                <?php if (!$lida): ?>
                    <form method="post" action="/notificacoes/<?= (int) $n['id']; ?>/lida">
                        <button type="submit" class="gein-btn sm">Lida</button>
                    </form>
                <?php endif; ?>
                <form method="post" action="/notificacoes/<?= (int) $n['id']; ?>" data-confirm="Remover esta notificação?" data-confirm-title="Excluir notificação?" data-confirm-btn="Excluir">
                    <input type="hidden" name="_method" value="DELETE">
                    <button type="submit" class="gein-icon-btn delete" title="Excluir"><?= Icon::svg('trash'); ?></button>
                </form>
            </div>
        </div>
        <?php
    }
    echo '</div>';
};
?>

<section class="gein-card gein-tab-panel active" id="notif-tab-nao-lidas">
    <h3 style="margin-top:0;">Notificações Não Lidas (<?= count($naoLidas ?? []); ?>)</h3>
    <?php $renderLista($naoLidas ?? []); ?>
</section>

<section class="gein-card gein-tab-panel" id="notif-tab-todas">
    <h3 style="margin-top:0;">Histórico Completo (<?= count($todas ?? []); ?>)</h3>
    <?php $renderLista($todas ?? []); ?>
</section>

<script>
(() => {
    document.getElementById('btn-nova-notif')?.addEventListener('click', () => {
        window.GeinSideModal.open({
            title: 'Publicar Aviso Interno',
            subtitle: 'Aparece em tempo real no sininho de toda a equipe',
            html: `
                <form method="post" action="/notificacoes" class="gein-form-stack">
                    <div>
                        <label for="nn-tipo">Categoria</label>
                        <select id="nn-tipo" name="tipo">
                            <option value="sistema">Sistema / Aviso Geral</option>
                            <option value="pedido">Pedido / POS</option>
                            <option value="delivery">Delivery</option>
                            <option value="kds">Cozinha (KDS)</option>
                            <option value="estoque">Estoque</option>
                        </select>
                    </div>
                    <div>
                        <label for="nn-titulo">Título *</label>
                        <input id="nn-titulo" type="text" name="titulo" required placeholder="Ex: Promoção relâmpago ativa hoje">
                    </div>
                    <div>
                        <label for="nn-msg">Mensagem *</label>
                        <textarea id="nn-msg" name="mensagem" rows="4" required placeholder="Detalhes do aviso para a equipe..."></textarea>
                    </div>
                    <div>
                        <label for="nn-link">Link de destino (opcional)</label>
                        <input id="nn-link" type="text" name="link" placeholder="Ex: /pos, /delivery, /estoque">
                    </div>
                    <div class="gein-inline" style="justify-content:flex-end; margin-top:0.5rem;">
                        <button type="button" class="gein-btn secondary" onclick="window.GeinSideModal.close()">Cancelar</button>
                        <button type="submit" class="gein-btn">Publicar Aviso</button>
                    </div>
                </form>
            `
        });
    });
})();
</script>
