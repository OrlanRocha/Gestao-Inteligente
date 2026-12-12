<?php use App\Core\Auth; use App\Core\Icon; ?>
<section class="gein-card" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem;">
    <div>
        <h2 style="margin-bottom:0.25rem;">Gestão de Fornecedores</h2>
        <p class="gein-muted" style="margin:0;">Vincule fornecedores às entradas de estoque para manter histórico de compras e reposição.</p>
    </div>
    <div class="gein-inline" style="flex-wrap:wrap;">
        <form method="get" action="/fornecedores" class="gein-inline">
            <input type="search" name="q" value="<?= htmlspecialchars((string) ($search ?? ''), ENT_QUOTES, 'UTF-8'); ?>" placeholder="Buscar por nome, CNPJ ou categoria...">
            <button type="submit" class="gein-btn sm secondary"><?= Icon::svg('search'); ?> Filtrar</button>
        </form>
        <?php if (Auth::canEdit('fornecedores')): ?>
            <button type="button" class="gein-btn sm" id="btn-novo-fornecedor"><?= Icon::svg('plus'); ?> Novo Fornecedor</button>
        <?php endif; ?>
    </div>
</section>

<section class="gein-card">
    <h3 style="margin-top:0;">Fornecedores Cadastrados (<?= count($fornecedores ?? []); ?>)</h3>

    <?php if (empty($fornecedores)): ?>
        <p class="gein-muted">Nenhum fornecedor encontrado.</p>
    <?php else: ?>
        <div class="gein-table-wrap">
            <table class="gein-table">
                <thead>
                    <tr>
                        <th>Fornecedor</th>
                        <th>CNPJ</th>
                        <th>Categoria</th>
                        <th>Contato</th>
                        <th>Status</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($fornecedores as $f): ?>
                    <tr>
                        <td>
                            <strong><?= htmlspecialchars((string) ($f['nome_fantasia'] ?: $f['razao_social']), ENT_QUOTES, 'UTF-8'); ?></strong>
                            <?php if (!empty($f['nome_fantasia'])): ?>
                                <br><small class="gein-muted"><?= htmlspecialchars((string) $f['razao_social'], ENT_QUOTES, 'UTF-8'); ?></small>
                            <?php endif; ?>
                            <?php if (!empty($f['observacoes'])): ?>
                                <br><small class="gein-muted"><?= htmlspecialchars((string) $f['observacoes'], ENT_QUOTES, 'UTF-8'); ?></small>
                            <?php endif; ?>
                        </td>
                        <td><code><?= htmlspecialchars((string) $f['cnpj'], ENT_QUOTES, 'UTF-8'); ?></code></td>
                        <td><span class="gein-badge info"><?= htmlspecialchars((string) ($f['categoria'] ?? 'Geral'), ENT_QUOTES, 'UTF-8'); ?></span></td>
                        <td>
                            <?= htmlspecialchars((string) ($f['telefone'] ?: '-'), ENT_QUOTES, 'UTF-8'); ?>
                            <?php if (!empty($f['email'])): ?>
                                <br><small class="gein-muted"><?= htmlspecialchars((string) $f['email'], ENT_QUOTES, 'UTF-8'); ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="gein-badge <?= !empty($f['ativo']) ? 'success' : 'danger'; ?>">
                                <?= !empty($f['ativo']) ? 'Ativo' : 'Inativo'; ?>
                            </span>
                        </td>
                        <td>
                            <div class="gein-inline">
                                <?php if (Auth::canEdit('fornecedores')): ?>
                                    <button
                                        type="button"
                                        class="gein-icon-btn edit btn-edit-fornecedor"
                                        title="Editar fornecedor"
                                        aria-label="Editar fornecedor"
                                        data-fornecedor="<?= htmlspecialchars(json_encode([
                                            'id' => (int) $f['id'],
                                            'razao_social' => (string) $f['razao_social'],
                                            'nome_fantasia' => (string) ($f['nome_fantasia'] ?? ''),
                                            'cnpj' => (string) $f['cnpj'],
                                            'categoria' => (string) ($f['categoria'] ?? 'Geral'),
                                            'telefone' => (string) ($f['telefone'] ?? ''),
                                            'email' => (string) ($f['email'] ?? ''),
                                            'endereco' => (string) ($f['endereco'] ?? ''),
                                            'observacoes' => (string) ($f['observacoes'] ?? ''),
                                            'ativo' => (int) ($f['ativo'] ?? 1),
                                        ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>"
                                    >
                                        <?= Icon::svg('pencil'); ?>
                                    </button>
                                <?php endif; ?>
                                <?php if (Auth::canDelete('fornecedores')): ?>
                                    <form method="post" action="/fornecedores/<?= (int) $f['id']; ?>" data-confirm="Deseja excluir este fornecedor?" data-confirm-title="Excluir fornecedor?" data-confirm-btn="Excluir">
                                        <input type="hidden" name="_method" value="DELETE">
                                        <button type="submit" class="gein-icon-btn delete" title="Excluir fornecedor" aria-label="Excluir fornecedor"><?= Icon::svg('trash'); ?></button>
                                    </form>
                                <?php endif; ?>
                                <?php if (!Auth::canEdit('fornecedores') && !Auth::canDelete('fornecedores')): ?>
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
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

    document.getElementById('btn-novo-fornecedor')?.addEventListener('click', () => {
        window.GeinSideModal.open({
            title: 'Cadastrar Novo Fornecedor',
            subtitle: 'Fornecedor para reposição e entradas de estoque',
            html: `
                <form method="post" action="/fornecedores" class="gein-form-stack">
                    <div>
                        <label for="nf-razao">Razão Social *</label>
                        <input id="nf-razao" type="text" name="razao_social" required placeholder="Ex: Distribuidora Alimentos Brasil Ltda">
                    </div>
                    <div>
                        <label for="nf-fantasia">Nome Fantasia</label>
                        <input id="nf-fantasia" type="text" name="nome_fantasia" placeholder="Ex: Brasil Food">
                    </div>
                    <div class="gein-form-grid">
                        <div>
                            <label for="nf-cnpj">CNPJ *</label>
                            <input id="nf-cnpj" type="text" name="cnpj" required placeholder="00.000.000/0001-00">
                        </div>
                        <div>
                            <label for="nf-cat">Categoria</label>
                            <input id="nf-cat" type="text" name="categoria" value="Geral">
                        </div>
                    </div>
                    <div class="gein-form-grid">
                        <div>
                            <label for="nf-tel">Telefone / WhatsApp</label>
                            <input id="nf-tel" type="text" name="telefone" placeholder="(11) 99999-9999">
                        </div>
                        <div>
                            <label for="nf-email">E-mail Comercial</label>
                            <input id="nf-email" type="email" name="email" placeholder="comercial@fornecedor.com.br">
                        </div>
                    </div>
                    <div>
                        <label for="nf-end">Endereço</label>
                        <input id="nf-end" type="text" name="endereco" placeholder="Rua, número, bairro, cidade/UF">
                    </div>
                    <div>
                        <label for="nf-obs">Observações</label>
                        <textarea id="nf-obs" name="observacoes" rows="3" placeholder="Prazo de entrega, pedido mínimo, condições"></textarea>
                    </div>
                    <div class="gein-inline" style="justify-content:flex-end; margin-top:0.5rem;">
                        <button type="button" class="gein-btn secondary" onclick="window.GeinSideModal.close()">Cancelar</button>
                        <button type="submit" class="gein-btn">Cadastrar Fornecedor</button>
                    </div>
                </form>
            `
        });
    });

    document.querySelectorAll('.btn-edit-fornecedor').forEach((btn) => {
        btn.addEventListener('click', () => {
            const f = JSON.parse(btn.dataset.fornecedor || '{}');
            const html = `
                <form method="post" action="/fornecedores/${f.id}" class="gein-form-stack">
                    <input type="hidden" name="_method" value="PUT">
                    <div>
                        <label for="sf-razao">Razão Social *</label>
                        <input id="sf-razao" type="text" name="razao_social" value="${esc(f.razao_social)}" required>
                    </div>
                    <div>
                        <label for="sf-fantasia">Nome Fantasia</label>
                        <input id="sf-fantasia" type="text" name="nome_fantasia" value="${esc(f.nome_fantasia)}">
                    </div>
                    <div class="gein-form-grid">
                        <div>
                            <label for="sf-cnpj">CNPJ *</label>
                            <input id="sf-cnpj" type="text" name="cnpj" value="${esc(f.cnpj)}" required>
                        </div>
                        <div>
                            <label for="sf-cat">Categoria</label>
                            <input id="sf-cat" type="text" name="categoria" value="${esc(f.categoria)}">
                        </div>
                    </div>
                    <div class="gein-form-grid">
                        <div>
                            <label for="sf-tel">Telefone</label>
                            <input id="sf-tel" type="text" name="telefone" value="${esc(f.telefone)}">
                        </div>
                        <div>
                            <label for="sf-email">E-mail</label>
                            <input id="sf-email" type="email" name="email" value="${esc(f.email)}">
                        </div>
                    </div>
                    <div>
                        <label for="sf-end">Endereço</label>
                        <input id="sf-end" type="text" name="endereco" value="${esc(f.endereco)}">
                    </div>
                    <div>
                        <label for="sf-obs">Observações</label>
                        <textarea id="sf-obs" name="observacoes" rows="3">${esc(f.observacoes)}</textarea>
                    </div>
                    <div>
                        <label for="sf-ativo">Status</label>
                        <select id="sf-ativo" name="ativo">
                            <option value="1" ${f.ativo ? 'selected' : ''}>Ativo</option>
                            <option value="0" ${!f.ativo ? 'selected' : ''}>Inativo</option>
                        </select>
                    </div>
                    <div class="gein-inline" style="justify-content:flex-end; margin-top:0.5rem;">
                        <button type="button" class="gein-btn secondary" onclick="window.GeinSideModal.close()">Cancelar</button>
                        <button type="submit" class="gein-btn">Salvar alterações</button>
                    </div>
                </form>
            `;
            window.GeinSideModal.open({
                title: 'Editar Fornecedor',
                subtitle: `${f.nome_fantasia || f.razao_social} • ${f.cnpj}`,
                html
            });
        });
    });
})();
</script>
