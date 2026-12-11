// JavaScript puro (zero frameworks) para interacoes do GEIN
document.addEventListener('DOMContentLoaded', () => {
    // Menu mobile
    const mobBtn = document.querySelector('.btn-nav-mob');
    const navMobile = document.querySelector('.nav-mobile');
    if (mobBtn && navMobile) {
        mobBtn.addEventListener('click', (event) => {
            event.stopPropagation();
            navMobile.classList.toggle('is-open');
        });
        document.addEventListener('click', (event) => {
            if (navMobile.classList.contains('is-open') && !navMobile.contains(event.target)) {
                navMobile.classList.remove('is-open');
            }
        });
    }

    // Dropdown do usuario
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

    // Accordion da secao "O que oferecemos?" na Home
    [1, 2, 3].forEach((idx) => {
        const trigger = document.querySelector(`.spand-${idx}`);
        const content = document.querySelector(`.cont-spant-${idx}`);
        if (trigger && content) {
            trigger.addEventListener('click', () => {
                content.classList.toggle('invisible');
            });
        }
    });
});
