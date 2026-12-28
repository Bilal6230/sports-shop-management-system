/**
 * Settings: shop profile, invoice & receipt, sales rules, payment accounts
 * and the signed-in user's own account.
 *
 * Only the sections that changed are sent. Staff who can't change shop settings
 * only get their own account, so the other sections may be missing.
 */
import { rs, send, when } from './helpers';
import { strength, STRENGTH_LABELS } from './staff';

const clone = (value) => JSON.parse(JSON.stringify(value));

const emptyPassword = () => ({ current: '', next: '', confirm: '', show: false, touched: false, errors: {} });

const SAMPLE_LINES = [
    { name: 'Kashmir Willow Cricket Bat', qty: 1, price: 4500 },
    { name: 'Tape Tennis Ball (6 pack)', qty: 2, price: 650 },
];

export default function settingsPage({ settings, section, devices, originalLogo }) {
    return {
        section,
        saved: clone(settings),
        s: clone(settings),
        devices,
        lines: SAMPLE_LINES,
        password: emptyPassword(),
        signOut: { open: false, password: '', error: '' },
        saving: false,

        init() {
            this.$watch('section', (value) => {
                const url = new URL(window.location);
                value === 'shop' ? url.searchParams.delete('section') : url.searchParams.set('section', value);
                window.history.replaceState({}, '', url);
            });
            window.addEventListener('beforeunload', (e) => {
                if (this.dirty) e.preventDefault();
            });
        },

        rs,
        when,
        strength,
        strengthLabel: (p) => STRENGTH_LABELS[strength(p)],

        get dirty() {
            return JSON.stringify(this.s) !== JSON.stringify(this.saved);
        },

        sectionDirty(key) {
            return JSON.stringify(this.s[key]) !== JSON.stringify(this.saved[key]);
        },

        get errors() {
            const e = {};
            if (!this.s.account.name.trim()) e.account_name = 'Enter your name.';
            if (!this.s.shop) return e;

            const shop = this.s.shop;
            const whole = (value, max) => Number.isInteger(value) && value >= 0 && value <= max;
            if (!shop.name.trim()) e.name = 'The shop name is printed on every receipt.';
            if (!shop.phone.trim()) e.phone = 'Add a phone number customers can call.';
            if (shop.email && !/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(shop.email)) e.email = 'This doesn’t look like an email address.';
            const r = this.s.receipt;
            if (!/^(?=.{1,8}$)[A-Z0-9-]*[A-Z-]$/i.test(r.prefix.trim())) e.prefix = 'Use up to 8 letters, numbers or dashes, ending with a letter or a dash.';
            if (!whole(r.next_number, 99999999)) e.next_number = 'Enter a whole number, up to 99,999,999.';
            else if (!(r.next_number >= this.saved.receipt.next_number)) e.next_number = `Must be ${this.saved.receipt.next_number} or higher so invoice numbers never repeat.`;
            const rules = this.s.sales;
            if (!whole(rules.max_discount, 100)) e.max_discount = 'Enter a whole percentage from 0 to 100.';
            if (!whole(rules.return_days, 3650)) e.return_days = 'Enter a whole number of days, 0 or more.';
            if (!whole(rules.low_stock_default, 100000)) e.low_stock_default = 'Enter a whole number, 0 or more.';
            return e;
        },

        get errorCount() {
            return Object.keys(this.errors).length;
        },

        async save() {
            if (this.errorCount) {
                this.toast('Fix the highlighted fields first.', 'error');
                return;
            }
            if (this.saving) return;
            this.saving = true;
            if (this.sectionDirty('account')) await this.saveName();
            if (Object.keys(this.s).some((key) => key !== 'account' && this.sectionDirty(key))) await this.saveShop();
            this.saving = false;
        },

        async saveName() {
            const { data, message } = await send('PATCH', '/account', { name: this.s.account.name });
            if (!data) return this.toast(message, 'error');
            this.s.account.name = data.name;
            this.saved.account = clone(this.s.account);
            this.toast('Your name was saved.');
        },

        async saveShop() {
            const { data, message } = await send('PUT', '/settings', this.changes());
            if (!data) return this.toast(message, 'error');
            for (const [key, values] of Object.entries(data.settings)) {
                this.s[key] = values;
                this.saved[key] = clone(values);
            }
            this.updateSidebar();
            this.toast('Settings saved.');
        },

        // The rest of the page was drawn with the old name and logo.
        updateSidebar() {
            const { name, tagline, logo_small } = this.s.shop;
            document.querySelector('[data-shop-name]').textContent = name;
            document.querySelector('[data-shop-tagline]').textContent = tagline || 'Management System';
            document.querySelector('[data-shop-logo]').src = logo_small;
        },

        /** What the server needs: the sections that changed, without what is only shown here. */
        changes() {
            const { shop, receipt, sales, payments } = this.s;
            const body = {};
            if (this.sectionDirty('shop')) {
                const { logo, logo_receipt, logo_small, logo_uploaded, ...details } = shop;
                body.shop = details;
                if (logo !== this.saved.shop.logo) body.logo = logo_uploaded ? logo : null;
            }
            if (this.sectionDirty('receipt')) {
                // Other counters may have used this number by now, so it's only sent when it was changed here.
                const { next_number, ...rest } = receipt;
                body.receipt = next_number === this.saved.receipt.next_number ? rest : receipt;
            }
            if (this.sectionDirty('sales')) body.sales = sales;
            if (this.sectionDirty('payments')) {
                const open = Object.entries(payments).filter(([, account]) => !account.locked);
                body.payments = Object.fromEntries(open.map(([name, { enabled, details }]) => [name, { enabled, details }]));
            }
            return body;
        },

        discard() {
            this.s = clone(this.saved);
        },

        toast(message, type = 'success') {
            this.$store.toasts.push(message, { type });
        },

        // ---- Shop profile ---------------------------------------------------

        pickLogo(event) {
            const file = event.target.files[0];
            if (!file) return;
            if (!['image/png', 'image/jpeg', 'image/webp'].includes(file.type)) return this.toast('Choose an image file (PNG, JPG or WebP).', 'error');
            if (file.size > 1024 * 1024) return this.toast('The logo must be smaller than 1 MB.', 'error');
            const reader = new FileReader();
            reader.onload = () => {
                // The black and white receipt version was drawn for the original logo.
                Object.assign(this.s.shop, { logo: reader.result, logo_receipt: reader.result, logo_uploaded: true });
            };
            reader.readAsDataURL(file);
            event.target.value = '';
        },

        useOriginalLogo() {
            Object.assign(this.s.shop, originalLogo, { logo_uploaded: false });
        },

        // ---- Receipt preview ------------------------------------------------

        get previewInvoice() {
            return this.s.receipt.prefix.trim().toUpperCase() + String(this.s.receipt.next_number).padStart(5, '0');
        },

        get previewTotal() {
            return this.lines.reduce((sum, l) => sum + l.qty * l.price, 0);
        },

        get previewWidth() {
            return { '58mm': 'max-w-[220px]', '80mm': 'max-w-[290px]', A4: 'max-w-[400px]' }[this.s.receipt.paper];
        },

        get previewDate() {
            return new Date().toLocaleString('en-PK', { day: 'numeric', month: 'short', year: 'numeric', hour: 'numeric', minute: '2-digit' });
        },

        // ---- Payment accounts -----------------------------------------------

        // Printed on receipts, so customers know where to send money.
        get printedAccounts() {
            return Object.entries(this.s.payments).filter(([, a]) => a.enabled && a.details?.trim());
        },

        get enabledAccounts() {
            return Object.values(this.s.payments).filter((a) => a.enabled).length;
        },

        // ---- My account -----------------------------------------------------

        get passwordErrors() {
            const p = this.password;
            const e = {};
            if (!p.current) e.current = 'Enter your current password.';
            if (p.next.length < 8) e.next = 'Use at least 8 characters.';
            else if (p.next === p.current) e.next = 'Choose a password you haven’t used here.';
            if (p.confirm !== p.next) e.confirm = 'The passwords don’t match.';
            return e;
        },

        passwordError(field) {
            return this.password.touched ? (this.passwordErrors[field] ?? this.password.errors[field]) : null;
        },

        async changePassword() {
            const p = this.password;
            p.touched = true;
            p.errors = {};
            if (this.saving || Object.keys(this.passwordErrors).length) return;
            this.saving = true;
            const { data, errors, message } = await send('PUT', '/account/password', { current: p.current, next: p.next });
            this.saving = false;
            if (!data) {
                p.errors = errors;
                if (!Object.keys(errors).length) this.toast(message, 'error');
                return;
            }
            this.password = emptyPassword();
            this.devices = this.devices.filter((d) => d.current);
            this.toast(data.message);
        },

        openSignOut() {
            this.signOut = { open: true, password: '', error: '' };
        },

        async signOutOthers() {
            if (this.saving) return;
            this.saving = true;
            const { data, message } = await send('DELETE', '/account/sessions', { password: this.signOut.password });
            this.saving = false;
            if (!data) {
                this.signOut.error = message;
                return;
            }
            this.signOut.open = false;
            this.devices = this.devices.filter((d) => d.current);
            this.toast(data.message);
        },
    };
}
