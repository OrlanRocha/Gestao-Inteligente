(() => {
    const config = document.currentScript.dataset;
    const filas = new Map();
    function executar(rota, tarefa) {
        const fila = (filas.get(rota) || Promise.resolve()).then(tarefa);
        filas.set(rota, fila.catch(() => {}));
        return fila;
    }

    window.rascunhoCadastro = (form, topo, campos, etapa, retomar) => {
        const rota = new URL(form.action).pathname;
        const barra = document.createElement('div');
        barra.className = 'passos-rascunho';
        barra.innerHTML = '<small role="status">Buscando rascunho…</small><button type="button" hidden>Descartar rascunho</button>';
        if (form.id === 'op-quick') form.after(barra);
        else topo.after(barra);
        const [estado, descartar] = barra.children;
        const versao = document.createElement('input');
        versao.type = 'hidden';
        versao.name = '_rascunho';
        form.append(versao);
        const seguros = () => campos().filter(c => !['file','password'].includes(c.type) && !/senha|token|csrf/i.test(c.name));
        const aviso = form.querySelector('input[type=password],input[type=file]') ? ' Senhas e arquivos não são salvos.' : '';
        const tentar = document.createElement('button');
        tentar.type = 'button';
        tentar.hidden = true;
        tentar.textContent = 'Tentar salvar de novo';
        tentar.onclick = () => salvar();
        barra.append(tentar);
        let temporizador, alterado = false, ativo = false, enviando = false;
        async function api(acao, dados) {
            const resposta = await fetch('/dashboard/rascunho', {
                method:'POST', keepalive:true, signal:AbortSignal.timeout(8000),
                headers:{'Content-Type':'application/json','Accept':'application/json'},
                body:JSON.stringify({rota, acao, dados, versao:versao.value, csrf:config.csrf, _uo:Number(config.uo)})
            });
            if (!resposta.ok) throw new Error(String(resposta.status));
            const json = await resposta.json();
            versao.value = json.versao;
            descartar.hidden = !versao.value;
            return json.dados;
        }
        function falha(erro) {
            tentar.hidden = !ativo || !alterado || erro.message === '409';
            if (erro.message === '409') {
                ativo = false;
                descartar.hidden = true;
                estado.textContent = 'O rascunho mudou em outra janela. Reabra o cadastro para ver a versão salva.';
            } else {
                estado.textContent = 'Não foi possível sincronizar o rascunho. Confira a conexão antes de sair.';
            }
        }
        function salvar() {
            clearTimeout(temporizador);
            if (!ativo || !alterado) return filas.get(rota);
            alterado = false;
            tentar.hidden = true;
            const dados = {etapa:etapa(), campos:{}};
            for (const c of seguros()) dados.campos[c.name] = c.type === 'checkbox' ? (c.checked ? '1':'0') : c.value;
            return executar(rota, async () => {
                if (!ativo) return;
                try {
                    await api('salvar',dados);
                    if (!alterado) estado.textContent = 'Rascunho salvo.' + aviso;
                } catch (erro) {
                    alterado = true;
                    falha(erro);
                }
            });
        }
        function agendar() {
            if (!ativo) return;
            alterado = true;
            estado.textContent = 'Salvando rascunho…';
            clearTimeout(temporizador);
            temporizador = setTimeout(salvar,350);
        }
        function carregar(dados) {
            const itens = form.querySelector('#itens-compra');
            if (itens) {
                const indices = [...new Set(Object.keys(dados.campos).map(k => k.match(/^itens\[(\d+)\]/)?.[1]).filter(Boolean))];
                for (const indice of indices.slice(1)) {
                    form.querySelector('#mais-item').click();
                    for (const c of itens.lastElementChild.querySelectorAll('[name]')) {
                        c.name = c.name.replace(/\[\d+\]/,'['+indice+']');
                    }
                }
                itens.dataset.indice = indices.at(-1) || '0';
            }
            for (const c of seguros()) {
                const valor = dados.campos[c.name];
                if (typeof valor !== 'string') continue;
                if (c.type === 'checkbox') c.checked = valor === '1';
                else c.value = valor;
            }
            form.dispatchEvent(new Event('input',{bubbles:true}));
            retomar(dados.etapa);
        }
        form.inert = true;
        executar(rota, async () => {
            try {
                const dados = await api('ler');
                if (dados) carregar(dados);
                estado.textContent = (dados ? 'Retomamos seu rascunho.' : 'Salvamos enquanto você preenche.') + aviso;
                ativo = true;
            } catch (erro) { falha(erro); }
            finally { form.inert = false; }
        });
        for (const evento of ['input','change','passo']) form.addEventListener(evento, agendar);
        form.addEventListener('salvar-rascunho',salvar);
        descartar.onclick = async () => {
            if (!confirm('Apagar este rascunho e começar de novo?')) return;
            form.inert = true;
            clearTimeout(temporizador);
            try {
                await executar(rota, () => api('descartar'));
                alterado = false;
                tentar.hidden = true;
                form.reset();
                form.querySelectorAll('#itens-compra > div:not(:first-child)').forEach(el => el.remove());
                if (form.elements.sku) form.elements.sku.value = crypto.getRandomValues(new Uint8Array(6)).reduce((s,n)=>s+n.toString(16).padStart(2,'0'),'').toUpperCase();
                ativo = false;
                form.dispatchEvent(new Event('input',{bubbles:true}));
                retomar(0);
                ativo = true;
                estado.textContent = 'Rascunho descartado.' + aviso;
            } catch (erro) { falha(erro); }
            finally { form.inert = false; }
        };
        if (form.id === 'op-quick') return salvar;
        form.addEventListener('submit', async event => {
            if (event.defaultPrevented || enviando) return;
            event.preventDefault();
            form.inert = true;
            await salvar();
            enviando = true;
            form.inert = false;
            form.requestSubmit(event.submitter || undefined);
            enviando = false;
        });
    };
    window.addEventListener('pagehide', () => document.querySelectorAll('form.passos,#op-quick').forEach(f=>f.dispatchEvent(new Event('salvar-rascunho'))));
})();
