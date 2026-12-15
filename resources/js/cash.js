/**
 * Cash Management page: recorded balance per account and every transaction.
 *
 * There is no manual cash entry. In Stage B the server writes one ledger row
 * for every sale, return, exchange, purchase and expense, and balances are the
 * sum of those rows.
 */
import { rs, when, longDate, daysAgo, downloadCsv, inRange } from './helpers';

const PAGE_SIZE = 15;

export const TYPES = {
    sale: { label: 'Sale', badge: 'bg-brand-50 text-brand-700 ring-brand-600/20 dark:bg-brand-500/10 dark:text-brand-300 dark:ring-brand-400/25' },
    return: { label: 'Refund', badge: 'bg-red-50 text-red-700 ring-red-600/15 dark:bg-red-500/10 dark:text-red-300 dark:ring-red-400/25' },
    exchange: { label: 'Exchange', badge: 'bg-violet-50 text-violet-700 ring-violet-600/20 dark:bg-violet-500/10 dark:text-violet-300 dark:ring-violet-400/25' },
    purchase: { label: 'Purchase', badge: 'bg-sky-50 text-sky-700 ring-sky-600/20 dark:bg-sky-500/10 dark:text-sky-300 dark:ring-sky-400/25' },
    expense: { label: 'Expense', badge: 'bg-amber-50 text-amber-800 ring-amber-600/20 dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-400/25' },
};

const LINKS = { sale: '/sales', return: '/sales?tab=returns', exchange: '/sales?tab=exchanges', purchase: '/purchases', expense: '/expenses' };

export default function cashPage({ transactions, balances, opening, accounts, since, account }) {
    return {
        transactions,
        balances,
        opening,
        accounts,
        since,
        types: TYPES,
        loading: true,

        account,
        type: '',
        range: '7d',
        search: '',
        page: 1,

        init() {
            setTimeout(() => (this.loading = false), 450);
            for (const key of ['account', 'type', 'range', 'search']) this.$watch(key, () => (this.page = 1));
            this.$watch('account', (value) => {
                const url = new URL(window.location);
                value ? url.searchParams.set('account', value) : url.searchParams.delete('account');
                window.history.replaceState({}, '', url);
            });
        },

        get total() {
            return Object.values(this.balances).reduce((s, v) => s + v, 0);
        },

        // Money in and out per account over the selected range.
        flow(key) {
            const list = this.transactions.filter((t) => t.account === key && inRange(t.created_at, this.range));
            return {
                in: list.filter((t) => t.amount > 0).reduce((s, t) => s + t.amount, 0),
                out: list.filter((t) => t.amount < 0).reduce((s, t) => s - t.amount, 0),
            };
        },

        get filtered() {
            const q = this.search.trim().toLowerCase();
            return this.transactions.filter((t) => {
                if (this.account && t.account !== this.account) return false;
                if (this.type && t.type !== this.type) return false;
                if (!inRange(t.created_at, this.range)) return false;
                return !q || [t.reference, t.description].some((v) => v.toLowerCase().includes(q));
            });
        },

        get summary() {
            const list = this.filtered;
            const moneyIn = list.filter((t) => t.amount > 0).reduce((s, t) => s + t.amount, 0);
            const moneyOut = list.filter((t) => t.amount < 0).reduce((s, t) => s - t.amount, 0);
            return { in: moneyIn, out: moneyOut, net: moneyIn - moneyOut };
        },

        get rows() {
            return this.filtered.slice((this.page - 1) * PAGE_SIZE, this.page * PAGE_SIZE);
        },

        get pageCount() {
            return Math.max(1, Math.ceil(this.filtered.length / PAGE_SIZE));
        },

        get rangeLabel() {
            const total = this.filtered.length;
            if (!total) return 'No transactions';
            const start = (this.page - 1) * PAGE_SIZE + 1;
            return `${start}–${Math.min(start + PAGE_SIZE - 1, total)} of ${total}`;
        },

        resetFilters() {
            this.account = '';
            this.type = '';
            this.range = 'all';
            this.search = '';
        },

        link(t) {
            return LINKS[t.type];
        },

        exportCsv() {
            const rows = this.filtered.map((t) => [longDate(t.created_at), TYPES[t.type].label, t.reference, t.description, this.accounts[t.account].label, t.amount, t.balance_after]);
            downloadCsv('cash-transactions.csv', [['Date', 'Activity', 'Reference', 'Description', 'Account', 'Amount', 'Balance after'], ...rows]);
            this.toast(`Exported ${rows.length} transactions.`);
        },

        signed(amount) {
            return (amount > 0 ? '+' : '−') + rs(Math.abs(amount)).replace('Rs. ', '');
        },

        rs,
        when,
        longDate,
        daysAgo,

        toast(message, type = 'success') {
            this.$store.toasts.push(message, { type });
        },
    };
}
