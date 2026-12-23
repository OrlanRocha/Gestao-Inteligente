(() => {
    const guide = document.querySelector('#primeiros-passos');
    if (guide) {
        const steps = [...guide.querySelectorAll('.op-step')];
        const key = guide.dataset.key;
        let state = {};
        try { state = JSON.parse(localStorage.getItem(key)) || {}; } catch {}
        const save = () => {
            try { localStorage.setItem(key, JSON.stringify(state)); } catch {}
        };
        const render = () => {
            let done = 0;
            let next;
            for (const step of steps) {
                const name = step.dataset.step;
                const ready = step.dataset.ready === '1';
                const skipped = state[name] === true;
                const complete = ready || skipped;
                if (complete) done++;
                else next ??= step;
                step.classList.toggle('checked', complete);
                step.querySelector('small').textContent = ready ? 'Feito' : skipped ? (name === 'loja' ? 'Conferido' : 'Pulado') : 'Pendente';
                const toggle = step.querySelector('button');
                if (toggle) toggle.textContent = skipped ? 'Rever etapa' : name === 'loja' ? 'Já conferi' : 'Pular etapa';
            }
            guide.querySelector('progress').value = done;
            guide.querySelector('#op-progress').textContent = done + ' de ' + steps.length;
            guide.querySelector('#op-close').textContent = next ? 'Continuar depois' : 'Concluir guia';
            for (const step of steps) step.open = step === next;
        };
        guide.open = !state.closed || location.hash === '#primeiros-passos';
        render();
        guide.addEventListener('toggle', () => { state.closed = !guide.open; save(); });
        for (const step of steps) {
            step.querySelector('button')?.addEventListener('click', () => {
                const name = step.dataset.step;
                state[name] = !state[name];
                save();
                render();
                if (!state[name]) step.open = true;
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
