<section class="gein-card" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem;">
    <div>
        <h2 style="margin:0;">Logs de Auditoria do Sistema</h2>
        <p class="gein-muted" style="margin:0.2rem 0 0 0;">Histórico das últimas 100 ações registradas no sistema.</p>
    </div>

    <form method="get" action="/logs" class="gein-inline">
        <select name="modulo">
            <option value="">Todos os módulos</option>
            <?php foreach (($modulos ?? []) as $mod): ?>
                <option value="<?= htmlspecialchars((string) $mod, ENT_QUOTES, 'UTF-8'); ?>" <?= ($moduloAtual ?? '') === $mod ? 'selected' : ''; ?>>
                    <?= htmlspecialchars(ucfirst((string) $mod), ENT_QUOTES, 'UTF-8'); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="gein-btn sm">Filtrar</button>
        <?php if (!empty($moduloAtual)): ?>
            <a href="/logs" class="gein-btn sm secondary">Limpar</a>
        <?php endif; ?>
    </form>
</section>

<section class="gein-card">
    <?php if (empty($logs)): ?>
        <p class="gein-muted">Nenhum evento de auditoria registrado ainda.</p>
    <?php else: ?>
        <div class="gein-table-wrap">
            <table class="gein-table">
                <thead>
                    <tr>
                        <th>Data / Hora</th>
                        <th>Usuário</th>
                        <th>Módulo</th>
                        <th>Ação</th>
                        <th>Detalhes</th>
                        <th>IP</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($logs as $log): ?>
                    <tr>
                        <td><small><?= htmlspecialchars((string) $log['created_at'], ENT_QUOTES, 'UTF-8'); ?></small></td>
                        <td><strong><?= htmlspecialchars((string) ($log['usuario_nome'] ?? 'Sistema'), ENT_QUOTES, 'UTF-8'); ?></strong></td>
                        <td><span class="gein-badge info"><?= htmlspecialchars((string) $log['modulo'], ENT_QUOTES, 'UTF-8'); ?></span></td>
                        <td><code><?= htmlspecialchars((string) $log['acao'], ENT_QUOTES, 'UTF-8'); ?></code></td>
                        <td><?= htmlspecialchars((string) ($log['detalhes'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><small class="gein-muted"><?= htmlspecialchars((string) ($log['ip'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></small></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
