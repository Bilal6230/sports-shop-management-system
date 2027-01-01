/**
 * Purchases page: purchase history, new purchases with their bilti (freight),
 * goods sent back, and the khata of every party the shop buys from.
 *
 * Everything is saved on the server, which changes the stock, the average cost
 * and the khata together and answers with the fresh lists.
 */
import { rs, daysAgo, downloadCsv, findItems, inRange, newToken, printPage, send, today } from './helpers';

const PAGE_SIZE = 10;

const isWhole = (value, min) => String(value).trim() !== '' && Number.isInteger(Number(value)) && Number(value) >= min;

export default function purchasesPage({ purchases, products, suppliers, tab }) {
    return {
        tab,
        purchases,
        products,
        suppliers,
        saving: false,
        serverErrors: {},

        // Purchases tab
        search: '',
        filterSupplier: '',
        range: '90d',
        page: 1,
        viewOpen: false,
        viewing: null,

        // New purchase
        formOpen: false,
        form: null,
        productQuery: '',
        touched: false,

        // Goods sent back
        returnOpen: false,
        ret: null,

        // Parties tab
        partySearch: '',
        partyFilter: '',
        khataOpen: false,
        khataId: null,
        khata: null,
        partyOpen: false,
        party: null,
        payOpen: false,
        payment: null,

        // Cancelling a purchase, return or payment
        cancelOpen: false,
        cancelling: null,

        printing: null,

        init() {
            for (const key of ['search', 'filterSupplier', 'range']) this.$watch(key, () => (this.page = 1));
            this.$watch('tab', (value) => {
                const url = new URL(window.location);
                value === 'purchases' ? url.searchParams.delete('tab') : url.searchParams.set('tab', value);
                window.history.replaceState({}, '', url);
            });
            // Popups opened from a khata go back to it when they close.
            for (const key of ['payOpen', 'partyOpen', 'cancelOpen']) this.$watch(key, (open) => ! open && this.khataId && this.openKhata(this.khataId));
        },

        // Saves, then swaps in the fresh lists. Returns the answer, or null when nothing was saved.
        async submit(method, url, body = {}) {
            if (this.saving) return null;
            this.saving = true;
            this.serverErrors = {};
            const { data, errors, message } = await send(method, url, body);
            this.saving = false;
            if (!data) {
                this.serverErrors = errors;
                this.toast(message, 'error');
                return null;
            }
            for (const key of ['purchases', 'products', 'suppliers']) this[key] = data[key];
            return data;
        },

        // ---- Summary ----------------------------------------------------

        get month() {
            const now = new Date();
            const list = this.purchases.filter((p) => {
                const d = new Date(p.date);
                return !p.cancelled && d.getMonth() === now.getMonth() && d.getFullYear() === now.getFullYear();
            });
            const sum = (value) => list.reduce((s, p) => s + value(p), 0);
            return { goods: sum((p) => p.goods_total), bilti: sum((p) => p.bilti), units: sum((p) => this.units(p)), count: list.length };
        },

        get owed() {
            const owed = this.suppliers.filter((s) => s.balance > 0);
            return { total: owed.reduce((s, p) => s + p.balance, 0), count: owed.length };
        },

        // ---- History ----------------------------------------------------

        get filtered() {
            const q = this.search.trim().toLowerCase();
            return this.purchases.filter((p) => {
                if (this.filterSupplier && p.supplier_id !== Number(this.filterSupplier)) return false;
                if (!inRange(p.date, this.range)) return false;
                if (!q) return true;
                return [p.reference, p.supplier, p.supplier_invoice, p.bilti_number, ...p.items.map((i) => i.name)].some((v) => v && v.toLowerCase().includes(q));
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
            return p.items.reduce((s, i) => s + i.quantity, 0);
        },

        onKhata(p) {
            return p.bill_total - p.paid;
        },

        biltiFrom(p) {
            return p.bilti_paid_from === 'Party' ? 'on the party’s bill' : `paid from ${p.bilti_paid_from}`;
        },

        exportCsv() {
            if (this.tab === 'parties') {
                downloadCsv('party-khata.csv', [['Party', 'Phone', 'Address', 'Total bills', 'Balance (we owe)'], ...this.filteredParties.map((s) => [s.name, s.phone, s.address, s.billed, s.balance])]);
                this.toast(`Exported ${this.filteredParties.length} parties.`);
                return;
            }
            const list = this.filtered.filter((p) => !p.cancelled);
            const rows = list.flatMap((p) =>
                p.items.map((i) => [p.reference, this.day(p.date), p.supplier, p.supplier_invoice, i.code, i.name, i.quantity, i.returned, i.unit_cost, (i.quantity * i.unit_cost).toFixed(2), (i.quantity * (i.landed_cost - i.unit_cost)).toFixed(2), i.landed_cost]),
            );
            downloadCsv('purchases.csv', [['Reference', 'Date', 'Party', 'Party bill', 'Code', 'Product', 'Qty', 'Returned', 'Unit cost', 'Line total', 'Bilti kharcha', 'Unit cost with bilti'], ...rows]);
            this.toast(`Exported ${list.length} purchases.`);
        },

        view(p) {
            this.viewing = p;
            this.viewOpen = true;
        },

        // ---- New purchase -----------------------------------------------

        openCreate(supplier = '') {
            this.form = { token: newToken(), supplier, supplier_invoice: '', date: today(), items: [], bilti: '', bilti_number: '', bilti_paid_from: 'Cash', pay: 'full', part: '', paid_from: 'Cash', note: '' };
            this.productQuery = '';
            this.touched = false;
            this.serverErrors = {};
            this.formOpen = true;
        },

        // The party this name belongs to, if it already has a khata.
        get formParty() {
            const name = this.form?.supplier.trim().toLowerCase();
            return name ? this.suppliers.find((s) => s.name.toLowerCase() === name) : null;
        },

        get productMatches() {
            return findItems(this.products, this.productQuery, (p) => `${p.name} ${p.code}`);
        },

        addProduct(p) {
            const line = this.form.items.find((i) => i.size_id === p.id);
            // Another size of a product already on the bill most likely has the same price.
            const cost = this.form.items.find((i) => i.product_id === p.product_id)?.cost ?? p.last_cost;
            if (line) line.qty = Number(line.qty) + 1;
            else this.form.items.push({ size_id: p.id, product_id: p.product_id, name: p.name, code: p.code, stock: p.stock, last_cost: p.last_cost, retail_price: p.retail_price, qty: 1, cost });
            this.productQuery = '';
            this.$nextTick(() => this.$refs.purchaseSearch?.focus());
        },

        removeLine(index) {
            this.form.items.splice(index, 1);
        },

        lineTotal(line) {
            return (Number(line.qty) || 0) * (Number(line.cost) || 0);
        },

        // Bilti is split by value, the same way the server does it.
        costWithBilti(line) {
            const goods = this.form.items.reduce((s, l) => s + this.lineTotal(l), 0);
            const cost = Number(line.cost) || 0;
            return goods ? cost + (this.formTotals.bilti * cost) / goods : cost;
        },

        get formTotals() {
            const f = this.form;
            if (!f) return { goods: 0, units: 0, bilti: 0, bill: 0, paid: 0, khata: 0 };
            const goods = Math.round(f.items.reduce((s, l) => s + this.lineTotal(l), 0));
            const bilti = Number(f.bilti) || 0;
            const bill = goods + (f.bilti_paid_from === 'Party' ? bilti : 0);
            const paid = { full: bill, part: Number(f.part) || 0, khata: 0 }[f.pay];
            return { goods, bilti, bill, paid, khata: bill - paid, units: f.items.reduce((s, l) => s + (Number(l.qty) || 0), 0) };
        },

        get formErrors() {
            const f = this.form;
            const e = {};
            if (!f) return e;
            if (!f.supplier.trim()) e.supplier = 'Enter the party’s name.';
            if (!f.date || f.date > today()) e.received_on = 'Enter the day the goods arrived.';
            if (!f.items.length) e.items = 'Add at least one product.';
            else if (f.items.some((l) => !isWhole(l.qty, 1))) e.items = 'Every quantity must be a whole number above zero.';
            else if (f.items.some((l) => !(Number(l.cost) > 0))) e.items = 'Every product needs a unit cost.';
            if (f.bilti !== '' && !isWhole(f.bilti, 0)) e.bilti = 'Enter the bilti in whole rupees.';
            if (f.pay === 'part') {
                if (!isWhole(f.part, 1)) e.paid = 'Enter the amount you paid.';
                else if (Number(f.part) > this.formTotals.bill) e.paid = `This is more than the bill of ${rs(this.formTotals.bill)}.`;
            }
            return e;
        },

        error(field) {
            return this.touched ? (this.formErrors[field] ?? this.serverErrors[field] ?? null) : null;
        },

        async save(andPrint = false) {
            this.touched = true;
            if (Object.keys(this.formErrors).length) {
                this.toast(Object.values(this.formErrors)[0], 'error');
                return;
            }

            const f = this.form;
            const { bilti, paid } = this.formTotals;
            const data = await this.submit('POST', '/purchases', {
                token: f.token,
                supplier: f.supplier.trim(),
                supplier_invoice: f.supplier_invoice.trim(),
                received_on: f.date,
                items: f.items.map((l) => ({ size_id: l.size_id, quantity: Number(l.qty), unit_cost: Number(l.cost) })),
                bilti,
                bilti_number: bilti ? f.bilti_number.trim() : null,
                bilti_paid_from: bilti ? f.bilti_paid_from : null,
                paid,
                paid_from: paid ? f.paid_from : null,
                note: f.note.trim(),
            });
            if (!data) return;

            this.formOpen = false;
            this.resetFilters();
            const saved = this.purchases.find((p) => p.id === data.saved_id);
            this.toast(`${saved.reference} saved. ${this.units(saved)} units added to stock${this.onKhata(saved) ? `, ${rs(this.onKhata(saved))} on ${saved.supplier}’s khata` : ''}.`);
            if (andPrint) this.print('purchase', saved);
        },

        // ---- Goods sent back --------------------------------------------

        canReturn(p) {
            return p && !p.cancelled && p.items.some((i) => i.quantity > i.returned);
        },

        openReturn(p) {
            this.ret = {
                token: newToken(),
                purchase: p,
                date: today(),
                refund_to: '',
                note: '',
                lines: p.items.filter((i) => i.quantity > i.returned).map((i) => ({ ...i, left: i.quantity - i.returned, max: Math.min(i.quantity - i.returned, i.stock), qty: 0 })),
            };
            this.touched = false;
            this.serverErrors = {};
            this.viewOpen = false;
            this.returnOpen = true;
        },

        get returnTotal() {
            return this.ret ? this.ret.lines.reduce((s, l) => s + (Number(l.qty) || 0) * l.unit_cost, 0) : 0;
        },

        get returnErrors() {
            const e = {};
            if (!this.ret) return e;
            const wrong = this.ret.lines.find((l) => !isWhole(l.qty || 0, 0) || Number(l.qty) > l.max);
            if (wrong) e.items = `${wrong.name}: you can return up to ${wrong.max}.`;
            else if (!this.ret.lines.some((l) => Number(l.qty) > 0)) e.items = 'Enter how many units go back.';
            if (!this.ret.date || this.ret.date > today() || this.ret.date < this.ret.purchase.date.slice(0, 10)) e.returned_on = 'Choose a day after the goods arrived, up to today.';
            return e;
        },

        returnError(field) {
            return this.touched ? (this.returnErrors[field] ?? this.serverErrors[field] ?? null) : null;
        },

        async saveReturn() {
            this.touched = true;
            if (Object.keys(this.returnErrors).length) return;
            const { token, purchase, date, refund_to, note, lines } = this.ret;
            const total = this.returnTotal;
            const saved = await this.submit('POST', `/purchases/${purchase.id}/returns`, {
                token,
                returned_on: date,
                refund_to: refund_to || null,
                note: note.trim(),
                items: lines.filter((l) => Number(l.qty) > 0).map((l) => ({ id: l.id, quantity: Number(l.qty) })),
            });
            if (!saved) return;
            this.returnOpen = false;
            this.toast(refund_to ? `Return saved. ${rs(total)} received in ${refund_to}.` : `Return saved. ${rs(total)} taken off ${purchase.supplier}’s khata.`);
        },

        // ---- Party khata ------------------------------------------------

        get filteredParties() {
            const q = this.partySearch.trim().toLowerCase();
            return this.suppliers.filter((s) => {
                if (this.partyFilter === 'owe' && s.balance <= 0) return false;
                if (this.partyFilter === 'advance' && s.balance >= 0) return false;
                return !q || [s.name, s.phone, s.address].some((v) => v && v.toLowerCase().includes(q));
            });
        },

        balanceLabel(balance) {
            return balance > 0 ? 'We owe' : balance < 0 ? 'They owe us' : 'Clear';
        },

        supplier(id) {
            return this.suppliers.find((s) => s.id === id);
        },

        async openKhata(id) {
            if (this.khataId !== id) this.khata = null;
            this.khataId = id;
            this.khataOpen = true;
            const { data, message } = await send('GET', `/suppliers/${id}/khata`);
            if (this.khataId !== id) return;
            data ? (this.khata = data.khata) : this.toast(message, 'error');
        },

        get khataParty() {
            return this.khataId ? this.supplier(this.khataId) : null;
        },

        // Closes the khata but remembers it, so it opens again after the popup.
        leaveKhata() {
            this.khataId = this.khataOpen ? this.khataId : null;
            this.khataOpen = false;
        },

        openParty(s = null) {
            this.leaveKhata();
            this.party = s
                ? { id: s.id, name: s.name, phone: s.phone ?? '', address: s.address ?? '', opening: Math.abs(s.opening_balance) || '', owes: s.opening_balance < 0 ? 'them' : 'us' }
                : { id: null, name: '', phone: '', address: '', opening: '', owes: 'us' };
            this.touched = false;
            this.serverErrors = {};
            this.partyOpen = true;
        },

        get partyErrors() {
            const e = {};
            if (!this.party) return e;
            if (!this.party.name.trim()) e.name = 'Enter the party’s name.';
            if (this.party.opening !== '' && !isWhole(this.party.opening, 0)) e.opening_balance = 'Enter the old balance in whole rupees.';
            return e;
        },

        partyError(field) {
            return this.touched ? (this.partyErrors[field] ?? this.serverErrors[field] ?? null) : null;
        },

        async saveParty() {
            this.touched = true;
            if (Object.keys(this.partyErrors).length) return;
            const { id, name, phone, address, opening, owes } = this.party;
            const body = { name: name.trim(), phone: phone.trim(), address: address.trim(), opening_balance: (Number(opening) || 0) * (owes === 'them' ? -1 : 1) };
            if (!(await this.submit(id ? 'PUT' : 'POST', id ? `/suppliers/${id}` : '/suppliers', body))) return;
            this.partyOpen = false;
            this.toast(`${body.name} saved.`);
        },

        async deleteParty(s) {
            if (await this.submit('DELETE', `/suppliers/${s.id}`)) this.toast(`${s.name} deleted.`);
        },

        openPay(s) {
            this.leaveKhata();
            this.payment = { token: newToken(), party: s, direction: s.balance < 0 ? 'received' : 'paid', amount: Math.abs(s.balance) || '', account: 'Cash', date: today(), note: '' };
            this.touched = false;
            this.serverErrors = {};
            this.payOpen = true;
        },

        get balanceAfterPayment() {
            const { party, direction, amount } = this.payment;
            return party.balance + (Number(amount) || 0) * (direction === 'paid' ? -1 : 1);
        },

        get paymentErrors() {
            const e = {};
            if (!this.payment) return e;
            if (!isWhole(this.payment.amount, 1)) e.amount = 'Enter the amount in whole rupees.';
            if (!this.payment.date || this.payment.date > today()) e.paid_on = 'Choose the day of the payment.';
            return e;
        },

        paymentError(field) {
            return this.touched ? (this.paymentErrors[field] ?? this.serverErrors[field] ?? null) : null;
        },

        async savePayment() {
            this.touched = true;
            if (Object.keys(this.paymentErrors).length) return;
            const { token, party, direction, amount, account, date, note } = this.payment;
            const saved = await this.submit('POST', `/suppliers/${party.id}/payments`, { token, direction, amount: Number(amount), account, paid_on: date, note: note.trim() });
            if (!saved) return;
            this.payOpen = false;
            this.toast(direction === 'paid' ? `${rs(amount)} paid to ${party.name}.` : `${rs(amount)} received from ${party.name}.`);
        },

        // ---- Cancelling -------------------------------------------------

        openCancel(kind, record) {
            this.leaveKhata();
            this.viewOpen = false;
            this.cancelling = {
                kind,
                record,
                reason: '',
                url: { purchase: `/purchases/${record.id}/cancel`, return: `/supplier-returns/${record.id}/cancel`, payment: `/supplier-payments/${record.id}/cancel` }[kind],
                text: {
                    purchase: 'The goods go out of stock again, the cost goes back to what it was, and the bill and its payment leave the khata.',
                    return: 'The goods go back into stock, and the amount goes back on the khata.',
                    payment: 'The amount goes back on the khata.',
                }[kind],
            };
            this.touched = false;
            this.serverErrors = {};
            this.cancelOpen = true;
        },

        get cancelError() {
            if (!this.touched) return null;
            if (this.cancelling.kind === 'purchase' && !this.cancelling.reason.trim()) return 'Write why you are cancelling it.';
            return Object.values(this.serverErrors)[0] ?? null;
        },

        async confirmCancel() {
            this.serverErrors = {};
            this.touched = true;
            if (this.cancelError) return;
            const { url, reason, record } = this.cancelling;
            if (!(await this.submit('PUT', url, { reason: reason.trim() }))) return;
            this.cancelOpen = false;
            this.toast(`${record.reference} cancelled.`);
        },

        // ---- Print and helpers ------------------------------------------

        print(kind, record) {
            this.printing = { kind, record };
            this.$nextTick(printPage);
        },

        rs,

        // A unit cost, with paisa only when there are any.
        cost(amount) {
            const value = Number(Number(amount).toFixed(2));
            const digits = Number.isInteger(value) ? 0 : 2;
            return 'Rs. ' + value.toLocaleString('en-PK', { minimumFractionDigits: digits, maximumFractionDigits: digits });
        },

        day(iso) {
            return new Date(iso).toLocaleDateString('en-PK', { day: 'numeric', month: 'short', year: 'numeric' });
        },

        ago(iso) {
            const days = daysAgo(iso);
            return days === 0 ? 'Today' : days === 1 ? 'Yesterday' : `${days} days ago`;
        },

        toast(message, type = 'success') {
            this.$store.toasts.push(message, { type });
        },
    };
}
