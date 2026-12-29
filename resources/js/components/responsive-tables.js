/**
 * On small screens a table is shown as a list of cards (see components/tables.css).
 * Each cell needs the heading of its column for that, which is copied here.
 */
function labelCells(table) {
    const headings = [...(table.tHead?.rows[0]?.cells ?? [])];

    if (!headings.length || headings.some((heading) => heading.colSpan > 1)) return;

    table.classList.add('table-stack');

    for (const body of table.tBodies) {
        for (const row of body.rows) {
            if (row.cells.length !== headings.length) continue;

            headings.forEach((heading, index) => {
                row.cells[index].dataset.label ??= heading.textContent.trim();
            });
        }
    }
}

const labelAll = () => document.querySelectorAll('.main-content table.table, .page-content table.table')
    .forEach(labelCells);

/** Label all tables now, and again whenever rows are loaded. */
export function initResponsiveTables() {
    const content = document.querySelector('.main-content, .page-content');

    if (!content) return;

    labelAll();
    new MutationObserver(labelAll).observe(content, { childList: true, subtree: true });
}
