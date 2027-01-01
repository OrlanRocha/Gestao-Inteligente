// A paginação altera só a visualização. Os totais e o CSV usam todo o período.
function paginarPonto(bloco, limite) {
    const nav=document.createElement('nav');
    nav.className='paginas-ponto';
    nav.setAttribute('aria-label','Páginas do relatório');
    nav.innerHTML='<button type="button" class="gein-btn secondary">Anterior</button><span role="status"></span><button type="button" class="gein-btn secondary">Próxima</button>';
    bloco.append(nav);
    const [antes,estado,depois]=nav.children;
    let pagina=0;
    function mostrar(indice, rolar=false) {
        const seletor=bloco.matches('details.escalas') ? ':scope > p' : ':scope > article,:scope > .jornada-pessoa';
        const itens=[...bloco.querySelectorAll(seletor)].filter(el=>!el.hidden);
        const total=Math.ceil(itens.length/limite);
        pagina=Math.max(0,Math.min(indice,total-1));
        itens.forEach((el,i)=>el.classList.toggle('fora-pagina',Math.floor(i/limite)!==pagina));
        nav.hidden=total<=1;
        antes.disabled=!pagina;
        depois.disabled=pagina+1>=total;
        estado.textContent=(pagina+1)+' de '+total;
        if (rolar) bloco.scrollIntoView({block:'start'});
    }
    antes.onclick=()=>mostrar(pagina-1,true);
    depois.onclick=()=>mostrar(pagina+1,true);
    mostrar(0);
    return ()=>mostrar(0);
}

document.querySelectorAll('[data-paginar]').forEach(el=>{
    const compacto=el.id==='horas-equipe' && matchMedia('(max-width:620px)').matches;
    paginarPonto(el,compacto?1:Number(el.dataset.paginar));
});
document.addEventListener('DOMContentLoaded',()=>{
    if (document.getElementById('ponto-tab-abertos') && !document.querySelector('#ponto-tab-abertos article')) {
        document.querySelector('[data-tab-target="ponto-tab-entrada"]')?.click();
    }
    const filtros=document.getElementById('horas-filtro');
    if (!filtros) return;
    const botoes=document.querySelectorAll('.jornada .gein-tab-btn');
    for (const btn of botoes) {
        btn.addEventListener('click',()=>{
            filtros.hidden=!['horas-resumo','horas-equipe'].includes(btn.dataset.tabTarget);
            filtros.querySelector('form').action='/ponto/horas#'+btn.dataset.tabTarget;
        });
        if (location.hash==='#'+btn.dataset.tabTarget) btn.click();
    }
});
