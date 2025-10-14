<section class="card">
    <h2><?= htmlspecialchars($title ?? 'Resumo operacional', ENT_QUOTES, 'UTF-8'); ?></h2>
    <p>Acompanhe os principais indicadores para manter o negócio saudável e previsível.</p>
</section>

<section class="grid metrics">
    <div class="metric">
        <h3>Usuários</h3>
        <strong><?= number_format((float) ($metrics['usuarios'] ?? 0), 0, ',', '.'); ?></strong>
        <span class="badge info">Equipe ativa</span>
    </div>
    <div class="metric">
        <h3>Clientes</h3>
        <strong><?= number_format((float) ($metrics['clientes'] ?? 0), 0, ',', '.'); ?></strong>
        <span class="badge info">Base de relacionamento</span>
    </div>
    <div class="metric">
        <h3>Produtos no estoque</h3>
        <strong><?= number_format((float) ($metrics['produtos'] ?? 0), 0, ',', '.'); ?></strong>
        <span class="badge warning">Itens monitorados</span>
    </div>
    <div class="metric">
        <h3>Assinaturas ativas</h3>
        <strong><?= number_format((float) ($metrics['assinaturasAtivas'] ?? 0), 0, ',', '.'); ?></strong>
        <span class="badge success">Receita recorrente</span>
    </div>
</section>

<section class="grid" style="grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));">
    <div class="card">
        <h3>Últimos cadastros de usuários</h3>
        <?php if (empty($recentUsers)): ?>
            <p>Nenhum registro recente.</p>
        <?php else: ?>
            <ul>
                <?php foreach ($recentUsers as $user): ?>
                    <li><?= htmlspecialchars($user['nome'] ?? 'Usuário', ENT_QUOTES, 'UTF-8'); ?> — <small><?= htmlspecialchars($user['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?></small></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
    <div class="card">
        <h3>Novos clientes</h3>
        <?php if (empty($recentClients)): ?>
            <p>Nenhum cliente cadastrado recentemente.</p>
        <?php else: ?>
            <ul>
                <?php foreach ($recentClients as $client): ?>
                    <li><?= htmlspecialchars($client['razao_social'] ?? 'Cliente', ENT_QUOTES, 'UTF-8'); ?> — <small><?= htmlspecialchars($client['documento'] ?? '', ENT_QUOTES, 'UTF-8'); ?></small></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
    <div class="card">
        <h3>Movimentações de estoque</h3>
        <?php if (empty($recentStock)): ?>
            <p>Nenhuma movimentação registrada.</p>
        <?php else: ?>
            <ul>
                <?php foreach ($recentStock as $mov): ?>
                    <li>
                        <?= htmlspecialchars($mov['tipo'] ?? '', ENT_QUOTES, 'UTF-8'); ?> —
                        <?= (int) ($mov['quantidade'] ?? 0); ?> itens
                        <small><?= htmlspecialchars($mov['created_at'] ?? '', ENT_QUOTES, 'UTF-8'); ?></small>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
    <div class="card">
        <h3>Turnos em aberto</h3>
        <?php if (empty($openShifts)): ?>
            <p>Nenhum turno pendente.</p>
        <?php else: ?>
            <ul>
                <?php foreach ($openShifts as $shift): ?>
                    <li>Colaborador #<?= (int) ($shift['colaborador_id'] ?? 0); ?> — <small><?= htmlspecialchars($shift['inicio'] ?? '', ENT_QUOTES, 'UTF-8'); ?></small></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</section>
