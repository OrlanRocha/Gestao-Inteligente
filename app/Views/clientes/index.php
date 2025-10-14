<section class="card">
    <h2><?= htmlspecialchars($title ?? 'Clientes', ENT_QUOTES, 'UTF-8'); ?></h2>
    <p>Organize a carteira de clientes e acompanhe contatos estratégicos para suas vendas.</p>
</section>

<section class="card">
    <?php if (empty($clientes)): ?>
        <p>Nenhum cliente cadastrado até o momento.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Razão social</th>
                    <th>Documento</th>
                    <th>E-mail</th>
                    <th>Telefone</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($clientes as $cliente): ?>
                <tr>
                    <td><?= htmlspecialchars($cliente['razao_social'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?= htmlspecialchars($cliente['documento'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?= htmlspecialchars($cliente['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?= htmlspecialchars($cliente['telefone'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
