/**
 * Copies each header cell's text into data-label on the matching body cells.
 * Works with or without thead/tbody/tfoot and respects colspan.
 */
function initTableLabels(root = document) {
    root.querySelectorAll('.content table').forEach((table) => {
        // Header row: first row of thead, otherwise the first row of the table
        const headRow = table.querySelector('thead tr') || table.querySelector('tr');
        if (!headRow) return;

        // Build one label per column (a header cell with colspan counts for each column it spans)
        const labels = [];
        headRow.querySelectorAll('th, td').forEach((cell) => {
            for (let i = 0; i < (cell.colSpan || 1); i++) {
                labels.push(cell.textContent.trim());
            }
        });

        // Label every td in every other row, tracking the column index through colspans
        table.querySelectorAll('tr').forEach((row) => {
            if (row === headRow) return;

            let col = 0;
            Array.from(row.children).forEach((cell) => {
                if (cell.tagName === 'TD' && !cell.hasAttribute('data-label')) {
                    cell.setAttribute('data-label', labels[col] || '');
                }
                col += cell.colSpan || 1;
            });
        });
    });
}

document.addEventListener('DOMContentLoaded', () => initTableLabels());
