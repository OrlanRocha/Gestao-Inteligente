<?php use App\Core\Icon; ?>
<section class="gein-card" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem;">
    <div>
        <h2 style="margin-bottom:0.25rem;"><?= htmlspecialchars($title ?? 'Marcação de Ponto', ENT_QUOTES, 'UTF-8'); ?></h2>
        <p class="gein-muted" style="margin:0;">Registre entradas e saídas dos colaboradores com cálculo automático de jornada.</p>
    </div>
    <button type="button" class="gein-btn sm" id="btn-novo-turno"><?= Icon::svg('plus'); ?> Abrir Novo Turno</button>
</section>

<div class="gein-tabs" role="tablist">
    <button type="button" class="gein-tab-btn active" role="tab" data-tab-target="ponto-tab-abertos">
        <?= Icon::svg('clock'); ?> Turnos em Aberto
        <span class="gein-tab-count"><?= count($abertos ?? []); ?></span>
    </button>
    <button type="button" class="gein-tab-btn" role="tab" data-tab-target="ponto-tab-historico">
        <?= Icon::svg('list'); ?> Histórico Completo
        <span class="gein-tab-count"><?= count($registros ?? []); ?></span>
    </button>
</div>

<section class="gein-card gein-tab-panel active" id="ponto-tab-abertos">
    <h3>Turnos em Aberto (<?= count($abertos ?? []); ?>)</h3>
    <?php if (empty($abertos)): ?>
        <p class="gein-muted">Nenhum turno aberto no momento.</p>
    <?php else: ?>
        <div class="gein-table-wrap">
            <table class="gein-table">
                <thead>
                    <tr>
                        <th>Colaborador</th>
                        <th>Início</th>
                        <th>Tempo decorrido</th>
                        <th>Observação</th>
                        <th>Ação</th>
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

<section class="gein-card gein-tab-panel" id="ponto-tab-historico">
    <h3>Histórico Completo de Marcações</h3>
    <?php if (empty($registros)): ?>
        <p class="gein-muted">Nenhum registro encontrado.</p>
    <?php else: ?>
        <div class="gein-table-wrap">
            <table class="gein-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Colaborador</th>
                        <th>Início</th>
                        <th>Fim</th>
                        <th>Duração</th>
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

<script>
(() => {
    const colaboradores = <?= json_encode(array_map(static fn(array $c): array => ['id' => (int) $c['id'], 'nome' => (string) $c['nome'], 'perfil' => (string) $c['perfil']], $colaboradores ?? []), JSON_UNESCAPED_UNICODE); ?>;
    const authId = <?= (int) ($authUser['id'] ?? 0); ?>;
    const agora = <?= json_encode(date('Y-m-d\TH:i')); ?>;
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

    document.getElementById('btn-novo-turno')?.addEventListener('click', () => {
        const opts = colaboradores.map((c) =>
            `<option value="${c.id}" ${c.id === authId ? 'selected' : ''}>${esc(c.nome)} (${esc(c.perfil)})</option>`
        ).join('');
        window.GeinSideModal.open({
            title: 'Abrir Novo Turno',
            subtitle: 'Registre a entrada de um colaborador',
            html: `
                <form method="post" action="/ponto" class="gein-form-stack">
                    <div>
                        <label for="pt-col">Colaborador *</label>
                        <select id="pt-col" name="colaborador_id" required>${opts}</select>
                    </div>
                    <div>
                        <label for="pt-ini">Data e hora de início *</label>
                        <input id="pt-ini" type="datetime-local" name="inicio" value="${agora}" required>
                    </div>
                    <div>
                        <label for="pt-obs">Observação (opcional)</label>
                        <input id="pt-obs" type="text" name="observacao" placeholder="Ex.: Turno manhã / plantão">
                    </div>
                    <div class="gein-inline" style="justify-content:flex-end; margin-top:0.5rem;">
                        <button type="button" class="gein-btn secondary" onclick="window.GeinSideModal.close()">Cancelar</button>
                        <button type="submit" class="gein-btn">Registrar Entrada</button>
                    </div>
                </form>
            `
        });
    });
})();
</script>

