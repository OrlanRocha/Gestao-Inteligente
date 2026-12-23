function iniciarPassos(root) {
    for (const heading of root.querySelectorAll('form > h3[data-ajuda]')) {
        const form = heading.parentElement;
        if (form.classList.contains('passos')) continue;
        const grupos = [];
        const final = form.querySelector('[data-final], button[name="acao"]');
        const enviar = form.querySelector('button[type=submit], button[name="acao"]');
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
        const campos = [...form.querySelectorAll('input:not([type=hidden]),select')];
        const fim = grupos.length;
        barra.max = fim + 1;
        let atual = 0, todos = false;
        function revisar() {
            resumo.replaceChildren();
            for (const campo of campos) {
                if (campo.type === 'password' || !campo.value) continue;
                const linha = document.createElement('div');
                const nome = document.createElement('small');
                nome.textContent = campo.labels[0].firstChild.textContent.replace('*','').trim();
                let valor = campo.selectedOptions?.[0]?.textContent ?? campo.value;
                if (campo.type === 'date') valor = valor.split('-').reverse().join('/');
                if (['custo_medio','preco_venda'].includes(campo.name)) valor = Number(valor).toLocaleString('pt-BR',{minimumFractionDigits:2,maximumFractionDigits:6});
                linha.append(nome, valor);
                resumo.append(linha);
            }
        }
        function mostrar(i, focar = true) {
            atual = i;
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
            avancar.textContent = i === fim-1 ? 'Conferir dados' : 'Continuar →';
            enviar.hidden = !todos && !revisao;
            form.noValidate = enviar.hidden;
            if (focar) titulo.focus();
        }
        function proximo() {
            const erro = campos.find(campo => !campo.validity.valid && grupos[atual].some(el => el.contains(campo)));
            if (erro) return erro.reportValidity();
            mostrar(atual+1);
        }
        avancar.onclick = proximo;
        voltar.onclick = () => mostrar(atual-1);
        modo.onclick = () => { todos = !todos; mostrar(0); };
        form.addEventListener('submit', event => {
            if (!todos && atual < fim) {
                event.preventDefault();
                proximo();
            }
        });
        mostrar(0, false);
    }
}
iniciarPassos(document);
