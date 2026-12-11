<section class="gein-card">
    <h2><?= htmlspecialchars($title ?? 'MarcaÃ§Ã£o de Ponto', ENT_QUOTES, 'UTF-8'); ?></h2>
    <p class="gein-muted">Registre entradas e saÃ­das dos colaboradores com cÃ¡lculo automÃ¡tico de jornada.</p>
</section>

<section class="gein-card">
    <h3>Abrir Novo Turno</h3>
    <form method="post" action="/ponto" class="gein-form">
        <div class="gein-fields three">
            <div>
                <label for="colaborador_id">Colaborador</label>
                <select name="colaborador_id" id="colaborador_id" required>
                    <?php foreach (($colaboradores ?? []) as $col): ?>
                        <option value="<?= (int) $col['id']; ?>" <?= ((int) ($authUser['id'] ?? 0) === (int) $col['id']) ? 'selected' : ''; ?>>
                            <?= htmlspecialchars($col['nome'] . ' (' . $col['perfil'] . ')', ENT_QUOTES, 'UTF-8'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="inicio">Data e hora de inÃ­cio</label>
                <input type="datetime-local" name="inicio" id="inicio" value="<?= date('Y-m-d\TH:i'); ?>" required>
            </div>
            <div>
                <label for="observacao">ObservaÃ§Ã£o (opcional)</label>
                <input type="text" name="observacao" id="observacao" placeholder="Ex.: Turno manhÃ£ / plantÃ£o">
            </div>
        </div>
        <div>
            <button type="submit" class="gein-btn">Registrar Entrada</button>
        </div>
    </form>
</section>

<section class="gein-card">
    <h3>Turnos em Aberto (<?= count($abertos ?? []); ?>)</h3>
    <?php if (empty($abertos)): ?>
        <p class="gein-muted">Nenhum turno aberto no momento.</p>
    <?php else: ?>
        <div class="gein-table-wrap">
            <table class="gein-table">
                <thead>
                    <tr>
                        <th>Colaborador</th>
                        <th>InÃ­cio</th>
                        <th>Tempo decorrido</th>
                        <th>ObservaÃ§Ã£o</th>
                        <th>AÃ§Ã£o</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($abertos as $registro): ?>
                    <?php
                        $mins = max(0, (int) ($registro['minutos_decorridos'] ?? 0));
                        $tempo = sprintf('%dh %02dmin', intdiv($mins, 60), $mins % 60);
                    ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($registro['colaborador_nome'] ?? ('#' . $registro['colaborador_id']), ENT_QUOTES, 'UTF-8'); ?></strong></td>
                        <td><?= htmlspecialchars($registro['inicio'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><span class="gein-badge warning"><?= $tempo; ?></span></td>
                        <td><?= htmlspecialchars($registro['observacao'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                        <td>
                            <form method="post" action="/ponto/<?= (int) $registro['id']; ?>/encerrar">
                                <button type="submit" class="gein-btn sm danger">Encerrar Turno Agora</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<section class="gein-card">
    <h3>HistÃ³rico Completo de MarcaÃ§Ãµes</h3>
    <?php if (empty($registros)): ?>
        <p class="gein-muted">Nenhum registro encontrado.</p>
    <?php else: ?>
        <div class="gein-table-wrap">
            <table class="gein-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Colaborador</th>
                        <th>InÃ­cio</th>
                        <th>Fim</th>
                        <th>DuraÃ§Ã£o</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($registros as $registro): ?>
                    <?php
                        $mins = max(0, (int) ($registro['duracao_minutos'] ?? 0));
                        $duracao = sprintf('%dh %02dmin', intdiv($mins, 60), $mins % 60);
                    ?>
                    <tr>
                        <td><?= (int) $registro['id']; ?></td>
                        <td><?= htmlspecialchars($registro['colaborador_nome'] ?? ('#' . $registro['colaborador_id']), ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?= htmlspecialchars($registro['inicio'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?= htmlspecialchars($registro['fim'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?= $duracao; ?></td>
                        <td>
                            <span class="gein-badge <?= $registro['status'] === 'aberto' ? 'warning' : 'success'; ?>">
                                <?= htmlspecialchars($registro['status'], ENT_QUOTES, 'UTF-8'); ?>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

