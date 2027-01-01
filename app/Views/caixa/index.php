<?php use App\Core\Icon; ?>
<div class="gein-tabs" role="tablist">
    <button type="button" class="gein-tab-btn active" role="tab" data-tab-target="caixa-tab-operacao">
        <?= Icon::svg('wallet'); ?> Turno
        <span class="gein-tab-count"><?= empty($sessao) ? 'Fechado' : 'Aberto'; ?></span>
    </button>
    <button type="button" class="gein-tab-btn" role="tab" data-tab-target="caixa-tab-terminais">
        <?= Icon::svg('cash-register'); ?> Terminais
        <span class="gein-tab-count"><?= count($terminais ?? []); ?></span>
    </button>
    <button type="button" class="gein-tab-btn" role="tab" data-tab-target="caixa-tab-historico">
        <?= Icon::svg('list'); ?> Histórico
        <span class="gein-tab-count"><?= count($historico ?? []); ?></span>
    </button>
</div>

<div class="gein-tab-panel active" id="caixa-tab-operacao">
<?php if (empty($sessao)): ?>
    <section class="gein-card">
        <div class="gein-inline" style="justify-content:space-between; flex-wrap:wrap; gap:0.75rem; margin-bottom:0.75rem;">
            <div>
                <h3 style="margin:0;">Começar o turno</h3>
                <p class="gein-muted" style="margin:0.25rem 0 0;">Escolha o caixa que vai usar e conte o dinheiro na gaveta. Se começar sem troco, informe zero.</p>
            </div>
            <span class="gein-badge danger">Caixa Fechado</span>
        </div>

        <form method="post" action="/caixa/abrir" class="gein-form-grid">
                <input type="hidden" name="csrf" value="<?= $csrfToken ?>">
            <div>
                <label for="caixa-terminal">Qual caixa vai usar? *</label>
                <select id="caixa-terminal" name="terminal_id" required>
                    <?php if (!$livres): ?><option value="">Nenhum terminal livre</option><?php endif; ?>
                    <?php foreach ($livres as $t): ?>
                        <option value="<?= (int) $t['id']; ?>">
                            <?= htmlspecialchars((string) $t['codigo'] . ' — ' . (string) $t['nome'], ENT_QUOTES, 'UTF-8'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="caixa-abertura">Dinheiro para troco (R$) *</label>
                <input id="caixa-abertura" inputmode="decimal" type="number" step="0.01" min="0" name="valor_abertura" placeholder="Ex. 50,00" required>
                <button class="op-skip" type="button" id="caixa-sem-troco">Começar sem troco (R$ 0,00)</button>
            </div>
            <div>
                <label for="caixa-obs-abertura">Observação (opcional)</label>
                <input id="caixa-obs-abertura" type="text" name="observacao" placeholder="Ex. Turno da manhã">
            </div>
            <div style="display:flex; align-items:flex-end;">
                <button type="submit" class="gein-btn" <?= !$livres?'disabled':'' ?>><?= Icon::svg('wallet'); ?> Abrir caixa</button>
                <?php if (!$livres): ?><p>Não há caixa livre. Confira os turnos em andamento ou cadastre um caixa em Terminais.</p><?php endif ?>
            </div>
        </form>
    </section>
<?php else: ?>
    <?php $r = $sessao['resumo']; ?>
    <section class="gein-card">
        <div class="gein-inline" style="justify-content:space-between; flex-wrap:wrap; gap:0.75rem;">
            <div>
                <h3 style="margin:0;"><?= htmlspecialchars((string) ($sessao['terminal_nome'] ?: ('Caixa #' . (int) $sessao['id'])), ENT_QUOTES, 'UTF-8'); ?> — Sessão #<?= (int) $sessao['id']; ?></h3>
                <p class="gein-muted" style="margin:0.25rem 0 0;">
                    Operador: <strong><?= htmlspecialchars((string) $sessao['operador_nome'], ENT_QUOTES, 'UTF-8'); ?></strong> •
                    Aberto em <?= htmlspecialchars((string) $sessao['aberto_em'], ENT_QUOTES, 'UTF-8'); ?>
                    <?php if (!empty($sessao['observacao_abertura'])): ?>
                        • <em><?= htmlspecialchars((string) $sessao['observacao_abertura'], ENT_QUOTES, 'UTF-8'); ?></em>
                    <?php endif; ?>
                </p>
            </div>
            <div class="gein-inline">
                <a href="/pos" class="gein-btn sm secondary"><?= Icon::svg('cash-register'); ?> Fazer uma venda</a>
                <span class="gein-badge success">Caixa Aberto</span>
            </div>
        </div>
    </section>

    <section class="grid-5" style="margin-bottom: 1.25rem;">
        <div class="card-s card-status cor-azul">
            <h4 class="color-ft-1">Fundo de Troco</h4>
            <div class="status-row">
                <?= Icon::svg('wallet'); ?>
                <h1>R$ <?= number_format((float) $r['abertura'], 2, ',', '.'); ?></h1>
            </div>
        </div>
        <div class="card-s card-status cor-verde">
            <h4 class="color-ft-1">Esperado em Gaveta</h4>
            <div class="status-row">
                <?= Icon::svg('cash'); ?>
                <h1>R$ <?= number_format((float) $r['esperado_gaveta'], 2, ',', '.'); ?></h1>
            </div>
        </div>
        <div class="card-s card-status cor-laranja">
            <h4 class="color-ft-1">Recebimentos líquidos (<?= (int) $r['qtd_lancamentos']; ?> lançamentos)</h4>
            <div class="status-row">
                <?= Icon::svg('chart-line'); ?>
                <h1>R$ <?= number_format((float) $r['total_vendas'], 2, ',', '.'); ?></h1>
            </div>
        </div>
        <div class="card-s card-status cor-amarelo">
            <h4 class="color-ft-1">Dinheiro adicionado</h4>
            <div class="status-row">
                <?= Icon::svg('plus'); ?>
                <h1>R$ <?= number_format((float) $r['suprimentos'], 2, ',', '.'); ?></h1>
            </div>
        </div>
        <div class="card-s card-status cor-vermelho">
            <h4 class="color-ft-1">Retiradas</h4>
            <div class="status-row">
                <?= Icon::svg('logout'); ?>
                <h1>R$ <?= number_format((float) $r['sangrias'], 2, ',', '.'); ?></h1>
            </div>
        </div>
    </section>

    <section class="gein-grid-two">
        <div class="gein-card">
            <h3>Conferência por Forma de Pagamento</h3>
            <div class="gein-table-wrap">
                <table class="gein-table">
                    <thead>
                        <tr>
                            <th>Forma de Pagamento</th>
                            <th style="text-align:right;">Total Apurado</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><?= Icon::svg('cash'); ?> Dinheiro (entra na gaveta)</td>
                            <td style="text-align:right;"><strong>R$ <?= number_format((float) $r['vendas_dinheiro'], 2, ',', '.'); ?></strong></td>
                        </tr>
                        <tr>
                            <td><?= Icon::svg('pix'); ?> PIX</td>
                            <td style="text-align:right;"><strong>R$ <?= number_format((float) $r['vendas_pix'], 2, ',', '.'); ?></strong></td>
                        </tr>
                        <tr>
                            <td><?= Icon::svg('card'); ?> Cartão de Débito</td>
                            <td style="text-align:right;"><strong>R$ <?= number_format((float) $r['vendas_debito'], 2, ',', '.'); ?></strong></td>
                        </tr>
                        <tr>
                            <td><?= Icon::svg('card'); ?> Cartão de Crédito</td>
                            <td style="text-align:right;"><strong>R$ <?= number_format((float) $r['vendas_credito'], 2, ',', '.'); ?></strong></td>
                        </tr>
                        <tr>
                            <td>Vale-refeição</td>
                            <td style="text-align:right;"><strong>R$ <?= number_format((float) $r['vendas_vale'], 2, ',', '.') ?></strong></td>
                        </tr>
                        <tr>
                            <td><strong>Recebimentos menos estornos</strong></td>
                            <td style="text-align:right;"><strong>R$ <?= number_format((float) $r['total_vendas'], 2, ',', '.'); ?></strong></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <hr style="margin:1.25rem 0; border:none; border-top:1px solid var(--gein-border);">

            <h3>Retirar ou adicionar dinheiro</h3>
            <form method="post" action="/caixa/<?= (int) $sessao['id']; ?>/movimentar" class="gein-form-grid">
                <input type="hidden" name="csrf" value="<?= $csrfToken ?>">
                <div>
                    <label for="mov-tipo">Tipo *</label>
                    <select id="mov-tipo" name="tipo" required>
                        <option value="sangria">Sangria (retirada da gaveta)</option>
                        <option value="suprimento">Suprimento (reforço de troco)</option>
                    </select>
                </div>
                <div>
                    <label for="mov-valor">Valor (R$) *</label>
                    <input id="mov-valor" type="number" step="0.01" min="0.01" name="valor" required placeholder="0,00">
                </div>
                <div style="grid-column: 1 / -1;">
                    <label for="mov-motivo">Motivo *</label>
                    <input id="mov-motivo" type="text" name="motivo" required placeholder="Ex: Pagamento motoboy / Reforço de moedas">
                </div>
                <div>
                    <button type="submit" class="gein-btn secondary">Registrar Lançamento</button>
                </div>
            </form>
        </div>

        <div class="gein-card">
            <h3>Conferir a gaveta e encerrar o turno</h3>
            <p class="gein-muted" style="margin-bottom:1rem;">
                Cálculo esperado em dinheiro na gaveta:
                <strong>Fundo (R$ <?= number_format((float) $r['abertura'], 2, ',', '.'); ?>)</strong>
                + <strong>Dinheiro (R$ <?= number_format((float) $r['vendas_dinheiro'], 2, ',', '.'); ?>)</strong>
                + <strong>Suprimentos (R$ <?= number_format((float) $r['suprimentos'], 2, ',', '.'); ?>)</strong>
                − <strong>Sangrias (R$ <?= number_format((float) $r['sangrias'], 2, ',', '.'); ?>)</strong>
                = <strong>R$ <?= number_format((float) $r['esperado_gaveta'], 2, ',', '.'); ?></strong>
            </p>

            <form
                method="post"
                action="/caixa/<?= (int) $sessao['id']; ?>/fechar"
                class="gein-form-stack"
                data-confirm="Confirmar o fechamento definitivo deste caixa com os valores informados?"
                data-confirm-title="Fechar caixa #<?= (int) $sessao['id']; ?>?"
                data-confirm-btn="Fechar Caixa"
            >
                <input type="hidden" name="csrf" value="<?= $csrfToken ?>">
                <div>
                    <label for="fechamento-valor">Valor Contado em Gaveta (R$) *</label>
                    <input
                        id="fechamento-valor"
                        type="number"
                        step="0.01"
                        min="0"
                        name="valor_fechamento"
                        placeholder="Conte apenas o dinheiro na gaveta"
                        data-esperado="<?= number_format((float) $r['esperado_gaveta'], 2, '.', ''); ?>"
                        required
                    >
                </div>
                <details class="gein-hint">
                    <summary>Ajuda para contar notas e moedas</summary>
                    <div class="gein-form-grid" id="contagem-gaveta">
                    <?php foreach ([20000,10000,5000,2000,1000,500,200,100,50,25,10,5,1] as $cent): ?>
                        <label>R$ <?= number_format($cent/100,2,',','.') ?><input type="number" data-cent="<?= $cent ?>" min="0" max="99999" step="1" placeholder="Quantidade"></label>
                    <?php endforeach ?>
                    </div>
                    <button class="gein-btn secondary" type="button" id="somar-gaveta">Usar soma na conferência</button>
                    <script>
                    document.querySelector('#somar-gaveta').onclick=()=>{
                        let total=0;
                        for(const c of document.querySelectorAll('#contagem-gaveta input')){
                            if(!c.reportValidity())return;
                            total+=Number(c.dataset.cent)*Number(c.value);
                        }
                        const valor=document.querySelector('#fechamento-valor');
                        valor.value=(total/100).toFixed(2);
                        valor.dispatchEvent(new Event('input',{bubbles:true}));
                    };
                    </script>
                </details>
                <div id="fechamento-diff-box" class="gein-hint">
                    Diferença prevista: <strong id="fechamento-diff-val" aria-live="polite">Informe o valor contado</strong>
                </div>
                <div>
                    <label for="fechamento-obs">Observações do Fechamento</label>
                    <textarea id="fechamento-obs" name="observacao" rows="2" placeholder="Ex: Conferido por gerente, envelope lacrado #12"></textarea>
                </div>
                <label class="cfg-toggle-item" style="margin:0; padding:0.55rem 0.75rem;">
                    <div>
                        <strong style="display:block; font-size:0.84rem;">Enviar fechamento automaticamente por E-mail</strong>
                        <small class="gein-muted" style="font-size:0.74rem;">Envia um resumo para o endereço informado</small>
                    </div>
                    <span class="gein-switch">
                        <input type="checkbox" name="enviar_email" value="1" checked>
                        <span class="gein-switch-slider"></span>
                    </span>
                </label>
                <div>
                    <label for="fechamento-email">E-mail de destino (opcional)</label>
                    <input id="fechamento-email" type="email" name="email_destino" value="<?= htmlspecialchars((string) ($emailEmpresa ?? ''), ENT_QUOTES, 'UTF-8'); ?>" placeholder="financeiro@sualoja.com.br">
                </div>
                <label class="cfg-toggle-item" style="margin:0; padding:0.55rem 0.75rem;">
                    <div>
                        <strong style="display:block; font-size:0.84rem;">Imprimir comprovante térmico 80mm ao fechar</strong>
                        <small class="gein-muted" style="font-size:0.74rem;">Abre o comprovante pronto para impressão imediata</small>
                    </div>
                    <span class="gein-switch">
                        <input type="checkbox" name="imprimir_comprovante" value="1">
                        <span class="gein-switch-slider"></span>
                    </span>
                </label>
                <div>
                    <button type="submit" class="gein-btn danger"><?= Icon::svg('check-square'); ?> Encerrar e Fechar Caixa</button>
                </div>
            </form>

            <?php if ($extrato): ?>
                <h4>Recebimentos e estornos do turno</h4>
                <div class="gein-table-wrap">
                    <table class="gein-table">
                        <thead><tr><th>Hora</th><th>Pedido</th><th>Forma</th><th>Valor</th></tr></thead>
                        <tbody>
                        <?php foreach ($extrato as $linha): ?>
                            <tr>
                                <td><?= date('d/m H:i', strtotime($linha['criado_em'])) ?></td>
                                <td><?= htmlspecialchars($linha['numero_pedido']) ?></td>
                                <td><?= htmlspecialchars(\App\Models\RecebimentoModel::FORMAS[$linha['forma_pagamento']]) ?></td>
                                <td><?= $linha['valor'] < 0 ? 'Estorno ' : '' ?>R$ <?= number_format((float) $linha['valor'], 2, ',', '.') ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
            <?php if (!empty($movimentacoes)): ?>
                <hr style="margin:1.25rem 0; border:none; border-top:1px solid var(--gein-border);">
                <h4>Movimentações desta Sessão (<?= count($movimentacoes); ?>)</h4>
                <div class="gein-table-wrap">
                    <table class="gein-table">
                        <thead>
                            <tr><th>Tipo</th><th>Valor</th><th>Motivo</th><th>Hora</th></tr>
                        </thead>
                        <tbody>
                        <?php foreach ($movimentacoes as $m): ?>
                            <tr>
                                <td>
                                    <span class="gein-badge <?= $m['tipo'] === 'suprimento' ? 'success' : 'danger'; ?>">
                                        <?= $m['tipo'] === 'suprimento' ? 'Suprimento' : 'Sangria'; ?>
                                    </span>
                                </td>
                                <td><strong>R$ <?= number_format((float) $m['valor'], 2, ',', '.'); ?></strong></td>
                                <td><?= htmlspecialchars((string) $m['motivo'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><small><?= htmlspecialchars((string) $m['created_at'], ENT_QUOTES, 'UTF-8'); ?></small></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <script>
    (() => {
        const input = document.getElementById('fechamento-valor');
        const diffEl = document.getElementById('fechamento-diff-val');
        if (!input || !diffEl) return;
        const esperado = parseFloat(input.dataset.esperado || '0');
        const fmt = (v) => v.toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });

        const atualizar = () => {
            if (input.value === '') {
                diffEl.textContent = 'Informe o valor contado';
                diffEl.style.color = '';
                return;
            }
            const informado = parseFloat((input.value || '0').replace(',', '.')) || 0;
            const diff = Math.round((informado - esperado) * 100) / 100;
            if (diff === 0) {
                diffEl.textContent = 'R$ 0,00 (Bateu exatamente)';
                diffEl.style.color = '#10b981';
            } else if (diff > 0) {
                diffEl.textContent = `+${fmt(diff)} (Sobra em gaveta)`;
                diffEl.style.color = '#3b82f6';
            } else {
                diffEl.textContent = `${fmt(diff)} (Falta em gaveta)`;
                diffEl.style.color = '#ef4444';
            }
        };
        input.addEventListener('input', atualizar);
        atualizar();
    })();
    </script>
<?php endif; ?>

</div>

<!-- Aba 2: Terminais (Terminais) -->
<section class="gein-card gein-tab-panel" id="caixa-tab-terminais">
    <div class="gein-inline" style="justify-content:space-between; flex-wrap:wrap; gap:0.75rem; margin-bottom:1rem;">
        <div>
            <h3 style="margin:0;">Caixas / Terminais Cadastrados (<?= count($terminais ?? []); ?>)</h3>
            <small class="gein-muted">Selecione qualquer caixa cadastrado abaixo na hora de abrir o expediente no POS ou no módulo Caixa.</small>
        </div>
        <button type="button" class="gein-btn sm" id="btn-novo-terminal"><?= Icon::svg('plus'); ?> Novo Caixa</button>
    </div>
    <?php if (empty($terminais)): ?>
        <p class="gein-muted">Nenhum caixa cadastrado ainda.</p>
    <?php else: ?>
        <div class="gein-table-wrap">
            <table class="gein-table">
                <thead>
                    <tr>
                        <th>Código</th>
                        <th>Nome do Caixa</th>
                        <th>Localização</th>
                        <th>Status</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($terminais as $t): ?>
                    <tr>
                        <td><code><?= htmlspecialchars((string) $t['codigo'], ENT_QUOTES, 'UTF-8'); ?></code></td>
                        <td><strong><?= htmlspecialchars((string) $t['nome'], ENT_QUOTES, 'UTF-8'); ?></strong></td>
                        <td><?= htmlspecialchars((string) ($t['localizacao'] ?: '-'), ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><span class="gein-badge <?= !empty($t['ativo']) ? 'success' : 'danger'; ?>"><?= !empty($t['ativo']) ? 'Ativo' : 'Inativo'; ?></span></td>
                        <td>
                            <form method="post" action="/caixa/terminais/<?= (int) $t['id']; ?>" data-confirm="Remover este caixa cadastrado?" data-confirm-title="Excluir caixa?" data-confirm-btn="Excluir">
                <input type="hidden" name="csrf" value="<?= $csrfToken ?>">
                                <input type="hidden" name="_method" value="DELETE">
                                <button type="submit" class="gein-icon-btn delete" title="Excluir caixa"><?= Icon::svg('trash'); ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<section class="gein-card gein-tab-panel" id="caixa-tab-historico">
    <h3>Histórico (<?= count($historico ?? []); ?>)</h3>
    <?php if (empty($historico)): ?>
        <p class="gein-muted">Nenhum fechamento de caixa registrado ainda.</p>
    <?php else: ?>
        <div class="gein-table-wrap">
            <table class="gein-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Caixa / Operador</th>
                        <th>Período</th>
                        <th>Líquido (Din / PIX / Cartão e vale)</th>
                        <th>Esperado Gaveta</th>
                        <th>Conferido</th>
                        <th>Diferença</th>
                        <th>80mm</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($historico as $h): ?>
                    <?php
                        $cartao = (float) $h['total_vendas_debito'] + (float) $h['total_vendas_credito'] + (float) $h['total_vendas_vale'];
                        $diff = (float) $h['diferenca'];
                        $diffBadge = $diff == 0.0 ? 'success' : ($diff > 0 ? 'info' : 'danger');
                    ?>
                    <tr>
                        <td><strong>#<?= (int) $h['id']; ?></strong></td>
                        <td>
                            <strong><?= htmlspecialchars((string) ($h['terminal_nome'] ?: 'Caixa Principal'), ENT_QUOTES, 'UTF-8'); ?></strong><br>
                            <small class="gein-muted"><?= htmlspecialchars((string) $h['operador_nome'], ENT_QUOTES, 'UTF-8'); ?></small>
                        </td>
                        <td>
                            <small><?= htmlspecialchars((string) $h['aberto_em'], ENT_QUOTES, 'UTF-8'); ?></small><br>
                            <small class="gein-muted">até <?= htmlspecialchars((string) ($h['fechado_em'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></small>
                        </td>
                        <td>
                            <small>
                                Din: R$ <?= number_format((float) $h['total_vendas_dinheiro'], 2, ',', '.'); ?> •
                                PIX: R$ <?= number_format((float) $h['total_vendas_pix'], 2, ',', '.'); ?> •
                                Cartão: R$ <?= number_format($cartao, 2, ',', '.'); ?>
                            </small>
                        </td>
                        <td>R$ <?= number_format((float) $h['valor_esperado_gaveta'], 2, ',', '.'); ?></td>
                        <td><strong>R$ <?= number_format((float) ($h['valor_fechamento_informado'] ?? 0), 2, ',', '.'); ?></strong></td>
                        <td>
                            <span class="gein-badge <?= $diffBadge; ?>">
                                <?= ($diff > 0 ? '+' : '') . 'R$ ' . number_format($diff, 2, ',', '.'); ?>
                            </span>
                        </td>
                        <td>
                            <a href="/caixa/<?= (int) $h['id']; ?>/comprovante" target="_blank" class="gein-btn sm secondary" title="Imprimir comprovante 80mm">
                                <?= Icon::svg('printer'); ?>
                            </a>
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
    document.getElementById('btn-novo-terminal')?.addEventListener('click', () => {
        window.GeinSideModal.open({
            title: 'Cadastrar Novo Caixa',
            subtitle: 'Adicione um terminal de caixa para abertura no POS',
            html: `
                <form method="post" action="/caixa/terminais" class="gein-form-stack">
                <input type="hidden" name="csrf" value="<?= $csrfToken ?>">
                    <div>
                        <label for="nt-cod">Código *</label>
                        <input id="nt-cod" type="text" name="codigo" required placeholder="Ex: CX-04">
                    </div>
                    <div>
                        <label for="nt-nome">Nome do Caixa *</label>
                        <input id="nt-nome" type="text" name="nome" required placeholder="Ex: Caixa 04 — Quiosque Externo">
                    </div>
                    <div>
                        <label for="nt-loc">Localização</label>
                        <input id="nt-loc" type="text" name="localizacao" placeholder="Ex: Entrada / Balcão 2">
                    </div>
                    <div class="gein-inline" style="justify-content:flex-end; margin-top:0.5rem;">
                        <button type="button" class="gein-btn secondary" onclick="window.GeinSideModal.close()">Cancelar</button>
                        <button type="submit" class="gein-btn">Cadastrar Caixa</button>
                    </div>
                </form>
            `
        });
    });
})();
</script>
