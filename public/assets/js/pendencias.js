(() => {
    const tipo = rota => rota.replace(/^\/produtos\/[1-9]\d*\/componentes$/, '/produtos/id/componentes');
    const dicas = {
        '/estoque':['Confira o nome do item.', 'Informe quanto você tem e a unidade de medida.', 'Confira o custo e o preço de venda.'],
        '/plataforma/saas':['Confira os dados da empresa.', 'Confirme o endereço da loja.', 'Informe o acesso do proprietário.', 'Confira a conta administrativa e o plano.']
    };
    document.querySelectorAll('.central-item').forEach(item => {
        const chave = tipo(item.dataset.cadastro);
        const campo = item.querySelector('[data-etapa]');
        const indice = Number(campo.dataset.etapa)-1;
        const texto = dicas[chave]?.[indice] || etapasCadastro[chave]?.[indice]?.[2];
        if (texto) campo.textContent = texto;
    });
    if (!location.hash.startsWith('#retomar=')) return;
    const params = new URLSearchParams(location.hash.slice(1));
    const rota = params.get('retomar');
    const botoes = {
        '/lojistas':'novo-lojista','/assinaturas':'nova-assinatura','/perfis':'novo-perfil',
        '/clientes':'novo-cliente','/fornecedores':'novo-fornecedor','/motoboys':'novo-motoboy',
        '/usuarios':'novo-usuario','/estoque':'novo-produto','/produtos':'novo-produto-cardapio',
        '/cupons/criar':'novo-cupom','/caixa/terminais':'novo-terminal','/notificacoes':'nova-notif'
    };
    window.addEventListener('DOMContentLoaded', () => {
        const falha = () => {
            const aviso = document.createElement('p');
            aviso.className = 'gein-card';
            aviso.setAttribute('role','alert');
            aviso.innerHTML = 'Este cadastro não está disponível nesta unidade. <a href="/dashboard/pendencias">Voltar à central</a>';
            document.querySelector('.gein-panel-content')?.prepend(aviso);
        };
        if (params.get('uo') !== document.querySelector('script[data-uo][data-csrf]')?.dataset.uo) return falha();
        if (rota === '/caixa/terminais') document.querySelector('[data-tab-target=caixa-tab-terminais]')?.click();
        if (Object.hasOwn(botoes,rota)) document.getElementById('btn-'+botoes[rota])?.click();
        if (tipo(rota) === '/produtos/id/componentes') {
            const id = rota.split('/')[2];
            [...document.querySelectorAll('.btn-ficha-tecnica')].find(btn=>String(JSON.parse(btn.dataset.produto).id)===id)?.click();
        }
        const form = [...document.querySelectorAll('form.passos,#op-quick')].find(f=>new URL(f.action).pathname===rota);
        if (!form) return falha();
        const painel = form.closest('.gein-tab-panel');
        if (painel && !painel.classList.contains('active')) document.querySelector('[data-tab-target="'+CSS.escape(painel.id)+'"]')?.click();
        const guia = form.closest('#primeiros-passos');
        if (guia && form.closest('.op-step').hidden) guia.querySelector('#op-all').click();
        for (let el=form.parentElement; el; el=el.parentElement) if (el.tagName==='DETAILS') el.open=true;
        if (!form.closest('#gein-side-modal')) form.scrollIntoView({block:'start'});
    });
})();
