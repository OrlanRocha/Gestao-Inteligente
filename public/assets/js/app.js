// JavaScript 100% puro (zero frameworks) baseado nas interacoes do Template-GestaoInteligente
document.addEventListener('DOMContentLoaded', () => {
    // 1. Sidebar retratil (.bar_ alterna grid-panel <-> grid-panel-oculto)
    const gridPanel = document.querySelector('.g-p');
    const toggleSidebarBtn = document.querySelector('.bar_');
    if (gridPanel && toggleSidebarBtn) {
        if (localStorage.getItem('gein_sidebar_collapsed') === '1') {
            gridPanel.classList.remove('grid-panel');
            gridPanel.classList.add('grid-panel-oculto');
        }
        toggleSidebarBtn.addEventListener('click', () => {
            const recolhido = gridPanel.classList.toggle('grid-panel-oculto');
            gridPanel.classList.toggle('grid-panel', !recolhido);
            localStorage.setItem('gein_sidebar_collapsed', recolhido ? '1' : '0');
        });
    }

    // 2. Relogio em tempo real no breadcrumb (#hora)
    const horaEl = document.getElementById('hora');
    if (horaEl) {
        const atualizarHora = () => {
            const agora = new Date();
            const pad = (n) => String(n).padStart(2, '0');
            horaEl.textContent = `${pad(agora.getHours())}:${pad(agora.getMinutes())}:${pad(agora.getSeconds())}`;
        };
        atualizarHora();
        setInterval(atualizarHora, 1000);
    }

    // 3. Menu mobile deslizante (.btn-nav-mob)
    const mobBtn = document.querySelector('.btn-nav-mob');
    const navMobile = document.querySelector('.nav-mobile');
    const mainWrap = document.querySelector('.main');
    if (mobBtn && navMobile) {
        const fecharMobile = () => {
            navMobile.classList.remove('is-open');
            if (mainWrap) mainWrap.style.marginLeft = '0';
        };
        mobBtn.addEventListener('click', (event) => {
            event.stopPropagation();
            const aberto = navMobile.classList.toggle('is-open');
            if (mainWrap) mainWrap.style.marginLeft = aberto ? '250px' : '0';
        });
        document.addEventListener('click', (event) => {
            if (navMobile.classList.contains('is-open') && !navMobile.contains(event.target)) {
                fecharMobile();
            }
        });
    }

    // 4. Dropdown do usuario (.dropdown)
    document.querySelectorAll('.dropdown').forEach((dropdown) => {
        const trigger = dropdown.querySelector('.btn-nav');
        const menu = dropdown.querySelector('.drop_user');
        if (!trigger || !menu) return;

        trigger.addEventListener('click', (event) => {
            event.stopPropagation();
            menu.classList.toggle('d_hide');
            menu.classList.toggle('d_show');
        });
    });

    document.addEventListener('click', () => {
        document.querySelectorAll('.drop_user.d_show').forEach((menu) => {
            menu.classList.add('d_hide');
            menu.classList.remove('d_show');
        });
    });

    // 5. Botao flutuante "Voltar ao topo" (.btn-top)
    const btnTop = document.querySelector('.btn-top');
    if (btnTop) {
        window.addEventListener('scroll', () => {
            btnTop.style.display = window.scrollY > 120 ? 'inline-flex' : 'none';
        });
        btnTop.addEventListener('click', () => {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }

    // 6. Pesquisa rapida nas tabelas do painel (#busca)
    const buscaInput = document.getElementById('busca');
    if (buscaInput) {
        buscaInput.addEventListener('input', () => {
            const termo = buscaInput.value.trim().toLowerCase();
            document.querySelectorAll('.gein-table tbody tr').forEach((row) => {
                const texto = row.textContent.toLowerCase();
                row.style.display = termo === '' || texto.includes(termo) ? '' : 'none';
            });
        });
    }

    // 7. Accordion exclusivo da secao "O que oferecemos?" na Home
    const accordions = [1, 2, 3].map((idx) => ({
        trigger: document.querySelector(`.spand-${idx}`),
        content: document.querySelector(`.cont-spant-${idx}`),
    })).filter((item) => item.trigger && item.content);

    accordions.forEach((item) => {
        item.trigger.addEventListener('click', () => {
            const estavaOculto = item.content.classList.contains('invisible');
            accordions.forEach((other) => other.content.classList.add('invisible'));
            if (estavaOculto) {
                item.content.classList.remove('invisible');
            }
        });
    });

    // 8. Selecao interativa de planos (.card-plano-box)
    const cardsPlano = document.querySelectorAll('.card-plano-box');
    if (cardsPlano.length > 0) {
        cardsPlano.forEach((card) => {
            card.addEventListener('click', () => {
                cardsPlano.forEach((c) => c.classList.remove('plano-ativo'));
                card.classList.add('plano-ativo');
            });
        });
    }

    // 9. Sistema global de Toast e Modal Interativo (substitui alert() e confirm() nativos)
    let toastEl = document.getElementById('gein-global-toast');
    if (!toastEl) {
        toastEl = document.createElement('div');
        toastEl.id = 'gein-global-toast';
        toastEl.className = 'kanban-toast';
        document.body.appendChild(toastEl);
    }
    let toastTimer = null;
    window.GeinToast = {
        show(message) {
            toastEl.textContent = message;
            toastEl.classList.add('show');
            clearTimeout(toastTimer);
            toastTimer = setTimeout(() => toastEl.classList.remove('show'), 2800);
        }
    };

    const modalBackdrop = document.getElementById('gein-modal-backdrop');
    const modalBox = document.getElementById('gein-modal-box');
    const modalTitle = document.getElementById('gein-modal-title');
    const modalBody = document.getElementById('gein-modal-body');
    const modalFoot = document.getElementById('gein-modal-foot');
    const modalClose = document.getElementById('gein-modal-close');

    function closeGlobalModal() {
        if (!modalBackdrop) return;
        modalBackdrop.classList.remove('open');
        modalBox?.classList.remove('lg');
    }

    modalClose?.addEventListener('click', closeGlobalModal);
    modalBackdrop?.addEventListener('click', (e) => {
        if (e.target === modalBackdrop) closeGlobalModal();
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && modalBackdrop?.classList.contains('open')) {
            closeGlobalModal();
        }
    });

    window.GeinModal = {
        close: closeGlobalModal,
        alert(title, message, okLabel = 'Entendi') {
            return new Promise((resolve) => {
                if (!modalBackdrop) { resolve(); return; }
                modalTitle.textContent = title;
                modalBody.innerHTML = `<p style="margin:0;">${message}</p>`;
                modalFoot.innerHTML = `<button type="button" class="gein-btn" id="gm-ok">${okLabel}</button>`;
                modalBackdrop.classList.add('open');
                const btn = document.getElementById('gm-ok');
                btn?.focus();
                btn?.addEventListener('click', () => { closeGlobalModal(); resolve(); });
            });
        },
        confirm(title, message, confirmLabel = 'Confirmar', danger = false) {
            return new Promise((resolve) => {
                if (!modalBackdrop) { resolve(true); return; }
                modalTitle.textContent = title;
                modalBody.innerHTML = `<p style="margin:0;">${message}</p>`;
                modalFoot.innerHTML = `
                    <button type="button" class="gein-btn secondary" id="gm-cancel">Cancelar</button>
                    <button type="button" class="gein-btn ${danger ? 'danger' : ''}" id="gm-confirm">${confirmLabel}</button>
                `;
                modalBackdrop.classList.add('open');
                document.getElementById('gm-cancel')?.addEventListener('click', () => { closeGlobalModal(); resolve(false); });
                document.getElementById('gm-confirm')?.addEventListener('click', () => { closeGlobalModal(); resolve(true); });
            });
        },
        custom({ title, html, footerHtml = '', large = false, onOpen = null }) {
            if (!modalBackdrop) return;
            modalTitle.textContent = title;
            modalBody.innerHTML = html;
            modalFoot.innerHTML = footerHtml || `<button type="button" class="gein-btn secondary" id="gm-close-btn">Fechar</button>`;
            modalBox?.classList.toggle('lg', Boolean(large));
            modalBackdrop.classList.add('open');
            document.getElementById('gm-close-btn')?.addEventListener('click', closeGlobalModal);
            if (typeof onOpen === 'function') onOpen(modalBody, modalFoot, closeGlobalModal);
        }
    };
});
