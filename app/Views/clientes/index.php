<?php use App\Core\Icon; ?>
<section class="gein-card" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem;">
    <div>
        <h2 style="margin-bottom:0.25rem;"><?= htmlspecialchars($title ?? 'Gestão de Clientes', ENT_QUOTES, 'UTF-8'); ?></h2>
        <p class="gein-muted" style="margin:0;">Cadastre e gerencie a carteira de clientes para vendas, delivery e assinaturas.</p>
    </div>
    <div class="gein-inline" style="flex-wrap:wrap;">
        <form method="get" action="/clientes" class="gein-inline">
            <input type="text" name="q" value="<?= htmlspecialchars($search ?? '', ENT_QUOTES, 'UTF-8'); ?>" placeholder="Buscar por nome, CPF/CNPJ ou e-mail">
            <button type="submit" class="gein-btn secondary sm">Buscar</button>
            <?php if (!empty($search)): ?>
                <a class="gein-btn sm secondary" href="/clientes">Limpar</a>
            <?php endif; ?>
        </form>
        <?php if (\App\Core\Auth::canEdit('clientes')): ?>
            <button type="button" class="gein-btn sm" id="btn-novo-cliente"><?= Icon::svg('plus'); ?> Novo Cliente</button>
        <?php endif; ?>
    </div>
</section>

<section class="gein-card">
    <h3>Clientes Cadastrados (<?= count($clientes ?? []); ?>)</h3>
    <?php if (empty($clientes)): ?>
        <p class="gein-muted">Nenhum cliente encontrado.</p>
    <?php else: ?>
        <div class="gein-table-wrap">
            <table class="gein-table">
                <thead>
                    <tr>
                        <th>Razão Social / Nome</th>
                        <th>Documento</th>
                        <th>Contato</th>
                        <th>Endereço</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($clientes as $cliente): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($cliente['razao_social'], ENT_QUOTES, 'UTF-8'); ?></strong></td>
                        <td><code><?= htmlspecialchars($cliente['documento'], ENT_QUOTES, 'UTF-8'); ?></code></td>
                        <td>
                            <?= htmlspecialchars($cliente['email'] ?? '-', ENT_QUOTES, 'UTF-8'); ?><br>
                            <small class="gein-muted"><?= htmlspecialchars($cliente['telefone'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></small>
                        </td>
                        <td><small><?= htmlspecialchars($cliente['endereco'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></small></td>
                        <td>
                            <div class="gein-inline">
                                <?php if (\App\Core\Auth::canEdit('clientes')): ?>
                                    <button
                                        type="button"
                                        class="gein-icon-btn edit btn-edit-cliente"
                                        title="Editar cliente"
                                        aria-label="Editar cliente"
                                        data-cliente="<?= htmlspecialchars(json_encode([
                                            'id' => (int) $cliente['id'],
                                            'razao_social' => (string) $cliente['razao_social'],
                                            'documento' => (string) $cliente['documento'],
                                            'email' => (string) ($cliente['email'] ?? ''),
                                            'telefone' => (string) ($cliente['telefone'] ?? ''),
                                            'endereco' => (string) ($cliente['endereco'] ?? ''),
                                        ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>"
                                    >
                                        <?= Icon::svg('pencil'); ?>
                                    </button>
                                <?php endif; ?>
                                <?php if (\App\Core\Auth::canDelete('clientes')): ?>
                                    <form method="post" action="/clientes/<?= (int) $cliente['id']; ?>" data-confirm="Deseja excluir este cliente permanentemente?" data-confirm-title="Excluir cliente?" data-confirm-btn="Excluir">
                                        <input type="hidden" name="_method" value="DELETE">
                                        <button type="submit" class="gein-icon-btn delete" title="Excluir cliente" aria-label="Excluir cliente"><?= Icon::svg('trash'); ?></button>
                                    </form>
                                <?php endif; ?>
                                <?php if (!\App\Core\Auth::canEdit('clientes') && !\App\Core\Auth::canDelete('clientes')): ?>
                                    <span class="gein-muted">—</span>
                                <?php endif; ?>
                            </div>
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
    const esc = (s) => String(s ?? '').replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;');

    document.getElementById('btn-novo-cliente')?.addEventListener('click', () => {
        window.GeinSideModal.open({
            title: 'Cadastrar Novo Cliente',
            subtitle: 'Adicione um cliente à sua carteira',
            html: `
                <form method="post" action="/clientes" class="gein-form-stack">
                    <div>
                        <label for="nc-nome">Razão Social / Nome *</label>
                        <input id="nc-nome" type="text" name="razao_social" required>
                    </div>
                    <div>
                        <label for="nc-doc">CPF ou CNPJ *</label>
                        <input id="nc-doc" type="text" name="documento" placeholder="Somente números ou formatado" required>
                    </div>
                    <div>
                        <label for="nc-email">E-mail</label>
                        <input id="nc-email" type="email" name="email" placeholder="contato@cliente.com">
                    </div>
                    <div>
                        <label for="nc-tel">Telefone</label>
                        <input id="nc-tel" type="text" name="telefone" placeholder="(11) 99999-9999">
                    </div>
                    <div>
                        <label for="nc-end">Endereço completo</label>
                        <input id="nc-end" type="text" name="endereco" placeholder="Rua, número, bairro, cidade/UF">
                    </div>
                    <div class="gein-inline" style="justify-content:flex-end; margin-top:0.5rem;">
                        <button type="button" class="gein-btn secondary" onclick="window.GeinSideModal.close()">Cancelar</button>
                        <button type="submit" class="gein-btn">Cadastrar Cliente</button>
                    </div>
                </form>
            `
        });
    });

    document.querySelectorAll('.btn-edit-cliente').forEach((btn) => {
        btn.addEventListener('click', () => {
            const c = JSON.parse(btn.dataset.cliente || '{}');
            window.GeinSideModal.open({
                title: 'Editar Cliente',
                subtitle: c.documento,
                html: `
                    <form method="post" action="/clientes/${c.id}" class="gein-form">
                        <input type="hidden" name="_method" value="PUT">
                        <div>
                            <label>Razão Social / Nome</label>
                            <input type="text" name="razao_social" value="${esc(c.razao_social)}" required>
                        </div>
                        <div>
                            <label>CPF / CNPJ</label>
                            <input type="text" name="documento" value="${esc(c.documento)}" required>
                        </div>
                        <div>
                            <label>E-mail</label>
                            <input type="email" name="email" value="${esc(c.email)}">
                        </div>
                        <div>
                            <label>Telefone</label>
                            <input type="text" name="telefone" value="${esc(c.telefone)}">
                        </div>
                        <div>
                            <label>Endereço Completo</label>
                            <input type="text" name="endereco" value="${esc(c.endereco)}">
                        </div>
                        <div class="gein-inline" style="justify-content:flex-end; margin-top:0.5rem;">
                            <button type="button" class="gein-btn secondary" onclick="window.GeinSideModal.close()">Cancelar</button>
                            <button type="submit" class="gein-btn">Salvar Cliente</button>
                        </div>
                    </form>
                `
            });
        });
    });
})();
</script>

