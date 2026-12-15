/**
 * Global UI state shared by every screen: theme, sidebar, toasts and the
 * Ctrl+K command palette.
 */
export function registerStores(Alpine) {
    Alpine.store('theme', {
        mode: Alpine.$persist('system').as('ssms.theme'),

        get dark() {
            return this.mode === 'dark' || (this.mode === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
        },

        apply() {
            document.documentElement.classList.toggle('dark', this.dark);
            window.dispatchEvent(new CustomEvent('theme-changed', { detail: { dark: this.dark } }));
        },

        toggle() {
            this.mode = this.dark ? 'light' : 'dark';
            this.apply();
        },

        init() {
            this.apply();
            window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => this.apply());
        },
    });

    Alpine.store('sidebar', {
        collapsed: Alpine.$persist(false).as('ssms.sidebar.collapsed'),
        mobileOpen: false,
        toggle() {
            this.collapsed = !this.collapsed;
        },
    });

    Alpine.store('toasts', {
        items: [],
        nextId: 1,

        push(message, { type = 'success', title = null, timeout = 3500 } = {}) {
            const id = this.nextId++;
            this.items.push({ id, message, type, title });
            if (timeout) setTimeout(() => this.dismiss(id), timeout);
        },

        dismiss(id) {
            this.items = this.items.filter((toast) => toast.id !== id);
        },
    });

    Alpine.store('palette', {
        open: false,
        query: '',
        active: 0,
        items: [],

        show() {
            this.query = '';
            this.active = 0;
            this.open = true;
        },

        get results() {
            const q = this.query.trim().toLowerCase();
            const list = q ? this.items.filter((item) => `${item.label} ${item.group} ${item.keywords ?? ''}`.toLowerCase().includes(q)) : this.items.filter((item) => item.group !== 'Products');
            return list.slice(0, 9);
        },

        move(step) {
            const count = this.results.length;
            if (count) this.active = (this.active + step + count) % count;
        },

        go(item = this.results[this.active]) {
            if (!item) return;
            this.open = false;
            window.location.href = item.url;
        },
    });
}
