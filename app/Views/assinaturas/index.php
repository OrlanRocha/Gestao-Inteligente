<?php use App\Core\Icon; ?>
<section class="gein-card">
    <h2><?= htmlspecialchars($title ?? 'Gestão de Assinaturas', ENT_QUOTES, 'UTF-8'); ?></h2>
    <p class="gein-muted">Vincule planos recorrentes aos clientes e controle a vigência e o status de cada contrato.</p>
</section>

<section class="gein-card">
    <h3>Nova Assinatura</h3>
    <form method="post" action="/assinaturas" class="gein-form">
        <div class="gein-fields four">
            <div>
                <label for="cliente_id">Cliente</label>
                <select name="cliente_id" id="cliente_id" required>
                    <option value="">Selecione...</option>
                    <?php foreach (($clientes ?? []) as $cliente): ?>
                        <option value="<?= (int) $cliente['id']; ?>">
                            <?= htmlspecialchars($cliente['razao_social'], ENT_QUOTES, 'UTF-8'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="plano_id">Plano</label>
                <select name="plano_id" id="plano_id" required>
                    <option value="">Selecione...</option>
                    <?php foreach (($planos ?? []) as $plano): ?>
                        <option value="<?= (int) ($plano['id'] ?? 0); ?>">
                            <?= htmlspecialchars($plano['nome'], ENT_QUOTES, 'UTF-8'); ?> — R$ <?= number_format((float) $plano['valor_mensal'], 2, ',', '.'); ?>/mês
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="inicio_vigencia">Início da vigência</label>
                <input type="date" id="inicio_vigencia" name="inicio_vigencia" value="<?= date('Y-m-d'); ?>" required>
            </div>
            <div>
                <label for="fim_vigencia">Fim da vigência (opcional)</label>
                <input type="date" id="fim_vigencia" name="fim_vigencia" value="<?= date('Y-m-d', strtotime('+1 year')); ?>">
            </div>
        </div>
        <div>
            <button type="submit" class="gein-btn">Criar Assinatura</button>
        </div>
    </form>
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
                        <th>Cliente</th>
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
                        <td><strong><?= htmlspecialchars($assinatura['cliente_nome'] ?? ('Cliente #' . $assinatura['cliente_id']), ENT_QUOTES, 'UTF-8'); ?></strong></td>
                        <td><?= htmlspecialchars($assinatura['plano'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td>R$ <?= number_format((float) ($assinatura['valor_mensal'] ?? 0), 2, ',', '.'); ?></td>
                        <td>
                            <?= htmlspecialchars($assinatura['inicio_vigencia'], ENT_QUOTES, 'UTF-8'); ?>
                            &rarr;
                            <?= htmlspecialchars($assinatura['fim_vigencia'] ?? 'Indeterminado', ENT_QUOTES, 'UTF-8'); ?>
                        </td>
                        <td><span class="gein-badge <?= $badge; ?>"><?= htmlspecialchars($assinatura['status'], ENT_QUOTES, 'UTF-8'); ?></span></td>
                        <td>
                            <div class="gein-inline">
                                <form method="post" action="/assinaturas/<?= (int) $assinatura['id']; ?>/status" class="gein-inline">
                                    <select name="status">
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

