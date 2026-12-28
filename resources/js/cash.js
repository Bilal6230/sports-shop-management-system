/**
 * Cash Management page: what's in each account, and every transaction.
 *
 * Nothing here is typed in twice. The server reads the money straight from the
 * sales, returns, purchases, party payments and expenses. Only transfers between
 * accounts and the starting balances are entered on this page.
 */
import { rs, when, dayLabel, today, send, newToken } from './helpers';

const BADGES = {
    sale: 'bg-brand-50 text-brand-700 ring-brand-600/20 dark:bg-brand-500/10 dark:text-brand-300 dark:ring-brand-400/25',
    return: 'bg-red-50 text-red-700 ring-red-600/15 dark:bg-red-500/10 dark:text-red-300 dark:ring-red-400/25',
    exchange: 'bg-violet-50 text-violet-700 ring-violet-600/20 dark:bg-violet-500/10 dark:text-violet-300 dark:ring-violet-400/25',
    purchase: 'bg-sky-50 text-sky-700 ring-sky-600/20 dark:bg-sky-500/10 dark:text-sky-300 dark:ring-sky-400/25',
    expense: 'bg-amber-50 text-amber-800 ring-amber-600/20 dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-400/25',
    transfer: 'bg-zinc-100 text-zinc-700 ring-zinc-600/15 dark:bg-zinc-800 dark:text-zinc-300 dark:ring-zinc-400/20',
};
BADGES.bilti = BADGES.party = BADGES.purchase;

const LINKS = { sale: '/sales', return: '/sales?tab=returns', exchange: '/sales?tab=exchanges', purchase: '/purchases', bilti: '/purchases', party: '/purchases?tab=parties', expense: '/expenses' };

export default function cashPage({ account, accounts, types, balances, openings, opening_set, since }) {
    return {
        accounts,
        types,
        balances,
        openings,
        opening_set,
        since,

        rows: [],
        total: 0,
        pages: 1,
        summary: { money_in: 0, money_out: 0 },
        flows: {},
        page: 1,
        request: 0,
        loading: true,

        account,
        type: '',
        range: '7d',
        search: '',

        transferOpen: false,
        transfer: null,
        undoTarget: null,
        openingOpen: false,
        opening: null,
        touched: false,
        saving: false,
        serverError: null,

        init() {
            for (const key of ['account', 'type', 'range', 'search']) this.$watch(key, () => this.go(1));
            this.$watch('account', (value) => {
                const url = new URL(window.location);
                value ? url.searchParams.set('account', value) : url.searchParams.delete('account');
                window.history.replaceState({}, '', url);
            });
            this.load();
        },

        // ---- Balances and activity --------------------------------------

        go(page) {
            this.page = page;
            this.load();
        },

        get filters() {
            return { account: this.account, type: this.type, range: this.range, search: this.search.trim() };
        },

        async load() {
            const request = ++this.request;
            const { data, message } = await send('GET', '/cash/list?' + new URLSearchParams({ ...this.filters, page: this.page }));
            if (request !== this.request) return; // A newer search is already on its way.
            this.loading = false;
            if (!data) return this.toast(message, 'error');
            if (this.page > data.pages) return this.go(data.pages);
            Object.assign(this, data);
        },

        get balance() {
            return Object.values(this.balances).reduce((s, v) => s + v, 0);
        },

        // This account's part of all the money. An account below zero has none.
        share(key) {
            const all = Object.values(this.balances).reduce((s, v) => s + Math.max(0, v), 0);
            return all ? (Math.max(0, this.balances[key]) / all) * 100 : 0;
        },

        get belowZero() {
            return Object.keys(this.accounts).filter((key) => this.balances[key] < 0).map((key) => this.accounts[key].label);
        },

        flow(key) {
            return this.flows[key] ?? { money_in: 0, money_out: 0 };
        },

        get net() {
            return this.summary.money_in - this.summary.money_out;
        },

        get rangeLabel() {
            if (!this.total) return 'No transactions';
            const start = (this.page - 1) * 15 + 1;
            return `${start}–${start + this.rows.length - 1} of ${this.total}`;
        },

        resetFilters() {
            this.account = '';
            this.type = '';
            this.range = 'all';
            this.search = '';
        },

        badge(type) {
            return BADGES[type];
        },

        link(t) {
            return LINKS[t.type];
        },

        // The time is only known when it was typed in on the day itself.
        date(t) {
            return t.time ? when(t.time) : dayLabel(t.day);
        },

        exportCsv() {
            window.location.href = '/cash/export?' + new URLSearchParams(this.filters);
        },

        signed(amount) {
            return (amount > 0 ? '+' : '−') + this.plain(Math.abs(amount));
        },

        plain(amount) {
            return rs(amount).replace('Rs. ', '');
        },

        // ---- Moving money between accounts ------------------------------

        openTransfer() {
            this.transfer = { token: newToken(), from_account: 'Cash', to_account: 'Bank', amount: '', moved_on: today(), note: '' };
            this.touched = false;
            this.serverError = null;
            this.transferOpen = true;
        },

        get transferErrors() {
            const t = this.transfer;
            const e = {};
            if (!t) return e;
            if (!Number.isInteger(Number(t.amount)) || Number(t.amount) < 1) e.amount = 'Enter the amount in whole rupees.';
            if (t.from_account === t.to_account) e.to_account = 'Choose two different accounts.';
            if (!t.moved_on || t.moved_on > today()) e.moved_on = 'Choose today or an earlier day.';
            return e;
        },

        error(field) {
            return this.touched ? this.transferErrors[field] : null;
        },

        async saveTransfer() {
            this.touched = true;
            this.serverError = null;
            if (this.saving || Object.keys(this.transferErrors).length) return;
            const t = this.transfer;
            const data = await this.change('POST', '/cash/transfers', { ...t, amount: Number(t.amount) });
            if (!data) return;
            this.transferOpen = false;
            this.toast(`${rs(t.amount)} moved from ${this.accounts[t.from_account].label} to ${this.accounts[t.to_account].label}.`);
        },

        askUndo(t) {
            this.serverError = null;
            this.undoTarget = t;
        },

        async undoTransfer() {
            if (this.saving) return;
            const { reference, id } = this.undoTarget;
            if (!(await this.change('PUT', `/cash/transfers/${id}/cancel`))) return;
            this.undoTarget = null;
            this.toast(`${reference} cancelled. The money is back where it was.`);
        },

        // ---- Starting balances ------------------------------------------

        // Every account has two linked fields: what it started with, and what
        // that makes it now. Whichever one is known can be typed in.
        openOpening() {
            this.opening = Object.fromEntries(
                Object.keys(this.accounts).map((key) => [key, { start: this.openings[key], now: this.balances[key], moved: this.balances[key] - this.openings[key] }]),
            );
            this.touched = false;
            this.serverError = null;
            this.openingOpen = true;
        },

        startTyped(row) {
            row.now = this.whole(row.start) ? Number(row.start) + row.moved : '';
        },

        nowTyped(row) {
            row.start = this.whole(row.now) ? Number(row.now) - row.moved : '';
        },

        whole(value) {
            return value !== '' && value !== null && Number.isInteger(Number(value));
        },

        get openingWrong() {
            return this.opening && Object.values(this.opening).some((row) => !this.whole(row.start));
        },

        async saveOpening() {
            this.touched = true;
            this.serverError = null;
            if (this.saving || this.openingWrong) return;
            const body = Object.fromEntries(Object.entries(this.opening).map(([key, row]) => [key, Number(row.start)]));
            if (!(await this.change('PUT', '/cash/opening', body))) return;
            this.openingOpen = false;
            this.toast('Starting balances saved.');
        },

        // ---- Helpers ----------------------------------------------------

        async change(method, url, body) {
            this.saving = true;
            const { data, message } = await send(method, url, body);
            this.saving = false;
            if (!data) {
                this.serverError = message;
                return null;
            }
            Object.assign(this, data);
            this.load();
            return data;
        },

        rs,
        dayLabel,

        toast(message, type = 'success') {
            this.$store.toasts.push(message, { type });
        },
    };
}
