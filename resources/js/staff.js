/**
 * Staff Management: staff accounts, roles & permissions, and the activity log.
 *
 * Every change is saved on the server, which checks it again and answers with
 * the fresh lists.
 */
import { when, longDate, daysAgo, downloadCsv, send } from './helpers';

const PAGE_SIZE = 15;

export const ACTIVITY_TYPES = {
    sale: { label: 'Sales', icon: 'shopping-cart', tone: 'bg-brand-50 text-brand-700 dark:bg-brand-500/10 dark:text-brand-300' },
    discount: { label: 'Discounts', icon: 'badge-percent', tone: 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300' },
    return: { label: 'Returns', icon: 'rotate-ccw', tone: 'bg-violet-50 text-violet-700 dark:bg-violet-500/10 dark:text-violet-300' },
    stock: { label: 'Stock changes', icon: 'boxes', tone: 'bg-sky-50 text-sky-700 dark:bg-sky-500/10 dark:text-sky-300' },
    product: { label: 'Products', icon: 'package', tone: 'bg-sky-50 text-sky-700 dark:bg-sky-500/10 dark:text-sky-300' },
    purchase: { label: 'Purchases', icon: 'truck', tone: 'bg-sky-50 text-sky-700 dark:bg-sky-500/10 dark:text-sky-300' },
    expense: { label: 'Expenses', icon: 'wallet', tone: 'bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-300' },
    cash: { label: 'Cash', icon: 'banknote', tone: 'bg-brand-50 text-brand-700 dark:bg-brand-500/10 dark:text-brand-300' },
    login: { label: 'Sign-ins', icon: 'log-in', tone: 'bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300' },
    security: { label: 'Security', icon: 'shield-alert', tone: 'bg-red-50 text-red-700 dark:bg-red-500/10 dark:text-red-300' },
    staff: { label: 'Staff changes', icon: 'users', tone: 'bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300' },
    settings: { label: 'Settings', icon: 'settings', tone: 'bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300' },
};

const AVATAR_TONES = [
    'bg-brand-100 text-brand-800 dark:bg-brand-500/15 dark:text-brand-200',
    'bg-sky-100 text-sky-800 dark:bg-sky-500/15 dark:text-sky-200',
    'bg-amber-100 text-amber-800 dark:bg-amber-500/15 dark:text-amber-200',
    'bg-violet-100 text-violet-800 dark:bg-violet-500/15 dark:text-violet-200',
    'bg-rose-100 text-rose-800 dark:bg-rose-500/15 dark:text-rose-200',
];

/** Rough password strength: 0 (empty) to 4 (strong). */
export function strength(password) {
    if (!password) return 0;
    let score = password.length >= 8 ? 1 : 0;
    if (password.length >= 12) score++;
    if (/[a-z]/.test(password) && /[A-Z]/.test(password)) score++;
    if (/\d/.test(password) && /[^A-Za-z0-9]/.test(password)) score++;
    return Math.max(1, Math.min(4, score));
}

export const STRENGTH_LABELS = ['', 'Weak', 'Fair', 'Good', 'Strong'];

/** A temporary password that is easy to read out at the counter. */
function temporaryPassword() {
    const words = ['Bat', 'Ball', 'Goal', 'Kit', 'Net', 'Pad', 'Run', 'Wicket', 'Racket', 'Shuttle'];
    const random = (max) => crypto.getRandomValues(new Uint32Array(1))[0] % max;
    const pick = () => words[random(words.length)];
    return `${pick()}-${pick()}-${1000 + random(9000)}`;
}

export default function staffPage({ staff, roles, permissions, activity, tab, canEditRoles }) {
    return {
        tab,
        staff,
        roles,
        permissions,
        activity,
        canEditRoles,
        types: ACTIVITY_TYPES,
        saving: false,
        loading: true,

        // Accounts
        search: '',
        filterRole: '',
        showInactive: true,
        formOpen: false,
        form: null,
        touched: false,
        serverErrors: {},
        showPassword: false,
        resetTarget: null,
        tempPassword: '',
        statusTarget: null,

        // Roles
        draft: null,

        // Activity
        filterUser: '',
        filterType: '',
        page: 1,

        init() {
            this.draft = this.copyRoles();
            setTimeout(() => (this.loading = false), 400);
            this.$watch('tab', (value) => {
                const url = new URL(window.location);
                value === 'accounts' ? url.searchParams.delete('tab') : url.searchParams.set('tab', value);
                window.history.replaceState({}, '', url);
            });
            for (const key of ['filterUser', 'filterType']) this.$watch(key, () => (this.page = 1));
        },

        when,
        longDate,
        strength,
        strengthLabel: (p) => STRENGTH_LABELS[strength(p)],

        // ---- Shared ---------------------------------------------------------

        role(key) {
            return this.roles.find((r) => r.key === key);
        },

        member(id) {
            return this.staff.find((s) => s.id === id);
        },

        initials(name) {
            return (name ?? '?')
                .replace(/[^A-Za-z ]/g, '')
                .split(' ')
                .filter(Boolean)
                .slice(0, 2)
                .map((w) => w[0].toUpperCase())
                .join('');
        },

        avatarTone(id) {
            return AVATAR_TONES[(id - 1) % AVATAR_TONES.length];
        },

        roleTone(key) {
            return { owner: 'violet', manager: 'sky', cashier: 'zinc' }[key] ?? 'zinc';
        },

        lastSeen(iso) {
            if (!iso) return 'Never signed in';
            const minutes = Math.round((Date.now() - new Date(iso)) / 60000);
            if (minutes < 5) return 'Active now';
            if (minutes < 60) return `${minutes} min ago`;
            if (daysAgo(iso) === 0) return `${Math.round(minutes / 60)} h ago`;
            if (daysAgo(iso) === 1) return 'Yesterday';
            return `${daysAgo(iso)} days ago`;
        },

        isOnline(iso) {
            return !!iso && Date.now() - new Date(iso) < 30 * 60000;
        },

        toast(message, type = 'success') {
            this.$store.toasts.push(message, { type });
        },

        // Save a change, then show the lists the server sends back.
        async submit(method, url, body) {
            if (this.saving) return { errors: {} };
            this.saving = true;
            const result = await send(method, url, body);
            this.saving = false;
            if (result.data) {
                Object.assign(this, result.data);
            } else {
                this.toast(result.message, 'error');
            }
            return result;
        },

        // ---- Accounts -------------------------------------------------------

        get summary() {
            const active = this.staff.filter((s) => s.is_active);
            return {
                total: this.staff.length,
                active: active.length,
                inactive: this.staff.length - active.length,
                today: active.filter((s) => s.last_active_at && daysAgo(s.last_active_at) === 0).length,
                online: active.filter((s) => this.isOnline(s.last_active_at)).length,
            };
        },

        roleCount(key) {
            return this.staff.filter((s) => s.role === key && s.is_active).length;
        },

        get filteredStaff() {
            const q = this.search.trim().toLowerCase();
            return this.staff
                .filter((s) => (this.showInactive || s.is_active) && (!this.filterRole || s.role === this.filterRole))
                .filter((s) => !q || [s.name, s.username, s.phone].some((v) => v.toLowerCase().includes(q)))
                .sort((a, b) => Number(b.is_active) - Number(a.is_active) || a.id - b.id);
        },

        openCreate() {
            this.form = { id: null, name: '', username: '', phone: '', role: 'cashier', password: '', is_self: false };
            this.serverErrors = {};
            this.touched = false;
            this.showPassword = false;
            this.formOpen = true;
        },

        openEdit(s) {
            this.form = { ...s, password: '' };
            this.serverErrors = {};
            this.touched = false;
            this.formOpen = true;
        },

        suggestUsername() {
            if (this.form.id || this.form.username) return;
            this.form.username = this.form.name.trim().toLowerCase().split(' ')[0].replace(/[^a-z0-9]/g, '');
        },

        get formErrors() {
            const f = this.form;
            const e = {};
            if (!f) return e;
            if (!f.name.trim()) e.name = 'Enter the staff member’s name.';
            const username = f.username.trim().toLowerCase();
            if (!username) e.username = 'Choose a username for signing in.';
            else if (!/^[a-z0-9._]{3,20}$/.test(username)) e.username = 'Use 3 to 20 letters, numbers, dots or underscores.';
            else if (this.staff.some((s) => s.username === username && s.id !== f.id)) e.username = 'This username is already taken.';
            if (f.phone && !/^03\d{2} ?\d{7}$/.test(f.phone.trim())) e.phone = 'Use a mobile number like 0300 1234567.';
            if (!f.id) {
                if (f.password.length < 8) e.password = 'Use at least 8 characters.';
            }
            return e;
        },

        error(field) {
            return this.touched ? (this.formErrors[field] ?? this.serverErrors[field]) : null;
        },

        async save() {
            this.touched = true;
            this.serverErrors = {};
            if (Object.keys(this.formErrors).length) return;
            const { id, name, username, phone, role, password } = this.form;
            const body = { name, username, phone, role };

            const { data, errors } = id
                ? await this.submit('PATCH', `/staff/${id}`, body)
                : await this.submit('POST', '/staff', { ...body, password });
            if (!data) {
                this.serverErrors = errors;
                return;
            }
            this.formOpen = false;
            this.toast(id ? `${name.trim()}’s account updated.` : `${name.trim()} can now sign in as “${username.trim().toLowerCase()}”.`);
        },

        openReset(s) {
            this.resetTarget = s;
            this.tempPassword = temporaryPassword();
        },

        regenerate() {
            this.tempPassword = temporaryPassword();
        },

        async copyPassword() {
            try {
                await navigator.clipboard.writeText(this.tempPassword);
                this.toast('Password copied.');
            } catch {
                this.toast('Copy failed. Write the password down instead.', 'error');
            }
        },

        async confirmReset() {
            const { id, name } = this.resetTarget;
            const { data } = await this.submit('PUT', `/staff/${id}/password`, { password: this.tempPassword });
            if (!data) return;
            this.resetTarget = null;
            this.toast(`${name} must change this password at next sign-in.`);
        },

        async confirmStatus() {
            const { id, name, is_active } = this.statusTarget;
            const { data } = await this.submit('PUT', `/staff/${id}/status`, { is_active: !is_active });
            if (!data) return;
            this.statusTarget = null;
            this.toast(is_active ? `${name} can no longer sign in.` : `${name} can sign in again.`);
        },

        // ---- Roles ----------------------------------------------------------

        copyRoles() {
            return Object.fromEntries(this.roles.map((r) => [r.key, [...r.permissions]]));
        },

        has(roleKey, permission) {
            return this.draft[roleKey].includes(permission);
        },

        toggle(roleKey, permission) {
            if (!this.canEditRoles || this.role(roleKey).locked) return;
            const list = this.draft[roleKey];
            const i = list.indexOf(permission);
            i === -1 ? list.push(permission) : list.splice(i, 1);
        },

        get rolesDirty() {
            return this.roles.some((r) => {
                const draft = this.draft[r.key];
                return draft.length !== r.permissions.length || draft.some((p) => !r.permissions.includes(p));
            });
        },

        changedCount(roleKey) {
            const original = this.role(roleKey).permissions;
            const draft = this.draft[roleKey];
            return draft.filter((p) => !original.includes(p)).length + original.filter((p) => !draft.includes(p)).length;
        },

        get permissionCount() {
            return Object.values(this.permissions).reduce((n, g) => n + Object.keys(g).length, 0);
        },

        async saveRoles() {
            const changed = this.roles.filter((r) => this.changedCount(r.key));
            const roles = Object.fromEntries(changed.map((r) => [r.key, this.draft[r.key]]));
            const { data } = await this.submit('PUT', '/staff/roles', { roles });
            if (!data) return;
            this.draft = this.copyRoles();
            this.toast(`Permissions saved for ${changed.map((r) => r.name).join(' and ')}. Staff see the change on their next page load.`);
        },

        discardRoles() {
            this.draft = this.copyRoles();
        },

        // ---- Activity -------------------------------------------------------

        get filteredActivity() {
            return this.activity.filter((a) => (!this.filterUser || a.user_id === Number(this.filterUser)) && (!this.filterType || a.type === this.filterType));
        },

        get activityRows() {
            return this.filteredActivity.slice(0, this.page * PAGE_SIZE);
        },

        // Group the visible rows by day for the timeline headings.
        get activityDays() {
            const groups = [];
            for (const a of this.activityRows) {
                const days = daysAgo(a.created_at);
                const label = days === 0 ? 'Today' : days === 1 ? 'Yesterday' : new Date(a.created_at).toLocaleDateString('en-PK', { weekday: 'long', day: 'numeric', month: 'long' });
                if (!groups.length || groups.at(-1).label !== label) groups.push({ label, items: [] });
                groups.at(-1).items.push(a);
            }
            return groups;
        },

        get hasMoreActivity() {
            return this.activityRows.length < this.filteredActivity.length;
        },

        time(iso) {
            return new Date(iso).toLocaleTimeString('en-PK', { hour: 'numeric', minute: '2-digit' });
        },

        exportActivity() {
            const rows = this.filteredActivity.map((a) => [longDate(a.created_at), this.member(a.user_id)?.name, a.action, a.details, this.types[a.type]?.label]);
            downloadCsv('staff-activity.csv', [['When', 'Staff', 'Action', 'Details', 'Type'], ...rows]);
            this.toast(`Exported ${rows.length} activity entries.`);
        },
    };
}
