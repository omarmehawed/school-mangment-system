/**
 * Automatically populates `data-label` on `<tbody> td` elements from matching `<thead> th`
 * headers across the app so any standard table renders as clean stacked mobile cards (< 768px)
 * with zero horizontal overflow, while skipping intentional matrix/print tables.
 */
function hydrateTableLabels(table: HTMLTableElement): void {
    if (table.hasAttribute('data-no-mobile-cards') || table.closest('.timetable-print-root')) {
        return;
    }

    const headerCells = Array.from(table.querySelectorAll('thead tr:first-child th'));
    if (headerCells.length === 0) {
        return;
    }

    const labels = headerCells.map((th) => (th.textContent ?? '').replace(/\s+/g, ' ').trim());

    const bodyRows = table.querySelectorAll('tbody tr');
    bodyRows.forEach((tr) => {
        const cells = Array.from(tr.children).filter((el): el is HTMLTableCellElement => el.tagName === 'TD');
        if (cells.length === 1 && cells[0].hasAttribute('colspan')) {
            cells[0].setAttribute('data-mobile-empty', 'true');
            return;
        }
        cells.forEach((td, idx) => {
            const label = labels[idx] ?? '';
            if (label) {
                td.setAttribute('data-label', label);
            } else {
                td.removeAttribute('data-label');
            }
        });
    });
}

function hydrateAllTables(): void {
    document.querySelectorAll<HTMLTableElement>('table').forEach(hydrateTableLabels);
}

export function initResponsiveMobileTables(): void {
    if (typeof window === 'undefined' || typeof document === 'undefined') {
        return;
    }

    let rafId: number | null = null;
    const schedule = () => {
        if (rafId !== null) return;
        rafId = window.requestAnimationFrame(() => {
            rafId = null;
            hydrateAllTables();
        });
    };

    schedule();

    const observer = new MutationObserver(() => {
        schedule();
    });

    observer.observe(document.body, {
        childList: true,
        subtree: true,
    });
}
