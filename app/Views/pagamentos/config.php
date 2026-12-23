<?php
use App\Core\Auth;
use App\Pagamentos\Configuracao;

$e = static fn($v)=>htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$central = $o['conta']==='plataforma';
$labels = ['pix_minutos'=>'Validade do Pix direto (min)','checkout_minutos'=>'Tempo para iniciar o checkout (min)',
    'vencimento_dias'=>'Prazo para Pix e boleto no checkout (dias)','parcelas'=>'Máximo de parcelas',
    'timeout'=>'Tempo máximo por requisição (s)','consulta_segundos'=>'Intervalo de consulta (s)','tolerancia'=>'Tolerância do relógio do webhook (s)'];
?>
<section class="gein-card">
    <div class="gein-inline">
        <a class="gein-btn secondary" href="/pagamentos/central<?= $central?'?escopo=plataforma':'' ?>">Central financeira</a>
        <?php if (!Auth::isSuperAdmin()): ?><a class="gein-btn" href="/pagamentos">Vendas da loja</a><?php endif ?>
        <?php if (Auth::isSuperAdmin()): ?><a class="gein-btn <?= $central?'':'secondary' ?>" href="/pagamentos?escopo=plataforma">Assinaturas do GEIN</a><?php endif ?>
    </div>
    <h2>Mercado Pago · <?= $central?'Cobrança dos planos':'Recebimentos da loja' ?></h2>
    <p><?= $central?'Renove em Meu Plano ou gere o link na lista de lojistas.':'Receba pelo PDV e pelo cardápio online. Pagamentos digitais entram no financeiro sem afetar a gaveta.' ?></p>
    <span class="gein-badge <?= $o['ativo'] && $o['pronto']?'success':'warning' ?>"><?= $o['ativo'] && $o['pronto']?'Ativo':'Inativo' ?> · <?= $o['ambiente']==='teste'?'Teste':'Produção' ?></span>
    <p>Recebedor <?= $e($o['recebedor'] ?: 'não configurado') ?> · Conta <?= $e($o['conta']) ?></p>
    <?php if ($central): ?>
        <p>Para mensalidades, habilite também os eventos <code>subscription_preapproval</code> e <code>subscription_authorized_payment</code> na aplicação da plataforma.</p>
    <?php endif ?>
    <?php if (!$o['base']): ?>
        <p>Webhook local · Aguardando domínio HTTPS público. O Mercado Pago ainda não consegue enviar notificações para esta rota.</p>
    <?php else: ?>
        <p>Cadastre a URL HTTPS abaixo no Mercado Pago e marque pagamentos, reclamações e contestações.</p>
    <?php endif ?>
    <input style="width:100%" aria-label="URL do webhook" readonly onclick="this.select()" value="<?= $e($o['webhook']) ?>">
    <p class="gein-muted">Confira a URL pública da empresa e defina no servidor as variáveis com prefixo <code><?= $e($o['prefixo']) ?></code> seguido de USER_ID, ACCESS_TOKEN e WEBHOOK_SECRET. Cada ambiente usa chaves próprias. Salve o ambiente antes de testar.</p>
    <form method="post">
        <input type="hidden" name="csrf" value="<?= $e($csrfToken) ?>">
        <button class="gein-btn secondary" name="acao" value="testar">Verificar conta e meios disponíveis</button>
    </form>
</section>
<section class="gein-card">
    <h3>Configuração da conta</h3>
    <form method="post" class="gein-form-stack">
        <input type="hidden" name="csrf" value="<?= $e($csrfToken) ?>">
        <div class="gein-inline">
            <label>Ambiente<select name="ambiente"><option value="teste">Teste</option>
                <option value="producao" <?= $o['ambiente']==='producao'?'selected':'' ?>>Produção</option></select></label>
            <?php foreach (['ativo'=>'Ativar cobranças','pix'=>'Pix direto','checkout'=>'Checkout Pro','recorrencia'=>'Assinatura mensal','loja_online'=>'Usar no cardápio',
                'retorno'=>'Retornar após aprovação','binario'=>'Modo binário do checkout'] as $k=>$label):
                if (($central && $k==='loja_online') || (!$central && $k==='recorrencia')) continue; ?>
                <label><input type="checkbox" name="<?= $k ?>" value="1" <?= $o[$k]?'checked':'' ?>> <?= $label ?></label>
            <?php endforeach ?>
        </div>
        <p class="gein-muted">Em teste, nenhuma aprovação quita vendas ou renova planos. No modo binário, pagamentos que precisam de análise podem ser rejeitados.</p>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:1rem">
        <?php foreach (Configuracao::LIMITES as $k=>[$min,$max]): ?>
            <label><?= $labels[$k] ?><input style="width:100%" type="number" name="<?= $k ?>" min="<?= $min ?>" max="<?= $max ?>" value="<?= $o[$k] ?>" required></label>
        <?php endforeach ?>
        <label>Descritor na fatura<input name="descricao" maxlength="13" value="<?= $e($o['descricao']) ?>" required></label>
        <label>Excluir tipos do checkout<input name="excluir_tipos" placeholder="ticket, debit_card" value="<?= $e($o['excluir_tipos']) ?>"></label>
        <label>Excluir meios do checkout<input name="excluir_meios" placeholder="visa, master" value="<?= $e($o['excluir_meios']) ?>"></label>
        </div>
        <button class="gein-btn success">Salvar configurações</button>
    </form>
</section>
<?php foreach (['Últimas cobranças'=>$lista,'Notificações do provedor'=>$eventos] as $titulo=>$linhas): ?>
<section class="gein-card">
    <h3><?= $titulo ?></h3>
    <?php if (!$linhas): ?><p class="gein-muted">Nenhum registro nesta conta.</p><?php else: ?>
    <div class="gein-table-wrap"><table class="gein-table">
        <thead><tr><th>Referência</th><th>Ambiente</th><th>Estado</th><th>Detalhes</th></tr></thead>
        <tbody>
        <?php foreach ($linhas as $r): ?>
            <tr>
                <td><?php if (isset($r['chave'])): ?><a href="/pagar/<?= $e($r['chave']) ?>"><?= $e($r['descricao']) ?> · #<?= (int)$r['alvo'] ?></a>
                <?php else: ?><?= $e($r['topico'].' · '.$r['pagamento']) ?><?php endif ?></td>
                <td><?= $e($r['ambiente']) ?></td><td><?= $e($r['estado']) ?> <?= $e($r['motivo'] ?? '') ?>
                    <?php if (!empty($r['devolvido'])): ?>
                        <div>Devolvido R$ <?= number_format($r['devolvido'],2,',','.') ?></div>
                    <?php endif ?>
                    <?php if (!empty($r['reembolso'])): ?>
                        <div>Reembolso · <?= $e($r['reembolso']) ?></div>
                    <?php elseif ($r['estado']==='pago' && empty($r['motivo']) && $r['ambiente']==='producao'): $saldo=number_format($r['valor']-$r['devolvido'],2,'.',''); ?>
                        <form method="post" action="/pagamentos/reembolsar<?= $central?'?escopo=plataforma':'' ?>"
                            data-confirm="Devolver o valor informado pelo Mercado Pago? <?= $central?'A recorrência permanece ativa.':'A devolução integral do pedido repõe o estoque.' ?>">
                            <input type="hidden" name="csrf" value="<?= $e($csrfToken) ?>">
                            <input type="hidden" name="chave" value="<?= $e($r['chave']) ?>">
                            <input type="hidden" name="operacao" value="<?= bin2hex(random_bytes(16)) ?>">
                            <label>Valor em R$ (saldo <?= $saldo ?>)
                                <input type="number" name="valor" min="0.01" step="0.01" max="<?= $saldo ?>" value="<?= $saldo ?>" required>
                            </label>
                            <button class="gein-btn sm danger">Reembolsar</button>
                        </form>
                    <?php endif ?>
                </td>
                <td><?= isset($r['valor']) ? 'R$ '.number_format($r['valor'],2,',','.').' · '.$e($r['canal']).' · '.($r['liquidado_em'] ?: date('d/m/Y H:i',$r['limite'])) : $e($r['criado_em']).' · '.(int)$r['tentativas'].' tentativa(s)' ?></td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table></div>
    <?php endif ?>
</section>
<?php endforeach ?>
