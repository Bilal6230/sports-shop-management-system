/**
 * Settings: shop profile, invoice & receipt, sales rules, payment accounts
 * and the signed-in user's own account.
 *
 * My account is live. The shop sections are still a preview: their changes stay
 * in the browser until the settings table exists. Staff who can't change shop
 * settings only get their own account, so the other sections may be missing.
 */
import { rs, send, when } from './helpers';
import { strength, STRENGTH_LABELS } from './staff';

const clone = (value) => JSON.parse(JSON.stringify(value));

const emptyPassword = () => ({ current: '', next: '', confirm: '', show: false, touched: false, errors: {} });

const SAMPLE_LINES = [
    { name: 'Kashmir Willow Cricket Bat', qty: 1, price: 4500 },
    { name: 'Tape Tennis Ball (6 pack)', qty: 2, price: 650 },
];

export default function settingsPage({ settings, section, devices }) {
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
            if (!shop.name.trim()) e.name = 'The shop name is printed on every receipt.';
            if (!shop.phone.trim()) e.phone = 'Add a phone number customers can call.';
            if (shop.email && !/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(shop.email)) e.email = 'This doesn’t look like an email address.';
            const r = this.s.receipt;
            if (!/^[A-Z0-9-]{1,8}$/i.test(r.prefix)) e.prefix = 'Use up to 8 letters, numbers or dashes.';
            if (!(Number(r.next_number) >= this.saved.receipt.next_number)) e.next_number = `Must be ${this.saved.receipt.next_number} or higher so invoice numbers never repeat.`;
            const d = Number(this.s.sales.max_discount);
            if (!(d >= 0 && d <= 100)) e.max_discount = 'Enter a percentage from 0 to 100.';
            if (!(Number(this.s.sales.return_days) >= 0)) e.return_days = 'Enter 0 or more days.';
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
            const previewed = Object.keys(this.s).some((key) => key !== 'account' && this.sectionDirty(key));

            if (this.sectionDirty('account')) {
                this.saving = true;
                const { data, message } = await send('PATCH', '/account', { name: this.s.account.name });
                this.saving = false;
                if (!data) return this.toast(message, 'error');
                this.s.account.name = data.name;
                this.toast('Your name was saved.');
            }
            this.saved = clone(this.s);
            if (previewed) this.toast('Preview only: shop settings aren’t stored yet.', 'warning');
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
            if (!file.type.startsWith('image/')) return this.toast('Choose an image file (PNG or JPG).', 'error');
            if (file.size > 1024 * 1024) return this.toast('The logo must be smaller than 1 MB.', 'error');
            const reader = new FileReader();
            reader.onload = () => {
                this.s.shop.logo = reader.result;
                this.s.shop.logo_receipt = null; // it was drawn for the old logo
            };
            reader.readAsDataURL(file);
            event.target.value = '';
        },

        get shopInitials() {
            return this.s.shop.name
                .split(' ')
                .filter(Boolean)
                .slice(0, 2)
                .map((w) => w[0].toUpperCase())
                .join('');
        },

        // ---- Receipt preview ------------------------------------------------

        get previewInvoice() {
            return this.s.receipt.prefix + String(this.s.receipt.next_number).padStart(5, '0');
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
