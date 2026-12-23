(() => {
    if (!document.body.classList.contains('gein-admin')) return;
    const list = document.querySelector('.saas-lista');
    if (list) {
        const rows = [...list.tBodies[0].rows];
        for (const row of rows) {
            [...row.cells].forEach((cell, index) => {
                cell.dataset.campo = list.tHead.rows[0].cells[index].textContent;
            });
        }
        const normalize = value => value.toLocaleLowerCase('pt-BR').normalize('NFD').replace(/[\u0300-\u036f]/g, '');
        document.querySelector('#buscar-empresa').addEventListener('input', event => {
            const term = normalize(event.target.value.trim());
            for (const row of rows) row.hidden = !normalize(row.textContent).includes(term);
            document.querySelector('#sem-empresa').hidden = rows.some(row => !row.hidden);
        });
        const openCompany = hash => {
            const target = document.getElementById(hash.slice(1));
            if (!target?.matches('.operacao')) return;
            for (const panel of document.querySelectorAll('.operacao')) panel.open = panel === target;
            target.querySelector('summary').focus({preventScroll:true});
            target.scrollIntoView({block:'start'});
        };
        list.addEventListener('click', event => {
            const link = event.target.closest('a[href^="#empresa-"]');
            if (link) openCompany(link.hash);
        });
        window.addEventListener('hashchange', () => openCompany(location.hash));
        openCompany(location.hash);
    }
    for (const form of document.querySelectorAll('[data-pergunta]')) {
        form.addEventListener('submit', event => {
            if (!window.confirm(form.dataset.pergunta)) event.preventDefault();
        });
    }
    for (const form of document.querySelectorAll('#novo-cadastro form')) {
        const owner = form.elements.senha;
        const admin = form.elements.senha_admin;
        const check = () => {
            admin.setCustomValidity(owner.value && owner.value === admin.value ? 'Escolha senhas diferentes para as duas contas.' : '');
            form.elements.admin.setCustomValidity(form.elements.email.value.toLowerCase() === form.elements.admin.value.toLowerCase()
                ? 'O administrador precisa de um e-mail diferente do proprietário.' : '');
        };
        form.addEventListener('input', check);
    }
    for (const table of document.querySelectorAll('.gein-table:not(.saas-lista)')) {
        if (!table.tHead || table.tHead.rows.length !== 1 || table.querySelector('[rowspan],[colspan]')) continue;
        const labels = [...table.tHead.rows[0].cells].map(cell => cell.textContent.trim());
        if (labels.length < 3 || labels.length > 10) continue;
        for (const body of table.tBodies) {
            for (const row of body.rows) {
                [...row.cells].forEach((cell, index) => cell.dataset.campo = labels[index] || '');
            }
        }
        table.classList.add('admin-lista');
    }
    for (const wrapper of document.querySelectorAll('.gein-table-wrap')) {
        if (wrapper.scrollWidth > wrapper.clientWidth) {
            wrapper.tabIndex = 0;
            const hint = document.createElement('small');
            hint.textContent = 'Deslize a tabela para ver as outras colunas.';
            wrapper.before(hint);
        }
    }
})();
