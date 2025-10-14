<section class="card">
    <h2><?= htmlspecialchars($title ?? 'Marcação de ponto', ENT_QUOTES, 'UTF-8'); ?></h2>
    <p>Gerencie os registros de jornada e acompanhe os turnos abertos pela equipe.</p>
</section>

<section class="card">
    <h3>Turnos em aberto</h3>
    <?php if (empty($abertos)): ?>
        <p>Nenhum turno aberto.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Colaborador</th>
                    <th>Início</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($abertos as $registro): ?>
                <tr>
                    <td>#<?= (int) ($registro['colaborador_id'] ?? 0); ?></td>
                    <td><?= htmlspecialchars($registro['inicio'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

<section class="card">
    <h3>Histórico de marcações</h3>
    <?php if (empty($registros)): ?>
        <p>Nenhum registro encontrado.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Colaborador</th>
                    <th>Início</th>
                    <th>Fim</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($registros as $registro): ?>
                <tr>
                    <td><?= (int) ($registro['id'] ?? 0); ?></td>
                    <td>#<?= (int) ($registro['colaborador_id'] ?? 0); ?></td>
                    <td><?= htmlspecialchars($registro['inicio'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?= htmlspecialchars($registro['fim'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><span class="badge <?= ($registro['status'] ?? '') === 'aberto' ? 'warning' : 'success'; ?>"><?= htmlspecialchars($registro['status'] ?? '', ENT_QUOTES, 'UTF-8'); ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
