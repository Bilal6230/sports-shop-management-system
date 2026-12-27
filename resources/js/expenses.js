/**
 * Expenses page: expense history, add/edit and expense categories.
 *
 * The server searches and pages the list. An expense leaves the account it was
 * paid from as soon as it's saved, and comes back when it's deleted.
 */
import { rs, dayLabel, today, send, newToken } from './helpers';

const TONES = {
    emerald: 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400',
    sky: 'bg-sky-50 text-sky-600 dark:bg-sky-500/10 dark:text-sky-400',
    violet: 'bg-violet-50 text-violet-600 dark:bg-violet-500/10 dark:text-violet-400',
    rose: 'bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-400',
    amber: 'bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400',
    zinc: 'bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300',
};

export default function expensesPage({ tab, categories }) {
    return {
        tab,
        categories,
        balances: null, // Only for staff who may see them.

        rows: [],
        total: 0,
        pages: 1,
        sum: 0,
        by_category: {},
        summary: { this_month: 0, month_count: 0, last_month: 0, last_to_date: 0, today: 0, today_count: 0 },
        page: 1,
        request: 0,
        loading: true,

        search: '',
        filterCategory: '',
        filterAccount: '',
        month: '0',

        formOpen: false,
        form: null,
        touched: false,
        saving: false,
        serverError: null,
        deleteTarget: null,
        catOpen: false,
        catForm: { id: null, name: '', icon: 'tag' },
        catDelete: null,

        init() {
            this.$watch('tab', (value) => {
                const url = new URL(window.location);
                value === 'expenses' ? url.searchParams.delete('tab') : url.searchParams.set('tab', value);
                window.history.replaceState({}, '', url);
            });
            for (const key of ['search', 'filterCategory', 'filterAccount', 'month']) this.$watch(key, () => this.go(1));
            this.load();
        },

        // ---- History ----------------------------------------------------

        go(page) {
            this.page = page;
            this.load();
        },

        get filters() {
            return { search: this.search.trim(), category: this.filterCategory, account: this.filterAccount, month: this.month };
        },

        async load() {
            const request = ++this.request;
            const { data, message } = await send('GET', '/expenses/list?' + new URLSearchParams({ ...this.filters, page: this.page }));
            if (request !== this.request) return; // A newer search is already on its way.
            this.loading = false;
            if (!data) return this.toast(message, 'error');
            if (this.page > data.pages) return this.go(data.pages);
            Object.assign(this, data);
        },

        get rangeLabel() {
            if (!this.total) return 'No expenses';
            const start = (this.page - 1) * 12 + 1;
            return `${start}–${start + this.rows.length - 1} of ${this.total} · ${rs(this.sum)}`;
        },

        resetFilters() {
            this.search = '';
            this.filterCategory = '';
            this.filterAccount = '';
            this.month = 'all';
        },

        exportCsv() {
            window.location.href = '/expenses/export?' + new URLSearchParams(this.filters);
        },

        // ---- Summary ----------------------------------------------------

        // Compared with the same days of last month, in percent.
        get trend() {
            const { this_month: now, last_to_date: before } = this.summary;
            return before ? ((now - before) / before) * 100 : null;
        },

        // Spending by category for the selected month, largest first.
        get byCategory() {
            const total = Object.values(this.by_category).reduce((s, v) => s + v, 0);
            return this.categories
                .filter((c) => this.by_category[c.id])
                .map((c) => ({ ...c, amount: this.by_category[c.id], share: (this.by_category[c.id] / total) * 100 }))
                .sort((a, b) => b.amount - a.amount);
        },

        monthLabel(offset) {
            const d = new Date();
            d.setDate(1);
            d.setMonth(d.getMonth() - offset);
            return d.toLocaleDateString('en-PK', { month: 'long', year: 'numeric' });
        },

        // ---- Add / edit -------------------------------------------------

        openCreate(categoryId = '') {
            this.openForm({ id: null, token: newToken(), amount: '', category_id: categoryId, description: '', date: today(), account: 'Cash', note: '' });
        },

        openEdit(e) {
            this.openForm({ ...e, note: e.note ?? '', original: { amount: e.amount, account: e.account } });
        },

        openForm(form) {
            this.form = form;
            this.touched = false;
            this.serverError = null;
            this.formOpen = true;
        },

        // What's in the account, counting back an amount this expense already took.
        available(account) {
            const before = this.form?.original;
            return this.balances[account] + (before?.account === account ? before.amount : 0);
        },

        // Only a warning: the money was already spent, so it can always be written down.
        get tooMuch() {
            const { amount, account } = this.form ?? {};
            if (!this.balances || !(Number(amount) > this.available(account))) return null;
            return `${account} only has ${rs(this.available(account))} in the system. You can still save this. If the figure is wrong, check the starting balances in Cash Management.`;
        },

        get formErrors() {
            const f = this.form;
            const e = {};
            if (!f) return e;
            if (!Number.isInteger(Number(f.amount)) || Number(f.amount) < 1) e.amount = 'Enter the amount paid, in whole rupees.';
            if (!f.category_id) e.category_id = 'Choose a category.';
            if (!f.description.trim()) e.description = 'Say what the money was spent on.';
            if (!f.date) e.date = 'Choose the date.';
            else if (f.date > today()) e.date = 'The date can’t be in the future.';
            return e;
        },

        error(field) {
            return this.touched ? this.formErrors[field] : null;
        },

        async save() {
            this.touched = true;
            if (this.saving || Object.keys(this.formErrors).length) return;
            const f = this.form;
            const body = { amount: Number(f.amount), category_id: Number(f.category_id), description: f.description.trim(), account: f.account, spent_on: f.date, note: f.note.trim() || null };
            const data = await this.change(f.id ? 'PUT' : 'POST', f.id ? `/expenses/${f.id}` : '/expenses', f.id ? body : { ...body, token: f.token });
            if (!data) return;
            this.formOpen = false;
            this.toast(f.id ? `${data.saved.reference} updated.` : `Expense saved. ${rs(body.amount)} paid from ${body.account}.`);
        },

        askDelete(e) {
            this.serverError = null;
            this.deleteTarget = e;
        },

        async confirmDelete() {
            if (this.saving) return;
            const e = this.deleteTarget;
            if (!(await this.change('DELETE', `/expenses/${e.id}`))) return;
            this.deleteTarget = null;
            this.toast(`${e.reference} deleted. ${rs(e.amount)} is back in ${e.account}.`);
        },

        // ---- Categories -------------------------------------------------

        category(id) {
            return this.categories.find((c) => c.id === id);
        },

        openCategory(c = null) {
            this.catForm = c ? { id: c.id, name: c.name, icon: c.icon } : { id: null, name: '', icon: 'tag' };
            this.serverError = null;
            this.catOpen = true;
        },

        get categoryExists() {
            const name = this.catForm.name.trim().toLowerCase();
            return this.categories.some((c) => c.name.toLowerCase() === name && c.id !== this.catForm.id);
        },

        async saveCategory() {
            const name = this.catForm.name.trim();
            if (this.saving || !name || this.categoryExists) return;
            const { id, icon } = this.catForm;
            if (!(await this.change(id ? 'PUT' : 'POST', id ? `/expense-categories/${id}` : '/expense-categories', { name, icon }))) return;
            this.catOpen = false;
            this.toast(`Category “${name}” saved.`);
        },

        askDeleteCategory(c) {
            this.serverError = null;
            this.catDelete = c;
        },

        async deleteCategory() {
            if (this.saving) return;
            const { id, name } = this.catDelete;
            if (!(await this.change('DELETE', `/expense-categories/${id}`))) return;
            if (Number(this.filterCategory) === id) this.filterCategory = '';
            this.catDelete = null;
            this.toast(`Category “${name}” deleted.`);
        },

        // ---- Helpers ----------------------------------------------------

        // Saves, then refreshes the list. On an error the open window shows it.
        async change(method, url, body) {
            this.serverError = null;
            this.saving = true;
            const { data, message } = await send(method, url, body);
            this.saving = false;
            if (!data) {
                this.serverError = message;
                return null;
            }
            if (data.categories) this.categories = data.categories;
            this.load();
            return data;
        },

        tone(name) {
            return TONES[name] ?? TONES.zinc;
        },

        rs,
        dayLabel,

        toast(message, type = 'success') {
            this.$store.toasts.push(message, { type });
        },
    };
}
