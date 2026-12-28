/**
 * Small helpers shared by several pages: formatting, saving and CSV export.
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

// Today as YYYY-MM-DD, by this computer's own clock.
export const today = () => {
    const d = new Date();
    return [d.getFullYear(), d.getMonth() + 1, d.getDate()].map((n) => String(n).padStart(2, '0')).join('-');
};

// For a day without a time, given as YYYY-MM-DD.
export function dayLabel(day) {
    const d = new Date(`${day}T00:00:00`);
    const days = daysAgo(d);
    if (days < 2) return days ? 'Yesterday' : 'Today';
    const year = d.getFullYear() === new Date().getFullYear() ? undefined : 'numeric';
    return d.toLocaleDateString('en-PK', { day: 'numeric', month: 'short', year });
}

export const longDate = (iso) => new Date(iso).toLocaleString('en-PK', { day: 'numeric', month: 'short', year: 'numeric', hour: 'numeric', minute: '2-digit' });

// Names one bill or return, so the server saves it once however often it's sent.
// Not crypto.randomUUID(), which is missing on a plain http:// address.
export const newToken = () => Array.from(crypto.getRandomValues(new Uint8Array(16)), (byte) => byte.toString(16).padStart(2, '0')).join('');

/**
 * Send a change to the server as JSON. Returns `{ data }` when it worked, or
 * `{ errors, message }` when it didn't: `errors` has one message per field.
 */
export async function send(method, url, body = {}) {
    let response;
    try {
        response = await fetch(url, {
            method,
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            },
            body: method === 'GET' ? undefined : JSON.stringify(body),
        });
    } catch {
        return { errors: {}, message: 'Can’t reach the server. Check the connection and try again.' };
    }

    // Signed out, deactivated or an expired page: loading it again shows the sign-in screen.
    if (response.status === 401 || response.status === 419) {
        window.location.reload();
        return { errors: {}, message: 'You were signed out. Sign in again.' };
    }

    const data = await response.json().catch(() => ({}));
    if (response.ok) return { data };

    const errors = Object.fromEntries(Object.entries(data.errors ?? {}).map(([field, messages]) => [field, messages[0]]));
    const message = { 403: 'You’re not allowed to do that.', 422: Object.values(errors)[0] }[response.status];
    return { errors, message: message ?? 'Something went wrong. Nothing was saved.' };
}

/**
 * Items for what was typed or scanned. A scanned barcode finds exactly its item.
 * Otherwise every word must match, so "running 42" finds that size. Short numbers
 * don't search inside barcodes: "42" would also find the sizes with a 42 in theirs.
 */
export function findItems(items, query, text) {
    const q = query.trim().toLowerCase();
    if (!q) return [];
    const scanned = items.filter((p) => p.barcode.toLowerCase() === q);
    if (scanned.length) return scanned;
    return items.filter((p) => matchesWords(q, text(p), p.barcode)).slice(0, 8);
}

export function matchesWords(query, text, barcode) {
    const words = query.trim().toLowerCase().split(/\s+/);
    return words.every((word) => text.toLowerCase().includes(word) || (word.length > 4 && barcode.toLowerCase().includes(word)));
}

export function downloadCsv(name, rows) {
    const csv = rows.map((r) => r.map((v) => `"${String(v ?? '').replaceAll('"', '""')}"`).join(',')).join('\n');
    const link = document.createElement('a');
    link.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv' }));
    link.download = name;
    link.click();
}

export const RANGES = { today: 0, '7d': 6, '14d': 13, '30d': 29, '90d': 89, all: null };

export const inRange = (iso, range) => RANGES[range] === null || RANGES[range] === undefined || daysAgo(iso) <= RANGES[range];

// How wide a receipt is printed on each paper from Settings: what the printer can reach, not the whole roll.
export const PAPERS = { '58mm': 'w-[48mm] text-[10px]', '80mm': 'w-[72mm] text-[11px]', A4: 'w-[180mm] text-[13px]' };

// Open the print window once the pictures on the page to print (the shop logo) have loaded.
export async function printPage() {
    const images = [...document.querySelectorAll('#print-area img')];
    await Promise.all(images.map((img) => img.decode().catch(() => {})));
    window.print();
}
