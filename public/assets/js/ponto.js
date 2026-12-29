(() => {
    const ponto=document.querySelector('.ponto[data-agora]');
    const inicio=Date.now();
    const tempo=()=>{
        const agora=Number(ponto.dataset.agora)+(Date.now()-inicio)/1000;
        for (const campo of ponto.querySelectorAll('[data-inicio]')) {
            const minutos=Math.max(0,Math.floor((agora-Number(campo.dataset.inicio))/60));
            campo.textContent=Math.floor(minutos/60)+'h '+String(minutos%60).padStart(2,'0')+'min';
        }
    };
    tempo();
    setInterval(tempo,15000);
    for (const form of ponto.querySelectorAll('form')) {
        form.addEventListener('submit',event=>{
            const pessoa=form.dataset.pessoa || form.elements.colaborador_id.selectedOptions[0].textContent;
            const tipo=({intervalo:'intervalo de refeição',pausa:'pausa',voltar:'retorno'})[event.submitter?.value] || (form.dataset.pessoa ? 'saída' : 'entrada');
            const valor=form.elements.inicio?.value;
            const hora=valor ? 'em '+new Date(valor).toLocaleString('pt-BR',{dateStyle:'short',timeStyle:'short'}) : 'agora';
            if (!confirm('Confirmar '+tipo+' de '+pessoa+' '+hora+'?')) event.preventDefault();
        });
    }
    const nome=document.querySelector('#ponto-nome');
    const dia=document.querySelector('#ponto-dia');
    const normalizar=s=>s.trim().toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'');
    const paginar=window.paginarPonto(document.getElementById('ponto-tab-historico'),5);
    function filtrar() {
        let total=0, segundos=0, encerrados=0;
        for (const linha of ponto.querySelectorAll('article[data-dia]')) {
            linha.hidden=!!((dia.value && linha.dataset.dia!==dia.value) || !normalizar(linha.dataset.nome).includes(normalizar(nome.value)));
            if (linha.hidden) continue;
            total++;
            if (linha.dataset.segundos!=='') {
                segundos+=Number(linha.dataset.segundos);
                encerrados++;
            }
        }
        paginar();
        const resumo=document.querySelector('#ponto-resumo');
        resumo.textContent=total ? (total===1?'1 turno encontrado':total+' turnos encontrados') : 'Nenhum turno encontrado.';
        if (encerrados) {
            resumo.textContent+=' · '+Math.floor(segundos/3600)+'h '+String(Math.floor(segundos/60)%60).padStart(2,'0')+'min nos turnos encerrados, já descontadas as pausas';
        }
    }
    nome.oninput=dia.oninput=filtrar;
    document.querySelector('#ponto-limpar').onclick=()=>{nome.value=dia.value='';filtrar();};
    filtrar();
})();
