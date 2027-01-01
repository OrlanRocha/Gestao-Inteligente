<?php
use App\Core\Auth;
$etapas=[
    'estoque'=>['estoque','O que você vende?','Cadastre no estoque o que você tem para vender ou usar no preparo.','Cadastrar item','/estoque#novo-item'],
    'produtos'=>['estoque','Mostre o produto no cardápio','Informe o nome e o preço. Selecione o item do estoque para que cada venda desconte uma unidade.','Montar cardápio','/produtos#novo-item'],
    'loja'=>['loja','Veja como o cliente vai comprar','Abra o cardápio em outra aba. Confira o nome e o preço, volte aqui e toque em “Já conferi”.','Abrir cardápio','/loja?uo='.Auth::unidade()],
    'caixa'=>['caixa','Quanto há na gaveta?','Quando for começar a vender, conte o dinheiro separado para troco. Se a gaveta estiver vazia, informe zero.','Preparar meu caixa','/caixa'],
    'pos'=>['pos','Faça a primeira venda','Escolha o produto e a forma de pagamento. Só marque “Já recebi” depois de receber o dinheiro ou confirmar o pagamento.','Vender agora','/pos'],
    'delivery'=>['delivery','Você faz entregas?','Se fizer, use “Nova entrega” para registrar o endereço e acompanhar o pedido. Se só vende no balcão, pule esta etapa.','Ver entregas','/delivery'],
];
$etapas=array_filter($etapas,fn($etapa)=>Auth::can($etapa[0]));
if ($etapas):
?>
<details class="op-onboarding" id="primeiros-passos" <?= ($progresso['closed'] ?? '')==='fechado'?'':'open' ?>
    data-estado="<?= htmlspecialchars(json_encode($progresso,JSON_THROW_ON_ERROR),ENT_QUOTES,'UTF-8') ?>"
    data-csrf="<?= htmlspecialchars($csrfToken,ENT_QUOTES,'UTF-8') ?>" data-uo="<?= Auth::unidade() ?>" data-key="gein.guia.<?= Auth::id() ?>.<?= Auth::unidade() ?>">
    <summary>Primeiros passos <span id="op-progress" aria-live="polite"></span></summary>
    <progress max="<?= count($etapas) ?>" value="0" aria-label="Progresso do guia"></progress>
    <p id="op-done" hidden>Você chegou ao fim do guia. Pode rever qualquer etapa quando quiser.</p>
    <?php foreach ($etapas as $codigo=>[$modulo,$titulo,$descricao,$botao,$href]):
        $rapido=$codigo==='estoque' && Auth::can('loja') && empty($progresso['produtos'])
            && ($progresso['estoque'] ?? '')!=='feito';
    ?>
        <details class="op-step" data-step="<?= $codigo ?>">
            <summary><span><?= $titulo ?></span><small></small></summary>
            <?php if ($rapido): ?>
            <p>Para vender por unidade, preencha estes três campos. Vamos criar o código e colocar o produto no estoque e no cardápio.</p>
            <form method="post" action="/dashboard/produto" id="op-quick">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrfToken,ENT_QUOTES,'UTF-8') ?>">
                <input type="hidden" name="_uo" value="<?= Auth::unidade() ?>">
                <input type="hidden" name="codigo" value="<?= strtoupper(bin2hex(random_bytes(6))) ?>">
                <label>Nome do produto<input name="nome" required maxlength="100" placeholder="Ex. Suco de laranja"></label>
                <label>Preço por unidade (R$)<input name="preco" required inputmode="decimal" placeholder="Ex. 8,50" maxlength="10"></label>
                <label>Quantas unidades você tem?<input name="quantidade" required type="number" inputmode="numeric" min="1" max="999999" step="1" placeholder="Ex. 5"></label>
                <small id="op-unit-tip" hidden>Com uma unidade, você pode vender no balcão. O cardápio online mostra o produto a partir de duas unidades.</small>
                <p role="alert" hidden></p>
                <button type="submit" class="gein-btn">Salvar e colocar no cardápio</button>
            </form>
            <p class="op-detail">O custo fica em R$ 0,00 até você informar quanto pagou. Para incluir custo, peso, lote ou validade, <a href="<?= $href ?>">abra o cadastro completo</a>.</p>
            <?php else: ?>
            <p><?= $descricao ?></p>
            <div class="gein-inline">
                <a class="gein-btn" href="<?= $href ?>" <?= $codigo==='loja'?'target="_blank" rel="noopener"':'' ?>><?= $botao ?></a>
            </div>
            <?php endif ?>
            <?php if (($progresso[$codigo] ?? '')!=='feito'): ?><button type="button" class="op-skip"><?= $codigo==='loja'?'Já conferi':'Pular etapa' ?></button><?php endif ?>
        </details>
    <?php endforeach ?>
    <div class="op-row op-guide-actions">
        <button type="button" class="op-skip" id="op-all" aria-expanded="false">Ver todas as etapas</button>
        <button type="button" class="op-skip" id="op-close">Continuar depois</button>
    </div>
    <small>O progresso fica salvo. Para voltar, toque em “Guia da loja”.</small>
</details>
<div id="guia-sync" role="status" aria-live="polite"></div>
<?php endif ?>
