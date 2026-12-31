(()=>{
 const {mapa,uid,alvo,acessos,perfisUo,liberados}=JSON.parse(document.querySelector('#uo-dados').textContent);
 const el=id=>document.getElementById('uo-'+id);
 const form=el('editor'), pessoa=mapa[uid], perfil=el('perfil');
 const checks=[...form.querySelectorAll('[name="modulos[]"]')];
 const requisitos={mesa:'pos',comanda:'pos',mapas:'minhas_entregas',rastreamento:'minhas_entregas',meu_holerite:'portal',meus_cursos:'portal'};
 function calcular(f,k,previa=false){
    if(!f)return '—';
    if(!Number(f.ativo))return 'Inativo';
    const lista=acessos[f.id]?.[alvo];
    if(!previa && Number(f.unidade_id)!==alvo && !lista)return 'Sem vínculo';
    const regras=perfisUo[previa?perfil.value:f.perfil]?.regras;
    const pai=k.startsWith('dp_')?'pessoal':requisitos[k];
    for(const nome of pai?[pai,k]:[k]){
        if(!liberados.includes(nome))return 'Fora do plano';
        if(['integracoes','folha','emitir_fiscal','avisos_cursos'].includes(nome))return 'Somente dono';
        if(!regras?.[nome]?.ver)return 'Perfil bloqueia';
        if(previa?!checks.find(c=>c.value===nome)?.checked:lista&&!lista.includes(nome))return nome===k?'Desmarcado':'Falta módulo principal';
    }
    const r=regras[k];
    return ['Ver',r.editar?'editar':'',r.excluir?'excluir':''].filter(Boolean).join(' · ');
 }
 function atualizar(){
    const par=mapa[el('par').value], sim=perfil.value!==pessoa.perfil;
    let total=0,diferencas=0;
    for(const c of checks){
        const linha=c.closest('tr'), cells=linha.cells;
        const atual=calcular(pessoa,c.value), novo=calcular(pessoa,c.value,true), outro=calcular(par,c.value);
        const dif=novo!==(par?outro:atual);
        if(dif)diferencas++;
        if(novo.startsWith('Ver'))total++;
        cells[1].textContent=atual;cells[2].textContent=novo;cells[3].textContent=outro;
        cells[2].style.fontWeight=dif?'bold':'normal';
        linha.hidden=(el('dif').checked&&!dif)||!cells[0].textContent.toLowerCase().includes(el('busca').value.trim().toLowerCase());
    }
    el('resumo').textContent=(sim?'Simulação de outro perfil · ':'')+total+' ferramentas disponíveis · '+diferencas+' diferenças em relação a '+(par?par.nome:'hoje');
    form.querySelectorAll('[name=tipo]').forEach(b=>b.disabled=sim);
 }
 el('copiar').onclick=()=>{
    if(!el('origem').value)return;
    const [id,uo]=el('origem').value.split(',');
    const lista=acessos[id]?.[uo];
    checks.forEach(c=>c.checked=lista?lista.includes(c.value):true);
    atualizar();
 };
 el('aplicar').onclick=()=>{
    if(!el('modelo').value)return;
    const itens=el('modelo').value.split(' ');
    checks.forEach(c=>{if(el('modelo').selectedOptions[0].dataset.local||!['portal','ponto','meu_holerite','meus_cursos'].includes(c.value))c.checked=itens.includes(c.value)});
    atualizar();
 };
 form.oninput=atualizar;form.onchange=atualizar;form.onreset=()=>setTimeout(atualizar);
 form.onsubmit=e=>{
    const acao=e.submitter?.value;
    const nomes=n=>Array.from(form.querySelectorAll('[name="'+n+'[]"]:checked'),c=>c.parentElement.textContent.trim());
    const ate=form.elements.ate.value;
    if(!acao||perfil.value!==pessoa.perfil)return e.preventDefault();
    let aviso=e.submitter.textContent.trim()+' · '+pessoa.nome;
    if(acao==='lote'){
        const pessoas=nomes('pessoas'), unidades=nomes('unidades');
        if(!pessoas.length||!unidades.length||!nomes('modulos').length){
            e.preventDefault();alert('Marque ferramentas, pessoas e unidades.');return;
        }
        aviso='Substituir '+pessoas.length*unidades.length+' vínculos?\n'+pessoas.join(', ')+'\n'+unidades.join(', ')+'\n'+nomes('modulos').join(', ');
    }
    if(acao==='temporario'&&!ate){e.preventDefault();alert('Informe o último dia.');return}
    if(acao==='lote'||acao==='temporario')aviso+=ate?'\nAté '+ate.split('-').reverse().join('/'):'\nAlteração permanente';
    if(['principal','adicional'].includes(acao)){
        if(ate){e.preventDefault();alert('Use Aplicar prazo ou limpe a data.');return}
        aviso+=' · Permanente';
        if(acao==='principal'&&Number(pessoa.unidade_id)!==alvo)aviso+=' · Remove a unidade principal anterior.';
    }
    if(acao==='cargo')aviso='Salvar modelo '+form.elements.nome_cargo.value+'? Um modelo com este nome será substituído.';
    if(acao==='excluir_cargo')aviso='Excluir o modelo '+form.elements.cargo_id.selectedOptions[0].textContent+'?';
    if(!confirm(aviso))e.preventDefault();
 };
 atualizar();
})();
