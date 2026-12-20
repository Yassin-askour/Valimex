(() => {
    const content = document.querySelector('.valimex-courier .layout-page');
    if (!content) return;

    function labelTables() {
        content.querySelectorAll('table.table').forEach(table => {
            const header = table.tHead?.rows[0];
            if (header?.cells.length < 3 || !header || table.tHead.rows.length !== 1 || table.closest('td')
                || table.matches('.dt-responsive,.dtr-inline,.dt-fixedheader') || [...header.cells].some(cell => cell.colSpan !== 1)) {
                delete table.dataset.courierCards;
                return;
            }
            const labels = [...header.cells].map(cell => (cell.querySelector('.dt-column-title') || cell).textContent.trim());
            table.dataset.courierCards = '';
            table.setAttribute('role', 'table');
            table.tHead.setAttribute('role', 'rowgroup');
            header.setAttribute('role', 'row');
            [...header.cells].forEach(cell => cell.setAttribute('role', 'columnheader'));
            [...table.tBodies].forEach(body => {
                body.setAttribute('role', 'rowgroup');
                [...body.rows].forEach(row => {
                    row.setAttribute('role', 'row');
                    [...row.cells].forEach((cell, index) => {
                        cell.setAttribute('role', 'cell');
                        if (cell.colSpan !== 1) return;
                        cell.dataset.courierLabel = labels[index] || '';
                        cell.toggleAttribute('data-courier-wide', /^(action[s]?|note|commentaire)$/i.test(labels[index] || ''));
                    });
                });
            });
        });
    }

    let scheduled = false;
    const schedule = () => {
        if (scheduled) return;
        scheduled = true;
        requestAnimationFrame(() => { scheduled = false; labelTables(); });
    };
    new MutationObserver(schedule).observe(content, { childList: true, subtree: true });
    labelTables();
})();
