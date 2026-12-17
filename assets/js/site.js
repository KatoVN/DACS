(() => {
    'use strict';

    // Dong bo trang thai aria cho menu Bootstrap tren mobile.
    const navCollapse = document.getElementById('foodieNavbar');
    const navToggler = document.querySelector('.site-toggler');

    if (navCollapse && navToggler && window.bootstrap) {
        navCollapse.addEventListener('shown.bs.collapse', () => {
            navToggler.setAttribute('aria-expanded', 'true');
        });
        navCollapse.addEventListener('hidden.bs.collapse', () => {
            navToggler.setAttribute('aria-expanded', 'false');
        });
    }

    // Tu dong dong menu mobile sau khi chon mot muc dieu huong.
    document.querySelectorAll('#foodieNavbar .nav-link').forEach((link) => {
        link.addEventListener('click', () => {
            if (!navCollapse || !window.bootstrap || !navCollapse.classList.contains('show')) return;
            const collapse = window.bootstrap.Collapse.getOrCreateInstance(navCollapse);
            collapse.hide();
        });
    });
})();
