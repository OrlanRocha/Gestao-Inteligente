<?php use App\Core\Icon; ?>
<style>
.perm-matrix-table th.perm-col,
.perm-matrix-table td.perm-col {
    text-align: center;
    width: 112px;
    white-space: nowrap;
}
.perm-matrix-table tr.perm-row-disabled {
    opacity: 0.56;
    background: rgba(239, 68, 68, 0.04);
}
.perm-matrix-table tr.perm-row-disabled td:first-child strong {
    text-decoration: line-through;
}
.gein-switch.danger input:checked + .gein-switch-slider {
    background: #ef4444;
}
.perm-quick-bar {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
    margin-bottom: 0.85rem;
}
</style>

<section class="gein-card" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem;">
    <div>
        <h2 style="margin-bottom:0.25rem;">Perfis, Hierarquia e Permissões Granulares</h2>
        <p class="gein-muted" style="margin:0;">
            Área exclusiva do <strong>Super Admin</strong>. Selecione um perfil nas abas abaixo e defina para cada módulo se fica <strong>Visível</strong>, se permite <strong>Edição</strong>, <strong>Exclusão</strong> ou se fica <strong>Desabilitado</strong>.
        </p>
    </div>
    <button type="button" class="gein-btn sm" id="btn-novo-perfil">
        <?= Icon::svg('plus'); ?> Novo Perfil
    </button>
</section>

<div class="gein-tabs" role="tablist" data-tab-group="perfis">
    <?php foreach (($perfis ?? []) as $idx => $perfil): ?>
        <?php $codTab = (string) $perfil['codigo']; ?>
        <button type="button" class="gein-tab-btn <?= $idx === 0 ? 'active' : ''; ?>" role="tab" data-tab-target="perfil-tab-<?= htmlspecialchars($codTab, ENT_QUOTES, 'UTF-8'); ?>">
            <?= htmlspecialchars((string) $perfil['nome'], ENT_QUOTES, 'UTF-8'); ?>
            <span class="gein-tab-count">Nv <?= (int) $perfil['nivel']; ?></span>
        </button>
    <?php endforeach; ?>
</div>

<?php foreach (($perfis ?? []) as $idx => $perfil): ?>
    <?php
        $codigo = (string) $perfil['codigo'];
        $isSuper = $codigo === 'admin';
        $isLojista = $codigo === 'dono';
        $matriz = $perfil['permissoes_matriz'] ?? [];
    ?>
    <section class="gein-card gein-tab-panel <?= $idx === 0 ? 'active' : ''; ?>" id="perfil-tab-<?= htmlspecialchars($codigo, ENT_QUOTES, 'UTF-8'); ?>" style="border-left: 4px solid <?= $isSuper ? '#7c3aed' : ($isLojista ? '#3DBFA7' : '#3b82f6'); ?>;">
        <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:0.75rem; margin-bottom:0.85rem;">
            <div>
                <strong style="font-size:1.08rem;"><?= htmlspecialchars((string) $perfil['nome'], ENT_QUOTES, 'UTF-8'); ?></strong>
                <span class="gein-badge info" style="margin-left:0.4rem;">Nível <?= (int) $perfil['nivel']; ?></span>
                <?php if ($isSuper): ?>
                    <span class="gein-badge success">Controle Total</span>
                <?php elseif (!empty($perfil['atribuivel_lojista'])): ?>
                    <span class="gein-badge warning">Atribuível pelo Lojista</span>
                <?php endif; ?>
                <div class="gein-muted" style="font-size:0.85rem; margin-top:0.2rem;">
                    <?= htmlspecialchars((string) ($perfil['descricao'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>
                </div>
            </div>
            <code><?= htmlspecialchars($codigo, ENT_QUOTES, 'UTF-8'); ?></code>
        </div>

        <?php if ($isSuper): ?>
            <div class="gein-hint">
                O <strong>Super Admin</strong> controla todas as telas da plataforma e dos comércios com permissão total de visualização, edição e exclusão (hierarquia máxima: nível 100).
            </div>
        <?php else: ?>
            <form method="post" action="/perfis/<?= urlencode($codigo); ?>" class="gein-form perm-profile-form">
                <div class="perm-quick-bar">
                    <button type="button" class="gein-btn sm secondary perm-bulk-btn" data-bulk="all">Habilitar tudo</button>
                    <button type="button" class="gein-btn sm secondary perm-bulk-btn" data-bulk="view">Somente visível</button>
                    <button type="button" class="gein-btn sm secondary perm-bulk-btn" data-bulk="disable">Desabilitar tudo</button>
                </div>

                <div class="gein-table-wrap">
                    <table class="gein-table perm-matrix-table">
                        <thead>
                            <tr>
                                <th>Módulo / Tela</th>
                                <th class="perm-col">Visível</th>
                                <th class="perm-col">Edição</th>
                                <th class="perm-col">Exclusão</th>
                                <th class="perm-col">Desabilitar</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach (($catalogo ?? []) as $permKey => $meta): ?>
                            <?php if ($meta['grupo'] === 'Super Admin') continue; ?>
                            <?php
                                $flags = $matriz[$permKey] ?? ['ver' => false, 'editar' => false, 'excluir' => false, 'desabilitado' => true];
                                $isDisabled = !empty($flags['desabilitado']) || empty($flags['ver']);
                            ?>
                            <tr class="perm-row <?= $isDisabled ? 'perm-row-disabled' : ''; ?>">
                                <td>
                                    <strong><?= htmlspecialchars((string) $meta['label'], ENT_QUOTES, 'UTF-8'); ?></strong><br>
                                    <small class="gein-muted"><?= htmlspecialchars((string) $meta['grupo'], ENT_QUOTES, 'UTF-8'); ?></small>
                                </td>
                                <td class="perm-col">
                                    <label class="gein-switch" title="Visível no menu e acesso à tela">
                                        <input type="checkbox" class="perm-chk-ver" name="permissoes[<?= htmlspecialchars($permKey, ENT_QUOTES, 'UTF-8'); ?>][ver]" value="1" <?= !empty($flags['ver']) && !$isDisabled ? 'checked' : ''; ?>>
                                        <span class="gein-switch-slider"></span>
                                    </label>
                                </td>
                                <td class="perm-col">
                                    <label class="gein-switch" title="Permite criar e editar registros">
                                        <input type="checkbox" class="perm-chk-editar" name="permissoes[<?= htmlspecialchars($permKey, ENT_QUOTES, 'UTF-8'); ?>][editar]" value="1" <?= !empty($flags['editar']) && !$isDisabled ? 'checked' : ''; ?>>
                                        <span class="gein-switch-slider"></span>
                                    </label>
                                </td>
                                <td class="perm-col">
                                    <label class="gein-switch" title="Permite excluir registros">
                                        <input type="checkbox" class="perm-chk-excluir" name="permissoes[<?= htmlspecialchars($permKey, ENT_QUOTES, 'UTF-8'); ?>][excluir]" value="1" <?= !empty($flags['excluir']) && !$isDisabled ? 'checked' : ''; ?>>
                                        <span class="gein-switch-slider"></span>
                                    </label>
                                </td>
                                <td class="perm-col">
                                    <label class="gein-switch danger" title="Desabilita totalmente este módulo para o perfil">
                                        <input type="checkbox" class="perm-chk-disable" name="permissoes[<?= htmlspecialchars($permKey, ENT_QUOTES, 'UTF-8'); ?>][desabilitado]" value="1" <?= $isDisabled ? 'checked' : ''; ?>>
                                        <span class="gein-switch-slider"></span>
                                    </label>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <?php if (!$isLojista): ?>
                    <label class="cfg-toggle-item" style="max-width:460px; margin:0.5rem 0 0 0;">
                        <div>
                            <strong style="display:block; font-size:0.85rem;">Permitir que o Lojista atribua este perfil</strong>
                            <small class="gein-muted" style="font-size:0.76rem;">Disponibiliza este perfil na tela de Equipe/Licenças do Lojista</small>
                        </div>
                        <span class="gein-switch">
                            <input type="checkbox" name="atribuivel_lojista" value="1" <?= !empty($perfil['atribuivel_lojista']) ? 'checked' : ''; ?>>
                            <span class="gein-switch-slider"></span>
                        </span>
                    </label>
                <?php endif; ?>

                <div style="margin-top:0.5rem;">
                    <button type="submit" class="gein-btn sm"><?= Icon::svg('check-square'); ?> Salvar Permissões de <?= htmlspecialchars((string) $perfil['nome'], ENT_QUOTES, 'UTF-8'); ?></button>
                </div>
            </form>
        <?php endif; ?>
    </section>
<?php endforeach; ?>

<script>
(() => {
    document.getElementById('btn-novo-perfil')?.addEventListener('click', () => {
        window.GeinSideModal.open({
            title: 'Criar Novo Perfil',
            subtitle: 'Defina hierarquia e disponibilidade para o Lojista',
            html: `
                <form method="post" action="/perfis" class="gein-form-stack">
                    <div>
                        <label for="np-nome">Nome do Perfil *</label>
                        <input id="np-nome" type="text" name="nome" required placeholder="Ex: Supervisor de Estoque">
                    </div>
                    <div class="gein-form-grid">
                        <div>
                            <label for="np-codigo">Código (slug sem espaços) *</label>
                            <input id="np-codigo" type="text" name="codigo" required pattern="[a-zA-Z0-9_-]{2,40}" placeholder="Ex: supervisor">
                        </div>
                        <div>
                            <label for="np-nivel">Nível Hierárquico (1 a 79) *</label>
                            <input id="np-nivel" type="number" name="nivel" min="1" max="79" value="35" required>
                        </div>
                    </div>
                    <div>
                        <label for="np-desc">Descrição</label>
                        <textarea id="np-desc" name="descricao" rows="3" placeholder="Ex: Controla entradas, saídas e fornecedores"></textarea>
                    </div>
                    <label class="cfg-toggle-item" style="margin:0;">
                        <div>
                            <strong style="display:block; font-size:0.85rem;">Atribuível pelo Lojista</strong>
                            <small class="gein-muted" style="font-size:0.75rem;">Permite ao Lojista atribuir este perfil aos funcionários</small>
                        </div>
                        <span class="gein-switch">
                            <input type="checkbox" name="atribuivel_lojista" value="1" checked>
                            <span class="gein-switch-slider"></span>
                        </span>
                    </label>
                    <div class="gein-inline" style="justify-content:flex-end; margin-top:0.5rem;">
                        <button type="button" class="gein-btn secondary" onclick="window.GeinSideModal.close()">Cancelar</button>
                        <button type="submit" class="gein-btn">Criar Perfil</button>
                    </div>
                </form>
            `
        });
    });

    document.querySelectorAll('.gein-tabs[data-tab-group="perfis"]').forEach((bar) => {
        const btns = Array.from(bar.querySelectorAll('.gein-tab-btn'));
        btns.forEach((btn) => {
            btn.addEventListener('click', () => {
                const targetId = btn.dataset.tabTarget;
                btns.forEach((b) => b.classList.toggle('active', b === btn));
                btns.forEach((b) => {
                    const panel = document.getElementById(b.dataset.tabTarget);
                    if (panel) panel.classList.toggle('active', b.dataset.tabTarget === targetId);
                });
            });
        });
    });

    document.querySelectorAll('.perm-profile-form').forEach((form) => {
        const rows = Array.from(form.querySelectorAll('.perm-row'));

        const syncRowStyle = (row) => {
            const dis = row.querySelector('.perm-chk-disable');
            row.classList.toggle('perm-row-disabled', Boolean(dis && dis.checked));
        };

        rows.forEach((row) => {
            const chkVer = row.querySelector('.perm-chk-ver');
            const chkEdit = row.querySelector('.perm-chk-editar');
            const chkDel = row.querySelector('.perm-chk-excluir');
            const chkDis = row.querySelector('.perm-chk-disable');

            chkDis?.addEventListener('change', () => {
                if (chkDis.checked) {
                    if (chkVer) chkVer.checked = false;
                    if (chkEdit) chkEdit.checked = false;
                    if (chkDel) chkDel.checked = false;
                } else {
                    if (chkVer) chkVer.checked = true;
                }
                syncRowStyle(row);
            });

            chkVer?.addEventListener('change', () => {
                if (chkVer.checked) {
                    if (chkDis) chkDis.checked = false;
                } else {
                    if (chkEdit) chkEdit.checked = false;
                    if (chkDel) chkDel.checked = false;
                    if (chkDis) chkDis.checked = true;
                }
                syncRowStyle(row);
            });

            [chkEdit, chkDel].forEach((chk) => {
                chk?.addEventListener('change', () => {
                    if (chk.checked) {
                        if (chkVer) chkVer.checked = true;
                        if (chkDis) chkDis.checked = false;
                    }
                    syncRowStyle(row);
                });
            });
        });

        form.querySelectorAll('.perm-bulk-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                const mode = btn.dataset.bulk;
                rows.forEach((row) => {
                    const chkVer = row.querySelector('.perm-chk-ver');
                    const chkEdit = row.querySelector('.perm-chk-editar');
                    const chkDel = row.querySelector('.perm-chk-excluir');
                    const chkDis = row.querySelector('.perm-chk-disable');
                    if (mode === 'all') {
                        chkVer.checked = true;
                        chkEdit.checked = true;
                        chkDel.checked = true;
                        chkDis.checked = false;
                    } else if (mode === 'view') {
                        chkVer.checked = true;
                        chkEdit.checked = false;
                        chkDel.checked = false;
                        chkDis.checked = false;
                    } else if (mode === 'disable') {
                        chkVer.checked = false;
                        chkEdit.checked = false;
                        chkDel.checked = false;
                        chkDis.checked = true;
                    }
                    syncRowStyle(row);
                });
            });
        });
    });
})();
</script>
