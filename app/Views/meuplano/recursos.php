<?php
use App\Models\RecursosModel;
$esc=static fn($s)=>htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');
?>
<div class="gein-inline">
    <h3>Consumo do plano</h3>
    <?php if (\App\Core\Auth::isSuperAdmin()): ?><a class="gein-btn secondary" href="/planos/recursos">Configurar recursos</a><?php endif ?>
</div>
<p class="gein-muted">Pedidos incluem cancelados no mês corrente. Arquivos incluem imagens da loja e dos produtos.</p>
<?php foreach ($consumo['itens'] as $tipo=>$item):
    $fmt=static fn($n)=>$tipo==='armazenamento'?number_format($n/1048576,2,',','.'):number_format($n,0,',','.');
    $max=$item['max']; $uso=$item['uso']; ?>
    <div style="padding:.55rem 0">
        <div style="display:flex;flex-wrap:wrap;gap:.5rem;justify-content:space-between">
            <strong><?= $item['nome'] ?></strong>
            <span><?= $fmt($uso) ?> / <?= $max===null?'Sem limite':$fmt($max) ?></span>
        </div>
        <?php if ($max!==null): ?>
            <progress aria-label="<?= $item['nome'] ?>" style="width:100%;accent-color:<?= $uso>=$max?'#bf5223':'#168575' ?>" value="<?= $max?min($uso,$max):1 ?>" max="<?= max(1,$max) ?>"></progress>
            <?php if ($uso>=$max): ?>
                <span>Limite atingido.</span>
                <?php if ($item['sugestao']): ?>
                    <button type="button" class="gein-btn secondary" onclick="document.querySelector('[data-tab-target=mp-tab-upgrade]').click();document.getElementById('mp-tab-upgrade').scrollIntoView()">Conhecer <?= $esc($item['sugestao']) ?></button>
                <?php endif ?>
            <?php endif ?>
        <?php endif ?>
    </div>
<?php endforeach ?>
<details style="margin:1rem 0">
    <summary style="cursor:pointer">Módulos do plano</summary>
    <?php foreach (RecursosModel::MODULOS as $codigo=>$rotulo): ?>
        <p><?= $rotulo ?> · <?= RecursosModel::permite($consumo['plano'],$codigo)?'Incluído':'Indisponível' ?></p>
    <?php endforeach ?>
</details>
<h3>Filiais</h3>
<p class="gein-muted">Cada filial tem estoque e caixas próprios. <a href="/rede">Gerenciar unidades e transferências</a></p>
<?php foreach ($consumo['filiais'] as $filial): ?>
    <form method="post" action="/meu-plano/filiais" class="gein-inline" data-confirm="Arquivar a unidade e preservar o histórico?">
        <input type="hidden" name="csrf" value="<?= $esc($csrfToken) ?>">
        <strong><?= $esc($filial['nome']) ?></strong> <?= $esc($filial['endereco']) ?>
        <button class="gein-btn secondary" name="remover" value="<?= (int)$filial['id'] ?>">Arquivar</button>
    </form>
<?php endforeach ?>
<form method="post" action="/meu-plano/filiais" class="gein-inline">
    <input type="hidden" name="csrf" value="<?= $esc($csrfToken) ?>">
    <label>Nome <input name="nome" maxlength="120" required></label>
    <label>Endereço <input name="endereco" maxlength="240" required></label>
    <button class="gein-btn">Cadastrar filial</button>
</form>
