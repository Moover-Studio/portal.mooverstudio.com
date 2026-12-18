/* Moover Portal - shared behaviour: mobile navigation drawer and confirm-before-delete buttons. */
(() => {
    const body = document.body;
    document.addEventListener('click', (e) => {
        if (e.target.closest('[data-nav-open]')) body.classList.add('nav-open');
        else if (e.target.closest('[data-nav-close]')) body.classList.remove('nav-open');

        const confirmBtn = e.target.closest('[data-confirm]');
        if (confirmBtn && !window.confirm(confirmBtn.dataset.confirm)) e.preventDefault();
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') body.classList.remove('nav-open');
    });
})();
