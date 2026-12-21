<?php use App\Core\Icon; ?>
<section class="gein-card" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem;">
    <div>
        <h2 style="margin-bottom:0.25rem;">Gestão de Lojistas (Comércios)</h2>
        <p class="gein-muted" style="margin:0;">Área exclusiva do Super Admin para gerenciar comércios clientes da plataforma, planos, limites de licenças e status.</p>
    </div>
    <div class="gein-inline" style="flex-wrap:wrap;">
        <form method="get" action="/lojistas" class="gein-inline">
            <input type="search" name="q" value="<?= htmlspecialchars((string) ($search ?? ''), ENT_QUOTES, 'UTF-8'); ?>" placeholder="Buscar por loja, CNPJ ou responsável...">
            <button type="submit" class="gein-btn sm secondary"><?= Icon::svg('search'); ?> Filtrar</button>
        </form>
        <button type="button" class="gein-btn sm" id="btn-novo-lojista"><?= Icon::svg('plus'); ?> Novo Lojista</button>
    </div>
</section>

<div class="gein-tabs" role="tablist">
    <button type="button" class="gein-tab-btn active" role="tab" data-tab-target="loj-tab-lista">
        <?= Icon::svg('store'); ?> Lojistas Cadastrados
        <span class="gein-tab-count"><?= count($lojistas ?? []); ?></span>
    </button>
    <button type="button" class="gein-tab-btn" role="tab" data-tab-target="loj-tab-resumo">
        <?= Icon::svg('chart-line'); ?> Resumo por Status
    </button>
</div>

<section class="gein-card gein-tab-panel active" id="loj-tab-lista">
    <h3 style="margin-top:0;">Comércios Cadastrados (<?= count($lojistas ?? []); ?>)</h3>
    <?php if (empty($lojistas)): ?>
        <p class="gein-muted">Nenhum lojista cadastrado ainda.</p>
    <?php else: ?>
        <div class="gein-table-wrap">
            <table class="gein-table">
                <thead>
                    <tr>
                        <th>Comércio / CNPJ</th>
                        <th>Responsável</th>
                        <th>Plano / Licenças</th>
                        <th>Vencimento</th>
                        <th>Status</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($lojistas as $l): ?>
                    <?php
                        $st = (string) ($l['status'] ?? 'ativo');
                        $badge = match ($st) {
                            'ativo' => 'success',
                            'trial' => 'info',
                            'suspenso' => 'warning',
                            default => 'danger',
                        };
                    ?>
                    <tr>
                        <td>
                            <strong><?= htmlspecialchars((string) $l['nome_fantasia'], ENT_QUOTES, 'UTF-8'); ?></strong><br>
                            <small class="gein-muted"><?= htmlspecialchars((string) $l['razao_social'], ENT_QUOTES, 'UTF-8'); ?> • <code><?= htmlspecialchars((string) $l['documento'], ENT_QUOTES, 'UTF-8'); ?></code></small>
                        </td>
                        <td>
                            <strong><?= htmlspecialchars((string) $l['responsavel_nome'], ENT_QUOTES, 'UTF-8'); ?></strong><br>
                            <small class="gein-muted"><?= htmlspecialchars((string) $l['email'], ENT_QUOTES, 'UTF-8'); ?><?= !empty($l['telefone']) ? ' • ' . htmlspecialchars((string) $l['telefone'], ENT_QUOTES, 'UTF-8') : ''; ?></small>
                        </td>
                        <td>
                            <span class="gein-badge info"><?= htmlspecialchars((string) ($l['plano_nome'] ?? 'Padrão'), ENT_QUOTES, 'UTF-8'); ?></span><br>
                            <small class="gein-muted">Até <?= (int) ($l['limite_usuarios'] ?? 10); ?> usuários</small>
                        </td>
                        <td><small><?= !empty($l['vencimento']) ? htmlspecialchars(date('d/m/Y', strtotime((string) $l['vencimento'])), ENT_QUOTES, 'UTF-8') : '-'; ?></small></td>
                        <td><span class="gein-badge <?= $badge; ?>"><?= htmlspecialchars(ucfirst($st), ENT_QUOTES, 'UTF-8'); ?></span></td>
                        <td>
                            <div class="gein-inline">
                                <button
                                    type="button"
                                    class="gein-icon-btn edit btn-edit-lojista"
                                    title="Editar lojista"
                                    data-lojista="<?= htmlspecialchars(json_encode([
                                        'id' => (int) $l['id'],
                                        'plano_id' => (int) ($l['plano_id'] ?? 0),
                                        'nome_fantasia' => (string) $l['nome_fantasia'],
                                        'razao_social' => (string) $l['razao_social'],
                                        'documento' => (string) $l['documento'],
                                        'responsavel_nome' => (string) $l['responsavel_nome'],
                                        'email' => (string) $l['email'],
                                        'telefone' => (string) ($l['telefone'] ?? ''),
                                        'endereco' => (string) ($l['endereco'] ?? ''),
                                        'limite_usuarios' => (int) ($l['limite_usuarios'] ?? 10),
                                        'status' => $st,
                                        'vencimento' => (string) ($l['vencimento'] ?? ''),
                                    ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>"
                                >
                                    <?= Icon::svg('pencil'); ?>
                                </button>
                                <form method="post" action="/lojistas/<?= (int)$l['id'] ?>/cobrar">
                                    <input type="hidden" name="csrf" value="<?= $csrfToken ?>">
                                    <button class="gein-btn sm">Gerar cobrança</button>
                                </form>
                                <form method="post" action="/lojistas/<?= (int) $l['id']; ?>" data-confirm="Deseja excluir este lojista permanentemente?" data-confirm-title="Excluir lojista?" data-confirm-btn="Excluir">
                                    <input type="hidden" name="_method" value="DELETE">
                                    <button type="submit" class="gein-icon-btn delete" title="Excluir lojista"><?= Icon::svg('trash'); ?></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<section class="gein-card gein-tab-panel" id="loj-tab-resumo">
    <h3 style="margin-top:0;">Distribuição de Lojistas por Status</h3>
    <div class="grid-5" style="margin-top:0.75rem;">
        <div class="card-s card-status cor-verde"><h4 class="color-ft-1">Ativos</h4><div class="status-row"><?= Icon::svg('store'); ?><h1><?= (int) ($resumo['ativo'] ?? 0); ?></h1></div></div>
        <div class="card-s card-status cor-azul"><h4 class="color-ft-1">Em Teste (Trial)</h4><div class="status-row"><?= Icon::svg('clock'); ?><h1><?= (int) ($resumo['trial'] ?? 0); ?></h1></div></div>
        <div class="card-s card-status cor-amarelo"><h4 class="color-ft-1">Suspensos</h4><div class="status-row"><?= Icon::svg('pause'); ?><h1><?= (int) ($resumo['suspenso'] ?? 0); ?></h1></div></div>
        <div class="card-s card-status cor-vermelho"><h4 class="color-ft-1">Cancelados</h4><div class="status-row"><?= Icon::svg('close'); ?><h1><?= (int) ($resumo['cancelado'] ?? 0); ?></h1></div></div>
    </div>
</section>

<script>
(() => {
    const planos = <?= json_encode(array_map(static fn(array $p): array => ['id' => (int) ($p['id'] ?? 0), 'nome' => (string) $p['nome']], $planos ?? []), JSON_UNESCAPED_UNICODE); ?>;
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const planoOptions = (sel = 0) => planos.map((p) => `<option value="${p.id}" ${p.id === sel ? 'selected' : ''}>${esc(p.nome)}</option>`).join('');

    document.getElementById('btn-novo-lojista')?.addEventListener('click', () => {
        window.GeinSideModal.open({
            title: 'Cadastrar Novo Lojista',
            subtitle: 'Adicione um comércio à plataforma GEIN',
            html: `
                <form method="post" action="/lojistas" class="gein-form-stack">
                    <div>
                        <label>Nome Fantasia *</label>
                        <input type="text" name="nome_fantasia" required placeholder="Ex: Pizzaria Bella Massa">
                    </div>
                    <div>
                        <label>Razão Social *</label>
                        <input type="text" name="razao_social" required placeholder="Ex: Bella Massa Alimentos Ltda">
                    </div>
                    <div class="gein-form-grid">
                        <div>
                            <label>CNPJ ou CPF *</label>
                            <input type="text" name="documento" required placeholder="00.000.000/0001-00">
                        </div>
                        <div>
                            <label>Responsável *</label>
                            <input type="text" name="responsavel_nome" required placeholder="Nome do proprietário">
                        </div>
                    </div>
                    <div class="gein-form-grid">
                        <div>
                            <label>E-mail *</label>
                            <input type="email" name="email" required placeholder="dono@loja.com.br">
                        </div>
                        <div>
                            <label>Telefone / WhatsApp</label>
                            <input type="text" name="telefone" placeholder="(11) 99999-9999">
                        </div>
                    </div>
                    <div>
                        <label>Endereço da Loja</label>
                        <input type="text" name="endereco" placeholder="Rua, nº, bairro, cidade/UF">
                    </div>
                    <div class="gein-form-grid">
                        <div>
                            <label>Plano</label>
                            <select name="plano_id">${planoOptions()}</select>
                        </div>
                        <div>
                            <label>Limite de Usuários</label>
                            <input type="number" name="limite_usuarios" min="1" value="10">
                        </div>
                    </div>
                    <div class="gein-form-grid">
                        <div>
                            <label>Status</label>
                            <select name="status">
                                <option value="ativo">Ativo</option>
                                <option value="trial">Trial (Teste)</option>
                                <option value="suspenso">Suspenso</option>
                            </select>
                        </div>
                        <div>
                            <label>Vencimento</label>
                            <input type="date" name="vencimento" value="<?= date('Y-m-d', strtotime('+30 days')); ?>">
                        </div>
                    </div>
                    <label class="cfg-toggle-item" style="margin:0;">
                        <div>
                            <strong style="font-size:0.84rem;">Criar login de Lojista automaticamente</strong>
                            <small class="gein-muted" style="display:block; font-size:0.74rem;">Cria usuário com perfil "dono" usando o e-mail acima</small>
                        </div>
                        <span class="gein-switch"><input type="checkbox" name="criar_usuario" value="1" checked><span class="gein-switch-slider"></span></span>
                    </label>
                    <div>
                        <label>Senha inicial do Lojista (opcional)</label>
                        <input type="password" name="senha_inicial" minlength="6" placeholder="Mínimo 6 caracteres">
                    </div>
                    <div class="gein-inline" style="justify-content:flex-end; margin-top:0.5rem;">
                        <button type="button" class="gein-btn secondary" onclick="window.GeinSideModal.close()">Cancelar</button>
                        <button type="submit" class="gein-btn">Cadastrar Lojista</button>
                    </div>
                </form>
            `
        });
    });

    document.querySelectorAll('.btn-edit-lojista').forEach((btn) => {
        btn.addEventListener('click', () => {
            const l = JSON.parse(btn.dataset.lojista || '{}');
            window.GeinSideModal.open({
                title: 'Editar Lojista',
                subtitle: `${l.nome_fantasia} • ${l.documento}`,
                html: `
                    <form method="post" action="/lojistas/${l.id}" class="gein-form-stack">
                        <input type="hidden" name="_method" value="PUT">
                        <div>
                            <label>Nome Fantasia *</label>
                            <input type="text" name="nome_fantasia" value="${esc(l.nome_fantasia)}" required>
                        </div>
                        <div>
                            <label>Razão Social *</label>
                            <input type="text" name="razao_social" value="${esc(l.razao_social)}" required>
                        </div>
                        <div class="gein-form-grid">
                            <div>
                                <label>CNPJ / CPF *</label>
                                <input type="text" name="documento" value="${esc(l.documento)}" required>
                            </div>
                            <div>
                                <label>Responsável *</label>
                                <input type="text" name="responsavel_nome" value="${esc(l.responsavel_nome)}" required>
                            </div>
                        </div>
                        <div class="gein-form-grid">
                            <div>
                                <label>E-mail *</label>
                                <input type="email" name="email" value="${esc(l.email)}" required>
                            </div>
                            <div>
                                <label>Telefone</label>
                                <input type="text" name="telefone" value="${esc(l.telefone)}">
                            </div>
                        </div>
                        <div>
                            <label>Endereço</label>
                            <input type="text" name="endereco" value="${esc(l.endereco)}">
                        </div>
                        <div class="gein-form-grid">
                            <div>
                                <label>Plano</label>
                                <select name="plano_id">${planoOptions(Number(l.plano_id || 0))}</select>
                            </div>
                            <div>
                                <label>Limite de Usuários</label>
                                <input type="number" name="limite_usuarios" min="1" value="${Number(l.limite_usuarios || 10)}">
                            </div>
                        </div>
                        <div class="gein-form-grid">
                            <div>
                                <label>Status</label>
                                <select name="status">
                                    <option value="ativo" ${l.status === 'ativo' ? 'selected' : ''}>Ativo</option>
                                    <option value="trial" ${l.status === 'trial' ? 'selected' : ''}>Trial</option>
                                    <option value="suspenso" ${l.status === 'suspenso' ? 'selected' : ''}>Suspenso</option>
                                    <option value="cancelado" ${l.status === 'cancelado' ? 'selected' : ''}>Cancelado</option>
                                </select>
                            </div>
                            <div>
                                <label>Vencimento</label>
                                <input type="date" name="vencimento" value="${esc(l.vencimento)}">
                            </div>
                        </div>
                        <div class="gein-inline" style="justify-content:flex-end; margin-top:0.5rem;">
                            <button type="button" class="gein-btn secondary" onclick="window.GeinSideModal.close()">Cancelar</button>
                            <button type="submit" class="gein-btn">Salvar alterações</button>
                        </div>
                    </form>
                `
            });
        });
    });
})();
</script>
