/**
 * Expenses page: expense history, add/edit and expense categories.
 *
 * Stage A: runs in the browser on dummy data. In Stage B saving posts to the
 * server, which records the expense and takes the money out of the chosen
 * account in one transaction.
 */
import { rs, when, longDate, downloadCsv } from './helpers';

const PAGE_SIZE = 12;

const TONES = {
    emerald: 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400',
    sky: 'bg-sky-50 text-sky-600 dark:bg-sky-500/10 dark:text-sky-400',
    violet: 'bg-violet-50 text-violet-600 dark:bg-violet-500/10 dark:text-violet-400',
    rose: 'bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-400',
    amber: 'bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400',
    zinc: 'bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300',
};

const ACCOUNTS = ['Cash', 'Bank', 'JazzCash', 'Easypaisa'];

const localDate = (d = new Date()) => [d.getFullYear(), d.getMonth() + 1, d.getDate()].map((n) => String(n).padStart(2, '0')).join('-');

// Month offset from the current month: 0 = this month, 1 = last month.
const monthsAgo = (iso) => {
    const d = new Date(iso);
    const now = new Date();
    return (now.getFullYear() - d.getFullYear()) * 12 + now.getMonth() - d.getMonth();
};

export default function expensesPage({ expenses, categories, balances, tab }) {
    return {
        tab,
        expenses,
        categories,
        balances,
        accounts: ACCOUNTS,
        loading: true,

        search: '',
        filterCategory: '',
        filterAccount: '',
        month: '0',
        page: 1,

        formOpen: false,
        form: null,
        touched: false,
        deleteTarget: null,
        catOpen: false,
        catForm: { id: null, name: '', icon: 'tag', tone: 'zinc' },
        catDelete: null,

        init() {
            setTimeout(() => (this.loading = false), 450);
            this.$watch('tab', (value) => {
                const url = new URL(window.location);
                value === 'expenses' ? url.searchParams.delete('tab') : url.searchParams.set('tab', value);
                window.history.replaceState({}, '', url);
            });
            for (const key of ['search', 'filterCategory', 'filterAccount', 'month']) this.$watch(key, () => (this.page = 1));
        },

        // ---- Summary ----------------------------------------------------

        inMonth(offset) {
            return this.expenses.filter((e) => monthsAgo(e.created_at) === offset);
        },

        sum(list) {
            return list.reduce((s, e) => s + Number(e.amount), 0);
        },

        get summary() {
            const now = new Date();
            const day = now.getDate();
            const thisMonth = this.sum(this.inMonth(0));
            // Compare with the same days of last month, so early-month figures aren't misleading.
            const lastToDate = this.sum(this.inMonth(1).filter((e) => new Date(e.created_at).getDate() <= day));
            const today = this.expenses.filter((e) => localDate(new Date(e.created_at)) === localDate());
            return {
                thisMonth,
                lastMonth: this.sum(this.inMonth(1)),
                change: lastToDate ? ((thisMonth - lastToDate) / lastToDate) * 100 : null,
                today: this.sum(today),
                todayCount: today.length,
                monthCount: this.inMonth(0).length,
            };
        },

        // Spending by category for the selected month, largest first.
        get byCategory() {
            const list = this.month === 'all' ? this.expenses : this.inMonth(Number(this.month));
            const total = this.sum(list) || 1;
            return this.categories
                .map((c) => {
                    const amount = this.sum(list.filter((e) => e.category_id === c.id));
                    return { ...c, amount, share: (amount / total) * 100 };
                })
                .filter((c) => c.amount > 0)
                .sort((a, b) => b.amount - a.amount);
        },

        monthLabel(offset) {
            const d = new Date();
            d.setDate(1);
            d.setMonth(d.getMonth() - offset);
            return d.toLocaleDateString('en-PK', { month: 'long', year: 'numeric' });
        },

        // ---- History ----------------------------------------------------

        get filtered() {
            const q = this.search.trim().toLowerCase();
            return this.expenses.filter((e) => {
                if (this.month !== 'all' && monthsAgo(e.created_at) !== Number(this.month)) return false;
                if (this.filterCategory && e.category_id !== Number(this.filterCategory)) return false;
                if (this.filterAccount && e.paid_from !== this.filterAccount) return false;
                if (!q) return true;
                return [e.description, e.reference, e.note, this.category(e.category_id)?.name].some((v) => v && v.toLowerCase().includes(q));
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
            if (!total) return 'No expenses';
            const start = (this.page - 1) * PAGE_SIZE + 1;
            return `${start}–${Math.min(start + PAGE_SIZE - 1, total)} of ${total} · ${rs(this.sum(this.filtered))}`;
        },

        resetFilters() {
            this.search = '';
            this.filterCategory = '';
            this.filterAccount = '';
            this.month = 'all';
        },

        exportCsv() {
            const rows = this.filtered.map((e) => [e.reference, longDate(e.created_at), this.category(e.category_id)?.name, e.description, e.amount, e.paid_from, e.user, e.note ?? '']);
            downloadCsv('expenses.csv', [['Reference', 'Date', 'Category', 'Description', 'Amount', 'Paid from', 'By', 'Note'], ...rows]);
            this.toast(`Exported ${rows.length} expenses.`);
        },

        // ---- Add / edit -------------------------------------------------

        openCreate(categoryId = '') {
            this.form = { id: null, amount: '', category_id: categoryId, description: '', date: localDate(), paid_from: 'Cash', note: '' };
            this.touched = false;
            this.formOpen = true;
        },

        openEdit(e) {
            this.form = { ...e, date: localDate(new Date(e.created_at)), note: e.note ?? '', original: e.amount, original_from: e.paid_from };
            this.touched = false;
            this.formOpen = true;
        },

        // What the chosen account can cover, counting back an amount already taken by this expense.
        available(account) {
            const f = this.form;
            return this.balances[account] + (f?.id && f.original_from === account ? f.original : 0);
        },

        get formErrors() {
            const f = this.form;
            const e = {};
            if (!f) return e;
            if (!(Number(f.amount) > 0)) e.amount = 'Enter the amount paid.';
            else if (Number(f.amount) > this.available(f.paid_from)) e.paid_from = `${f.paid_from} has only ${rs(this.available(f.paid_from))}.`;
            if (!f.category_id) e.category_id = 'Choose a category.';
            if (!f.description.trim()) e.description = 'Say what the money was spent on.';
            if (!f.date) e.date = 'Choose the date.';
            else if (f.date > localDate()) e.date = 'The date cannot be in the future.';
            return e;
        },

        error(field) {
            return this.touched ? this.formErrors[field] : null;
        },

        save() {
            this.touched = true;
            if (Object.keys(this.formErrors).length) return;

            const f = this.form;
            const amount = Math.round(Number(f.amount));
            const time = f.date === localDate() ? new Date() : new Date(`${f.date}T12:00:00`);
            const record = {
                category_id: Number(f.category_id),
                description: f.description.trim(),
                amount,
                paid_from: f.paid_from,
                created_at: time.toISOString(),
                note: f.note.trim() || null,
            };

            if (f.id) {
                const existing = this.expenses.find((x) => x.id === f.id);
                this.balances[existing.paid_from] += existing.amount;
                Object.assign(existing, record);
                this.toast(`${existing.reference} updated.`);
            } else {
                const id = Math.max(...this.expenses.map((x) => x.id)) + 1;
                this.expenses.unshift({ id, reference: `EXP-${String(id + 100).padStart(4, '0')}`, user: 'Owner', ...record });
                this.expenses.sort((a, b) => b.created_at.localeCompare(a.created_at));
                this.toast(`Expense saved. ${rs(amount)} paid from ${record.paid_from}.`);
            }
            this.balances[record.paid_from] -= amount;
            this.formOpen = false;
        },

        confirmDelete() {
            const e = this.deleteTarget;
            this.balances[e.paid_from] += e.amount;
            this.expenses = this.expenses.filter((x) => x.id !== e.id);
            this.toast(`${e.reference} deleted. ${rs(e.amount)} returned to ${e.paid_from}.`);
            this.deleteTarget = null;
        },

        // ---- Categories -------------------------------------------------

        category(id) {
            return this.categories.find((c) => c.id === id);
        },

        countIn(id) {
            return this.expenses.filter((e) => e.category_id === id).length;
        },

        openCategory(c = null) {
            this.catForm = c ? { ...c } : { id: null, name: '', icon: 'tag', tone: 'zinc' };
            this.catOpen = true;
        },

        get categoryExists() {
            const name = this.catForm.name.trim().toLowerCase();
            return this.categories.some((c) => c.name.toLowerCase() === name && c.id !== this.catForm.id);
        },

        saveCategory() {
            const name = this.catForm.name.trim();
            if (!name || this.categoryExists) return;
            if (this.catForm.id) Object.assign(this.category(this.catForm.id), { ...this.catForm, name });
            else this.categories.push({ ...this.catForm, name, id: Math.max(...this.categories.map((c) => c.id)) + 1 });
            this.toast(`Category “${name}” saved.`);
            this.catOpen = false;
        },

        deleteCategory() {
            const c = this.catDelete;
            this.categories = this.categories.filter((x) => x.id !== c.id);
            this.toast(`Category “${c.name}” deleted.`);
            this.catDelete = null;
        },

        // ---- Helpers ----------------------------------------------------

        tone(name) {
            return TONES[name] ?? TONES.zinc;
        },

        rs,
        when,
        longDate,

        toast(message, type = 'success') {
            this.$store.toasts.push(message, { type });
        },
    };
}
