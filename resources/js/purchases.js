/**
 * Purchases page: purchase history, new purchase entry and printable invoice.
 *
 * Stage A: runs in the browser on dummy data. In Stage B saving posts to the
 * server, which writes the purchase, adds stock and takes the money out of the
 * chosen account in one transaction.
 */
import { rs, when, longDate, daysAgo, downloadCsv, inRange } from './helpers';

const PAGE_SIZE = 10;

const today = () => {
    const d = new Date();
    return [d.getFullYear(), d.getMonth() + 1, d.getDate()].map((n) => String(n).padStart(2, '0')).join('-');
};

export default function purchasesPage({ purchases, products, suppliers, balances }) {
    return {
        purchases,
        products,
        suppliers,
        balances,
        loading: true,

        search: '',
        filterSupplier: '',
        range: '90d',
        page: 1,

        viewing: null,
        formOpen: false,
        form: null,
        productQuery: '',
        touched: false,
        printing: null,

        init() {
            setTimeout(() => (this.loading = false), 450);
            for (const key of ['search', 'filterSupplier', 'range']) this.$watch(key, () => (this.page = 1));
        },

        // ---- Summary ----------------------------------------------------

        get month() {
            const now = new Date();
            const list = this.purchases.filter((p) => {
                const d = new Date(p.created_at);
                return d.getMonth() === now.getMonth() && d.getFullYear() === now.getFullYear();
            });
            return {
                total: list.reduce((s, p) => s + p.total, 0),
                count: list.length,
                units: list.reduce((s, p) => s + this.units(p), 0),
            };
        },

        get last() {
            return this.purchases[0];
        },

        // ---- History ----------------------------------------------------

        get filtered() {
            const q = this.search.trim().toLowerCase();
            return this.purchases.filter((p) => {
                if (this.filterSupplier && p.supplier !== this.filterSupplier) return false;
                if (!inRange(p.created_at, this.range)) return false;
                if (!q) return true;
                return [p.reference, p.supplier, p.supplier_invoice, ...p.items.map((i) => i.name)].some((v) => v && v.toLowerCase().includes(q));
            });
        },

        get rows() {
            return this.filtered.slice((this.page - 1) * PAGE_SIZE, this.page * PAGE_SIZE);
        },

        get pageCount() {
            return Math.max(1, Math.ceil(this.filtered.length / PAGE_SIZE));
        },

        get rangeLabel() {
            const total = this.filtered.length;
            if (!total) return 'No purchases';
            const start = (this.page - 1) * PAGE_SIZE + 1;
            return `${start}–${Math.min(start + PAGE_SIZE - 1, total)} of ${total}`;
        },

        resetFilters() {
            this.search = '';
            this.filterSupplier = '';
            this.range = 'all';
        },

        units(p) {
            return p.items.reduce((s, i) => s + i.qty, 0);
        },

        exportCsv() {
            const rows = this.filtered.flatMap((p) => p.items.map((i) => [p.reference, longDate(p.created_at), p.supplier, p.supplier_invoice ?? '', i.code, i.name, i.qty, i.cost, i.qty * i.cost, p.paid_from]));
            downloadCsv('purchases.csv', [['Reference', 'Date', 'Supplier', 'Supplier bill', 'Code', 'Product', 'Qty', 'Unit cost', 'Line total', 'Paid from'], ...rows]);
            this.toast(`Exported ${this.filtered.length} purchases.`);
        },

        // ---- New purchase -----------------------------------------------

        openCreate() {
            this.form = { supplier: '', supplier_invoice: '', date: today(), paid_from: 'Cash', note: '', items: [] };
            this.productQuery = '';
            this.touched = false;
            this.formOpen = true;
        },

        get productMatches() {
            const q = this.productQuery.trim().toLowerCase();
            if (!q) return [];
            return this.products.filter((p) => [p.name, p.code, p.barcode].some((v) => String(v).toLowerCase().includes(q))).slice(0, 6);
        },

        addProduct(p) {
            const line = this.form.items.find((i) => i.product_id === p.id);
            if (line) line.qty = Number(line.qty) + 1;
            else this.form.items.push({ product_id: p.id, name: p.name, code: p.code, stock: p.stock, last_cost: p.purchase_price, qty: 1, cost: p.purchase_price });
            this.productQuery = '';
            this.$nextTick(() => this.$refs.purchaseSearch?.focus());
        },

        removeLine(index) {
            this.form.items.splice(index, 1);
        },

        lineTotal(line) {
            return (Number(line.qty) || 0) * (Number(line.cost) || 0);
        },

        get formTotal() {
            return this.form ? this.form.items.reduce((s, l) => s + this.lineTotal(l), 0) : 0;
        },

        get formUnits() {
            return this.form ? this.form.items.reduce((s, l) => s + (Number(l.qty) || 0), 0) : 0;
        },

        get formErrors() {
            const f = this.form;
            const e = {};
            if (!f) return e;
            if (!f.supplier.trim()) e.supplier = 'Enter the supplier name.';
            if (!f.items.length) e.items = 'Add at least one product.';
            if (f.items.some((l) => !(Number(l.qty) > 0) || !Number.isInteger(Number(l.qty)))) e.items = 'Every quantity must be a whole number above zero.';
            else if (f.items.some((l) => !(Number(l.cost) > 0))) e.items = 'Every product needs a unit cost.';
            if (this.formTotal > (this.balances[f.paid_from] ?? Infinity)) e.paid_from = `${f.paid_from} has only ${rs(this.balances[f.paid_from])}. Choose another account.`;
            return e;
        },

        error(field) {
            return this.touched ? this.formErrors[field] : null;
        },

        save(andPrint = false) {
            this.touched = true;
            if (Object.keys(this.formErrors).length) return;

            const f = this.form;
            const number = Math.max(...this.purchases.map((p) => Number(p.reference.slice(4)))) + 1;
            const date = new Date(`${f.date}T${new Date().toTimeString().slice(0, 8)}`);
            const record = {
                id: Math.max(...this.purchases.map((p) => p.id)) + 1,
                reference: `PUR-${String(number).padStart(4, '0')}`,
                supplier: f.supplier.trim(),
                supplier_invoice: f.supplier_invoice.trim() || null,
                created_at: date.toISOString(),
                items: f.items.map((l) => ({ product_id: l.product_id, name: l.name, code: l.code, qty: Number(l.qty), cost: Number(l.cost) })),
                total: this.formTotal,
                paid_from: f.paid_from,
                user: 'Owner',
                note: f.note.trim() || null,
            };

            // Add the stock and take the money out of the account (local only).
            for (const line of record.items) {
                const product = this.products.find((p) => p.id === line.product_id);
                product.stock += line.qty;
                product.purchase_price = line.cost;
            }
            this.balances[f.paid_from] -= record.total;
            this.purchases.unshift(record);
            if (!this.suppliers.includes(record.supplier)) this.suppliers.push(record.supplier);

            this.formOpen = false;
            this.resetFilters();
            this.toast(`${record.reference} saved. ${this.units(record)} units added to stock, ${rs(record.total)} paid from ${record.paid_from}.`);
            if (andPrint) this.print(record);
        },

        // ---- View and print ---------------------------------------------

        view(p) {
            this.viewing = p;
        },

        print(p) {
            this.printing = p;
            this.$nextTick(() => window.print());
        },

        // ---- Helpers ----------------------------------------------------

        rs,
        when,
        longDate,
        daysAgo,

        ago(iso) {
            const days = daysAgo(iso);
            return days === 0 ? 'today' : days === 1 ? 'yesterday' : `${days} days ago`;
        },

        toast(message, type = 'success') {
            this.$store.toasts.push(message, { type });
        },
    };
}
