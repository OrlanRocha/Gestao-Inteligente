<section class="card">
    <h2>Bem-vindo ao Gestão Inteligente</h2>
    <p>Centralize as operações da sua empresa com módulos de estoque, PDV, ponto eletrônico e relacionamento com clientes.</p>
    <div class="actions">
        <a class="button" href="/cadastro">Comece agora</a>
        <a class="button secondary" href="/planos">Conheça os planos</a>
    </div>
</section>

<section class="grid metrics">
    <?php foreach (($metrics ?? []) as $chave => $valor): ?>
        <div class="metric">
            <h3><?= htmlspecialchars(ucfirst(str_replace('_', ' ', $chave)), ENT_QUOTES, 'UTF-8'); ?></h3>
            <strong><?= number_format((float) $valor, 0, ',', '.'); ?></strong>
            <span class="badge info">Indicador atualizado</span>
        </div>
    <?php endforeach; ?>
</section>

<section class="grid" style="grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));">
    <div class="card">
        <h3>Novos usuários</h3>
        <?php if (empty($latestUsers)): ?>
            <p>Nenhum cadastro recente.</p>
        <?php else: ?>
            <ul>
                <?php foreach ($latestUsers as $user): ?>
                    <li>
                        <strong><?= htmlspecialchars($user['nome'] ?? 'Usuário', ENT_QUOTES, 'UTF-8'); ?></strong><br>
                        <small><?= htmlspecialchars($user['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?></small>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
    <div class="card">
        <h3>Novos clientes</h3>
        <?php if (empty($latestClients)): ?>
            <p>Nenhum cliente cadastrado recentemente.</p>
        <?php else: ?>
            <ul>
                <?php foreach ($latestClients as $client): ?>
                    <li>
                        <strong><?= htmlspecialchars($client['razao_social'] ?? 'Cliente', ENT_QUOTES, 'UTF-8'); ?></strong><br>
                        <small>Documento: <?= htmlspecialchars($client['documento'] ?? 'N/I', ENT_QUOTES, 'UTF-8'); ?></small>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</section>
