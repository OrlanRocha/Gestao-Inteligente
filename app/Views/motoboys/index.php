<?php use App\Core\Auth; use App\Core\Icon; ?>
<section class="gein-card" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem;">
    <div>
        <h2 style="margin-bottom:0.25rem;">Gestão de Motoboys / Entregadores</h2>
        <p class="gein-muted" style="margin:0;">Cadastre e acompanhe os entregadores da loja, veículos, placas, taxas e entregas do dia.</p>
    </div>
    <div class="gein-inline" style="flex-wrap:wrap;">
        <form method="get" action="/motoboys" class="gein-inline">
            <input type="search" name="q" value="<?= htmlspecialchars((string) ($search ?? ''), ENT_QUOTES, 'UTF-8'); ?>" placeholder="Buscar por nome, placa ou telefone...">
            <button type="submit" class="gein-btn sm secondary"><?= Icon::svg('search'); ?> Filtrar</button>
        </form>
        <?php if (Auth::canEdit('motoboys')): ?>
            <button type="button" class="gein-btn sm" id="btn-novo-motoboy"><?= Icon::svg('plus'); ?> Novo Motoboy</button>
        <?php endif; ?>
        <a href="/minhas-entregas" class="gein-btn sm secondary"><?= Icon::svg('truck'); ?> Portal de Rotas</a>
    </div>
</section>

<div class="gein-tabs" role="tablist">
    <button type="button" class="gein-tab-btn active" role="tab" data-tab-target="mb-tab-lista">
        <?= Icon::svg('truck'); ?> Equipe de Entregadores
        <span class="gein-tab-count"><?= count($motoboys ?? []); ?></span>
    </button>
    <button type="button" class="gein-tab-btn" role="tab" data-tab-target="mb-tab-resumo">
        <?= Icon::svg('chart-line'); ?> Disponibilidade &amp; Entregas Hoje
    </button>
</div>

<section class="gein-card gein-tab-panel active" id="mb-tab-lista">
    <h3 style="margin-top:0;">Motoboys Cadastrados (<?= count($motoboys ?? []); ?>)</h3>
    <?php if (empty($motoboys)): ?>
        <p class="gein-muted">Nenhum motoboy cadastrado ainda.</p>
    <?php else: ?>
        <div class="gein-table-wrap">
            <table class="gein-table">
                <thead>
                    <tr>
                        <th>Entregador</th>
                        <th>Veículo / Placa</th>
                        <th>Contato / WhatsApp</th>
                        <th>Taxa Padrão</th>
                        <th>Entregas Hoje</th>
                        <th>Disponibilidade</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($motoboys as $m): ?>
                    <?php
                        $disp = (string) ($m['status_disponibilidade'] ?? 'disponivel');
                        $dispBadge = match ($disp) {
                            'disponivel' => 'success',
                            'em_rota' => 'warning',
                            default => 'danger',
                        };
                        $dispLabel = ($disponibilidades[$disp] ?? ucfirst($disp));
                        $veicLabel = ($veiculos[$m['veiculo'] ?? 'moto'] ?? 'Moto');
                    ?>
                    <tr>
                        <td>
                            <strong><?= htmlspecialchars((string) $m['nome'], ENT_QUOTES, 'UTF-8'); ?></strong>
                            <?php if (!empty($m['usuario_email'])): ?>
                                <br><small class="gein-muted">Login: <?= htmlspecialchars((string) $m['usuario_email'], ENT_QUOTES, 'UTF-8'); ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="gein-badge info"><?= htmlspecialchars($veicLabel, ENT_QUOTES, 'UTF-8'); ?></span>
                            <?php if (!empty($m['placa'])): ?>
                                <code><?= htmlspecialchars((string) $m['placa'], ENT_QUOTES, 'UTF-8'); ?></code>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?= htmlspecialchars((string) ($m['telefone'] ?: '-'), ENT_QUOTES, 'UTF-8'); ?>
                            <?php if (!empty($m['cpf'])): ?>
                                <br><small class="gein-muted">CPF: <?= htmlspecialchars((string) $m['cpf'], ENT_QUOTES, 'UTF-8'); ?></small>
                            <?php endif; ?>
                        </td>
                        <td><strong>R$ <?= number_format((float) ($m['taxa_padrao'] ?? 6), 2, ',', '.'); ?></strong></td>
                        <td>
                            <strong><?= (int) ($m['entregas_hoje'] ?? 0); ?></strong> hoje
                            <?php if ((int) ($m['entregas_abertas'] ?? 0) > 0): ?>
                                <br><span class="gein-badge warning"><?= (int) $m['entregas_abertas']; ?> em aberto</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="gein-badge <?= $dispBadge; ?>"><?= htmlspecialchars($dispLabel, ENT_QUOTES, 'UTF-8'); ?></span>
                            <?php if (!empty($m['ultima_lat']) && !empty($m['ultima_lng'])): ?>
                                <br><a href="https://www.google.com/maps?q=<?= urlencode((string) $m['ultima_lat'] . ',' . (string) $m['ultima_lng']); ?>" target="_blank" rel="noopener" style="font-size:0.74rem; color:#3DBFA7; text-decoration:none;">📍 Último GPS</a>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="gein-inline">
                                <?php if (Auth::canEdit('motoboys')): ?>
                                    <button
                                        type="button"
                                        class="gein-icon-btn edit btn-edit-motoboy"
                                        title="Editar motoboy"
                                        data-motoboy="<?= htmlspecialchars(json_encode([
                                            'id' => (int) $m['id'],
                                            'nome' => (string) $m['nome'],
                                            'cpf' => (string) ($m['cpf'] ?? ''),
                                            'telefone' => (string) ($m['telefone'] ?? ''),
                                            'whatsapp' => (string) ($m['whatsapp'] ?? ''),
                                            'veiculo' => (string) ($m['veiculo'] ?? 'moto'),
                                            'placa' => (string) ($m['placa'] ?? ''),
                                            'cnh' => (string) ($m['cnh'] ?? ''),
                                            'status_disponibilidade' => $disp,
                                            'taxa_padrao' => (string) ($m['taxa_padrao'] ?? '6.00'),
                                            'ativo' => (int) ($m['ativo'] ?? 1),
                                        ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>"
                                    >
                                        <?= Icon::svg('pencil'); ?>
                                    </button>
                                <?php endif; ?>
                                <?php if (Auth::canDelete('motoboys')): ?>
                                    <form method="post" action="/motoboys/<?= (int) $m['id']; ?>" data-confirm="Deseja remover este motoboy?" data-confirm-title="Excluir motoboy?" data-confirm-btn="Excluir">
                                        <input type="hidden" name="_method" value="DELETE">
                                        <button type="submit" class="gein-icon-btn delete" title="Excluir motoboy"><?= Icon::svg('trash'); ?></button>
                                    </form>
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

<section class="gein-card gein-tab-panel" id="mb-tab-resumo">
    <h3 style="margin-top:0;">Resumo Operacional dos Entregadores</h3>
    <?php
        $qtdDisp = 0; $qtdRota = 0; $qtdOff = 0; $totalHoje = 0;
        foreach (($motoboys ?? []) as $m) {
            $d = (string) ($m['status_disponibilidade'] ?? 'disponivel');
            if ($d === 'disponivel') $qtdDisp++;
            elseif ($d === 'em_rota') $qtdRota++;
            else $qtdOff++;
            $totalHoje += (int) ($m['entregas_hoje'] ?? 0);
        }
    ?>
    <div class="grid-5" style="margin-top:0.75rem;">
        <div class="card-s card-status cor-verde"><h4 class="color-ft-1">Disponíveis</h4><div class="status-row"><?= Icon::svg('truck'); ?><h1><?= $qtdDisp; ?></h1></div></div>
        <div class="card-s card-status cor-amarelo"><h4 class="color-ft-1">Em Rota</h4><div class="status-row"><?= Icon::svg('pin'); ?><h1><?= $qtdRota; ?></h1></div></div>
        <div class="card-s card-status cor-vermelho"><h4 class="color-ft-1">Offline</h4><div class="status-row"><?= Icon::svg('pause'); ?><h1><?= $qtdOff; ?></h1></div></div>
        <div class="card-s card-status cor-azul"><h4 class="color-ft-1">Entregas Hoje</h4><div class="status-row"><?= Icon::svg('check-square'); ?><h1><?= $totalHoje; ?></h1></div></div>
    </div>
</section>

<script>
(() => {
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

    document.getElementById('btn-novo-motoboy')?.addEventListener('click', () => {
        window.GeinSideModal.open({
            title: 'Cadastrar Novo Motoboy',
            subtitle: 'Adicione um entregador com acesso ao Portal de Rotas',
            html: `
                <form method="post" action="/motoboys" class="gein-form-stack">
                    <label>Vincular a um funcionário da filial
                    <select name="usuario_id"><option value="">Sem vínculo ou novo login</option>
                    <?php foreach ($equipe as $func): ?><option value="<?= (int)$func['id'] ?>">${esc(<?= json_encode($func['nome'],JSON_HEX_TAG|JSON_HEX_QUOT|JSON_HEX_AMP|JSON_HEX_APOS) ?>)}</option><?php endforeach ?>
                    </select></label><p>Para usar uma conta existente, deixe e-mail e senha em branco. Libere Minhas Entregas no perfil e na filial.</p>
                    <div>
                        <label>Nome Completo *</label>
                        <input type="text" name="nome" required placeholder="Ex: Rafael Mota">
                    </div>
                    <div class="gein-form-grid">
                        <div>
                            <label>CPF</label>
                            <input type="text" name="cpf" placeholder="000.000.000-00">
                        </div>
                        <div>
                            <label>Telefone / WhatsApp</label>
                            <input type="text" name="telefone" placeholder="(11) 99999-9999">
                        </div>
                    </div>
                    <div class="gein-form-grid">
                        <div>
                            <label>Veículo</label>
                            <select name="veiculo">
                                <option value="moto">Motocicleta</option>
                                <option value="bicicleta">Bicicleta</option>
                                <option value="carro">Carro</option>
                                <option value="a_pe">A pé</option>
                            </select>
                        </div>
                        <div>
                            <label>Placa</label>
                            <input type="text" name="placa" placeholder="ABC-1D23">
                        </div>
                    </div>
                    <div class="gein-form-grid">
                        <div>
                            <label>CNH</label>
                            <input type="text" name="cnh" placeholder="Número CNH">
                        </div>
                        <div>
                            <label>Taxa Padrão (R$)</label>
                            <input type="number" step="0.01" min="0" name="taxa_padrao" value="6.00">
                        </div>
                    </div>
                    <hr style="border:none; border-top:1px solid var(--gein-border); margin:0.25rem 0;">
                    <small class="gein-muted"><strong>Acesso ao Portal do Motoboy (/minhas-entregas)</strong> — opcional:</small>
                    <div class="gein-form-grid">
                        <div>
                            <label>E-mail de Login</label>
                            <input type="email" name="email" placeholder="motoboy@loja.com">
                        </div>
                        <div>
                            <label>Senha inicial</label>
                            <input type="password" name="senha_inicial" minlength="6" placeholder="Mínimo 6 caracteres">
                        </div>
                    </div>
                    <div class="gein-inline" style="justify-content:flex-end; margin-top:0.5rem;">
                        <button type="button" class="gein-btn secondary" onclick="window.GeinSideModal.close()">Cancelar</button>
                        <button type="submit" class="gein-btn">Cadastrar Motoboy</button>
                    </div>
                </form>
            `
        });
    });

    document.querySelectorAll('.btn-edit-motoboy').forEach((btn) => {
        btn.addEventListener('click', () => {
            const m = JSON.parse(btn.dataset.motoboy || '{}');
            window.GeinSideModal.open({
                title: 'Editar Motoboy',
                subtitle: `${m.nome}${m.placa ? ' • ' + m.placa : ''}`,
                html: `
                    <form method="post" action="/motoboys/${m.id}" class="gein-form-stack">
                        <input type="hidden" name="_method" value="PUT">
                        <div>
                            <label>Nome Completo *</label>
                            <input type="text" name="nome" value="${esc(m.nome)}" required>
                        </div>
                        <div class="gein-form-grid">
                            <div>
                                <label>CPF</label>
                                <input type="text" name="cpf" value="${esc(m.cpf)}">
                            </div>
                            <div>
                                <label>Telefone / WhatsApp</label>
                                <input type="text" name="telefone" value="${esc(m.telefone)}">
                            </div>
                        </div>
                        <div class="gein-form-grid">
                            <div>
                                <label>Veículo</label>
                                <select name="veiculo">
                                    <option value="moto" ${m.veiculo === 'moto' ? 'selected' : ''}>Motocicleta</option>
                                    <option value="bicicleta" ${m.veiculo === 'bicicleta' ? 'selected' : ''}>Bicicleta</option>
                                    <option value="carro" ${m.veiculo === 'carro' ? 'selected' : ''}>Carro</option>
                                    <option value="a_pe" ${m.veiculo === 'a_pe' ? 'selected' : ''}>A pé</option>
                                </select>
                            </div>
                            <div>
                                <label>Placa</label>
                                <input type="text" name="placa" value="${esc(m.placa)}">
                            </div>
                        </div>
                        <div class="gein-form-grid">
                            <div>
                                <label>CNH</label>
                                <input type="text" name="cnh" value="${esc(m.cnh)}">
                            </div>
                            <div>
                                <label>Taxa Padrão (R$)</label>
                                <input type="number" step="0.01" min="0" name="taxa_padrao" value="${esc(m.taxa_padrao)}">
                            </div>
                        </div>
                        <div class="gein-form-grid">
                            <div>
                                <label>Disponibilidade</label>
                                <select name="status_disponibilidade">
                                    <option value="disponivel" ${m.status_disponibilidade === 'disponivel' ? 'selected' : ''}>Disponível</option>
                                    <option value="em_rota" ${m.status_disponibilidade === 'em_rota' ? 'selected' : ''}>Em rota</option>
                                    <option value="offline" ${m.status_disponibilidade === 'offline' ? 'selected' : ''}>Offline</option>
                                </select>
                            </div>
                            <div>
                                <label>Status</label>
                                <select name="ativo">
                                    <option value="1" ${m.ativo ? 'selected' : ''}>Ativo</option>
                                    <option value="0" ${!m.ativo ? 'selected' : ''}>Inativo</option>
                                </select>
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
