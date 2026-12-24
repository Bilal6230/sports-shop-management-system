/**
 * Inventory page: stock overview, stock adjustments and movement history.
 *
 * Stock is counted per size, so every item in the list is one size of a
 * product. An adjustment is saved on the server, which writes the movement and
 * the new stock together and answers with the fresh lists.
 */
import { downloadCsv, send } from './helpers';

const PAGE_SIZE = 12;

const TONES = {
    emerald: 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400',
    sky: 'bg-sky-50 text-sky-600 dark:bg-sky-500/10 dark:text-sky-400',
    violet: 'bg-violet-50 text-violet-600 dark:bg-violet-500/10 dark:text-violet-400',
    rose: 'bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-400',
    amber: 'bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400',
    zinc: 'bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300',
};

// Badge colours for movement types. Full class names so Tailwind generates them.
const BADGES = {
    zinc: 'bg-zinc-100 text-zinc-700 ring-zinc-500/15 dark:bg-zinc-800 dark:text-zinc-300 dark:ring-zinc-400/20',
    brand: 'bg-brand-50 text-brand-700 ring-brand-600/20 dark:bg-brand-500/10 dark:text-brand-300 dark:ring-brand-400/25',
    amber: 'bg-amber-50 text-amber-800 ring-amber-600/20 dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-400/25',
    red: 'bg-red-50 text-red-700 ring-red-600/15 dark:bg-red-500/10 dark:text-red-300 dark:ring-red-400/25',
    sky: 'bg-sky-50 text-sky-700 ring-sky-600/20 dark:bg-sky-500/10 dark:text-sky-300 dark:ring-sky-400/25',
    violet: 'bg-violet-50 text-violet-700 ring-violet-600/20 dark:bg-violet-500/10 dark:text-violet-300 dark:ring-violet-400/25',
};

// The reasons staff can pick when adjusting stock by hand.
export const REASONS = [
    { type: 'damaged', label: 'Damaged', hint: 'Broken or unsellable', icon: 'package-x', sign: -1 },
    { type: 'lost', label: 'Lost or stolen', hint: 'Missing from the shop', icon: 'search', sign: -1 },
    { type: 'found', label: 'Found', hint: 'Turned up after being lost', icon: 'package', sign: 1 },
    { type: 'count', label: 'Stock count', hint: 'Set to the counted quantity', icon: 'list-checks', sign: 0 },
];

const RANGES = { today: 0, '7d': 7, '30d': 30, '90d': 90 };

export default function inventoryPage({ items, categories, movements, types, tab, stockFilter }) {
    return {
        tab,
        items,
        categories,
        movements,
        types,
        reasons: REASONS,
        loading: true,

        // Stock tab
        search: '',
        filterCategory: '',
        filterStock: stockFilter,
        sortKey: 'status',
        sortDir: 'asc',
        page: 1,

        // Movements tab
        mSearch: '',
        mType: '',
        mRange: '30d',
        mPage: 1,

        // Product history drawer
        drawerId: null,
        drawerMovements: [],

        // Adjust stock popup
        adjustOpen: false,
        adjust: { item_id: '', type: 'damaged', quantity: 1, counted: '', note: '' },
        adjustTouched: false,
        serverErrors: {},
        saving: false,
        productQuery: '',

        init() {
            this.loading = false;
            this.$watch('tab', (value) => {
                const url = new URL(window.location);
                url.searchParams.delete('stock');
                value === 'stock' ? url.searchParams.delete('tab') : url.searchParams.set('tab', value);
                window.history.replaceState({}, '', url);
            });
            for (const key of ['search', 'filterCategory', 'filterStock']) this.$watch(key, () => (this.page = 1));
            for (const key of ['mSearch', 'mType', 'mRange']) this.$watch(key, () => (this.mPage = 1));
        },

        // ---- Summary ----------------------------------------------------

        get totals() {
            const list = this.items;
            return {
                units: list.reduce((s, p) => s + p.stock, 0),
                cost: list.reduce((s, p) => s + p.stock * p.purchase_price, 0),
                retail: list.reduce((s, p) => s + p.stock * p.retail_price, 0),
                low: list.filter((p) => this.status(p) === 'low').length,
                out: list.filter((p) => this.status(p) === 'out').length,
                lossValue: this.movements
                    .filter((m) => ['damaged', 'lost'].includes(m.type) && this.daysAgo(m.created_at) < 30)
                    .reduce((s, m) => s - m.quantity * m.unit_cost, 0),
                lossUnits: this.movements.filter((m) => ['damaged', 'lost'].includes(m.type) && this.daysAgo(m.created_at) < 30).reduce((s, m) => s - m.quantity, 0),
            };
        },

        showStock(level) {
            this.tab = 'stock';
            this.resetFilters();
            this.filterStock = level;
        },

        // ---- Stock table ------------------------------------------------

        status(p) {
            if (p.stock === 0) return 'out';
            if (p.stock <= p.min_stock) return 'low';
            return 'available';
        },

        statusLabel(p) {
            return { out: 'Out of stock', low: 'Low stock', available: 'Available' }[this.status(p)];
        },

        // Fill of the small stock meter: full at three times the minimum.
        meter(p) {
            return Math.min(100, (p.stock / Math.max(1, p.min_stock * 3)) * 100);
        },

        get filtered() {
            const q = this.search.trim().toLowerCase();
            const rank = { out: 0, low: 1, available: 2 };
            const list = this.items.filter((p) => {
                if (this.filterCategory && p.category_id !== Number(this.filterCategory)) return false;
                if (this.filterStock && this.status(p) !== this.filterStock) return false;
                if (!q) return true;
                return [p.name, p.size, p.code, p.barcode, p.brand, p.category].some((v) => String(v).toLowerCase().includes(q));
            });

            const dir = this.sortDir === 'asc' ? 1 : -1;
            const value = (p) =>
                ({
                    status: rank[this.status(p)] * 10000 + p.stock,
                    value: p.stock * p.purchase_price,
                    moved: p.last_movement?.created_at ?? '',
                })[this.sortKey] ?? p[this.sortKey];

            return list.sort((a, b) => {
                const x = value(a);
                const y = value(b);
                return (typeof x === 'string' ? x.localeCompare(y) : x - y) * dir;
            });
        },

        get rows() {
            return this.filtered.slice((this.page - 1) * PAGE_SIZE, this.page * PAGE_SIZE);
        },

        get pageCount() {
            return Math.max(1, Math.ceil(this.filtered.length / PAGE_SIZE));
        },

        rangeLabel(total, page) {
            if (!total) return 'Nothing to show';
            const start = (page - 1) * PAGE_SIZE + 1;
            return `${start}–${Math.min(start + PAGE_SIZE - 1, total)} of ${total}`;
        },

        sortBy(key) {
            if (this.sortKey === key) {
                this.sortDir = this.sortDir === 'asc' ? 'desc' : 'asc';
            } else {
                this.sortKey = key;
                this.sortDir = ['name', 'category', 'status'].includes(key) ? 'asc' : 'desc';
            }
        },

        ariaSort(key) {
            return this.sortKey === key ? (this.sortDir === 'asc' ? 'ascending' : 'descending') : 'none';
        },

        resetFilters() {
            this.search = '';
            this.filterCategory = '';
            this.filterStock = '';
        },

        get reorderList() {
            return this.items.filter((p) => p.is_active && this.status(p) !== 'available');
        },

        exportStock() {
            const header = ['Code', 'Product', 'Size', 'Category', 'Brand', 'Available', 'Min stock', 'Status', 'Cost value', 'Retail value'];
            const rows = this.filtered.map((p) => [p.code, p.name, p.size, p.category, p.brand, p.stock, p.min_stock, this.statusLabel(p), p.stock * p.purchase_price, p.stock * p.retail_price]);
            downloadCsv('stock.csv', [header, ...rows]);
            this.toast(`Exported ${rows.length} items.`);
        },

        // ---- Movement history -------------------------------------------

        get filteredMovements() {
            const q = this.mSearch.trim().toLowerCase();
            const days = RANGES[this.mRange];
            return this.movements.filter((m) => {
                if (this.mType && m.type !== this.mType) return false;
                if (this.daysAgo(m.created_at) > days) return false;
                if (!q) return true;
                return [m.name, m.size, m.code, m.reference, m.note, m.user].some((v) => v && String(v).toLowerCase().includes(q));
            });
        },

        get movementRows() {
            return this.filteredMovements.slice((this.mPage - 1) * PAGE_SIZE, this.mPage * PAGE_SIZE);
        },

        get movementPageCount() {
            return Math.max(1, Math.ceil(this.filteredMovements.length / PAGE_SIZE));
        },

        get movementSummary() {
            const list = this.filteredMovements;
            return {
                in: list.filter((m) => m.quantity > 0).reduce((s, m) => s + m.quantity, 0),
                out: list.filter((m) => m.quantity < 0).reduce((s, m) => s - m.quantity, 0),
            };
        },

        resetMovementFilters() {
            this.mSearch = '';
            this.mType = '';
            this.mRange = '90d';
        },

        exportMovements() {
            const header = ['Date', 'Product', 'Size', 'Code', 'Type', 'Reference', 'Change', 'Balance', 'By', 'Note'];
            const rows = this.filteredMovements.map((m) => [new Date(m.created_at).toLocaleString('en-PK'), m.name, m.size, m.code, this.typeLabel(m.type), m.reference, m.quantity, m.balance_after, m.user, m.note]);
            downloadCsv('stock-movements.csv', [header, ...rows]);
            this.toast(`Exported ${rows.length} movements.`);
        },

        // ---- Product drawer ---------------------------------------------

        get drawerProduct() {
            return this.drawerId ? this.item(this.drawerId) : null;
        },

        get drawerStats() {
            const recent = this.movements.filter((m) => m.item_id === this.drawerId && this.daysAgo(m.created_at) < 30);
            const sum = (types) => recent.filter((m) => types.includes(m.type)).reduce((s, m) => s + Math.abs(m.quantity), 0);
            return { sold: sum(['sale']), received: sum(['opening', 'purchase', 'return']), lost: sum(['damaged', 'lost']) };
        },

        // A size that was removed from its product has no drawer.
        openDrawer(p) {
            if (!p) return;
            this.drawerId = p.id;
            this.drawerMovements = this.movements.filter((m) => m.item_id === p.id);
            this.loadHistory();
        },

        // The page only has recent movements, so get this item's older ones too.
        async loadHistory() {
            const id = this.drawerId;
            const { data, message } = await send('GET', `/inventory/${id}/history`);
            if (this.drawerId !== id) return;
            data ? (this.drawerMovements = data.movements) : this.toast(message, 'error');
        },

        // ---- Adjust stock -----------------------------------------------

        openAdjust(p = null, type = 'damaged') {
            this.adjust = { item_id: p ? p.id : '', type, quantity: 1, counted: p ? p.stock : '', note: '' };
            this.productQuery = '';
            this.adjustTouched = false;
            this.serverErrors = {};
            this.adjustOpen = true;
        },

        get adjustProduct() {
            return this.adjust.item_id ? this.item(Number(this.adjust.item_id)) : null;
        },

        get productMatches() {
            const q = this.productQuery.trim().toLowerCase();
            if (!q) return [];
            const scanned = this.items.filter((p) => p.barcode.toLowerCase() === q);
            if (scanned.length) return scanned;
            // Every word must match, so "running 42" finds that size.
            const words = q.split(/\s+/);
            return this.items.filter((p) => words.every((word) => `${p.name} ${p.size} ${p.code} ${p.barcode}`.toLowerCase().includes(word))).slice(0, 8);
        },

        pickProduct(p) {
            this.adjust.item_id = p.id;
            this.adjust.counted = p.stock;
            this.productQuery = '';
        },

        get reason() {
            return this.reasons.find((r) => r.type === this.adjust.type);
        },

        // Signed change to stock this adjustment would make.
        get adjustChange() {
            const p = this.adjustProduct;
            if (!p) return 0;
            if (this.adjust.type === 'count') return this.adjust.counted === '' ? 0 : Number(this.adjust.counted) - p.stock;
            return this.reason.sign * (Number(this.adjust.quantity) || 0);
        },

        get adjustErrors() {
            const a = this.adjust;
            const p = this.adjustProduct;
            const e = {};
            if (!p) e.product = 'Choose the product to adjust.';
            if (a.type === 'count') {
                if (a.counted === '' || Number(a.counted) < 0 || !Number.isInteger(Number(a.counted))) e.quantity = 'Enter the quantity you counted.';
                else if (p && this.adjustChange === 0) e.quantity = 'This matches the current stock, so there is nothing to change.';
            } else if (!(Number(a.quantity) > 0) || !Number.isInteger(Number(a.quantity))) {
                e.quantity = 'Enter a whole number above zero.';
            } else if (p && p.stock + this.adjustChange < 0) {
                e.quantity = `Only ${p.stock} in stock.`;
            }
            if (['damaged', 'lost'].includes(a.type) && !a.note.trim()) e.note = 'Add a short note so the owner knows what happened.';
            return e;
        },

        adjustError(field) {
            return this.adjustTouched ? (this.adjustErrors[field] ?? this.serverErrors[field] ?? null) : null;
        },

        async saveAdjust() {
            this.adjustTouched = true;
            this.serverErrors = {};
            if (this.saving || Object.keys(this.adjustErrors).length) return;

            const { item_id, type, quantity, counted, note } = this.adjust;
            this.saving = true;
            const { data, errors, message } = await send('POST', '/inventory/adjustments', {
                size_id: Number(item_id),
                type,
                quantity: Number(type === 'count' ? counted : quantity),
                note: note.trim(),
            });
            this.saving = false;
            if (!data) {
                this.serverErrors = errors;
                this.toast(message, 'error');
                return;
            }

            Object.assign(this, data);
            if (this.drawerId) this.loadHistory();
            this.adjustOpen = false;
            const p = this.item(Number(item_id));
            this.toast(`${this.fullName(p)}: ${p.stock} now in stock.`);
        },

        // ---- Helpers ----------------------------------------------------

        item(id) {
            return this.items.find((p) => p.id === id);
        },

        fullName(p) {
            return p.size ? `${p.name}, size ${p.size}` : p.name;
        },

        get productCount() {
            return new Set(this.items.map((p) => p.product_id)).size;
        },

        typeLabel(type) {
            return this.types[type]?.label ?? type;
        },

        badge(type) {
            return BADGES[this.types[type]?.tone] ?? BADGES.zinc;
        },

        tone(name) {
            return TONES[name] ?? TONES.zinc;
        },

        signed(n) {
            return n > 0 ? `+${n}` : n < 0 ? `−${Math.abs(n)}` : '0';
        },

        daysAgo(iso) {
            const start = new Date();
            start.setHours(0, 0, 0, 0);
            return Math.max(0, Math.ceil((start - new Date(iso)) / 86400000));
        },

        when(iso) {
            const d = new Date(iso);
            const time = d.toLocaleTimeString('en-PK', { hour: 'numeric', minute: '2-digit' });
            const days = this.daysAgo(iso);
            if (days === 0) return `Today, ${time}`;
            if (days === 1) return `Yesterday, ${time}`;
            return `${d.toLocaleDateString('en-PK', { day: 'numeric', month: 'short' })}, ${time}`;
        },

        ago(iso) {
            const days = this.daysAgo(iso);
            if (days === 0) return 'today';
            if (days === 1) return 'yesterday';
            return `${days} days ago`;
        },

        rs(amount) {
            return 'Rs. ' + Math.round(amount).toLocaleString('en-PK');
        },

        toast(message, type = 'success') {
            this.$store.toasts.push(message, { type });
        },
    };
}
