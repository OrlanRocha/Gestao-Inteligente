<?php
use App\Models\RecursosModel;
$esc=static fn($s)=>htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');
$grupos=[
    'Departamento pessoal'=>['pessoal','dp_admissao','dp_contratos','dp_ferias','dp_afastamentos','dp_beneficios','dp_documentos','dp_cursos','avisos_cursos'],
    'Ponto e folha'=>['ponto','portal','meu_holerite','meus_cursos','folha'],
    'Vendas e cozinha'=>['pos','mesa','comanda','kds','caixa','loja'],
    'Entregas e trajetos'=>['delivery','motoboys','minhas_entregas','mapas','rastreamento'],
    'Notas e cupons fiscais'=>['fiscal','emitir_fiscal'],
];
$grupos['Outras ferramentas']=array_diff(array_keys(RecursosModel::MODULOS),...array_values($grupos));
$dependencias=['meu_holerite'=>'portal','meus_cursos'=>'portal','mesa'=>'pos','comanda'=>'pos','emitir_fiscal'=>'fiscal','mapas'=>'minhas_entregas','rastreamento'=>'minhas_entregas'];
foreach ($grupos['Departamento pessoal'] as $k) if ($k!=='pessoal') $dependencias[$k]='pessoal';
?>
<style>
.rec-area{border-top:1px solid #94a3b855;padding:.85rem 0}
.rec-area summary{cursor:pointer;font-weight:600}
.rec-area summary small{margin-left:1em;color:inherit}
.rec-area label{display:flex;align-items:center;gap:.5em;padding:.65rem;background:#0889820b;border-radius:.55rem}
.rec-area summary+div{margin-top:1rem}

form[action="/planos/recursos"] input[type=number]{box-sizing:border-box;display:block;padding:.65rem .8rem;margin-top:.35rem;border-radius:9px;border:1px solid #91aba9;color:inherit;background:transparent;font:inherit}
form[action="/planos/recursos"] input[type=checkbox]{accent-color:#087563;width:18px;height:18px;vertical-align:middle}
form[action="/planos/recursos"] label{cursor:pointer}
</style>
<section class="gein-card">
    <h2>Recursos por plano</h2>
    <p>As alterações valem para todas as assinaturas deste plano. Reduzir uma cota preserva os registros existentes e bloqueia novas inclusões acima do limite.</p>
    <p>Deixe em branco para não limitar. Zero bloqueia novas inclusões. Para usuários, informe de 1 a 998 ou use 999 para acesso ilimitado.</p>
    <a href="/meu-plano">Ver consumo da instalação</a>
</section>
<?php foreach ($opcoes as $p): ?>
<section class="gein-card">
    <form method="post" action="/planos/recursos" data-confirm="Aplicar estas cotas e módulos às lojas deste plano?">
        <input type="hidden" name="csrf" value="<?= $esc($csrfToken) ?>">
        <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
        <h3><?= $esc($p['nome']) ?> · R$ <?= number_format($p['valor_mensal'],2,',','.') ?>/mês</h3>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(165px,100%),1fr));gap:1rem">
            <?php foreach (RecursosModel::NOMES as $tipo=>$nome): ?>
                <label><?= $nome ?><input style="width:100%" type="number" name="<?= $tipo ?>" <?= $tipo==='usuarios'?'min="1" max="999" required':'min="0" max="100000000"' ?> value="<?= $esc($p['limite_'.$tipo]) ?>" placeholder="Sem limite"></label>
            <?php endforeach ?>
        </div>
        <h4>Módulos disponíveis</h4>
        <p>Abra uma área para escolher as ferramentas. Ao marcar uma opção, o módulo necessário também será marcado. Desmarcar o módulo desliga as opções dependentes.</p>
        <?php foreach ($grupos as $titulo=>$chaves): ?>
        <details class="rec-area"><summary><?= $esc($titulo) ?><small></small></summary>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(185px,100%),1fr));gap:.75rem;margin-bottom:1.25rem">
        <?php foreach ($chaves as $tipo): $nome=RecursosModel::MODULOS[$tipo]; ?>
            <label><input type="checkbox" name="modulos[]" data-pai="<?= $dependencias[$tipo] ?? '' ?>" value="<?= $tipo ?>" <?= RecursosModel::permite($p,$tipo)?'checked':'' ?>> <?= $nome ?></label>
        <?php endforeach ?>
        </div>
        </details><?php endforeach ?>
        <button class="gein-btn">Salvar <?= $esc($p['nome']) ?></button>
    </form>
</section>
<?php endforeach ?>

<script>
document.querySelectorAll('form[action="/planos/recursos"]').forEach(form=>{
    const itens=[...form.querySelectorAll('[data-pai]')];
    function contar(){
        form.querySelectorAll('.rec-area').forEach(area=>{
            area.querySelector('summary small').textContent=area.querySelectorAll('input:checked').length+' de '+area.querySelectorAll('input').length+' ativos';
        });
    }
    itens.forEach(item=>item.addEventListener('change',()=>{
        if(item.checked && item.value==='avisos_cursos'){
            for(const c of itens)if(['dp_cursos','integracoes'].includes(c.value))c.checked=true;
        }
        if(!item.checked && ['dp_cursos','integracoes'].includes(item.value))itens.find(c=>c.value==='avisos_cursos').checked=false;
        if(item.checked && item.dataset.pai)itens.find(c=>c.value===item.dataset.pai).checked=true;
        if(!item.checked)itens.filter(c=>c.dataset.pai===item.value).forEach(c=>c.checked=false);
        contar();
    }));
    contar();
});
</script>
