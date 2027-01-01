function iniciarPassos(root) {
    window.prepararCadastros?.(root);
    for (const heading of root.querySelectorAll('form > h3[data-ajuda]')) {
        const form = heading.parentElement;
        if (form.classList.contains('passos')) continue;
        const grupos = [];
        const final = form.querySelector('[data-final], button[name="acao"]');
        const enviar = form.querySelector('button[type=submit], button:not([type])');
        for (const el of form.children) {
            if (el === final) break;
            if (el.matches('h3[data-ajuda]')) grupos.push([]);
            if (grupos.length) grupos.at(-1).push(el);
        }
        form.classList.add('passos');
        const topo = document.createElement('div');
        topo.className = 'passos-topo';
        topo.innerHTML = '<strong tabindex="-1" aria-live="polite"></strong><button type="button" class="gein-btn secondary sm"></button><progress aria-label="Etapa do cadastro"></progress><span></span>';
        const resumo = document.createElement('div');
        resumo.className = 'passos-resumo';
        const nav = document.createElement('div');
        nav.className = 'passos-nav';
        nav.innerHTML = '<button type="button" class="gein-btn secondary">Voltar</button><button type="button" class="gein-btn" data-avancar>Continuar →</button>';
        form.prepend(topo);
        final.before(resumo, nav);
        const [titulo, modo, barra, dica] = topo.children;
        const [voltar, avancar] = nav.children;
        const campos = () => [...form.querySelectorAll('input[name]:not([type=hidden]),select[name],textarea[name]')].filter(c=>!c.disabled);
        function rotulo(campo) {
            const label = campo.labels?.[0] || campo.parentElement.querySelector('label');
            if (!label) return campo.name.replaceAll('_',' ');
            const copia = label.cloneNode(true);
            copia.querySelectorAll('input,select,textarea,small').forEach(el=>el.remove());
            return copia.textContent.replace('*','').trim() || campo.name;
        }
        const {sku, empresa, empresa_id, url} = form.elements;
        if (sku && !sku.value) {
            sku.value = Array.from(crypto.getRandomValues(new Uint8Array(6)),
                byte => byte.toString(16).padStart(2,'0')).join('').toUpperCase();
        }
        if (empresa && empresa_id && url) {
            const local = ['127.0.0.1','localhost'].includes(location.hostname) && location.protocol === 'http:';
            let codigo = '', endereco = '';
            function sugerir() {
                if (!empresa_id.value || empresa_id.value === codigo) {
                    const nome = empresa.value.trim().toLowerCase().normalize('NFD')
                        .replace(/[\u0300-\u036f]/g,'').replace(/[^a-z0-9]+/g,'_').replace(/^_|_$/g,'');
                    codigo = (/^[0-9]/.test(nome) || nome === 'principal' ? 'loja_' + nome : nome).slice(0,32);
                    empresa_id.value = codigo;
                }
                if (local && (!url.value || url.value === endereco)) {
                    const loja = empresa_id.value.replaceAll('_','-');
                    endereco = loja ? 'http://' + loja + '.localhost' + (location.port ? ':' + location.port : '') : '';
                    url.value = endereco;
                }
            }
            empresa.addEventListener('input', sugerir);
            empresa_id.addEventListener('input', () => {
                codigo = null;
                if (empresa_id.value) sugerir();
            });
        }
        const fim = grupos.length;
        barra.max = fim + 1;
        let atual = 0, todos = false;
        let corrigindo = false;
        function etapa(campo) {
            return grupos.findIndex(grupo => grupo.some(el => el.contains(campo)));
        }
        function revelar(campo) {
            const extra = campo.closest('details.passos-extra');
            if (extra) extra.open = true;
            campo.focus();
        }
        function revisar() {
            resumo.replaceChildren();
            for (const campo of campos()) {
                if (campo.type === 'password' || !campo.value) continue;
                const linha = document.createElement('div');
                const nome = document.createElement('small');
                nome.textContent = rotulo(campo);
                let valor = campo.selectedOptions?.[0]?.textContent ?? campo.value;
                if (campo.type === 'checkbox') valor = campo.checked ? 'Sim' : 'Não';
                if (campo.type === 'file') valor = campo.files[0]?.name;
                if (campo.type === 'date') valor = valor.split('-').reverse().join('/');
                if (['custo_medio','preco_venda'].includes(campo.name)) valor = Number(valor).toLocaleString('pt-BR',{minimumFractionDigits:2,maximumFractionDigits:6});
                linha.append(nome, valor);
                const alterar = document.createElement('button');
                alterar.type = 'button';
                alterar.className = 'passos-alterar';
                alterar.textContent = 'Alterar';
                alterar.setAttribute('aria-label','Alterar ' + nome.textContent);
                alterar.onclick = () => {
                    corrigindo = true;
                    mostrar(etapa(campo));
                    revelar(campo);
                };
                linha.append(alterar);
                resumo.append(linha);
            }
        }
        function mostrar(i, focar = true) {
            aviso.hidden = true;
            atual = i;
            if (todos || i === fim) corrigindo = false;
            if (todos) form.querySelectorAll('.passos-extra').forEach(el => el.open = true);
            const revisao = !todos && i === fim;
            grupos.forEach((grupo, indice) => grupo.forEach(el => el.hidden = !todos && indice !== i));
            titulo.textContent = todos ? 'Cadastro completo' : 'Etapa ' + (i+1) + ' de ' + (fim+1) + (revisao ? ' · Confira os dados' : '');
            modo.textContent = todos ? 'Usar passo a passo' : 'Ver todos os campos';
            barra.hidden = todos;
            barra.value = i+1;
            dica.textContent = todos ? 'Preencha os dados e confirme no final.' : revisao ? 'Se precisar corrigir algo, toque em Voltar. Só vamos salvar quando você confirmar.' : grupos[i][0].dataset.ajuda;
            resumo.hidden = !revisao;
            if (revisao) revisar();
            nav.hidden = todos;
            voltar.hidden = !i;
            avancar.hidden = revisao;
            avancar.textContent = corrigindo ? 'Voltar à conferência' : i === fim-1 ? 'Conferir dados' : 'Continuar →';
            enviar.hidden = !todos && !revisao;
            form.noValidate = enviar.hidden;
            if (focar) {
                titulo.focus();
                form.dispatchEvent(new Event('passo'));
            }
        }
        const aviso = document.createElement('p');
        aviso.className = 'passos-aviso';
        aviso.setAttribute('role','alert');
        aviso.hidden = true;
        nav.before(aviso);
        form.addEventListener('input', () => aviso.hidden = true);
        form.addEventListener('invalid', event => {
            const campo = event.target;
            if (!campos().includes(campo)) return;
            if (!todos && etapa(campo) !== atual) mostrar(etapa(campo));
            const extra = campo.closest('details.passos-extra');
            if (extra) extra.open = true;
        }, true);
        function proximo() {
            const erro = campos().find(campo => !campo.validity.valid && grupos[atual].some(el => el.contains(campo)));
            if (erro) {
                const nome = rotulo(erro);
                const motivo = erro.validity.valueMissing ? 'Preencha este campo para continuar.'
                    : erro.validity.tooShort ? 'Use pelo menos ' + erro.minLength + ' caracteres.'
                    : erro.validity.patternMismatch ? erro.title
                    : erro.validity.rangeUnderflow ? 'O valor mínimo é ' + erro.min + '.'
                    : erro.validationMessage;
                aviso.textContent = nome + ' — ' + motivo;
                aviso.hidden = false;
                revelar(erro);
                return erro.reportValidity();
            }
            mostrar(corrigindo ? fim : atual+1);
        }
        avancar.onclick = proximo;
        voltar.onclick = () => { corrigindo = false; mostrar(atual-1); };
        modo.onclick = () => { todos = !todos; mostrar(0); };
        form.addEventListener('submit', event => {
            if (!todos && atual < fim) {
                event.preventDefault();
                proximo();
            }
        });
        mostrar(0, false);
        window.rascunhoCadastro?.(form, topo, campos, () => atual, i => {
            todos = corrigindo = false;
            const falta = campos().find(c => !c.validity.valid);
            mostrar(Math.max(0, Math.min(i, fim, falta ? etapa(falta) : fim)), false);
        });
    }
}
iniciarPassos(document);
