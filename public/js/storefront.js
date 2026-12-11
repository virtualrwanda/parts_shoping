const menu = document.querySelector('.store-mobile-menu');
document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && menu?.open) {
        menu.open = false;
        menu.querySelector('summary').focus();
    }
    if (event.key === '/' && !event.ctrlKey && !event.metaKey && !event.altKey && !event.target.closest('input, textarea, select, [contenteditable]')) {
        const search = document.getElementById('store-query');
        if (search) { event.preventDefault(); search.focus(); }
    }
});
document.addEventListener('click', (event) => {
    if (menu && !menu.contains(event.target)) menu.open = false;
});
