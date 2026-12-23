<?php
use App\Core\Auth;
$etapas=[
    'estoque'=>['estoque','Cadastre um item com saldo','Dê um código único ao produto, informe o preço e a quantidade disponível. Para vender o item sozinho, habilite a venda direta.','Cadastrar item','/estoque#novo-item'],
    'produtos'=>['estoque','Monte o cardápio','Cadastre o que o cliente vai pedir. Vincule o item de estoque ou informe quanto de cada ingrediente o preparo consome.','Cadastrar produto','/produtos#novo-item'],
    'loja'=>['loja','Confira a vitrine','Veja os nomes, preços e opções como seu cliente verá. Não precisa enviar um pedido.','Pré-visualizar','/loja?uo='.Auth::unidade()],
    'caixa'=>['caixa','Abra o caixa','Escolha o terminal e informe quanto dinheiro há na gaveta para troco. Abra somente quando iniciar um turno real.','Ir ao caixa','/caixa'],
    'pos'=>['pos','Registre a primeira venda','Escolha um produto, confira a quantidade e registre o pagamento. Finalize só quando a venda for real.','Ir ao ponto de venda','/pos'],
    'delivery'=>['delivery','Acompanhe uma entrega','Se oferecer entrega, use Nova entrega e informe o endereço. Abra o pedido para atualizar o andamento.','Ver entregas','/delivery'],
];
$etapas=array_filter($etapas,fn($etapa)=>Auth::can($etapa[0]));
if ($etapas):
?>
<details class="op-onboarding" id="primeiros-passos" open data-key="gein.guia.<?= Auth::id() ?>.<?= Auth::unidade() ?>">
    <summary>Primeiros passos <span id="op-progress" aria-live="polite"></span></summary>
    <progress max="<?= count($etapas) ?>" value="0" aria-label="Progresso do guia"></progress>
    <p>O guia acompanha esta unidade. Você pode pular o que não usa e voltar pelo botão <strong>Guia da loja</strong>.</p>
    <?php foreach ($etapas as $codigo=>[$modulo,$titulo,$descricao,$botao,$href]): ?>
        <details class="op-step" data-step="<?= $codigo ?>" data-ready="<?= !empty($passos[$codigo])?'1':'0' ?>">
            <summary><span><?= $titulo ?></span><small></small></summary>
            <p><?= $descricao ?></p>
            <div class="gein-inline">
                <a class="gein-btn" href="<?= $href ?>" <?= $codigo==='loja'?'target="_blank" rel="noopener"':'' ?>><?= $botao ?></a>
                <?php if (empty($passos[$codigo])): ?><button type="button" class="op-skip"><?= $codigo==='loja'?'Já conferi':'Pular etapa' ?></button><?php endif ?>
            </div>
        </details>
    <?php endforeach ?>
    <button type="button" class="op-skip" id="op-close">Continuar depois</button>
</details>
<?php endif ?>
