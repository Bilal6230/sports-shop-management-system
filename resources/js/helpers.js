/**
 * Small formatting helpers shared by the Purchases and Sales History pages.
 */
export const rs = (amount) => (amount < 0 ? '−' : '') + 'Rs. ' + Math.abs(Math.round(amount)).toLocaleString('en-PK');

// Whole days between the start of today and the given time (0 = today).
export function daysAgo(iso) {
    const start = new Date();
    start.setHours(0, 0, 0, 0);
    return Math.max(0, Math.ceil((start - new Date(iso)) / 86400000));
}

export function when(iso) {
    const d = new Date(iso);
    const time = d.toLocaleTimeString('en-PK', { hour: 'numeric', minute: '2-digit' });
    const days = daysAgo(iso);
    if (days === 0) return `Today, ${time}`;
    if (days === 1) return `Yesterday, ${time}`;
    return `${d.toLocaleDateString('en-PK', { day: 'numeric', month: 'short' })}, ${time}`;
}

export const longDate = (iso) => new Date(iso).toLocaleString('en-PK', { day: 'numeric', month: 'short', year: 'numeric', hour: 'numeric', minute: '2-digit' });

export function downloadCsv(name, rows) {
    const csv = rows.map((r) => r.map((v) => `"${String(v ?? '').replaceAll('"', '""')}"`).join(',')).join('\n');
    const link = document.createElement('a');
    link.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv' }));
    link.download = name;
    link.click();
}

export const RANGES = { today: 0, '7d': 6, '14d': 13, '30d': 29, '90d': 89, all: null };

export const inRange = (iso, range) => RANGES[range] === null || RANGES[range] === undefined || daysAgo(iso) <= RANGES[range];
