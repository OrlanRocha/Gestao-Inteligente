(() => {
    const guide = document.querySelector('#primeiros-passos');
    if (guide) {
        const steps = [...guide.querySelectorAll('.op-step')];
        const key = guide.dataset.key;
        const sync = document.querySelector('#guia-sync');
        let state = JSON.parse(guide.dataset.estado);
        let pending = Promise.resolve();
        const save = (alteracoes, importar = false) => {
            sync.textContent = 'Salvando progresso…';
            guide.querySelectorAll('button').forEach(button => button.disabled = true);
            const task = pending.then(async () => {
                const response = await fetch('/dashboard/guia', {
                    method: 'POST', keepalive: true,
                    headers: {'Content-Type':'application/json',Accept:'application/json'},
                    body: JSON.stringify({csrf:guide.dataset.csrf, _uo:guide.dataset.uo, alteracoes, importar})
                });
                if (!response.ok) throw new Error();
                const data = await response.json();
                state = data.estado;
                if (importar) {
                    try { localStorage.removeItem(key); } catch {}
                }
                return true;
            }).catch(() => false);
            pending = task;
            return task.then(ok => {
                if (pending === task) {
                    guide.querySelectorAll('button').forEach(button => button.disabled = false);
                    sync.textContent = ok ? '' : 'Não foi possível salvar. Confira sua conexão e tente novamente.';
                    guide.open = state.closed !== 'fechado';
                    render();
                }
                return ok;
            });
        };
        const all = guide.querySelector('#op-all');
        let expanded = false;
        const render = () => {
            let done = 0;
            let next;
            for (const step of steps) {
                const name = step.dataset.step;
                const ready = state[name] === 'feito';
                const skipped = ['conferido','pulado'].includes(state[name]);
                const complete = ready || skipped;
                if (complete) done++;
                else next ??= step;
                step.classList.toggle('checked', complete);
                step.querySelector('small').textContent = ready ? 'Feito' : skipped ? (name === 'loja' ? 'Conferido' : 'Pulado') : 'Pendente';
                const toggle = step.querySelector('.op-skip');
                if (toggle) toggle.hidden = ready;
                if (toggle) toggle.textContent = skipped ? 'Rever etapa' : name === 'loja' ? 'Já conferi' : name === 'delivery' ? 'Não faço entregas' : 'Pular etapa';
            }
            guide.querySelector('progress').value = done;
            guide.querySelector('#op-progress').textContent = done + ' de ' + steps.length;
            guide.querySelector('#op-close').textContent = next ? 'Continuar depois' : 'Concluir guia';
            guide.querySelector('#op-done').hidden = !!next;
            all.textContent = expanded ? 'Voltar ao passo atual' : 'Ver todas as etapas';
            all.setAttribute('aria-expanded', String(expanded));
            for (const step of steps) {
                step.hidden = !expanded && step !== next;
                step.open = step === next;
            }
        };
        render();
        all.addEventListener('click', () => {
            expanded = !expanded;
            render();
            (guide.querySelector('.op-step:not([hidden]) summary') || all).focus();
        });
        const quick = document.querySelector('#op-quick');
        if (quick) {
            const qty = quick.elements.quantidade;
            const salvarRascunho = window.rascunhoCadastro(quick, quick.querySelector('button'),
                () => [quick.elements.nome,quick.elements.preco,qty], () => 0,
                () => { quick.querySelector('#op-unit-tip').hidden = Number(qty.value) !== 1; });
            qty.addEventListener('input', () => {
                quick.querySelector('#op-unit-tip').hidden = Number(qty.value) !== 1;
            });
            quick.addEventListener('submit', async event => {
                event.preventDefault();
                const error = quick.querySelector('[role=alert]');
                const submit = quick.querySelector('button');
                if (submit.disabled) return;
                submit.disabled = true;
                submit.textContent = 'Salvando…';
                error.hidden = true;
                try {
                    await salvarRascunho();
                    const response = await fetch(quick.action, {
                        method:'POST', headers:{Accept:'application/json'}, body:new FormData(quick)
                    });
                    const result = await response.json();
                    if (response.status === 201 && result.id) {
                        location.reload();
                        return;
                    }
                    error.textContent = response.status < 500 && result.erro
                        ? result.erro : 'Não foi possível confirmar o cadastro. Confira seu estoque antes de tentar de novo.';
                } catch {
                    error.textContent = 'Confira sua conexão e veja se o produto já aparece no estoque antes de tentar de novo.';
                }
                error.hidden = false;
                submit.disabled = false;
                submit.textContent = 'Salvar e colocar no cardápio';
            });
        }
        const fromLink = location.hash === '#primeiros-passos';
        guide.addEventListener('toggle', () => {
            if (guide.open === (state.closed === 'fechado')) save({closed: !guide.open});
        });
        let legacy;
        try { legacy = JSON.parse(localStorage.getItem(key)); } catch {}
        const allowed = ['closed','estoque','produtos','loja','caixa','pos','delivery'];
        const old = Object.fromEntries(allowed.filter(k => typeof legacy?.[k] === 'boolean').map(k => [k,legacy[k]]));
        if (Object.keys(old).length) {
            save(old, true).then(() => { if (fromLink) guide.open = true; });
        } else if (fromLink) guide.open = true;
        window.addEventListener('pageshow', e => { if (e.persisted) location.reload(); });
        for (const step of steps) {
            step.querySelector('.op-skip')?.addEventListener('click', async () => {
                const name = step.dataset.step;
                const skip = !['conferido','pulado'].includes(state[name]);
                if (!await save({[name]:skip})) return;
                if (!skip) {
                    step.hidden = false;
                    step.open = true;
                }
                (guide.querySelector('details[open] summary') || guide.querySelector('#op-close')).focus();
            });
        }
        document.querySelector('#op-close').addEventListener('click', () => {
            guide.open = false;
            guide.querySelector('summary').focus();
        });
        document.querySelector('.op-guide')?.addEventListener('click', e => {
            e.preventDefault();
            guide.open = true;
            guide.querySelector('summary').focus();
            guide.scrollIntoView({block:'start'});
        });
        if (location.hash === '#primeiros-passos') history.replaceState(null,'',location.pathname + location.search);
    }
    document.querySelector('#caixa-sem-troco')?.addEventListener('click', () => {
        const value = document.querySelector('#caixa-abertura');
        value.value = '0';
        value.focus();
    });
    const low = document.querySelector('#op-low');
    if (low) {
        const filter = () => {
            const rows = [...document.querySelectorAll('[data-baixo]')];
            for (const row of rows) row.hidden = low.checked && row.dataset.baixo !== '1';
            document.querySelector('#op-low-empty').hidden = !rows.length || rows.some(row => !row.hidden);
        };
        low.checked = location.hash === '#reposicao';
        low.addEventListener('change', filter);
        filter();
    }
    document.querySelector('#op-open-caixa')?.addEventListener('click', () => document.querySelector('#pos-btn-caixa').click());
    const jump = document.querySelector('.op-cart-jump');
    if (jump) {
        const count = document.querySelector('#pos-cart-count');
        const total = document.querySelector('#pos-total');
        const update = () => {
            jump.hidden = !(parseInt(count.textContent,10) > 0);
            jump.textContent = 'Conferir venda · ' + total.textContent;
        };
        for (const el of [count,total]) new MutationObserver(update).observe(el,{subtree:true,childList:true,characterData:true});
        if ('IntersectionObserver' in window) {
            new IntersectionObserver(([entry]) => {
                jump.style.visibility = entry.isIntersecting ? 'hidden' : '';
            }).observe(document.querySelector('.pos-cart-header'));
        }
        jump.addEventListener('click', () => {
            const cart = document.querySelector('#op-venda');
            cart.focus({preventScroll:true});
            cart.scrollIntoView({block:'start'});
        });
        update();
    }
    for (const table of document.querySelectorAll('.gein-table')) {
        if (!table.tHead || table.tHead.rows.length !== 1 || table.querySelector('[rowspan],[colspan]')) continue;
        const labels = [...table.tHead.rows[0].cells].map(c => c.textContent.trim());
        if (labels.length < 3) continue;
        for (const section of table.tBodies) for (const row of section.rows) {
            [...row.cells].forEach((cell,i) => { cell.dataset.campo = labels[i] || ''; });
        }
        table.classList.add('op-table');
    }
    for (const el of document.querySelectorAll('.kanban-card,.kanban-list-row')) {
        el.tabIndex = 0;
        el.addEventListener('keydown', event => {
            if (event.target === el && event.key === 'Enter') el.click();
        });
    }
    window.addEventListener('load', () => {
        if (location.hash === '#novo-item') {
            document.querySelector('#btn-novo-produto,#btn-novo-produto-cardapio')?.click();
            history.replaceState(null,'',location.pathname + location.search);
        }
        if (location.hash === '#abertos') document.querySelector('[data-tab-target="pos-tab-abertos"]')?.click();
    });
})();
