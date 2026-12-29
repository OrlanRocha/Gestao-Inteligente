<?php
use App\Core\Icon;

$totalAtivos = 0;
$totalUsos = 0;
foreach (($cupons ?? []) as $c) {
    if (!empty($c['ativo'])) $totalAtivos++;
    $totalUsos += (int) ($c['usos_atuais'] ?? 0);
}
?>

<div class="gein-header-row" style="display:flex; justify-content:space-between; align-items:center; gap:0.75rem; flex-wrap:wrap; margin-bottom:1rem;">
    <div>
        <h2 style="margin:0;">Cupons de Desconto &amp; Promoções</h2>
        <p class="gein-muted" style="margin:0.15rem 0 0; font-size:0.86rem;">
            Crie códigos promocionais de desconto (%, R$ ou Frete Grátis) válidos no Cardápio Online (/loja).
        </p>
    </div>
    <button type="button" class="gein-btn" id="btn-novo-cupom">
        <?= Icon::svg('plus'); ?> Novo Cupom
    </button>
</div>

<div class="grid-5" style="margin-bottom:1rem;">
    <div class="gein-kpi"><span class="gein-kpi-label">Total de Cupons</span><strong class="gein-kpi-val"><?= count($cupons ?? []); ?></strong></div>
    <div class="gein-kpi"><span class="gein-kpi-label">Cupons Ativos</span><strong class="gein-kpi-val" style="color:var(--gein-green-active);"><?= $totalAtivos; ?></strong></div>
    <div class="gein-kpi"><span class="gein-kpi-label">Usos Registrados</span><strong class="gein-kpi-val"><?= $totalUsos; ?></strong></div>
</div>

<section class="gein-card">
    <div class="gein-table-wrap">
        <table class="gein-table">
            <thead>
                <tr>
                    <th>Código</th>
                    <th>Descrição</th>
                    <th>Tipo / Benefício</th>
                    <th>Pedido Mínimo</th>
                    <th>Usos</th>
                    <th>Validade</th>
                    <th>Status</th>
                    <th style="text-align:right;">Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($cupons)): ?>
                    <tr><td colspan="8" class="gein-muted" style="text-align:center; padding:1.5rem;">Nenhum cupom cadastrado ainda.</td></tr>
                <?php else: ?>
                    <?php foreach ($cupons as $c): ?>
                        <?php
                            $tipo = (string) ($c['tipo'] ?? 'percentual');
                            $beneficio = match ($tipo) {
                                'percentual' => number_format((float) $c['valor'], 0, ',', '.') . '% OFF',
                                'fixo' => 'R$ ' . number_format((float) $c['valor'], 2, ',', '.') . ' OFF',
                                default => 'Frete Grátis',
                            };
                            $limiteTxt = (int) ($c['limite_usos'] ?? 0) > 0 ? (int) $c['limite_usos'] : '∞';
                        ?>
                        <tr>
                            <td><code style="font-weight:800; font-size:0.9rem;"><?= htmlspecialchars((string) $c['codigo'], ENT_QUOTES, 'UTF-8'); ?></code></td>
                            <td><?= htmlspecialchars((string) $c['descricao'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><span class="gein-badge info"><?= htmlspecialchars($beneficio, ENT_QUOTES, 'UTF-8'); ?></span></td>
                            <td>R$ <?= number_format((float) ($c['pedido_minimo'] ?? 0), 2, ',', '.'); ?></td>
                            <td><?= (int) ($c['usos_atuais'] ?? 0); ?> / <?= $limiteTxt; ?></td>
                            <td><?= !empty($c['validade']) ? htmlspecialchars(date('d/m/Y', strtotime((string) $c['validade'])), ENT_QUOTES, 'UTF-8') : 'Sem validade'; ?></td>
                            <td>
                                <form method="post" action="/cupons/<?= (int) $c['id']; ?>/toggle" style="display:inline;">
                                    <button type="submit" class="gein-badge <?= !empty($c['ativo']) ? 'success' : 'danger'; ?>" style="border:none; cursor:pointer;">
                                        <?= !empty($c['ativo']) ? 'Ativo' : 'Pausado'; ?>
                                    </button>
                                </form>
                            </td>
                            <td>
                                <div class="gein-actions">
                                    <button type="button" class="gein-btn sm secondary btn-edit-cupom" title="Editar cupom"
                                        data-cupom="<?= htmlspecialchars(json_encode($c, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>">
                                        <?= Icon::svg('edit'); ?>
                                    </button>
                                    <form method="post" action="/cupons/<?= (int) $c['id']; ?>/excluir" data-confirm="Deseja realmente excluir este cupom?">
                                        <button type="submit" class="gein-btn sm danger" title="Excluir cupom"><?= Icon::svg('trash'); ?></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<script>
(() => {
    const formHtml = (c = null) => {
        const isEdit = Boolean(c && c.id);
        const action = isEdit ? `/cupons/${c.id}/editar` : '/cupons/criar';
        const tipo = c?.tipo || 'percentual';
        return `
            <form method="post" action="${action}" class="gein-form-stack">
                <div>
                    <label>Código do Cupom *</label>
                    <input type="text" name="codigo" required value="${(c?.codigo || '').replace(/"/g,'&quot;')}" placeholder="Ex: PROMO15" style="text-transform:uppercase;">
                </div>
                <div>
                    <label>Descrição *</label>
                    <input type="text" name="descricao" required value="${(c?.descricao || '').replace(/"/g,'&quot;')}" placeholder="Ex: 15% de desconto no final de semana">
                </div>
                <div class="gein-form-grid">
                    <div>
                        <label>Tipo de Benefício</label>
                        <select name="tipo">
                            <option value="percentual" ${tipo === 'percentual' ? 'selected' : ''}>Percentual (%)</option>
                            <option value="fixo" ${tipo === 'fixo' ? 'selected' : ''}>Valor Fixo (R$)</option>
                            <option value="frete_gratis" ${tipo === 'frete_gratis' ? 'selected' : ''}>Frete Grátis</option>
                        </select>
                    </div>
                    <div>
                        <label>Valor (% ou R$)</label>
                        <input type="number" step="0.01" min="0" name="valor" value="${Number(c?.valor ?? 10).toFixed(2)}">
                    </div>
                </div>
                <div class="gein-form-grid">
                    <div>
                        <label>Pedido Mínimo (R$)</label>
                        <input type="number" step="0.01" min="0" name="pedido_minimo" value="${Number(c?.pedido_minimo ?? 0).toFixed(2)}">
                    </div>
                    <div>
                        <label>Limite de Usos (0 = ilimitado)</label>
                        <input type="number" min="0" name="limite_usos" value="${Number(c?.limite_usos ?? 0)}">
                    </div>
                </div>
                <div class="gein-form-grid">
                    <div>
                        <label>Validade (opcional)</label>
                        <input type="date" name="validade" value="${c?.validade || ''}">
                    </div>
                    <div style="display:flex; align-items:flex-end;">
                        <label class="gein-switch-label" style="width:100%;">
                            <input type="checkbox" name="ativo" value="1" ${!isEdit || Number(c?.ativo) === 1 ? 'checked' : ''}>
                            <span class="gein-switch-track"></span>
                            <span>Cupom ativo</span>
                        </label>
                    </div>
                </div>
                <div class="gein-inline" style="justify-content:flex-end; gap:0.5rem; margin-top:0.5rem;">
                    <button type="button" class="gein-btn secondary" onclick="window.GeinSideModal?.close()">Cancelar</button>
                    <button type="submit" class="gein-btn">${isEdit ? 'Salvar Alterações' : 'Criar Cupom'}</button>
                </div>
            </form>
        `;
    };

    document.getElementById('btn-novo-cupom')?.addEventListener('click', () => {
        window.GeinSideModal?.open({title:'Novo cupom de desconto', subtitle:'Crie uma promoção para o cardápio online', html:formHtml(null)});
    });

    document.querySelectorAll('.btn-edit-cupom').forEach((btn) => {
        btn.addEventListener('click', () => {
            const data = JSON.parse(btn.dataset.cupom || '{}');
            window.GeinSideModal?.open({title:'Editar cupom', subtitle:data.codigo || '', html:formHtml(data)});
        });
    });
})();
</script>
