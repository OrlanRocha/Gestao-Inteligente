<?php use App\Core\Icon; ?>

<?php
$planoAtualId = (int) ($assinatura['plano_id'] ?? 0);
$valorAtual = (float) ($assinatura['valor_mensal'] ?? 0);
$diasRestantes = isset($assinatura['dias_restantes']) ? (int) $assinatura['dias_restantes'] : 0;
$vencimentoFmt = !empty($assinatura['fim_vigencia'])
    ? date('d/m/Y', strtotime((string) $assinatura['fim_vigencia']))
    : 'Não definido';
$statusAssin = (string) ($assinatura['status'] ?? 'ativa');
$licUsadas = (int) ($licencas['usadas'] ?? 0);
$licLimite = (int) ($licencas['limite'] ?? 10);
$licIlimitado = !empty($licencas['ilimitado']);
?>

<div class="gein-tabs" role="tablist">
    <button type="button" class="gein-tab-btn active" role="tab" data-tab-target="mp-tab-resumo">
        <?= Icon::svg('card'); ?> Meu Plano
    </button>
    <button type="button" class="gein-tab-btn" role="tab" data-tab-target="mp-tab-upgrade">
        <?= Icon::svg('chart-line'); ?> Alterar plano
    </button>
    <button type="button" class="gein-tab-btn" role="tab" data-tab-target="mp-tab-empresa">
        <?= Icon::svg('building'); ?> Empresa &amp; Logo
    </button>
    <button type="button" class="gein-tab-btn" role="tab" data-tab-target="mp-tab-loja-cfg">
        <?= Icon::svg('store'); ?> Loja Online, Frete &amp; Pagamento
    </button>
    <button type="button" class="gein-tab-btn" role="tab" data-tab-target="mp-tab-operacao">
        <?= Icon::svg('settings'); ?> Operação (POS, KDS &amp; Cupom)
    </button>
    <button type="button" class="gein-tab-btn" role="tab" data-tab-target="mp-tab-faturas">
        <?= Icon::svg('list'); ?> Faturas e Pagamentos
        <span class="gein-tab-count"><?= count($pagamentos ?? []); ?></span>
    </button>
</div>

<?php if (!empty(\App\Core\Auth::user()['somente_plano'])): ?>
<section class="gein-card">
    <h2>Plano suspenso por atraso</h2>
    <p>Confira a renovação abaixo. O acesso volta automaticamente quando o GEIN confirmar o pagamento da mensalidade.</p>
</section>
<?php endif ?>
<section class="gein-card gein-tab-panel active" id="mp-tab-resumo">
    <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:1rem; margin-bottom:1rem;">
        <div>
            <span class="gein-badge <?= $statusAssin === 'ativa' ? 'success' : ($statusAssin === 'suspensa' ? 'warning' : 'danger'); ?>">
                Plano <?= htmlspecialchars(ucfirst($statusAssin), ENT_QUOTES, 'UTF-8'); ?>
            </span>
            <h2 style="margin:0.4rem 0 0.2rem 0;">Plano <?= htmlspecialchars((string) ($assinatura['plano'] ?? 'Profissional'), ENT_QUOTES, 'UTF-8'); ?></h2>
            <p class="gein-muted" style="margin:0;"><?= htmlspecialchars((string) ($assinatura['plano_descricao'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
        <div class="gein-inline">
            <?php if (in_array(\App\Core\Auth::role(),['admin','dono'],true)): ?>
                <a href="/pagamentos" class="gein-btn secondary">Pagamentos da loja</a>
                <?php if ($contrato): ?><span>Mensalidade com recorrência</span><?php elseif ($canais && empty($ciclo['acao'])): ?>
                    <form method="post" action="/meu-plano/pagar" class="gein-inline">
                        <input type="hidden" name="csrf" value="<?= $csrfToken ?>">
                        <select aria-label="Canal de pagamento" name="canal">
                            <?php foreach ($canais as $id=>$nome): ?><option value="<?= $id ?>"><?= $nome ?></option><?php endforeach ?>
                        </select>
                        <label>Cupom opcional <input name="cupom" maxlength="32"></label>
                        <button class="gein-btn">Pagar mensalidade</button>
                    </form>
                <?php else: ?><span class="gein-muted">Cobrança de planos desativada.</span><?php endif ?>
            <?php endif ?>
            <a href="/usuarios" class="gein-btn secondary">
                <?= Icon::svg('users'); ?> Gerenciar Licenças
            </a>
        </div>
    </div>

    <?php if (in_array(\App\Core\Auth::role(),['admin','dono'],true) && ($recorrente || $contrato)): ?>
        <?php require __DIR__.'/recorrencia.php'; ?>
    <?php endif ?>
    <div class="gein-metrics" style="margin-bottom: 1rem;">
        <div class="gein-metric">
            <h4>Custo Mensal</h4>
            <strong>R$ <?= number_format($valorAtual, 2, ',', '.'); ?></strong>
            <span class="gein-badge info">Cobrança recorrente</span>
        </div>
        <div class="gein-metric">
            <h4>Próximo Vencimento</h4>
            <strong><?= htmlspecialchars($vencimentoFmt, ENT_QUOTES, 'UTF-8'); ?></strong>
            <span class="gein-badge <?= $diasRestantes < 0 ? 'danger' : ($diasRestantes <= 7 ? 'warning' : 'success'); ?>">
                <?= $diasRestantes < 0 ? 'Vencido há ' . abs($diasRestantes) . ' dias' : $diasRestantes . ' dias restantes'; ?>
            </span>
        </div>
        <div class="gein-metric">
            <h4>Licenças de Funcionários</h4>
            <strong><?= $licUsadas; ?> / <?= $licIlimitado ? 'Ilimitado' : $licLimite; ?></strong>
            <span class="gein-badge <?= (!$licIlimitado && $licUsadas >= $licLimite) ? 'danger' : 'info'; ?>">
                <?= $licIlimitado ? 'Sem limite de usuários' : max(0, $licLimite - $licUsadas) . ' disponíveis'; ?>
            </span>
        </div>
    </div>

    <?php if (!empty($assinatura['recursos_lista'])): ?>
        <div class="gein-inline" style="gap: 0.5rem;">
            <?php foreach ($assinatura['recursos_lista'] as $rec): ?>
                <span class="gein-badge info"><?= Icon::svg('check-square'); ?> <?= htmlspecialchars((string) $rec, ENT_QUOTES, 'UTF-8'); ?></span>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php if (in_array(\App\Core\Auth::role(),['admin','dono'],true)): ?>
<section class="gein-card">
    <?php require __DIR__.'/recursos.php'; ?>
    <h3>Próximo ciclo</h3>
    <?php if (!empty($ciclo['teste_ate']) && $ciclo['teste_ate']>=date('Y-m-d') && $assinatura['fim_vigencia']===$ciclo['teste_ate']): ?>
        <p>Período gratuito até <?= htmlspecialchars($ciclo['teste_ate']) ?>.</p>
    <?php endif ?>
    <?php if ($contrato): ?>
        <p>Para trocar de plano, cancele primeiro a recorrência acima. Após a troca, autorize a nova mensalidade no Mercado Pago.</p>
        <?php if ($contrato['ambiente']==='producao' && $contrato['contrato']): ?>
            <form method="post" action="/meu-plano/ciclo" data-confirm="Interromper os próximos débitos agora e encerrar o acesso depois dos dias pagos? Desfazer o agendamento não restaura o débito automático.">
                <input type="hidden" name="csrf" value="<?= $csrfToken ?>">
                <input type="hidden" name="contrato" value="<?= htmlspecialchars($contrato['chave']) ?>">
                <button name="acao" value="cancelar" class="gein-btn danger">Parar débitos e encerrar ao fim da vigência</button>
            </form>
        <?php endif ?>
    <?php else: ?>
        <form method="post" action="/meu-plano/ciclo" class="gein-inline">
            <input type="hidden" name="csrf" value="<?= $csrfToken ?>">
            <?php if (!empty($ciclo['acao'])): ?>
                <strong><?= $ciclo['acao']==='cancelar'?'Encerramento':'Mudança para '.htmlspecialchars($ciclo['nome'] ?? '') ?> em <?= htmlspecialchars($ciclo['efetivar']) ?></strong>
                <button name="acao" value="desfazer" class="gein-btn secondary">Desfazer agendamento</button>
            <?php else: ?>
                <button name="acao" value="cancelar" class="gein-btn danger" onclick="return confirm('Encerrar o acesso após a vigência atual?')">Cancelar ao fim da vigência</button>
            <?php endif ?>
        </form>
    <?php endif ?>
</section>
<?php endif ?>
<section class="gein-card gein-tab-panel" id="mp-tab-upgrade">
    <h3>Alterar plano</h3>
    <p>Durante a vigência paga, o upgrade cobra a diferença mensal por dia restante, incluindo hoje, com base em 30 dias. Confira o total antes de pagar. O downgrade entra em vigor após o vencimento.</p>
    <div class="grid-3">
        <?php foreach (($planos ?? []) as $pl): ?>
            <?php
                $isCurrent = ((int) $pl['id'] === $planoAtualId);
                $isUpgrade = ((float) $pl['valor_mensal'] > $valorAtual);
                $limPl = (int) ($pl['limite_usuarios'] ?? 3);
            ?>
            <div class="card-plano-box color-bg-1 p-5 <?= $isCurrent ? 'plano-ativo' : ''; ?>" style="cursor:default;">
                <div>
                    <div style="display:flex; justify-content:space-between; align-items:center; gap:0.5rem;">
                        <h4 class="color-ft-vd" style="margin:0; font-size:1.1rem;"><?= htmlspecialchars((string) $pl['nome'], ENT_QUOTES, 'UTF-8'); ?></h4>
                        <?php if ($isCurrent): ?>
                            <span class="gein-badge success">Plano Atual</span>
                        <?php elseif ($isUpgrade): ?>
                            <span class="gein-badge info">Upgrade</span>
                        <?php endif; ?>
                    </div>
                    <p class="gein-muted" style="margin:0.4rem 0 0.75rem 0; font-size:0.84rem;"><?= htmlspecialchars((string) ($pl['descricao'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></p>
                    <div style="font-size:1.65rem; font-weight:800; margin-bottom:0.65rem;">
                        R$ <?= number_format((float) $pl['valor_mensal'], 2, ',', '.'); ?><small class="gein-muted" style="font-size:0.8rem;">/mês</small>
                    </div>
                    <div style="font-size:0.83rem; margin-bottom:0.75rem; font-weight:600; color:#0f766e;">
                        Licenças: <?= $limPl >= 999 ? 'Funcionários ilimitados' : "Até {$limPl} funcionários"; ?>
                    </div>
                    <div style="display:flex; flex-direction:column; gap:0.35rem; font-size:0.84rem; margin-bottom:1rem;">
                        <?php foreach (($pl['recursos_lista'] ?? []) as $rec): ?>
                            <div><?= Icon::svg('check-square', 'gein-ico color-ft-vd'); ?> <?= htmlspecialchars((string) $rec, ENT_QUOTES, 'UTF-8'); ?></div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php if ($isCurrent): ?>
                    <button type="button" class="gein-btn secondary" disabled style="width:100%; opacity:0.65;">Seu plano atual</button>
                <?php else: ?>
                    <form method="post" action="<?= $isUpgrade?'/meu-plano/upgrade':'/meu-plano/ciclo' ?>" class="<?= $isUpgrade?'upgrade-form':'downgrade-form' ?>" data-plan-name="<?= htmlspecialchars((string) $pl['nome'], ENT_QUOTES, 'UTF-8'); ?>" data-plan-price="R$ <?= number_format((float) $pl['valor_mensal'], 2, ',', '.'); ?>">
                        <input type="hidden" name="csrf" value="<?= $csrfToken ?>">
                        <input type="hidden" name="plano_id" value="<?= (int) $pl['id']; ?>">
                        <?php if ($isUpgrade): ?><label>Cupom opcional <input name="cupom" maxlength="32"></label>
                        <?php else: ?><input type="hidden" name="acao" value="downgrade"><?php endif ?>
                        <button type="submit" class="gein-btn" style="width:100%;" <?= (($isUpgrade && !$canais) || $contrato || !empty($ciclo['acao']))?'disabled':'' ?>>
                            <?= $isUpgrade ? 'Fazer Upgrade' : 'Agendar downgrade'; ?>
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- 3. Informações da Empresa ou Pessoa (CPF/CNPJ) e Logo -->
<section class="gein-card gein-tab-panel" id="mp-tab-empresa">
    <h3>Informações da Empresa / Pessoa (CPF ou CNPJ) e Logo</h3>
    <form method="post" action="/meu-plano/empresa" enctype="multipart/form-data" class="gein-form">
        <div class="gein-fields three">
            <div class="cfg-img-card">
                <strong style="font-size:0.86rem;">Logo do Comércio</strong>
                <div class="cfg-img-preview">
                    <img src="<?= htmlspecialchars((string) ($empresa['logo'] ?? '/assets/images/defaultLoja.png'), ENT_QUOTES, 'UTF-8'); ?>" alt="Logo da Empresa" id="preview-empresa-logo">
                </div>
                <input type="hidden" name="logo" value="<?= htmlspecialchars((string) ($empresa['logo'] ?? '/assets/images/defaultLoja.png'), ENT_QUOTES, 'UTF-8'); ?>">
                <input type="file" name="logo_file" id="empresa-logo-file" accept=".png,.jpg,.jpeg,.webp,.gif,.svg">
            </div>

            <div style="grid-column: span 2; display:grid; gap:0.85rem;">
                <div class="gein-fields two">
                    <div>
                        <label for="tipo_pessoa">Tipo de Cadastro</label>
                        <select name="tipo_pessoa" id="tipo_pessoa">
                            <option value="pj" <?= ($empresa['tipo_pessoa'] ?? 'pj') === 'pj' ? 'selected' : ''; ?>>Pessoa Jurídica (CNPJ)</option>
                            <option value="pf" <?= ($empresa['tipo_pessoa'] ?? '') === 'pf' ? 'selected' : ''; ?>>Pessoa Física (CPF)</option>
                        </select>
                    </div>
                    <div>
                        <label for="documento">CPF ou CNPJ</label>
                        <input type="text" id="documento" name="documento" value="<?= htmlspecialchars((string) ($empresa['documento'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" required>
                    </div>
                </div>

                <div class="gein-fields two">
                    <div>
                        <label for="razao_social">Razão Social / Nome Completo</label>
                        <input type="text" id="razao_social" name="razao_social" value="<?= htmlspecialchars((string) ($empresa['razao_social'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" required>
                    </div>
                    <div>
                        <label for="nome_fantasia">Nome Fantasia (exibido no painel)</label>
                        <input type="text" id="nome_fantasia" name="nome_fantasia" value="<?= htmlspecialchars((string) ($empresa['nome_fantasia'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                </div>

                <div class="gein-fields two">
                    <div>
                        <label for="email">E-mail Financeiro / Contato</label>
                        <input type="email" id="email" name="email" value="<?= htmlspecialchars((string) ($empresa['email'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                    <div>
                        <label for="telefone">Telefone / WhatsApp</label>
                        <input type="text" id="telefone" name="telefone" value="<?= htmlspecialchars((string) ($empresa['telefone'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                </div>

                <div>
                    <label for="endereco">Endereço Completo</label>
                    <input type="text" id="endereco" name="endereco" value="<?= htmlspecialchars((string) ($empresa['endereco'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
                </div>

                <div>
                    <button type="submit" class="gein-btn">Salvar Dados da Empresa e Logo</button>
                </div>
            </div>
        </div>
    </form>
</section>

<!-- 3.5. Configurações da Loja Online, Frete (KM Máximo) e Pagamento Online/Recebimento -->
<section class="gein-card gein-tab-panel" id="mp-tab-loja-cfg">
    <div class="gein-inline" style="justify-content:space-between; flex-wrap:wrap; gap:0.75rem; margin-bottom:1rem;">
        <div>
            <h3 style="margin:0;">Configurações do Cardápio Online, Frete &amp; Pagamento</h3>
            <small class="gein-muted">Defina como seus clientes pagam em <code>/loja</code>, valor do frete e distância máxima de entrega (em KM) a partir do endereço da loja.</small>
        </div>
        <a href="/loja" target="_blank" class="gein-btn sm secondary"><?= Icon::svg('store'); ?> Abrir Cardápio Online</a>
    </div>

    <form method="post" action="/meu-plano/loja" enctype="multipart/form-data" class="gein-form">
        <div class="cfg-toggle-grid" style="margin-bottom:1rem;">
            <label class="cfg-toggle-item" style="margin:0;">
                <div>
                    <strong style="display:block; font-size:0.86rem;">Habilitar Pagamento Online</strong>
                    <small class="gein-muted" style="font-size:0.75rem;">PIX Online (chave/copia-e-cola) e Cartão Online</small>
                </div>
                <span class="gein-switch"><input type="checkbox" name="pagamento_online_ativo" value="1" <?= !empty($empresa['pagamento_online_ativo']) ? 'checked' : ''; ?>><span class="gein-switch-slider"></span></span>
            </label>
            <label class="cfg-toggle-item" style="margin:0;">
                <div>
                    <strong style="display:block; font-size:0.86rem;">Habilitar Pagamento no Recebimento</strong>
                    <small class="gein-muted" style="font-size:0.75rem;">Pagar na entrega/retirada (Dinheiro, Cartão, PIX)</small>
                </div>
                <span class="gein-switch"><input type="checkbox" name="pagamento_entrega_ativo" value="1" <?= !empty($empresa['pagamento_entrega_ativo']) ? 'checked' : ''; ?>><span class="gein-switch-slider"></span></span>
            </label>
            <label class="cfg-toggle-item" style="margin:0;">
                <div>
                    <strong style="display:block; font-size:0.86rem;">Aceitar Retirada no Balcão</strong>
                    <small class="gein-muted" style="font-size:0.75rem;">Permite cliente retirar na loja sem frete</small>
                </div>
                <span class="gein-switch"><input type="checkbox" name="aceita_retirada" value="1" <?= !empty($empresa['aceita_retirada']) ? 'checked' : ''; ?>><span class="gein-switch-slider"></span></span>
            </label>
            <label class="cfg-toggle-item" style="margin:0;">
                <div>
                    <strong style="display:block; font-size:0.86rem;">Verificar Cliente por Código no WhatsApp</strong>
                    <small class="gein-muted" style="font-size:0.75rem;">Envia código OTP via Evolution API e puxa endereço salvo</small>
                </div>
                <span class="gein-switch"><input type="checkbox" name="loja_exigir_otp_whatsapp" value="1" <?= !empty($empresa['loja_exigir_otp_whatsapp']) ? 'checked' : ''; ?>><span class="gein-switch-slider"></span></span>
            </label>
            <label class="cfg-toggle-item" style="margin:0;">
                <div>
                    <strong style="display:block; font-size:0.86rem;">Personalizar Componentes do Lanche na Loja</strong>
                    <small class="gein-muted" style="font-size:0.75rem;">Permite ao cliente adicionar extras ou remover ingredientes ao pôr no carrinho</small>
                </div>
                <span class="gein-switch"><input type="checkbox" name="loja_permite_personalizar" value="1" <?= !array_key_exists('loja_permite_personalizar', $empresa) || !empty($empresa['loja_permite_personalizar']) ? 'checked' : ''; ?>><span class="gein-switch-slider"></span></span>
            </label>
        </div>

        <div class="gein-fields four">
            <div>
                <label for="loja_horario">Texto de Horário exibido na Loja</label>
                <input type="text" id="loja_horario" name="loja_horario" value="<?= htmlspecialchars((string) ($empresa['loja_horario'] ?? 'Seg–Dom: 10h às 23h'), ENT_QUOTES, 'UTF-8'); ?>">
            </div>
            <div>
                <label for="loja_tempo_estimado">Tempo Estimado de Entrega</label>
                <input type="text" id="loja_tempo_estimado" name="loja_tempo_estimado" value="<?= htmlspecialchars((string) ($empresa['loja_tempo_estimado'] ?? '30–45 min'), ENT_QUOTES, 'UTF-8'); ?>" placeholder="Ex: 30–45 min">
            </div>
            <div>
                <label for="loja_pedido_minimo">Pedido Mínimo Delivery (R$)</label>
                <input type="number" step="0.01" min="0" id="loja_pedido_minimo" name="loja_pedido_minimo" value="<?= htmlspecialchars((string) ($empresa['loja_pedido_minimo'] ?? '0.00'), ENT_QUOTES, 'UTF-8'); ?>">
            </div>
            <div>
                <label for="pix_chave_online">Chave PIX (Gera Copia e Cola)</label>
                <input type="text" id="pix_chave_online" name="pix_chave_online" value="<?= htmlspecialchars((string) ($empresa['pix_chave_online'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" placeholder="CPF, CNPJ, E-mail, Telefone ou Chave Aleatória">
            </div>
        </div>

        <?php
            $lojaPausada = !empty($empresa['loja_pausada']);
            $horariosSalvos = json_decode((string) ($empresa['loja_horarios_json'] ?? ''), true) ?: [];
            $meiosSalvos = json_decode((string) ($empresa['pagamentos_habilitados_json'] ?? ''), true) ?: [
                'pix' => true, 'cartao_credito' => true, 'cartao_debito' => true, 'dinheiro' => true, 'vale_refeicao' => false
            ];
            $faixasSalvas = json_decode((string) ($empresa['frete_faixas_json'] ?? ''), true) ?: [
                ['ate_km' => 3, 'valor' => 5.00],
                ['ate_km' => 7, 'valor' => 9.00],
                ['ate_km' => 12, 'valor' => 14.00],
            ];
            $diasSemana = [
                'seg' => 'Segunda', 'ter' => 'Terça', 'qua' => 'Quarta',
                'qui' => 'Quinta', 'sex' => 'Sexta', 'sab' => 'Sábado', 'dom' => 'Domingo',
            ];
        ?>

        <div style="margin-top:0.85rem; padding:0.75rem 0.9rem; border-radius:12px; border:1px solid var(--gein-border); background:rgba(239,68,68,0.05); display:flex; align-items:center; justify-content:space-between; gap:0.75rem; flex-wrap:wrap;">
            <div>
                <strong style="font-size:0.9rem;">Pausar Loja Online Agora</strong>
                <div class="gein-muted" style="font-size:0.78rem;">Quando ativado, a <code>/loja</code> exibe "Fechado temporariamente" e impede novos pedidos.</div>
            </div>
            <label class="gein-switch">
                <input type="checkbox" name="loja_pausada" value="1" <?= $lojaPausada ? 'checked' : ''; ?>>
                <span class="gein-switch-slider"></span>
            </label>
        </div>

        <hr style="border:none; border-top:1px solid var(--gein-border); margin:1rem 0;">
        <h4 style="margin:0 0 0.5rem 0;">Meios de Pagamento Aceitos na Loja Online</h4>
        <div class="gein-inline" style="gap:0.65rem; flex-wrap:wrap; margin-bottom:0.85rem;">
            <?php foreach (['pix' => ['pag_meio_pix', 'PIX'], 'cartao_credito' => ['pag_meio_credito', 'Cartão Crédito'], 'cartao_debito' => ['pag_meio_debito', 'Cartão Débito'], 'dinheiro' => ['pag_meio_dinheiro', 'Dinheiro'], 'vale_refeicao' => ['pag_meio_vr', 'Vale-Refeição']] as $mk => $mInfo): ?>
                <label class="cfg-toggle-item" style="padding:0.45rem 0.75rem;">
                    <span style="font-size:0.82rem; font-weight:600;"><?= $mInfo[1]; ?></span>
                    <span class="gein-switch sm">
                        <input type="checkbox" name="<?= $mInfo[0]; ?>" value="1" <?= !empty($meiosSalvos[$mk]) ? 'checked' : ''; ?>>
                        <span class="gein-switch-slider"></span>
                    </span>
                </label>
            <?php endforeach; ?>
        </div>

        <hr style="border:none; border-top:1px solid var(--gein-border); margin:1rem 0;">
        <h4 style="margin:0 0 0.5rem 0;">Horários de Funcionamento Automático (Seg–Dom)</h4>
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:0.55rem; margin-bottom:0.85rem;">
            <?php foreach ($diasSemana as $dk => $dLabel): ?>
                <?php
                    $hd = $horariosSalvos[$dk] ?? ['ativo' => true, 'abre' => '10:00', 'fecha' => '23:00'];
                ?>
                <div style="padding:0.55rem 0.7rem; border:1px solid var(--gein-border); border-radius:10px; display:flex; flex-direction:column; gap:0.4rem;">
                    <div style="display:flex; justify-content:space-between; align-items:center;">
                        <strong style="font-size:0.84rem;"><?= $dLabel; ?></strong>
                        <label class="gein-switch sm">
                            <input type="checkbox" name="hor_<?= $dk; ?>_ativo" value="1" <?= !empty($hd['ativo']) ? 'checked' : ''; ?>>
                            <span class="gein-switch-slider"></span>
                        </label>
                    </div>
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.4rem;">
                        <input type="time" name="hor_<?= $dk; ?>_abre" value="<?= htmlspecialchars((string) ($hd['abre'] ?? '10:00'), ENT_QUOTES, 'UTF-8'); ?>" style="padding:0.3rem 0.45rem; font-size:0.8rem;">
                        <input type="time" name="hor_<?= $dk; ?>_fecha" value="<?= htmlspecialchars((string) ($hd['fecha'] ?? '23:00'), ENT_QUOTES, 'UTF-8'); ?>" style="padding:0.3rem 0.45rem; font-size:0.8rem;">
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <hr style="border:none; border-top:1px solid var(--gein-border); margin:1rem 0;">
        <h4 style="margin:0 0 0.65rem 0;">Cálculo de Frete, Faixas por KM e Raio Máximo de Entrega</h4>

        <div class="gein-fields four">
            <div>
                <label for="frete_tipo">Tipo de Frete</label>
                <select id="frete_tipo" name="frete_tipo">
                    <option value="por_km" <?= ($empresa['frete_tipo'] ?? 'por_km') === 'por_km' ? 'selected' : ''; ?>>Taxa Base + R$ por KM</option>
                    <option value="faixas" <?= ($empresa['frete_tipo'] ?? '') === 'faixas' ? 'selected' : ''; ?>>Tabela por Faixas de KM</option>
                    <option value="fixo" <?= ($empresa['frete_tipo'] ?? '') === 'fixo' ? 'selected' : ''; ?>>Taxa Fixa Única</option>
                </select>
            </div>
            <div>
                <label for="frete_taxa_fixa">Taxa Base / Fixa (R$)</label>
                <input type="number" step="0.01" min="0" id="frete_taxa_fixa" name="frete_taxa_fixa" value="<?= htmlspecialchars((string) ($empresa['frete_taxa_fixa'] ?? '5.00'), ENT_QUOTES, 'UTF-8'); ?>">
            </div>
            <div>
                <label for="frete_valor_km">Valor Adicional por KM (R$)</label>
                <input type="number" step="0.01" min="0" id="frete_valor_km" name="frete_valor_km" value="<?= htmlspecialchars((string) ($empresa['frete_valor_km'] ?? '2.00'), ENT_QUOTES, 'UTF-8'); ?>">
            </div>
            <div>
                <label for="frete_distancia_max_km">Distância Máxima (KM) *</label>
                <input type="number" step="0.5" min="0.5" id="frete_distancia_max_km" name="frete_distancia_max_km" value="<?= htmlspecialchars((string) ($empresa['frete_distancia_max_km'] ?? '12.00'), ENT_QUOTES, 'UTF-8'); ?>" required>
            </div>
        </div>

        <div style="margin-top:0.75rem; padding:0.75rem; border:1px dashed var(--gein-border); border-radius:10px;">
            <strong style="font-size:0.84rem; display:block; margin-bottom:0.45rem;">Faixas de Frete por Distância (usado quando Tipo = "Tabela por Faixas de KM")</strong>
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:0.55rem;">
                <?php for ($fi = 0; $fi < 3; $fi++): ?>
                    <?php $fx = $faixasSalvas[$fi] ?? ['ate_km' => '', 'valor' => '']; ?>
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.4rem;">
                        <div>
                            <label style="font-size:0.75rem;">Faixa <?= $fi + 1; ?> — Até (KM)</label>
                            <input type="number" step="0.5" min="0" name="faixa_ate_km[]" value="<?= htmlspecialchars((string) ($fx['ate_km'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" placeholder="Ex: 3">
                        </div>
                        <div>
                            <label style="font-size:0.75rem;">Valor (R$)</label>
                            <input type="number" step="0.01" min="0" name="faixa_valor[]" value="<?= htmlspecialchars((string) ($fx['valor'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" placeholder="Ex: 5.00">
                        </div>
                    </div>
                <?php endfor; ?>
            </div>
        </div>

        <div class="gein-fields two" style="margin-top:0.75rem;">
            <div>
                <label for="frete_gratis_acima">Frete Grátis para pedidos acima de (R$ — 0 desativa)</label>
                <input type="number" step="0.01" min="0" id="frete_gratis_acima" name="frete_gratis_acima" value="<?= htmlspecialchars((string) ($empresa['frete_gratis_acima'] ?? '0.00'), ENT_QUOTES, 'UTF-8'); ?>">
            </div>
        </div>

        <hr style="border:none; border-top:1px solid var(--gein-border); margin:1.15rem 0;">
        <h4 style="margin:0 0 0.35rem 0;">Aparência Exclusiva da Página da Loja (<code>/loja</code>)</h4>
        <p class="gein-muted" style="margin:0 0 0.85rem; font-size:0.82rem;">
            Personalize o fundo do cabeçalho (Hero) e escolha um perfil de cores pré-cadastrado ou 2 cores da sua marca. Estas cores afetam <strong>apenas a página pública <code>/loja</code></strong>.
        </p>

        <?php
            $paletas = \App\Models\MeuPlanoModel::PALETAS_LOJA;
            $palAtual = (string) ($empresa['loja_paleta'] ?? 'gein_verde');
            $c1Atual = (string) ($empresa['loja_cor_primaria'] ?? '#3DBFA7');
            $c2Atual = (string) ($empresa['loja_cor_secundaria'] ?? '#2ca992');
            $heroBgAtual = (string) ($empresa['loja_hero_bg'] ?? '');
        ?>

        <!-- Preview ao vivo do Hero -->
        <div id="loja-hero-preview" style="border-radius:12px; padding:1.1rem 1.25rem; color:#fff; margin-bottom:0.9rem; background: <?= $heroBgAtual !== '' ? "linear-gradient(rgba(15,23,42,0.52), rgba(15,23,42,0.62)), url('" . htmlspecialchars($heroBgAtual, ENT_QUOTES, 'UTF-8') . "') center/cover no-repeat" : "linear-gradient(135deg, {$c2Atual} 0%, {$c1Atual} 100%)"; ?>;">
            <span style="display:inline-block; background:rgba(255,255,255,0.22); padding:0.18rem 0.6rem; border-radius:999px; font-size:0.72rem; font-weight:700;">Preview do Hero da Loja</span>
            <div style="font-size:1.25rem; font-weight:800; margin-top:0.25rem;"><?= htmlspecialchars((string) ($empresa['nome_fantasia'] ?? 'Minha Loja'), ENT_QUOTES, 'UTF-8'); ?></div>
        </div>

        <!-- Perfis de cores pré-cadastrados -->
        <input type="hidden" name="loja_paleta" id="loja_paleta_input" value="<?= htmlspecialchars($palAtual, ENT_QUOTES, 'UTF-8'); ?>">
        <div style="display:flex; flex-wrap:wrap; gap:0.5rem; margin-bottom:0.9rem;">
            <?php foreach ($paletas as $pKey => $pMeta): ?>
                <button
                    type="button"
                    class="gein-btn sm secondary btn-paleta-loja <?= $palAtual === $pKey ? 'active' : ''; ?>"
                    data-key="<?= htmlspecialchars($pKey, ENT_QUOTES, 'UTF-8'); ?>"
                    data-c1="<?= htmlspecialchars($pMeta['primaria'], ENT_QUOTES, 'UTF-8'); ?>"
                    data-c2="<?= htmlspecialchars($pMeta['secundaria'], ENT_QUOTES, 'UTF-8'); ?>"
                    style="gap:0.45rem;"
                >
                    <span style="display:inline-flex; gap:3px;">
                        <span style="width:12px; height:12px; border-radius:50%; background:<?= $pMeta['primaria']; ?>; display:inline-block;"></span>
                        <span style="width:12px; height:12px; border-radius:50%; background:<?= $pMeta['secundaria']; ?>; display:inline-block;"></span>
                    </span>
                    <?= htmlspecialchars($pMeta['nome'], ENT_QUOTES, 'UTF-8'); ?>
                </button>
            <?php endforeach; ?>
        </div>

        <div class="gein-fields four" style="align-items:end;">
            <div>
                <label for="loja_cor_primaria">Cor Principal (1 de 2)</label>
                <input type="color" id="loja_cor_primaria" name="loja_cor_primaria" value="<?= htmlspecialchars($c1Atual, ENT_QUOTES, 'UTF-8'); ?>" style="height:40px; padding:3px; cursor:pointer;">
            </div>
            <div>
                <label for="loja_cor_secundaria">Cor Secundária (2 de 2)</label>
                <input type="color" id="loja_cor_secundaria" name="loja_cor_secundaria" value="<?= htmlspecialchars($c2Atual, ENT_QUOTES, 'UTF-8'); ?>" style="height:40px; padding:3px; cursor:pointer;">
            </div>
            <div>
                <label for="loja_hero_bg_file">Imagem de Fundo do Hero (Upload)</label>
                <input type="file" id="loja_hero_bg_file" name="loja_hero_bg_file" accept=".png,.jpg,.jpeg,.webp">
            </div>
            <div>
                <label for="loja_hero_bg">Ou URL da Imagem de Fundo</label>
                <input type="url" id="loja_hero_bg" name="loja_hero_bg" value="<?= htmlspecialchars($heroBgAtual, ENT_QUOTES, 'UTF-8'); ?>" placeholder="https://...">
            </div>
        </div>

        <?php if ($heroBgAtual !== ''): ?>
            <label class="cfg-toggle-item" style="max-width:340px; margin-top:0.65rem; padding:0.45rem 0.7rem;">
                <span style="font-size:0.82rem; font-weight:600;">Remover imagem do Hero (usar gradiente)</span>
                <span class="gein-switch sm"><input type="checkbox" name="remover_hero_bg" value="1"><span class="gein-switch-slider"></span></span>
            </label>
        <?php endif; ?>

        <div style="margin-top:1rem;">
            <button type="submit" class="gein-btn">Salvar Configurações da Loja Online</button>
        </div>
    </form>

    <script>
    (() => {
        const c1 = document.getElementById('loja_cor_primaria');
        const c2 = document.getElementById('loja_cor_secundaria');
        const palInput = document.getElementById('loja_paleta_input');
        const bgUrl = document.getElementById('loja_hero_bg');
        const preview = document.getElementById('loja-hero-preview');
        const updatePrev = () => {
            if (!preview) return;
            const url = (bgUrl?.value || '').trim();
            if (url) {
                preview.style.background = `linear-gradient(rgba(15,23,42,0.52), rgba(15,23,42,0.62)), url('${url}') center/cover no-repeat`;
            } else {
                preview.style.background = `linear-gradient(135deg, ${c2.value} 0%, ${c1.value} 100%)`;
            }
        };
        document.querySelectorAll('.btn-paleta-loja').forEach((btn) => {
            btn.addEventListener('click', () => {
                c1.value = btn.dataset.c1;
                c2.value = btn.dataset.c2;
                palInput.value = btn.dataset.key;
                updatePrev();
            });
        });
        [c1, c2].forEach((inp) => inp?.addEventListener('input', () => { palInput.value = 'personalizado'; updatePrev(); }));
        bgUrl?.addEventListener('input', updatePrev);
    })();
    </script>
</section>

<!-- 3B. Configurações Operacionais: POS, Cupom Térmico e KDS -->
<section class="gein-card gein-tab-panel" id="mp-tab-operacao">
    <h3 style="margin-top:0;">Configurações Operacionais (POS, Cupom Térmico &amp; KDS)</h3>
    <p class="gein-muted" style="margin:0 0 1rem; font-size:0.84rem;">
        Personalize o comportamento do Ponto de Venda, largura da impressora térmica (80mm/58mm) e tempos de alerta do Monitor de Cozinha (KDS).
    </p>
    <form method="post" action="/meu-plano/operacao" class="gein-form">
        <h4 style="margin:0 0 0.5rem;">Cupom Térmico / Recibo Não-Fiscal</h4>
        <div class="gein-fields three">
            <div>
                <label for="cupom_largura_mm">Largura da Bobina Térmica</label>
                <select id="cupom_largura_mm" name="cupom_largura_mm">
                    <option value="80" <?= (int) ($empresa['cupom_largura_mm'] ?? 80) === 80 ? 'selected' : ''; ?>>80 mm (Padrão Comercial)</option>
                    <option value="58" <?= (int) ($empresa['cupom_largura_mm'] ?? 80) === 58 ? 'selected' : ''; ?>>58 mm (Mini / Bluetooth)</option>
                </select>
            </div>
            <div style="grid-column: span 2;">
                <label for="cupom_rodape">Mensagem de Rodapé do Cupom</label>
                <input type="text" id="cupom_rodape" name="cupom_rodape" value="<?= htmlspecialchars((string) ($empresa['cupom_rodape'] ?? 'Obrigado pela preferência! Volte sempre.'), ENT_QUOTES, 'UTF-8'); ?>" maxlength="255">
            </div>
        </div>

        <div class="gein-inline" style="gap:0.75rem; flex-wrap:wrap; margin-top:0.65rem;">
            <label class="cfg-toggle-item" style="padding:0.5rem 0.85rem;">
                <span style="font-size:0.84rem; font-weight:600;">Exibir CPF/CNPJ no cabeçalho do cupom</span>
                <span class="gein-switch sm">
                    <input type="checkbox" name="cupom_exibir_cnpj" value="1" <?= !isset($empresa['cupom_exibir_cnpj']) || !empty($empresa['cupom_exibir_cnpj']) ? 'checked' : ''; ?>>
                    <span class="gein-switch-slider"></span>
                </span>
            </label>
            <label class="cfg-toggle-item" style="padding:0.5rem 0.85rem;">
                <span style="font-size:0.84rem; font-weight:600;">Abrir impressão automática ao finalizar venda no POS</span>
                <span class="gein-switch sm">
                    <input type="checkbox" name="pos_imprimir_auto" value="1" <?= !empty($empresa['pos_imprimir_auto']) ? 'checked' : ''; ?>>
                    <span class="gein-switch-slider"></span>
                </span>
            </label>
        </div>

        <hr style="border:none; border-top:1px solid var(--gein-border); margin:1rem 0;">
        <h4 style="margin:0 0 0.5rem;">Mesas / Comandas &amp; Alertas do KDS (Cozinha)</h4>
        <div class="gein-fields four">
            <div>
                <label for="pos_taxa_servico_pct">Taxa de Serviço Mesas (% — 0 desativa)</label>
                <input type="number" step="0.5" min="0" max="30" id="pos_taxa_servico_pct" name="pos_taxa_servico_pct" value="<?= htmlspecialchars((string) ($empresa['pos_taxa_servico_pct'] ?? '0.00'), ENT_QUOTES, 'UTF-8'); ?>">
            </div>
            <div>
                <label for="kds_alerta_amarelo_min">KDS: Alerta Amarelo (minutos)</label>
                <input type="number" min="1" max="180" id="kds_alerta_amarelo_min" name="kds_alerta_amarelo_min" value="<?= (int) ($empresa['kds_alerta_amarelo_min'] ?? 15); ?>">
            </div>
            <div>
                <label for="kds_alerta_vermelho_min">KDS: Alerta Urgente / Pulsante (min)</label>
                <input type="number" min="2" max="360" id="kds_alerta_vermelho_min" name="kds_alerta_vermelho_min" value="<?= (int) ($empresa['kds_alerta_vermelho_min'] ?? 30); ?>">
            </div>
            <div>
                <label for="kds_auto_refresh_seg">KDS: Auto-atualização (segundos)</label>
                <input type="number" min="5" max="120" id="kds_auto_refresh_seg" name="kds_auto_refresh_seg" value="<?= (int) ($empresa['kds_auto_refresh_seg'] ?? 15); ?>">
            </div>
        </div>

        <div style="margin-top:1rem;">
            <button type="submit" class="gein-btn">Salvar Configurações Operacionais</button>
        </div>
    </form>
</section>

<!-- 4. Histórico de Pagamentos -->
<section class="gein-card gein-tab-panel" id="mp-tab-faturas">
    <h3>Histórico de Faturas e Pagamentos</h3>
    <?php if (empty($pagamentos)): ?>
        <p class="gein-muted">Nenhum pagamento registrado ainda. Clique em <strong>Pagar Agora</strong> para renovar sua assinatura.</p>
    <?php else: ?>
        <div class="gein-table-wrap">
            <table class="gein-table">
                <thead>
                    <tr>
                        <th>Referência</th>
                        <th>Forma de Pagamento</th>
                        <th>Valor</th>
                        <th>Status</th>
                        <th>Data do Pagamento</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($pagamentos as $pag): ?>
                    <tr>
                        <td><code><?= htmlspecialchars((string) $pag['referencia'], ENT_QUOTES, 'UTF-8'); ?></code></td>
                        <td><?= htmlspecialchars(strtoupper(str_replace('_', ' ', (string) $pag['forma_pagamento'])), ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><strong>R$ <?= number_format((float) $pag['valor'], 2, ',', '.'); ?></strong></td>
                        <td><span class="gein-badge success"><?= htmlspecialchars(ucfirst((string) $pag['status']), ENT_QUOTES, 'UTF-8'); ?></span></td>
                        <td><small><?= htmlspecialchars((string) $pag['pago_em'], ENT_QUOTES, 'UTF-8'); ?></small></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<script>
(() => {
    // Preview da logo
    document.getElementById('empresa-logo-file')?.addEventListener('change', (e) => {
        const file = e.target.files?.[0];
        if (file) {
            document.getElementById('preview-empresa-logo').src = URL.createObjectURL(file);
        }
    });

    // Modal interativo para confirmar Upgrade
    document.querySelectorAll('.upgrade-form').forEach((form) => {
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            const ok = await window.GeinModal.confirm(
                `Mudar para o plano ${form.dataset.planName}?`,
                `Após aprovação do pagamento, seu plano será atualizado para <strong>${form.dataset.planName} (${form.dataset.planPrice}/mês)</strong> com o novo limite de licenças.`,
                'Confirmar alteração'
            );
            if (ok) form.submit();
        });
    });
})();
</script>
