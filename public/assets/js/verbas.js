(() => {
    const f=document.querySelector('#guia-verbas');
    const etapas=[...f.querySelectorAll('fieldset')];
    const voltar=f.querySelector('[data-voltar]');
    const proximo=f.querySelector('[data-proximo]');
    const salvar=f.querySelector('[type=submit]');
    let i=0;
    function atualizar() {
        const motivo=f.elements.motivo.value;
        const normal=motivo==='normal';
        const grupos={normal,saida:!normal,ferias:normal && f.elements.gozo.value==='1',
            multa:['dispensa','acordo'].includes(motivo),pedido:motivo==='pedido',justa:motivo==='justa',
            proporcional:!normal && motivo!=='justa',
            adiantamento:normal && f.elements.parcela.value==='adiantamento',
            final:normal?f.elements.parcela.value==='final':motivo!=='justa'};
        for (const parte of f.querySelectorAll('[data-grupo]')) {
            parte.hidden=!grupos[parte.dataset.grupo];
            parte.querySelectorAll('input,select').forEach(c=>c.disabled=parte.hidden);
        }
        etapas.forEach((etapa,n)=>etapa.hidden=i!==n);
        f.querySelector('[role=status]').textContent='Passo '+(i+1)+' de 3';
        f.querySelector('progress').value=i+1;
        voltar.hidden=i===0;
        proximo.hidden=i===2;
        salvar.hidden=i!==2;
    }
    function mover(n) {
        if (n>0 && [...etapas[i].querySelectorAll('input,select')].some(c=>!c.reportValidity())) return;
        i+=n;
        atualizar();
        f.scrollIntoView({block:'start'});
    }
    f.onchange=atualizar;
    voltar.onclick=()=>mover(-1);
    proximo.onclick=()=>mover(1);
    f.addEventListener('keydown',e=>{
        if (e.key==='Enter' && i<2 && e.target.matches('input')) {e.preventDefault();mover(1);}
    });
    f.onsubmit=e=>{if(i!==2)e.preventDefault();};
    atualizar();
})();
