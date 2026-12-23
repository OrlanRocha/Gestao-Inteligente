<?php use App\Core\Icon; ?>
<section class="gein-card" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem;">
    <div>
        <h2 style="margin-bottom:0.25rem;"><?= htmlspecialchars($title ?? 'Gestão de Assinaturas', ENT_QUOTES, 'UTF-8'); ?></h2>
        <p class="gein-muted" style="margin:0;">Vincule planos recorrentes aos lojistas e controle a vigência e o status de cada contrato.</p>
    </div>
    <button type="button" class="gein-btn sm" id="btn-nova-assinatura"><?= Icon::svg('plus'); ?> Nova Assinatura</button>
</section>

<section class="gein-card">
    <h3>Assinaturas Cadastradas (<?= count($assinaturas ?? []); ?>)</h3>
    <?php if (empty($assinaturas)): ?>
        <p class="gein-muted">Nenhuma assinatura cadastrada ainda.</p>
    <?php else: ?>
        <div class="gein-table-wrap">
            <table class="gein-table">
                <thead>
                    <tr>
                        <th>Lojista</th>
                        <th>Plano</th>
                        <th>Valor Mensal</th>
                        <th>Vigência</th>
                        <th>Status</th>
                        <th>Gerenciar</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($assinaturas as $assinatura): ?>
                    <?php
                        $badge = match ($assinatura['status']) {
                            'ativa' => 'success',
                            'suspensa' => 'warning',
                            default => 'danger',
                        };
                    ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($assinatura['cliente_nome'] ?? 'Contrato legado sem vínculo', ENT_QUOTES, 'UTF-8'); ?></strong></td>
                        <td><?= htmlspecialchars($assinatura['plano'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td>R$ <?= number_format((float) ($assinatura['valor_mensal'] ?? 0), 2, ',', '.'); ?></td>
                        <td>
                            <?= date('d/m/Y', strtotime($assinatura['inicio_vigencia'])); ?>
                            &rarr;
                            <?= $assinatura['fim_vigencia'] ? date('d/m/Y', strtotime($assinatura['fim_vigencia'])) : 'Sem data final'; ?>
                        </td>
                        <td><span class="gein-badge <?= $badge; ?>"><?= htmlspecialchars($assinatura['status'], ENT_QUOTES, 'UTF-8'); ?></span></td>
                        <td>
                            <div class="gein-inline">
                                <form method="post" action="/assinaturas/<?= (int) $assinatura['id']; ?>/status" class="gein-inline">
                                    <select name="status" aria-label="Situação da assinatura">
                                        <option value="ativa" <?= $assinatura['status'] === 'ativa' ? 'selected' : ''; ?>>Ativa</option>
                                        <option value="suspensa" <?= $assinatura['status'] === 'suspensa' ? 'selected' : ''; ?>>Suspensa</option>
                                        <option value="cancelada" <?= $assinatura['status'] === 'cancelada' ? 'selected' : ''; ?>>Cancelada</option>
                                    </select>
                                    <button type="submit" class="gein-btn sm">Atualizar</button>
                                </form>
                                <form method="post" action="/assinaturas/<?= (int) $assinatura['id']; ?>" data-confirm="Deseja remover esta assinatura?" data-confirm-title="Remover assinatura?" data-confirm-btn="Remover">
                                    <input type="hidden" name="_method" value="DELETE">
                                    <button type="submit" class="gein-icon-btn delete" title="Excluir assinatura" aria-label="Excluir assinatura"><?= Icon::svg('trash'); ?></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<script>
(() => {
    const clientes = <?= json_encode(array_map(static fn(array $c): array => ['id' => (int) $c['id'], 'nome' => (string) $c['razao_social']], $clientes ?? []), JSON_UNESCAPED_UNICODE); ?>;
    const planos = <?= json_encode(array_map(static fn(array $p): array => ['id' => (int) ($p['id'] ?? 0), 'nome' => (string) $p['nome'], 'valor' => number_format((float) $p['valor_mensal'], 2, ',', '.')], $planos ?? []), JSON_UNESCAPED_UNICODE); ?>;
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const hoje = <?= json_encode(date('Y-m-d')); ?>;
    const umAno = <?= json_encode(date('Y-m-d', strtotime('+1 year'))); ?>;

    document.getElementById('btn-nova-assinatura')?.addEventListener('click', () => {
        const cliOpts = clientes.map((c) => `<option value="${c.id}">${esc(c.nome)}</option>`).join('');
        const planOpts = planos.map((p) => `<option value="${p.id}">${esc(p.nome)} — R$ ${esc(p.valor)}/mês</option>`).join('');
        window.GeinSideModal.open({
            title: 'Nova Assinatura',
            subtitle: 'Vincule um plano recorrente a um lojista',
            html: `
                <form method="post" action="/assinaturas" class="gein-form-stack">
                    <div>
                        <label for="na-cli">Lojista *</label>
                        <select id="na-cli" name="cliente_id" required><option value="">Selecione...</option>${cliOpts}</select>
                    </div>
                    <div>
                        <label for="na-plan">Plano *</label>
                        <select id="na-plan" name="plano_id" required><option value="">Selecione...</option>${planOpts}</select>
                    </div>
                    <div class="gein-form-grid">
                        <div>
                            <label for="na-ini">Início da vigência *</label>
                            <input id="na-ini" type="date" name="inicio_vigencia" value="${hoje}" required>
                        </div>
                        <div>
                            <label for="na-fim">Fim da vigência</label>
                            <input id="na-fim" type="date" name="fim_vigencia" value="${umAno}">
                        </div>
                    </div>
                    <div class="gein-inline" style="justify-content:flex-end; margin-top:0.5rem;">
                        <button type="button" class="gein-btn secondary" onclick="window.GeinSideModal.close()">Cancelar</button>
                        <button type="submit" class="gein-btn">Criar Assinatura</button>
                    </div>
                </form>
            `
        });
    });
})();
</script>

