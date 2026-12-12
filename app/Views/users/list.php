<?php use App\Core\Icon; ?>
<?php
$licUsadas = (int) ($licencas['usadas'] ?? count($users ?? []));
$licLimite = (int) ($licencas['limite'] ?? 10);
$licIlimitado = !empty($licencas['ilimitado']);
$perfisLista = $perfisAtribuiveis ?? [];
?>

<section class="gein-card" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem;">
    <div>
        <h2><?= htmlspecialchars($title ?? 'Licenças de Funcionários', ENT_QUOTES, 'UTF-8'); ?></h2>
        <p class="gein-muted" style="margin:0;">
            Plano atual: <strong><?= htmlspecialchars((string) ($licencas['plano'] ?? 'Profissional'), ENT_QUOTES, 'UTF-8'); ?></strong> &middot;
            Licenças ativas: <strong><?= $licUsadas; ?> / <?= $licIlimitado ? 'Ilimitado' : $licLimite; ?></strong>
        </p>
    </div>
    <div class="gein-inline">
        <?php if (\App\Core\Auth::canEdit('usuarios')): ?>
            <button type="button" class="gein-btn sm" id="btn-novo-usuario"><?= Icon::svg('plus'); ?> Novo Usuário</button>
        <?php endif; ?>
        <?php if (!empty($isAdmin)): ?>
            <a href="/perfis" class="gein-btn sm secondary"><?= Icon::svg('shield'); ?> Configurar Perfis</a>
        <?php endif; ?>
        <a href="/meu-plano" class="gein-btn sm secondary"><?= Icon::svg('card'); ?> Meu Plano / Upgrade</a>
    </div>
</section>

<!-- Navegação em Abas -->
<div class="gein-tabs" role="tablist" data-tab-group="usuarios">
    <button type="button" class="gein-tab-btn active" role="tab" data-tab-target="tab-equipe">
        <?= Icon::svg('users'); ?> Equipe Cadastrada
        <span class="gein-tab-count"><?= count($users ?? []); ?></span>
    </button>
    <button type="button" class="gein-tab-btn" role="tab" data-tab-target="tab-perfis-resumo">
        <?= Icon::svg('shield'); ?> Perfis &amp; Permissões
        <span class="gein-tab-count"><?= count($perfisLista); ?></span>
    </button>
</div>

<!-- Aba 1: Equipe Cadastrada -->
<section class="gein-card gein-tab-panel active" id="tab-equipe">
    <h3>Equipe Cadastrada (<?= count($users ?? []); ?>)</h3>
    <?php if (empty($users)): ?>
        <p class="gein-muted">Nenhum usuário cadastrado.</p>
    <?php else: ?>
        <div class="gein-table-wrap">
            <table class="gein-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Nome</th>
                        <th>E-mail / CPF</th>
                        <th>Perfil</th>
                        <th>Status</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($users as $user): ?>
                    <?php
                        $uId = (int) $user['id'];
                        $uPerfil = (string) ($user['perfil'] ?? 'operador');
                        $podeGerenciar = !empty($isAdmin) || ($uPerfil !== 'dono' && $uPerfil !== 'admin');
                    ?>
                    <tr>
                        <td><?= $uId; ?></td>
                        <td><strong><?= htmlspecialchars((string) $user['nome'], ENT_QUOTES, 'UTF-8'); ?></strong></td>
                        <td>
                            <?= htmlspecialchars((string) $user['email'], ENT_QUOTES, 'UTF-8'); ?>
                            <?php if (!empty($user['cpf'])): ?>
                                <br><small class="gein-muted">CPF: <?= htmlspecialchars((string) $user['cpf'], ENT_QUOTES, 'UTF-8'); ?></small>
                            <?php endif; ?>
                        </td>
                        <td><span class="gein-badge info"><?= htmlspecialchars($uPerfil, ENT_QUOTES, 'UTF-8'); ?></span></td>
                        <td>
                            <span class="gein-badge <?= !empty($user['ativo']) ? 'success' : 'danger'; ?>">
                                <?= !empty($user['ativo']) ? 'Ativo' : 'Inativo'; ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($podeGerenciar): ?>
                                <div class="gein-inline">
                                    <?php if (\App\Core\Auth::canEdit('usuarios')): ?>
                                        <button
                                            type="button"
                                            class="gein-icon-btn edit btn-edit-user"
                                            title="Editar usuário"
                                            aria-label="Editar usuário"
                                            data-user="<?= htmlspecialchars(json_encode([
                                                'id' => $uId,
                                                'nome' => (string) $user['nome'],
                                                'email' => (string) $user['email'],
                                                'cpf' => (string) ($user['cpf'] ?? ''),
                                                'perfil' => $uPerfil,
                                                'ativo' => !empty($user['ativo']) ? 1 : 0,
                                            ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>"
                                        >
                                            <?= Icon::svg('pencil'); ?>
                                        </button>
                                    <?php endif; ?>
                                    <?php if ($uId !== (int) ($authUser['id'] ?? 0) && \App\Core\Auth::canDelete('usuarios')): ?>
                                        <form method="post" action="/usuarios/<?= $uId; ?>" data-confirm="Deseja remover esta licença de acesso permanentemente?" data-confirm-title="Excluir usuário?" data-confirm-btn="Excluir">
                                            <input type="hidden" name="_method" value="DELETE">
                                            <button type="submit" class="gein-icon-btn delete" title="Excluir usuário" aria-label="Excluir usuário"><?= Icon::svg('trash'); ?></button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            <?php else: ?>
                                <span class="gein-muted" style="font-size:0.8rem;">Conta principal</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<!-- Aba 2: Perfis & Permissões -->
<section class="gein-card gein-tab-panel" id="tab-perfis-resumo">
    <h3><?= !empty($isAdmin) ? 'Perfis da Plataforma (Hierarquia)' : 'Perfis Pré-Configurados Disponíveis para sua Equipe'; ?></h3>
    <div class="gein-role-grid">
        <?php foreach ($perfisLista as $pf): ?>
            <article class="gein-role-card">
                <div class="gein-role-head">
                    <strong><?= htmlspecialchars((string) $pf['nome'], ENT_QUOTES, 'UTF-8'); ?></strong>
                    <span class="gein-badge info" style="flex-shrink:0;">Nível <?= (int) $pf['nivel']; ?></span>
                </div>
                <?php if (!empty($pf['descricao'])): ?>
                    <p class="gein-muted" style="margin:0; font-size:0.82rem; line-height:1.4;">
                        <?= htmlspecialchars((string) $pf['descricao'], ENT_QUOTES, 'UTF-8'); ?>
                    </p>
                <?php endif; ?>
                <div class="gein-role-badges">
                    <?php foreach (($pf['permissoes_lista'] ?? []) as $pk): ?>
                        <span class="gein-role-badge"><?= htmlspecialchars((string) ($catalogoPermissoes[$pk]['label'] ?? $pk), ENT_QUOTES, 'UTF-8'); ?></span>
                    <?php endforeach; ?>
                    <?php if (empty($pf['permissoes_lista'])): ?>
                        <span class="gein-muted" style="font-size:0.8rem;">Nenhum módulo visível.</span>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<script>
(() => {
    // Controle de Abas
    document.querySelectorAll('.gein-tabs[data-tab-group="usuarios"]').forEach((bar) => {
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

    const perfisDisp = <?= json_encode(array_map(static fn(array $pf): array => ['codigo' => $pf['codigo'], 'nome' => $pf['nome'], 'nivel' => (int) ($pf['nivel'] ?? 10)], $perfisLista), JSON_UNESCAPED_UNICODE); ?>;
    const esc = (s) => String(s ?? '').replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;');

    document.getElementById('btn-novo-usuario')?.addEventListener('click', () => {
        const optionsHtml = perfisDisp.map((pf) =>
            `<option value="${esc(pf.codigo)}">${esc(pf.nome)} (Nível ${pf.nivel})</option>`
        ).join('');
        window.GeinSideModal.open({
            title: 'Novo Usuário / Atribuir Licença',
            subtitle: 'Preencha os dados e selecione o perfil hierárquico',
            html: `
                <form method="post" action="/usuarios" class="gein-form-stack">
                    <div>
                        <label for="nu-nome">Nome completo *</label>
                        <input id="nu-nome" type="text" name="nome" required placeholder="Ex: Maria Oliveira">
                    </div>
                    <div>
                        <label for="nu-email">E-mail *</label>
                        <input id="nu-email" type="email" name="email" required placeholder="usuario@empresa.com.br">
                    </div>
                    <div>
                        <label for="nu-cpf">CPF (opcional)</label>
                        <input id="nu-cpf" type="text" name="cpf" placeholder="000.000.000-00">
                    </div>
                    <div>
                        <label for="nu-perfil">Perfil (Hierarquia) *</label>
                        <select id="nu-perfil" name="perfil" required>${optionsHtml}</select>
                    </div>
                    <div>
                        <label for="nu-senha">Senha inicial (mín. 6 caracteres) *</label>
                        <input id="nu-senha" type="password" name="senha" minlength="6" required placeholder="••••••••">
                    </div>
                    <div class="gein-inline" style="justify-content:flex-end; margin-top:0.5rem;">
                        <button type="button" class="gein-btn secondary" onclick="window.GeinSideModal.close()">Cancelar</button>
                        <button type="submit" class="gein-btn">Cadastrar Usuário</button>
                    </div>
                </form>
            `
        });
    });

    document.querySelectorAll('.btn-edit-user').forEach((btn) => {
        btn.addEventListener('click', () => {
            const u = JSON.parse(btn.dataset.user || '{}');
            const optionsHtml = perfisDisp.map((pf) =>
                `<option value="${esc(pf.codigo)}" ${u.perfil === pf.codigo ? 'selected' : ''}>${esc(pf.nome)}</option>`
            ).join('');

            window.GeinSideModal.open({
                title: `Editar Usuário #${u.id}`,
                subtitle: u.email,
                html: `
                    <form method="post" action="/usuarios/${u.id}" class="gein-form">
                        <input type="hidden" name="_method" value="PUT">
                        <div>
                            <label>Nome completo</label>
                            <input type="text" name="nome" value="${esc(u.nome)}" required>
                        </div>
                        <div>
                            <label>E-mail</label>
                            <input type="email" name="email" value="${esc(u.email)}" required>
                        </div>
                        <div>
                            <label>CPF</label>
                            <input type="text" name="cpf" value="${esc(u.cpf)}" placeholder="000.000.000-00">
                        </div>
                        <div>
                            <label>Perfil (Hierarquia)</label>
                            <select name="perfil">${optionsHtml}</select>
                        </div>
                        <div>
                            <label>Status</label>
                            <select name="ativo">
                                <option value="1" ${u.ativo ? 'selected' : ''}>Ativo</option>
                                <option value="0" ${!u.ativo ? 'selected' : ''}>Inativo</option>
                            </select>
                        </div>
                        <div>
                            <label>Nova senha (opcional)</label>
                            <input type="password" name="senha" placeholder="Deixe em branco para manter" minlength="6">
                        </div>
                        <div class="gein-inline" style="justify-content:flex-end; margin-top:0.5rem;">
                            <button type="button" class="gein-btn secondary" onclick="window.GeinSideModal.close()">Cancelar</button>
                            <button type="submit" class="gein-btn">Salvar Alterações</button>
                        </div>
                    </form>
                `
            });
        });
    });
})();
</script>
