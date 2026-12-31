<?php
use App\Core\Auth;
use App\Models\RecursosModel;
$e=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
$brl=static fn($v)=>'R$ '.number_format((float)$v,2,',','.');
$csrf='<input type="hidden" name="_uo" value="'.(int)$uo.'"><input type="hidden" name="csrf" value="'.$e($csrfToken).'">';
?>
<style>
.rede input:not([type=checkbox]),.rede select,.rede textarea{padding:.65rem;border:1px solid #9eafae;border-radius:9px;max-width:100%;box-sizing:border-box;font:inherit}
.rede details{border-top:1px solid #bacaca;padding:1rem 0}
.rede summary{cursor:pointer;font-weight:600}
.rede form{margin:.8rem 0}.rede input[type=checkbox]{accent-color:#087563}
</style>
<div class="rede">
<section class="gein-card">
    <h2>Unidade atual · <?= $e($unidades[$uo]) ?></h2>
    <p><?= Auth::isDono()?'Você administra todas as unidades ativas.':'Você vê apenas as unidades autorizadas. As ferramentas podem mudar ao trocar de unidade.' ?></p>
    <p>Os pedidos, o caixa e o estoque seguem a unidade selecionada. Conclua as operações abertas antes de trocar.</p>
    <form action="/rede" method="post" class="gein-inline">
        <?= $csrf ?>
        <label>Unidade de operação <select name="uo">
            <?php foreach ($unidades as $i=>$nome): ?><option value="<?= $i ?>" <?= $uo===$i?'selected':'' ?>><?= $e($nome) ?></option><?php endforeach ?>
        </select></label>
        <button name="acao" value="trocar" class="gein-btn">Usar unidade</button>
        <?php if (Auth::isDono()): ?><a class="gein-btn secondary" href="/meu-plano">Cadastrar filial</a><?php endif ?>
        <a href="/loja?uo=<?= $uo ?>" target="_blank" rel="noopener">Abrir cardápio desta unidade</a>
    </form>
</section>
<?php if (Auth::isDono()): ?>
<?php if ($resumo): ?>
<section class="gein-card">
    <h3>Resultado consolidado</h3>
    <form class="gein-inline" action="/rede" method="get">
        <label>Vendas pagas de <input type="date" required name="inicio" value="<?= $e($inicio) ?>"></label>
        <label>até <input type="date" required name="fim" value="<?= $e($fim) ?>"></label>
        <button class="gein-btn">Atualizar</button>
    </form>
    <div class="gein-table-wrap"><table class="gein-table">
        <thead><tr><th>Unidade</th><th>Pedidos pagos</th><th>Vendas após estornos</th><th>Estoque a custo hoje</th><th>Caixas abertos</th></tr></thead>
        <tbody><?php foreach ($resumo as $r): ?><tr><td><?= $e($r['nome']) ?></td><td><?= $r['pedidos'] ?></td><td><?= $brl($r['receita']) ?></td><td><?= $brl($r['estoque']) ?></td><td><?= $r['caixas'] ?></td></tr><?php endforeach ?></tbody>
        <tfoot><tr><th>Rede</th><?php foreach (['pedidos','receita','estoque','caixas'] as $k): $soma=array_sum(array_column($resumo,$k)); ?><th><?= in_array($k,['receita','estoque'])?$brl($soma):$soma ?></th><?php endforeach ?></tr></tfoot>
    </table></div>
</section>
<?php endif ?>
<section class="gein-card">
    <h3>Equipe por unidade</h3>
    <p><a href="/usuarios">Cadastrar funcionário na unidade atual</a>. Os módulos selecionados também precisam estar disponíveis no plano e no perfil. Trocar a unidade principal remove o vínculo anterior.</p>
    <?php foreach ($equipe as $p): ?>
    <details>
        <summary><?= $e($p['nome']) ?> · <?= $e($p['perfil']) ?> · <?= $e($historico[$p['unidade_id']] ?? 'Sem unidade') ?><?= $p['ativo']?'':' (inativo)' ?></summary>
        <?php foreach ($unidades as $id=>$nome):
            $principal=$id===(int)$p['unidade_id'];
            $selecionados=$acessos[$p['id']][$id] ?? null;
        ?>
        <form action="/rede" method="post">
            <?= $csrf ?><input type="hidden" name="usuario" value="<?= $p['id'] ?>"><input type="hidden" name="uo" value="<?= $id ?>">
            <strong><?= $e($nome) ?> · <?= $principal?'Principal':($selecionados===null?'Sem acesso':'Adicional') ?></strong>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:.4rem;margin:.6rem 0">
                <?php foreach (RecursosModel::MODULOS as $k=>$rotulo): ?>
                    <label><input type="checkbox" name="modulos[]" value="<?= $k ?>" <?= ($selecionados===null?$principal:in_array($k,$selecionados,true))?'checked':'' ?>> <?= $rotulo ?></label>
                <?php endforeach ?>
            </div>
            <input type="hidden" name="acao" value="acesso">
            <button class="gein-btn" name="tipo" value="principal"><?= $principal?'Salvar permissões':'Tornar principal' ?></button>
            <?php if (!$principal): ?><button class="gein-btn secondary" name="tipo" value="adicional">Salvar acesso adicional</button>
            <?php if ($selecionados!==null): ?><button class="gein-btn danger" name="tipo" value="revogar">Revogar</button><?php endif; endif ?>
        </form>
        <?php endforeach ?>
    </details>
    <?php endforeach ?>
</section>
<?php if (Auth::canEdit('estoque')): ?>
<section class="gein-card">
    <h3>Transferir estoque de <?= $e($unidades[$uo]) ?></h3>
    <?php if (count($unidades)>1 && $itens): ?>
    <form class="gein-inline" method="post" action="/rede" data-confirm="Registrar a saída e a entrada no estoque agora?">
        <?= $csrf ?><input type="hidden" name="origem" value="<?= $uo ?>"><input type="hidden" name="operacao" value="<?= bin2hex(random_bytes(16)) ?>">
        <label>Destino <select name="destino"><?php foreach ($unidades as $id=>$nome): if ($id===$uo) continue; ?><option value="<?= $id ?>"><?= $e($nome) ?></option><?php endforeach ?></select></label>
        <label>Item <select name="item"><?php foreach ($itens as $item): if (!$item['ativo'] || $item['disponivel']<=0) continue; ?><option value="<?= $item['id'] ?>"><?= $e($item['sku'].' · '.$item['descricao'].' · '.(float)$item['disponivel'].' '.$item['unidade']) ?></option><?php endforeach ?></select></label>
        <label>Quantidade <input type="number" name="quantidade" min="0.000001" step="0.000001" required></label>
        <button class="gein-btn" name="acao" value="transferir">Transferir</button>
    </form>
    <?php else: ?><p>Cadastre uma filial e produtos em estoque para transferir.</p><?php endif ?>
    <h4>Últimas transferências</h4>
    <?php foreach ($movimentos as $m): ?><p>#<?= $m['id'] ?> · <?= $e($m['criado']) ?> · <?= $e($historico[$m['origem']]) ?> → <?= $e($historico[$m['destino']]) ?> · <?= $e($m['sku']) ?> × <?= (float)$m['quantidade'] ?> · <?= $brl($m['custo']*$m['quantidade']) ?></p><?php endforeach ?>
</section>
<?php endif ?>
<section class="gein-card">
    <h3>Atendimento GEIN</h3>
    <form method="post" action="/rede" class="gein-inline">
        <?= $csrf ?><textarea required maxlength="1200" name="texto" aria-label="Pedido de suporte" placeholder="Descreva o problema sem senhas ou dados de clientes"></textarea>
        <button class="gein-btn" name="acao" value="chamado">Abrir chamado</button>
    </form>
    <?php foreach ($chamados as $c): ?><p><strong>#<?= $c['id'] ?> · <?= $e($historico[$c['unidade']] ?? '') ?></strong> <?= $e($c['texto']) ?><br><?= $e($c['resposta'] ?? 'Aguardando atendimento') ?></p><?php endforeach ?>
</section>
<?php endif ?>
</div>
