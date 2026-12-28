/**
 * Sales History page: sales, returns and exchanges in one workspace.
 *
 * The server searches and pages the lists. A return, exchange or cancelled sale
 * is saved there too, which changes the stock, the money and the bill together.
 */
import { PAPERS, rs, when, longDate, findItems, printPage, send, newToken } from './helpers';

export default function salesPage({ tab, accounts, openAccounts, reasons, canWholesale, canOversell, paper }) {
    return {
        tab,
        accounts,
        openAccounts,
        reasons,
        paper,
        PAPERS,
        loading: true,

        // The list on screen, and the figures above it.
        rows: [],
        listed: '', // The tab these rows belong to.
        total: 0,
        pages: 1,
        sum: 0,
        summary: { today: 0, today_count: 0, week: 0, week_count: 0, refunds: 0, returns_count: 0, exchanges_count: 0 },
        page: 1,
        request: 0,

        search: '',
        range: '7d',
        filterAccount: '',
        filterStatus: '',
        rSearch: '',

        viewing: null,
        printing: null,

        // A return, or an exchange when `form.exchange` is on.
        formOpen: false,
        form: null,
        products: [],
        productQuery: '',
        touched: false,
        saving: false,
        serverError: null,

        cancelOpen: false,
        cancelReason: '',

        init() {
            this.$watch('tab', (value) => {
                const url = new URL(window.location);
                value === 'sales' ? url.searchParams.delete('tab') : url.searchParams.set('tab', value);
                window.history.replaceState({}, '', url);
                this.rows = [];
                this.listed = '';
                this.rSearch = '';
                this.loading = true;
                this.first();
            });
            for (const key of ['search', 'range', 'filterAccount', 'filterStatus', 'rSearch']) this.$watch(key, () => this.first());
            this.load();
        },

        // ---- Lists ------------------------------------------------------

        first() {
            this.page = 1;
            this.load();
        },

        go(page) {
            this.page = page;
            this.load();
        },

        get filters() {
            return { search: this.search.trim(), range: this.range, account: this.filterAccount, status: this.filterStatus };
        },

        async load() {
            const request = ++this.request;
            const query = this.tab === 'sales' ? this.filters : { search: this.rSearch.trim() };
            const { data, message } = await send('GET', '/sales/list?' + new URLSearchParams({ tab: this.tab, page: this.page, ...query }));
            if (request !== this.request) return; // A newer search is already on its way.
            this.loading = false;
            if (!data) return this.toast(message, 'error');
            if (this.page > data.pages) return this.go(data.pages);
            this.listed = this.tab;
            for (const key of ['rows', 'total', 'pages', 'sum', 'summary']) this[key] = data[key];
        },

        // Rows of another tab are never drawn while the next list is on its way.
        rowsOf(tab) {
            return this.listed === tab ? this.rows : [];
        },

        get rangeLabel() {
            if (!this.total) return this.tab === 'sales' ? 'No sales' : `No ${this.tab}`;
            const start = (this.page - 1) * 12 + 1;
            return `${start}–${start + this.rows.length - 1} of ${this.total}` + (this.tab === 'sales' ? ` · ${rs(this.sum)} on these bills` : '');
        },

        resetFilters() {
            this.search = '';
            this.range = 'all';
            this.filterAccount = '';
            this.filterStatus = '';
        },

        units(sale) {
            return this.bill(sale).reduce((s, i) => s + i.qty, 0);
        },

        // The lines of the bill itself, without goods given in an exchange.
        bill(sale) {
            return sale.items.filter((i) => !i.exchange);
        },

        names(items) {
            return items.map((i) => i.name + (i.qty > 1 ? ` × ${i.qty}` : '')).join(', ');
        },

        exportCsv() {
            window.location.href = '/sales/export?' + new URLSearchParams(this.filters);
        },

        // ---- Sale detail ------------------------------------------------

        open(sale) {
            this.viewing = sale;
        },

        async openSale(id) {
            const { data, message } = await send('GET', `/sales/${id}`);
            data ? this.open(data.sale) : this.toast(message, 'error');
        },

        left(sale) {
            return sale.status === 'cancelled' ? 0 : sale.items.reduce((s, i) => s + i.qty - i.returned, 0);
        },

        canTakeBack(sale) {
            return !sale.too_old && this.left(sale) > 0;
        },

        reprint(sale) {
            this.printing = sale;
            this.$nextTick(printPage);
        },

        // ---- Return and exchange ----------------------------------------

        async openForm(sale, exchange) {
            if (exchange && sale.price_list === 'wholesale' && !canWholesale) {
                return this.toast('This bill is at wholesale prices. Ask someone who can sell at wholesale.', 'warning');
            }
            this.form = {
                token: newToken(),
                sale,
                exchange,
                lines: sale.items.filter((i) => i.qty > i.returned).map((i) => ({ ...i, max: i.qty - i.returned, back: 0 })),
                issued: [],
                reason: '',
                damaged: false,
                account: openAccounts.includes(sale.account) ? sale.account : 'Cash',
            };
            if (this.form.lines.length === 1) this.form.lines[0].back = exchange ? 1 : this.form.lines[0].max;
            this.productQuery = '';
            this.touched = false;
            this.serverError = null;
            this.formOpen = true;

            if (!exchange) return;
            this.products = [];
            const { data, message } = await send('GET', '/sales/products');
            data ? (this.products = data.products) : this.toast(message, 'error');
        },

        // Faulty goods shouldn't be sold again, unless someone says they can.
        reasonChosen() {
            this.form.damaged = this.form.reason === 'Faulty item';
        },

        // What the customer paid for the goods coming back. The bill's discount is
        // shared by value, the same way the server does it.
        get returnedValue() {
            if (!this.form) return 0;
            const { sale, lines } = this.form;
            const paid = (value) => (sale.subtotal ? Math.round((sale.total * value) / sale.subtotal) : 0);
            const before = this.bill(sale).reduce((s, i) => s + i.returned * i.price, 0);
            const back = lines.filter((l) => !l.exchange).reduce((s, l) => s + l.back * l.price, 0);
            return paid(before + back) - paid(before) + lines.filter((l) => l.exchange).reduce((s, l) => s + l.back * l.price, 0);
        },

        get productMatches() {
            return this.form ? findItems(this.products, this.productQuery, (p) => `${p.name} ${p.code}`).slice(0, 6) : [];
        },

        listPrice(product) {
            return product[`${this.form.sale.price_list}_price`];
        },

        // Another size of the same product keeps the price the customer paid.
        startPrice(line) {
            const { sale, lines, issued } = this.form;
            const same = lines.filter((l) => l.product_id === line.product.product_id && l.back);
            const units = same.reduce((s, l) => s + l.back, 0);
            const taken = issued.filter((l) => l.product.product_id === line.product.product_id).reduce((s, l) => s + l.qty, 0);
            if (!units || units < taken) return this.listPrice(line.product);
            if (same.length === lines.filter((l) => l.back).length) return Math.round(this.returnedValue / units);
            return Math.round(same.reduce((s, l) => s + l.back * l.price * (l.exchange || !sale.subtotal ? 1 : sale.total / sale.subtotal), 0) / units);
        },

        // `typed` is the price agreed with the customer, if there is one.
        issuedPrice(line) {
            return line.typed === '' ? this.startPrice(line) : Number(line.typed);
        },

        canGive(product, units = 1) {
            return canOversell || product.stock >= units;
        },

        addIssued(product) {
            this.productQuery = '';
            const line = this.form.issued.find((l) => l.product.id === product.id);
            if (line) line.qty++;
            else this.form.issued.push({ product, qty: 1, typed: '' });
        },

        get issuedValue() {
            return this.form ? this.form.issued.reduce((s, l) => s + l.qty * this.issuedPrice(l), 0) : 0;
        },

        // Above zero the customer pays it, below zero they get it back.
        get difference() {
            return this.issuedValue - this.returnedValue;
        },

        get formErrors() {
            const e = {};
            if (!this.form) return e;
            const { lines, issued, reason, exchange } = this.form;
            if (!lines.some((l) => l.back > 0)) e.lines = 'Choose what the customer is bringing back.';
            if (!reason) e.reason = 'Choose a reason.';
            if (!exchange) return e;
            if (!issued.length) e.issued = 'Add the product the customer is taking instead.';
            else if (issued.some((l) => !Number.isInteger(this.issuedPrice(l)) || this.issuedPrice(l) < 0)) e.issued = 'Enter every price in whole rupees.';
            return e;
        },

        error(field) {
            return this.touched ? (this.formErrors[field] ?? null) : null;
        },

        async saveForm() {
            this.touched = true;
            this.serverError = null;
            if (this.saving || Object.keys(this.formErrors).length) return;

            const { token, sale, lines, issued, reason, damaged, account } = this.form;
            this.saving = true;
            const { data, message } = await send('POST', `/sales/${sale.id}/returns`, {
                token,
                reason,
                damaged,
                amount: this.difference,
                account: this.difference ? account : null,
                items: lines.filter((l) => l.back > 0).map((l) => ({ id: l.id, quantity: l.back })),
                issued: issued.map((l) => ({ size_id: l.product.id, quantity: l.qty, price: this.issuedPrice(l) })),
            });
            this.saving = false;
            if (!data) {
                this.serverError = message;
                return;
            }

            const { reference, difference, account: used } = data.saved;
            this.toast(`${reference} saved. ` + (difference > 0 ? `Customer paid ${rs(difference)} by ${used}.` : difference < 0 ? `${rs(-difference)} given back by ${used}.` : 'Even swap, no money changed hands.'));
            this.formOpen = false;
            this.changed(data.sale);
        },

        differenceLabel(difference) {
            if (difference > 0) return 'Customer pays';
            if (difference < 0) return 'Give back';
            return 'Even swap';
        },

        // ---- Cancelling -------------------------------------------------

        openCancel() {
            this.cancelReason = '';
            this.touched = false;
            this.serverError = null;
            this.cancelOpen = true;
        },

        get cancelError() {
            return this.touched && !this.cancelReason.trim() ? 'Write why you are cancelling it.' : this.serverError;
        },

        async confirmCancel() {
            this.touched = true;
            this.serverError = null;
            if (this.saving || this.cancelError) return;
            this.saving = true;
            const { data, message } = await send('PUT', `/sales/${this.viewing.id}/cancel`, { reason: this.cancelReason.trim() });
            this.saving = false;
            if (!data) {
                this.serverError = message;
                return;
            }
            this.cancelOpen = false;
            this.toast(`${data.sale.invoice} cancelled. Its goods are back in stock.` + (data.sale.total ? ` Give back ${rs(data.sale.total)} by ${data.sale.account}.` : ''));
            this.changed(data.sale);
        },

        // Show the sale as it is now, and refresh the list behind it.
        changed(sale) {
            if (this.viewing) this.viewing = sale;
            this.load();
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
