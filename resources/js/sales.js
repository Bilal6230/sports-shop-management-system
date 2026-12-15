/**
 * Sales History page: sales, returns and exchanges in one workspace.
 *
 * Stage A: runs in the browser on dummy data. In Stage B a return or exchange
 * posts to the server, which updates stock, cash and profit in one transaction
 * against the original invoice.
 */
import { rs, when, longDate, daysAgo, downloadCsv, inRange } from './helpers';

const PAGE_SIZE = 12;

const STATUS = {
    completed: { label: 'Completed', tone: 'brand' },
    partial: { label: 'Part returned', tone: 'amber' },
    returned: { label: 'Returned', tone: 'red' },
    exchanged: { label: 'Exchanged', tone: 'violet' },
};

export const RETURN_REASONS = ['Wrong size', 'Faulty item', 'Customer changed mind', 'Bought by mistake', 'Other'];

export default function salesPage({ sales, returns, exchanges, products, methods, tab }) {
    return {
        tab,
        sales,
        returns,
        exchanges,
        products,
        methods,
        reasons: RETURN_REASONS,
        statuses: STATUS,
        loading: true,

        search: '',
        range: '7d',
        filterMethod: '',
        filterStatus: '',
        page: 1,
        rSearch: '',

        viewingId: null,
        printing: null,

        returnOpen: false,
        ret: null,
        exchangeOpen: false,
        exc: null,
        productQuery: '',
        touched: false,

        init() {
            setTimeout(() => (this.loading = false), 450);
            this.$watch('tab', (value) => {
                const url = new URL(window.location);
                value === 'sales' ? url.searchParams.delete('tab') : url.searchParams.set('tab', value);
                window.history.replaceState({}, '', url);
            });
            for (const key of ['search', 'range', 'filterMethod', 'filterStatus']) this.$watch(key, () => (this.page = 1));
        },

        // ---- Summary ----------------------------------------------------

        // Net value of a sale after returns (exchanges keep the sale value).
        net(sale) {
            const refunded = this.returns.filter((r) => r.sale_id === sale.id).reduce((s, r) => s + r.refund, 0);
            return sale.total - refunded;
        },

        get totals() {
            const sum = (list) => list.reduce((s, x) => s + this.net(x), 0);
            const today = this.sales.filter((s) => daysAgo(s.created_at) === 0);
            const week = this.sales.filter((s) => daysAgo(s.created_at) < 7);
            const recentReturns = this.returns.filter((r) => daysAgo(r.created_at) < 30);
            return {
                today: sum(today),
                todayCount: today.length,
                week: sum(week),
                weekCount: week.length,
                refunds: recentReturns.reduce((s, r) => s + r.refund, 0),
                returnsCount: recentReturns.length,
                exchangesCount: this.exchanges.filter((e) => daysAgo(e.created_at) < 30).length,
            };
        },

        // ---- Sales list -------------------------------------------------

        get filtered() {
            const q = this.search.trim().toLowerCase();
            return this.sales.filter((s) => {
                if (!inRange(s.created_at, this.range)) return false;
                if (this.filterMethod && s.payment !== this.filterMethod) return false;
                if (this.filterStatus && s.status !== this.filterStatus) return false;
                if (!q) return true;
                return [s.invoice, s.cashier, ...s.items.map((i) => i.name), ...s.items.map((i) => i.code)].some((v) => v.toLowerCase().includes(q));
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
            if (!total) return 'No sales';
            const start = (this.page - 1) * PAGE_SIZE + 1;
            return `${start}–${Math.min(start + PAGE_SIZE - 1, total)} of ${total} · ${rs(this.filtered.reduce((s, x) => s + this.net(x), 0))}`;
        },

        resetFilters() {
            this.search = '';
            this.range = 'all';
            this.filterMethod = '';
            this.filterStatus = '';
        },

        units(sale) {
            return sale.items.reduce((s, i) => s + i.qty, 0);
        },

        statusLabel(status) {
            return STATUS[status].label;
        },

        exportCsv() {
            const rows = this.filtered.map((s) => [s.invoice, longDate(s.created_at), s.items.length, this.units(s), s.subtotal, s.discount, s.total, this.net(s), s.payment, s.cashier, this.statusLabel(s.status)]);
            downloadCsv('sales.csv', [['Invoice', 'Date', 'Products', 'Units', 'Subtotal', 'Discount', 'Total', 'Net after returns', 'Payment', 'Cashier', 'Status'], ...rows]);
            this.toast(`Exported ${rows.length} sales.`);
        },

        get filteredReturns() {
            const q = this.rSearch.trim().toLowerCase();
            return this.returns.filter((r) => !q || [r.reference, r.invoice, r.reason, ...r.items.map((i) => i.name)].some((v) => v.toLowerCase().includes(q)));
        },

        get filteredExchanges() {
            const q = this.rSearch.trim().toLowerCase();
            return this.exchanges.filter((e) => !q || [e.reference, e.invoice, ...e.returned.map((i) => i.name), ...e.issued.map((i) => i.name)].some((v) => v.toLowerCase().includes(q)));
        },

        // ---- Sale detail ------------------------------------------------

        get viewing() {
            return this.viewingId ? this.sales.find((s) => s.id === this.viewingId) : null;
        },

        open(saleId) {
            this.viewingId = saleId;
        },

        openInvoice(invoice) {
            const sale = this.sales.find((s) => s.invoice === invoice);
            if (sale) this.open(sale.id);
        },

        historyOf(sale) {
            return [
                ...this.returns.filter((r) => r.sale_id === sale.id).map((r) => ({ ...r, kind: 'return' })),
                ...this.exchanges.filter((e) => e.sale_id === sale.id).map((e) => ({ ...e, kind: 'exchange' })),
            ].sort((a, b) => b.created_at.localeCompare(a.created_at));
        },

        returnable(sale) {
            return sale.items.reduce((s, i) => s + i.qty - i.returned, 0);
        },

        // Share of the bill actually paid, so refunds respect the bill discount.
        ratio(sale) {
            return sale.subtotal ? sale.total / sale.subtotal : 1;
        },

        reprint(sale) {
            this.printing = sale;
            this.$nextTick(() => window.print());
        },

        // ---- Return -----------------------------------------------------

        openReturn(sale) {
            this.ret = {
                sale_id: sale.id,
                lines: sale.items.filter((i) => i.qty > i.returned).map((i) => ({ product_id: i.product_id, name: i.name, code: i.code, price: i.price, max: i.qty - i.returned, qty: 0 })),
                reason: '',
                method: sale.payment,
                note: '',
            };
            if (this.ret.lines.length === 1) this.ret.lines[0].qty = this.ret.lines[0].max;
            this.touched = false;
            this.returnOpen = true;
        },

        get returnSale() {
            return this.ret ? this.sales.find((s) => s.id === this.ret.sale_id) : null;
        },

        get refund() {
            if (!this.ret) return 0;
            return Math.round(this.ret.lines.reduce((s, l) => s + l.qty * l.price, 0) * this.ratio(this.returnSale));
        },

        get returnErrors() {
            const e = {};
            if (!this.ret) return e;
            if (!this.ret.lines.some((l) => l.qty > 0)) e.lines = 'Choose at least one item to return.';
            if (!this.ret.reason) e.reason = 'Choose a reason.';
            return e;
        },

        saveReturn() {
            this.touched = true;
            if (Object.keys(this.returnErrors).length) return;

            const sale = this.returnSale;
            const items = this.ret.lines.filter((l) => l.qty > 0).map(({ product_id, name, qty, price }) => ({ product_id, name, qty, price }));
            for (const line of items) {
                sale.items.find((i) => i.product_id === line.product_id).returned += line.qty;
                const product = this.products.find((p) => p.id === line.product_id);
                if (product) product.stock += line.qty;
            }
            sale.status = this.returnable(sale) === 0 ? 'returned' : 'partial';

            const number = Math.max(30, ...this.returns.map((r) => Number(r.reference.slice(4)))) + 1;
            this.returns.unshift({
                id: Math.max(0, ...this.returns.map((r) => r.id)) + 1,
                reference: `RET-${String(number).padStart(4, '0')}`,
                invoice: sale.invoice,
                sale_id: sale.id,
                created_at: new Date().toISOString(),
                items,
                refund: this.refund,
                method: this.ret.method,
                reason: this.ret.reason,
                user: 'Owner',
            });
            this.toast(`Return saved. ${rs(this.refund)} refunded by ${this.ret.method}, ${items.reduce((s, i) => s + i.qty, 0)} units back in stock.`);
            this.returnOpen = false;
        },

        // ---- Exchange ---------------------------------------------------

        openExchange(sale) {
            this.exc = {
                sale_id: sale.id,
                lines: sale.items.filter((i) => i.qty > i.returned).map((i) => ({ product_id: i.product_id, name: i.name, price: i.price, max: i.qty - i.returned, qty: 0 })),
                issued: [],
                method: 'Cash',
            };
            if (this.exc.lines.length === 1) this.exc.lines[0].qty = 1;
            this.productQuery = '';
            this.touched = false;
            this.exchangeOpen = true;
        },

        get exchangeSale() {
            return this.exc ? this.sales.find((s) => s.id === this.exc.sale_id) : null;
        },

        get productMatches() {
            const q = this.productQuery.trim().toLowerCase();
            if (!q) return [];
            return this.products.filter((p) => [p.name, p.code, p.barcode].some((v) => String(v).toLowerCase().includes(q))).slice(0, 6);
        },

        addIssued(p) {
            const line = this.exc.issued.find((i) => i.product_id === p.id);
            if (line) line.qty++;
            else this.exc.issued.push({ product_id: p.id, name: p.name, code: p.code, price: p.retail_price, stock: p.stock, qty: 1 });
            this.productQuery = '';
        },

        get exchangeValues() {
            if (!this.exc) return { returned: 0, issued: 0, difference: 0 };
            const returned = Math.round(this.exc.lines.reduce((s, l) => s + l.qty * l.price, 0) * this.ratio(this.exchangeSale));
            const issued = this.exc.issued.reduce((s, l) => s + l.qty * l.price, 0);
            return { returned, issued, difference: issued - returned };
        },

        get exchangeErrors() {
            const e = {};
            if (!this.exc) return e;
            if (!this.exc.lines.some((l) => l.qty > 0)) e.lines = 'Choose the item the customer is bringing back.';
            if (!this.exc.issued.length) e.issued = 'Add the product the customer is taking instead.';
            const short = this.exc.issued.find((l) => l.qty > l.stock);
            if (short) e.issued = `Only ${short.stock} of ${short.name} in stock.`;
            return e;
        },

        saveExchange() {
            this.touched = true;
            if (Object.keys(this.exchangeErrors).length) return;

            const sale = this.exchangeSale;
            const { returned: returnedValue, issued: issuedValue, difference } = this.exchangeValues;
            const returned = this.exc.lines.filter((l) => l.qty > 0).map(({ product_id, name, qty, price }) => ({ product_id, name, qty, price }));
            const issued = this.exc.issued.map(({ product_id, name, qty, price }) => ({ product_id, name, qty, price }));

            for (const line of returned) {
                sale.items.find((i) => i.product_id === line.product_id).returned += line.qty;
                const product = this.products.find((p) => p.id === line.product_id);
                if (product) product.stock += line.qty;
            }
            for (const line of issued) this.products.find((p) => p.id === line.product_id).stock -= line.qty;
            sale.status = 'exchanged';

            const number = Math.max(8, ...this.exchanges.map((x) => Number(x.reference.slice(4)))) + 1;
            this.exchanges.unshift({
                id: Math.max(0, ...this.exchanges.map((x) => x.id)) + 1,
                reference: `EXC-${String(number).padStart(4, '0')}`,
                invoice: sale.invoice,
                sale_id: sale.id,
                created_at: new Date().toISOString(),
                returned,
                issued,
                returned_value: returnedValue,
                issued_value: issuedValue,
                difference,
                method: this.exc.method,
                user: 'Owner',
            });
            this.toast(difference > 0 ? `Exchange saved. Customer paid ${rs(difference)} by ${this.exc.method}.` : difference < 0 ? `Exchange saved. ${rs(-difference)} refunded by ${this.exc.method}.` : 'Exchange saved. Even swap, no money changed hands.');
            this.exchangeOpen = false;
        },

        differenceLabel(difference) {
            if (difference > 0) return 'Customer pays';
            if (difference < 0) return 'Refund to customer';
            return 'Even exchange';
        },

        // ---- Helpers ----------------------------------------------------

        rs,
        when,
        longDate,

        toast(message, type = 'success') {
            this.$store.toasts.push(message, { type });
        },
    };
}
