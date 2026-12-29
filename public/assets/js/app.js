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

    // 9. Sistema Global de Toasts Flutuantes Animados (CSS + JS Puro) e Modal Interativo
    let toastStack = document.getElementById('gein-toast-stack');
    if (!toastStack) {
        toastStack = document.createElement('div');
        toastStack.id = 'gein-toast-stack';
        toastStack.className = 'gein-toast-stack';
        toastStack.setAttribute('aria-live', 'polite');
        document.body.appendChild(toastStack);
    }

    const TOAST_META = {
        success: { ico: '✓', title: 'Sucesso' },
        error:   { ico: '✕', title: 'Atenção' },
        warning: { ico: '!', title: 'Aviso' },
        info:    { ico: 'i', title: 'Informação' }
    };

    const normalizeToastType = (type, message) => {
        const t = String(type || '').toLowerCase();
        if (t === 'danger' || t === 'err' || t === 'error') return 'error';
        if (t === 'warn' || t === 'warning') return 'warning';
        if (t === 'info') return 'info';
        if (t === 'success' || t === 'ok') return 'success';
        const lower = String(message || '').toLowerCase();
        if (lower.includes('erro') || lower.includes('inválid') || lower.includes('não foi possível') || lower.includes('falha')) {
            return 'error';
        }
        return 'success';
    };

    const createToast = (message, type = '', duration = 4500) => {
        if (!message) return;
        const kind = normalizeToastType(type, message);
        const meta = TOAST_META[kind] || TOAST_META.info;
        const ms = Math.max(1800, Number(duration) || 4500);

        const el = document.createElement('div');
        el.className = `gein-toast ${kind}`;
        el.setAttribute('role', kind === 'error' ? 'alert' : 'status');
        el.style.setProperty('--toast-dur', `${ms}ms`);
        el.innerHTML = `
            <span class="gein-toast-ico" aria-hidden="true">${meta.ico}</span>
            <div class="gein-toast-content">
                <strong class="gein-toast-title">${meta.title}</strong>
                <div class="gein-toast-msg"></div>
            </div>
            <button type="button" class="gein-toast-close" aria-label="Fechar alerta">✕</button>
            <div class="gein-toast-bar"></div>
        `;
        el.querySelector('.gein-toast-msg').textContent = String(message);
        toastStack.appendChild(el);

        while (toastStack.children.length > 5) {
            toastStack.firstElementChild?.remove();
        }

        let remaining = ms;
        let startedAt = Date.now();
        let timer = null;
        let closed = false;

        const dismiss = () => {
            if (closed) return;
            closed = true;
            clearTimeout(timer);
            el.classList.add('is-leaving');
            setTimeout(() => el.remove(), 300);
        };

        const startTimer = () => {
            startedAt = Date.now();
            clearTimeout(timer);
            timer = setTimeout(dismiss, remaining);
        };

        el.addEventListener('mouseenter', () => {
            clearTimeout(timer);
            remaining = Math.max(400, remaining - (Date.now() - startedAt));
        });
        el.addEventListener('mouseleave', startTimer);
        el.addEventListener('click', dismiss);
        el.querySelector('.gein-toast-close')?.addEventListener('click', (e) => {
            e.stopPropagation();
            dismiss();
        });

        startTimer();
    };

    window.GeinToast = {
        show: (message, type = '', duration = 4500) => createToast(message, type, duration),
        success: (message, duration = 4200) => createToast(message, 'success', duration),
        error: (message, duration = 5500) => createToast(message, 'error', duration),
        warning: (message, duration = 5000) => createToast(message, 'warning', duration),
        info: (message, duration = 4200) => createToast(message, 'info', duration)
    };

    // Converte automaticamente todos os flash alerts do PHP em toasts flutuantes animados
    document.querySelectorAll('.gein-flash-data').forEach((node) => {
        const msg = (node.dataset.message || '').trim();
        const type = node.dataset.type || 'success';
        if (msg) createToast(msg, type, type === 'error' ? 5500 : 4500);
        node.remove();
    });
    document.querySelectorAll('.gein-flash').forEach((node) => {
        const msg = (node.textContent || '').trim();
        const type = node.classList.contains('error') ? 'error'
            : (node.classList.contains('warning') ? 'warning'
            : (node.classList.contains('info') ? 'info' : 'success'));
        if (msg) createToast(msg, type, type === 'error' ? 5500 : 4500);
        node.remove();
    });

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

    // Side Modal Global (gaveta lateral para edições em tabelas e formulários)
    const sideBackdrop = document.getElementById('gein-side-backdrop');
    const sideModal = document.getElementById('gein-side-modal');
    const sideTitle = document.getElementById('gein-side-title');
    const sideSubtitle = document.getElementById('gein-side-subtitle');
    const sideBody = document.getElementById('gein-side-body');
    const sideCloseBtn = document.getElementById('gein-side-close');

    function closeSideModalGlobal() {
        sideBody?.querySelectorAll('form.passos').forEach(f=>f.dispatchEvent(new Event('salvar-rascunho')));
        if (!sideModal) return;
        sideModal.classList.remove('open');
        sideBackdrop?.classList.remove('open');
        sideModal.setAttribute('aria-hidden', 'true');
    }

    sideCloseBtn?.addEventListener('click', closeSideModalGlobal);
    sideBackdrop?.addEventListener('click', closeSideModalGlobal);
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && sideModal?.classList.contains('open')) {
            closeSideModalGlobal();
        }
    });

    window.GeinSideModal = {
        close: closeSideModalGlobal,
        open({ title = 'Editar', subtitle = '', html = '', onOpen = null }) {
            if (!sideModal || !sideBody) return;
            sideTitle.textContent = title;
            sideSubtitle.textContent = subtitle;
            sideSubtitle.style.display = subtitle ? 'block' : 'none';
            sideBody.innerHTML = html;
            window.iniciarPassos(sideBody);
            sideModal.classList.add('open');
            sideBackdrop?.classList.add('open');
            sideModal.setAttribute('aria-hidden', 'false');
            if (typeof onOpen === 'function') onOpen(sideBody, closeSideModalGlobal);
        }
    };

    // Interceptador global de Abas (.gein-tabs -> .gein-tab-btn[data-tab-target])
    document.querySelectorAll('.gein-tabs').forEach((bar) => {
        if (bar.dataset.tabsBound === '1') return;
        bar.dataset.tabsBound = '1';
        const btns = Array.from(bar.querySelectorAll('.gein-tab-btn[data-tab-target]'));
        btns.forEach((btn) => {
            btn.addEventListener('click', () => {
                const targetId = btn.dataset.tabTarget;
                btns.forEach((b) => {
                    const isActive = b === btn;
                    b.classList.toggle('active', isActive);
                    b.setAttribute('aria-selected', isActive ? 'true' : 'false');
                    const panel = document.getElementById(b.dataset.tabTarget);
                    if (panel) panel.classList.toggle('active', b.dataset.tabTarget === targetId);
                });
            });
        });
    });

    // Interceptador global para formularios com data-confirm (substitui confirm() nativo)
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const ok = await window.GeinModal.confirm(
                form.dataset.confirmTitle || 'Confirmar ação',
                form.dataset.confirm,
                form.dataset.confirmBtn || 'Confirmar',
                true
            );
            if (ok) form.submit();
        });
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

    // 10. Acessibilidade + Central de Atalhos, Comandos e Funcoes (Alt+A ou botao Atalhos)
    const A11Y_KEY = 'gein_a11y_prefs';
    const THEME_KEY = 'gein_theme';
    const defaultA11y = { font: 'normal', contrast: false, reducedMotion: false, focusRing: false };

    function getTheme() {
        return localStorage.getItem(THEME_KEY) === 'dark' ? 'dark' : 'light';
    }

    function applyTheme(theme) {
        const next = theme === 'dark' ? 'dark' : 'light';
        document.documentElement.setAttribute('data-theme', next);
        localStorage.setItem(THEME_KEY, next);
    }

    function toggleTheme() {
        const next = getTheme() === 'dark' ? 'light' : 'dark';
        applyTheme(next);
        window.GeinToast?.show(next === 'dark' ? 'Tema escuro ativado!' : 'Tema claro ativado!');
    }

    applyTheme(getTheme());
    window.GeinTheme = { get: getTheme, set: applyTheme, toggle: toggleTheme };

    document.querySelectorAll('.theme-toggle-btn').forEach((btn) => {
        btn.addEventListener('click', toggleTheme);
    });

    function loadA11y() {
        try {
            return Object.assign({}, defaultA11y, JSON.parse(localStorage.getItem(A11Y_KEY) || '{}'));
        } catch (_) {
            return Object.assign({}, defaultA11y);
        }
    }

    function applyA11y(prefs) {
        document.documentElement.classList.remove('gein-font-lg', 'gein-font-xl');
        if (prefs.font === 'lg') document.documentElement.classList.add('gein-font-lg');
        if (prefs.font === 'xl') document.documentElement.classList.add('gein-font-xl');
        document.body.classList.toggle('gein-a11y-contrast', Boolean(prefs.contrast));
        document.body.classList.toggle('gein-a11y-reduced-motion', Boolean(prefs.reducedMotion));
        document.body.classList.toggle('gein-a11y-focus-ring', Boolean(prefs.focusRing));
        localStorage.setItem(A11Y_KEY, JSON.stringify(prefs));
    }

    applyA11y(loadA11y());

    window.GeinAccessibility = {
        open(extraCommands = []) {
            const prefs = loadA11y();
            const globalCommands = [
                { key: 'Alt + A', name: 'Acessibilidade e Atalhos', desc: 'Abre este painel de acessibilidade, comandos e funções', run: () => {} },
                { key: 'Alt + T', name: 'Alternar Tema Claro / Escuro', desc: 'Inverte entre tema claro e tema escuro mantendo a paleta do GEIN', run: () => toggleTheme() },
                { key: 'Alt + 1', name: 'Ir para Dashboard', desc: 'Abre o resumo operacional com métricas do dia', run: () => { window.location.href = '/dashboard'; } },
                { key: 'Alt + 2', name: 'Ir para POS', desc: 'Abre o ponto de venda rápido com teclado e comandas', run: () => { window.location.href = '/pos'; } },
                { key: 'Alt + 3', name: 'Ir para Delivery', desc: 'Abre o quadro Kanban de entregas e motoboys', run: () => { window.location.href = '/delivery'; } },
                { key: 'Alt + 4', name: 'Ir para KDS', desc: 'Abre o monitor da cozinha com fila de preparo', run: () => { window.location.href = '/kds'; } },
                { key: 'Alt + 5', name: 'Ir para Estoque', desc: 'Abre o controle de produtos e movimentações', run: () => { window.location.href = '/estoque'; } },
                { key: 'Esc', name: 'Fechar Modal / Gaveta', desc: 'Fecha qualquer janela modal ou painel lateral aberto', run: () => window.GeinModal.close() },
            ];

            const renderCmdRows = (list, prefix) => list.map((cmd, idx) => `
                <div class="a11y-cmd-row">
                    <div><span class="pos-shortcut-key">${cmd.key}</span></div>
                    <div class="a11y-cmd-info">
                        <strong>${cmd.name}</strong>
                        <small>${cmd.desc}</small>
                    </div>
                    ${typeof cmd.run === 'function' ? `<button type="button" class="gein-btn sm" data-exec="${prefix}-${idx}">Executar</button>` : ''}
                </div>
            `).join('');

            const posSectionHtml = extraCommands.length > 0 ? `
                <div class="a11y-section">
                    <h4>Comandos e Funções do POS (Atalhos Rápidos)</h4>
                    <div class="a11y-cmd-list">${renderCmdRows(extraCommands, 'pos')}</div>
                </div>
            ` : '';

            window.GeinModal.custom({
                title: 'Acessibilidade, Atalhos, Comandos e Funções',
                large: true,
                html: `
                    <div class="a11y-section">
                        <h4>Opções de Acessibilidade</h4>
                        <div class="gein-fields two" style="margin-bottom:0.75rem;">
                            <div>
                                <label style="font-size:0.82rem; font-weight:600; display:block; margin-bottom:0.3rem;">Tamanho da fonte</label>
                                <div class="gein-inline">
                                    <button type="button" class="pos-cat-btn ${prefs.font === 'normal' ? 'active' : ''}" data-font="normal">Normal</button>
                                    <button type="button" class="pos-cat-btn ${prefs.font === 'lg' ? 'active' : ''}" data-font="lg">Grande</button>
                                    <button type="button" class="pos-cat-btn ${prefs.font === 'xl' ? 'active' : ''}" data-font="xl">Extra</button>
                                </div>
                            </div>
                            <div style="display:flex; flex-direction:column; gap:0.45rem;">
                                <label class="cfg-toggle-item" style="padding:0.45rem 0.7rem; margin:0;">
                                    <span style="font-size:0.84rem; font-weight:600;">Tema escuro (paleta invertida)</span>
                                    <span class="gein-switch"><input type="checkbox" id="a11y-dark" ${getTheme() === 'dark' ? 'checked' : ''}><span class="gein-switch-slider"></span></span>
                                </label>
                                <label class="cfg-toggle-item" style="padding:0.45rem 0.7rem; margin:0;">
                                    <span style="font-size:0.84rem; font-weight:600;">Alto contraste</span>
                                    <span class="gein-switch"><input type="checkbox" id="a11y-contrast" ${prefs.contrast ? 'checked' : ''}><span class="gein-switch-slider"></span></span>
                                </label>
                                <label class="cfg-toggle-item" style="padding:0.45rem 0.7rem; margin:0;">
                                    <span style="font-size:0.84rem; font-weight:600;">Reduzir animações</span>
                                    <span class="gein-switch"><input type="checkbox" id="a11y-motion" ${prefs.reducedMotion ? 'checked' : ''}><span class="gein-switch-slider"></span></span>
                                </label>
                                <label class="cfg-toggle-item" style="padding:0.45rem 0.7rem; margin:0;">
                                    <span style="font-size:0.84rem; font-weight:600;">Realçar foco do teclado (Tab)</span>
                                    <span class="gein-switch"><input type="checkbox" id="a11y-focus" ${prefs.focusRing ? 'checked' : ''}><span class="gein-switch-slider"></span></span>
                                </label>
                            </div>
                        </div>
                    </div>

                    ${posSectionHtml}

                    <div class="a11y-section" style="margin-bottom:0;">
                        <h4>Navegação Rápida do Sistema</h4>
                        <div class="a11y-cmd-list">${renderCmdRows(globalCommands, 'glb')}</div>
                    </div>
                `,
                footerHtml: `
                    <button type="button" class="gein-btn secondary" id="a11y-reset-btn">Restaurar Acessibilidade</button>
                    <button type="button" class="gein-btn" id="gm-close-btn">Fechar</button>
                `,
                onOpen(body, foot, close) {
                    const current = loadA11y();
                    body.querySelectorAll('[data-font]').forEach((btn) => {
                        btn.addEventListener('click', () => {
                            current.font = btn.dataset.font;
                            applyA11y(current);
                            body.querySelectorAll('[data-font]').forEach((b) => b.classList.remove('active'));
                            btn.classList.add('active');
                            window.GeinToast?.show('Tamanho da fonte atualizado!');
                        });
                    });
                    body.querySelector('#a11y-dark')?.addEventListener('change', (e) => {
                        applyTheme(e.target.checked ? 'dark' : 'light');
                    });
                    body.querySelector('#a11y-contrast')?.addEventListener('change', (e) => {
                        current.contrast = e.target.checked;
                        applyA11y(current);
                    });
                    body.querySelector('#a11y-motion')?.addEventListener('change', (e) => {
                        current.reducedMotion = e.target.checked;
                        applyA11y(current);
                    });
                    body.querySelector('#a11y-focus')?.addEventListener('change', (e) => {
                        current.focusRing = e.target.checked;
                        applyA11y(current);
                    });

                    foot.querySelector('#a11y-reset-btn')?.addEventListener('click', () => {
                        applyA11y(Object.assign({}, defaultA11y));
                        close();
                        window.GeinToast?.show('Acessibilidade restaurada para o padrão!');
                    });

                    extraCommands.forEach((cmd, idx) => {
                        body.querySelector(`[data-exec="pos-${idx}"]`)?.addEventListener('click', () => {
                            close();
                            cmd.run();
                        });
                    });
                    globalCommands.forEach((cmd, idx) => {
                        body.querySelector(`[data-exec="glb-${idx}"]`)?.addEventListener('click', () => {
                            close();
                            cmd.run();
                        });
                    });
                }
            });
        }
    };

    // Botao global de Acessibilidade e Atalhos no topo + atalhos globais Alt+A / Alt+1..5
    document.getElementById('btn-global-a11y')?.addEventListener('click', () => {
        if (typeof window.openPosShortcuts === 'function') {
            window.openPosShortcuts();
        } else {
            window.GeinAccessibility.open();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (!event.altKey) return;
        const k = event.key.toLowerCase();
        if (k === 'a') {
            event.preventDefault();
            if (typeof window.openPosShortcuts === 'function') {
                window.openPosShortcuts();
            } else {
                window.GeinAccessibility.open();
            }
        } else if (k === 't') { event.preventDefault(); toggleTheme(); }
        else if (k === '1') { event.preventDefault(); window.location.href = '/dashboard'; }
        else if (k === '2') { event.preventDefault(); window.location.href = '/pos'; }
        else if (k === '3') { event.preventDefault(); window.location.href = '/delivery'; }
        else if (k === '4') { event.preventDefault(); window.location.href = '/kds'; }
        else if (k === '5') { event.preventDefault(); window.location.href = '/estoque'; }
    });

    // 11. Sininho de Notificacoes em Tempo Real (Navbar Dropdown + Polling 15s)
    const bellWrap = document.getElementById('gein-bell-wrap');
    const bellBtn = document.getElementById('gein-bell-btn');
    const bellDrop = document.getElementById('gein-bell-dropdown');
    const bellBadge = document.getElementById('gein-bell-badge');
    const bellList = document.getElementById('gein-bell-list');
    const bellReadAll = document.getElementById('gein-bell-readall');

    if (bellWrap && bellBtn && bellDrop && bellList) {
        let lastTopId = 0;
        let firstLoad = true;
        const escHtml = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

        const renderBell = (data) => {
            const unread = Number(data?.unread || 0);
            const items = Array.isArray(data?.items) ? data.items : [];

            if (bellBadge) {
                bellBadge.textContent = unread > 99 ? '99+' : String(unread);
                bellBadge.style.display = unread > 0 ? 'inline-block' : 'none';
            }

            if (items.length === 0) {
                bellList.innerHTML = '<div class="gein-bell-empty">Nenhuma notificação no momento.</div>';
                return;
            }

            const newest = items[0];
            const newestId = Number(newest?.id || 0);
            if (!firstLoad && newestId > lastTopId && Number(newest?.lida || 0) === 0) {
                window.GeinToast?.show(`🔔 ${newest.titulo}: ${newest.mensagem}`);
            }
            if (newestId > lastTopId) lastTopId = newestId;
            firstLoad = false;

            bellList.innerHTML = items.map((n) => {
                const isUnread = Number(n.lida || 0) === 0;
                const href = n.link ? escHtml(n.link) : '/notificacoes';
                return `
                    <a href="${href}" class="gein-bell-item ${isUnread ? 'is-unread' : ''}" data-notif-id="${Number(n.id)}">
                        <div class="gein-bell-item-top">
                            <strong>${escHtml(n.titulo)}</strong>
                            ${isUnread ? '<span class="gein-badge danger" style="font-size:0.62rem;">Nova</span>' : ''}
                        </div>
                        <div class="gein-bell-item-msg">${escHtml(n.mensagem)}</div>
                        <div class="gein-bell-item-time">${escHtml(n.created_at)}</div>
                    </a>
                `;
            }).join('');

            bellList.querySelectorAll('.gein-bell-item.is-unread').forEach((el) => {
                el.addEventListener('click', () => {
                    const nid = el.dataset.notifId;
                    if (nid) {
                        fetch(`/notificacoes/${nid}/lida`, {
                            method: 'POST',
                            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                        }).catch(() => {});
                    }
                });
            });
        };

        const pollNotifications = () => {
            fetch('/notificacoes/poll', {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            })
                .then((r) => (r.ok ? r.json() : null))
                .then((data) => { if (data) renderBell(data); })
                .catch(() => {});
        };

        bellBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            const isOpen = bellDrop.classList.toggle('open');
            bellBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            bellDrop.setAttribute('aria-hidden', isOpen ? 'false' : 'true');
            if (isOpen) pollNotifications();
        });

        document.addEventListener('click', (e) => {
            if (!bellWrap.contains(e.target) && bellDrop.classList.contains('open')) {
                bellDrop.classList.remove('open');
                bellBtn.setAttribute('aria-expanded', 'false');
                bellDrop.setAttribute('aria-hidden', 'true');
            }
        });

        bellReadAll?.addEventListener('click', (e) => {
            e.stopPropagation();
            fetch('/notificacoes/ler-todas', {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            }).then(() => pollNotifications()).catch(() => {});
        });

        pollNotifications();
        setInterval(pollNotifications, 15000);
    }

    // 12. Acordeao dos Grupos Colapsaveis da Sidebar (ao abrir um, fecha os demais)
    const sideAccordion = document.getElementById('gein-side-accordion');
    if (sideAccordion) {
        const groups = Array.from(sideAccordion.querySelectorAll('.gein-side-group'));
        groups.forEach((grp) => {
            const head = grp.querySelector('.gein-side-group-head');
            head?.addEventListener('click', () => {
                const willOpen = !grp.classList.contains('is-open');
                groups.forEach((other) => {
                    other.classList.remove('is-open');
                    other.querySelector('.gein-side-group-head')?.setAttribute('aria-expanded', 'false');
                });
                if (willOpen) {
                    grp.classList.add('is-open');
                    head.setAttribute('aria-expanded', 'true');
                }
            });
        });
    }

    // 13. Mascaras globais automaticas (CPF, CNPJ, CPF/CNPJ, Celular/Telefone e CEP)
    // Funciona na pagina e em qualquer Side Modal aberto dinamicamente; o backend salva apenas os digitos.
    const maskCpf = (v) => {
        const d = String(v || '').replace(/\D/g, '').slice(0, 11);
        if (d.length > 9) return `${d.slice(0,3)}.${d.slice(3,6)}.${d.slice(6,9)}-${d.slice(9)}`;
        if (d.length > 6) return `${d.slice(0,3)}.${d.slice(3,6)}.${d.slice(6)}`;
        if (d.length > 3) return `${d.slice(0,3)}.${d.slice(3)}`;
        return d;
    };
    const maskCnpj = (v) => {
        const d = String(v || '').replace(/\D/g, '').slice(0, 14);
        if (d.length > 12) return `${d.slice(0,2)}.${d.slice(2,5)}.${d.slice(5,8)}/${d.slice(8,12)}-${d.slice(12)}`;
        if (d.length > 8) return `${d.slice(0,2)}.${d.slice(2,5)}.${d.slice(5,8)}/${d.slice(8)}`;
        if (d.length > 5) return `${d.slice(0,2)}.${d.slice(2,5)}.${d.slice(5)}`;
        if (d.length > 2) return `${d.slice(0,2)}.${d.slice(2)}`;
        return d;
    };
    const maskDoc = (v) => {
        const d = String(v || '').replace(/\D/g, '');
        return d.length > 11 ? maskCnpj(d) : maskCpf(d);
    };
    const maskPhone = (v) => {
        const d = String(v || '').replace(/\D/g, '').slice(0, 11);
        if (d.length > 10) return `(${d.slice(0,2)}) ${d.slice(2,7)}-${d.slice(7)}`;
        if (d.length > 6) return `(${d.slice(0,2)}) ${d.slice(2,6)}-${d.slice(6)}`;
        if (d.length > 2) return `(${d.slice(0,2)}) ${d.slice(2)}`;
        if (d.length > 0) return `(${d}`;
        return '';
    };
    const maskCep = (v) => {
        const d = String(v || '').replace(/\D/g, '').slice(0, 8);
        return d.length > 5 ? `${d.slice(0,5)}-${d.slice(5)}` : d;
    };

    const resolveMaskKind = (el) => {
        if (!el || el.tagName !== 'INPUT') return null;
        if (['hidden', 'password', 'email', 'number', 'date', 'file', 'checkbox', 'radio', 'color'].includes(el.type)) return null;
        const name = (el.name || '').toLowerCase();
        const explicit = (el.dataset.mask || '').toLowerCase();
        if (explicit) return explicit;
        if (name === 'cpf') return 'cpf';
        if (name === 'cnpj') return 'cnpj';
        if (name === 'documento') return 'doc';
        if (name === 'cep') return 'cep';
        if (el.type === 'tel' || name === 'telefone' || name === 'whatsapp' || name === 'cliente_telefone' || name === 'celular') return 'phone';
        return null;
    };

    const applyMaskToInput = (el) => {
        const kind = resolveMaskKind(el);
        if (!kind || !el.value) return;
        if (kind === 'cpf') el.value = maskCpf(el.value);
        else if (kind === 'cnpj') el.value = maskCnpj(el.value);
        else if (kind === 'doc') el.value = maskDoc(el.value);
        else if (kind === 'phone') el.value = maskPhone(el.value);
        else if (kind === 'cep') el.value = maskCep(el.value);
    };

    document.addEventListener('input', (e) => {
        const el = e.target;
        const kind = resolveMaskKind(el);
        if (!kind) return;
        if (kind === 'cpf') el.value = maskCpf(el.value);
        else if (kind === 'cnpj') el.value = maskCnpj(el.value);
        else if (kind === 'doc') el.value = maskDoc(el.value);
        else if (kind === 'phone') el.value = maskPhone(el.value);
        else if (kind === 'cep') el.value = maskCep(el.value);
    });

    // Formata valores ja preenchidos na carga da pagina
    document.querySelectorAll('input').forEach(applyMaskToInput);

    // Formata automaticamente campos quando o Side Modal abre
    if (window.GeinSideModal && typeof window.GeinSideModal.open === 'function') {
        const origOpen = window.GeinSideModal.open.bind(window.GeinSideModal);
        window.GeinSideModal.open = (opts) => {
            origOpen(opts);
            document.querySelectorAll('#gein-side-body input').forEach(applyMaskToInput);
        };
    }
});
