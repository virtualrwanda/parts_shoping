import './bootstrap';
import './admin-tables';

// Revalidate protected dashboards when restored from browser back/forward cache.
if (document.body.classList.contains('admin-shell')) {
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) window.location.reload();
    });
}

// Retain the table on larger screens and expose field labels in phone cards.
document.querySelectorAll('.admin-pages .ui-table, .dashboard-orders table').forEach((table) => {
    if (table.classList.contains('ui-key-value')) return;
    const headings = Array.from(table.tHead?.rows[0]?.cells ?? [], (cell) => cell.textContent.trim());
    if (!headings.length) return;
    for (const body of table.tBodies) {
        for (const row of body.rows) {
            if (row.cells.length !== headings.length || Array.from(row.cells).some((cell) => cell.colSpan > 1)) continue;
            Array.from(row.cells).forEach((cell, index) => { cell.dataset.label = headings[index]; });
        }
    }
    table.classList.add('mobile-cards');
});

const mobileMenu = document.querySelector('.mobile-admin-menu');
if (mobileMenu) {
    document.addEventListener('click', (event) => {
        if (!mobileMenu.contains(event.target)) mobileMenu.open = false;
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && mobileMenu.open) {
            mobileMenu.open = false;
            mobileMenu.querySelector('summary').focus();
        }
    });
}
