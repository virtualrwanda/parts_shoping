import {makeCsv, compareReportValues} from './report-data';

const cellText = (cell) => {
    if (cell.dataset.export !== undefined) return cell.dataset.export;
    const copy = cell.cloneNode(true);
    copy.querySelectorAll('button, form, [aria-hidden="true"], del').forEach((node) => node.remove());
    return copy.textContent.replace(/\s+/g, ' ').trim();
};

function downloadTable(table, headings, hidden) {
    const indexes = headings.map((_, index) => index).filter((index) => !hidden.has(index) && !/^(actions?|image)$/i.test(headings[index]));
    const rows = Array.from(table.tBodies[0]?.rows ?? []).filter((row) => !row.hidden && row.cells.length === headings.length);
    const csv = [indexes.map((index) => headings[index]), ...rows.map((row) => indexes.map((index) => cellText(row.cells[index])))];
    const url = URL.createObjectURL(new Blob([makeCsv(csv)], {type: 'text/csv;charset=utf-8'}));
    const link = document.createElement('a');
    link.href = url;
    link.download = `report-current-page-${new Date().toISOString().slice(0, 10)}.csv`;
    link.click();
    setTimeout(() => URL.revokeObjectURL(url), 1000);
}

document.querySelectorAll('.admin-pages .ui-table, .dashboard-orders table').forEach((table, tableIndex) => {
    if (table.classList.contains('ui-key-value')) return;
    const headings = Array.from(table.tHead?.rows[0]?.cells ?? [], (cell) => cell.textContent.trim());
    if (!headings.length) return;
    Array.from(table.tHead.rows[0].cells).forEach((cell, index) => { cell.dataset.label = headings[index]; });
    const rows = Array.from(table.tBodies[0]?.rows ?? []).filter((row) => row.cells.length === headings.length && !Array.from(row.cells).some((cell) => cell.colSpan > 1));
    table.classList.add('data-table');
    const scroll = table.closest('.ui-table-scroll, .overflow-x-auto');
    if (!scroll) return;
    const toolbar = document.createElement('div');
    toolbar.className = 'table-tools';
    toolbar.setAttribute('role', 'group');
    toolbar.setAttribute('aria-label', 'Table display controls');
    const status = document.createElement('span');
    status.className = 'table-row-count';
    status.setAttribute('role', 'status');
    const count = () => { status.textContent = `${rows.filter((row) => !row.hidden).length} of ${rows.length} rows on this page`; };
    toolbar.append(status);
    const options = document.createElement('details');
    options.className = 'table-options';
    const optionsTitle = document.createElement('summary');
    optionsTitle.className = 'ui-button ui-secondary';
    optionsTitle.textContent = 'Table options';
    const controls = document.createElement('div');
    controls.className = 'table-option-controls';
    options.append(optionsTitle, controls);
    toolbar.append(options);
    const hidden = new Set();
    const details = document.createElement('details');
    details.className = 'table-columns';
    const summary = document.createElement('summary');
    summary.className = 'ui-button ui-secondary';
    summary.textContent = 'Visible columns';
    details.append(summary);
    const choices = document.createElement('div');
    choices.className = 'column-options';
    headings.forEach((heading, index) => {
        const label = document.createElement('label');
        const checkbox = document.createElement('input');
        checkbox.type = 'checkbox';
        checkbox.checked = true;
        checkbox.addEventListener('change', () => {
            if (!checkbox.checked && hidden.size === headings.length - 1) { checkbox.checked = true; return; }
            checkbox.checked ? hidden.delete(index) : hidden.add(index);
            Array.from(table.rows).forEach((row) => {
                if (row.cells.length === headings.length) row.cells[index].classList.toggle('column-hidden', !checkbox.checked);
            });
        });
        label.append(checkbox, document.createTextNode(heading || `Column ${index + 1}`));
        choices.append(label);
    });
    details.append(choices);
    controls.append(details);
    const viewLabel = document.createElement('label');
    viewLabel.className = 'table-view-label';
    viewLabel.append(document.createTextNode('Phone layout'));
    const view = document.createElement('select');
    view.className = 'ui-input';
    for (const [value, text] of [['cards', 'Cards on phones'], ['table', 'Scrollable table']]) {
        const option = document.createElement('option'); option.value = value; option.textContent = text; view.append(option);
    }
    view.addEventListener('change', () => table.classList.toggle('mobile-cards', view.value === 'cards'));
    viewLabel.append(view);
    controls.append(viewLabel);
    const dense = document.createElement('button');
    dense.type = 'button'; dense.className = 'ui-button ui-secondary'; dense.textContent = 'Compact rows'; dense.setAttribute('aria-pressed', 'false');
    dense.addEventListener('click', () => { const enabled = table.classList.toggle('compact-data'); dense.setAttribute('aria-pressed', String(enabled)); });
    controls.append(dense);
    // Primary listings use server filters and full-dataset CSV exports.
    if (!document.querySelector('.report-console')) {
        const sortLabel = document.createElement('label');
        sortLabel.className = 'table-view-label'; sortLabel.append(document.createTextNode('Sort this page'));
        const sort = document.createElement('select'); sort.className = 'ui-input';
        const initial = document.createElement('option'); initial.value = ''; initial.textContent = 'Original order'; sort.append(initial);
        headings.forEach((heading, index) => {
            if (/^(actions?|image)$/i.test(heading)) return;
            for (const [direction, label] of [['asc', 'ascending'], ['desc', 'descending']]) {
                const option = document.createElement('option'); option.value = `${index}:${direction}`; option.textContent = `${heading} · ${label}`; sort.append(option);
            }
        });
        sort.addEventListener('change', () => {
            const [column, direction] = sort.value.split(':');
            const ordered = sort.value ? [...rows].sort((a, b) => compareReportValues(cellText(a.cells[Number(column)]), cellText(b.cells[Number(column)])) * (direction === 'asc' ? 1 : -1)) : rows;
            ordered.forEach((row) => table.tBodies[0].append(row));
        });
        sortLabel.append(sort); controls.append(sortLabel);
        const label = document.createElement('label');
        label.className = 'table-quick-search';
        label.append(document.createTextNode('Find on this page'));
        const search = document.createElement('input'); search.type = 'search'; search.className = 'ui-input'; search.placeholder = 'Type to filter shown rows';
        search.addEventListener('input', () => {
            const term = search.value.trim().toLocaleLowerCase();
            rows.forEach((row) => { row.hidden = !row.textContent.toLocaleLowerCase().includes(term); });
            count();
            empty.hidden = rows.some((row) => !row.hidden);
        });
        label.append(search); toolbar.prepend(label);
        const exportButton = document.createElement('button'); exportButton.type = 'button'; exportButton.className = 'ui-button ui-outline'; exportButton.textContent = 'Export this page';
        exportButton.addEventListener('click', () => downloadTable(table, headings, hidden)); controls.append(exportButton);
    }
    const empty = document.createElement('p'); empty.className = 'table-empty'; empty.textContent = 'No rows match your search. Clear the search to show this page again.'; empty.hidden = true;
    const name = document.createElement('caption'); name.className = 'sr-only'; name.textContent = `${document.title.split('|')[0].trim()} data table ${tableIndex + 1}`; table.prepend(name);
    scroll.before(toolbar);
    scroll.after(empty);
    count();
});

document.querySelectorAll('[data-print-report]').forEach((button) => button.addEventListener('click', () => window.print()));
