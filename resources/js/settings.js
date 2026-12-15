/**
 * Settings: shop profile, invoice & receipt, sales rules, payment accounts
 * and the signed-in user's own account.
 *
 * Stage A: changes stay in the browser. In Stage B "Save" posts the changed
 * section to the server, which stores it in the settings table.
 */
import { rs } from './helpers';
import { strength, STRENGTH_LABELS } from './staff';

const clone = (value) => JSON.parse(JSON.stringify(value));

const SAMPLE_LINES = [
    { name: 'Kashmir Willow Cricket Bat', qty: 1, price: 4500 },
    { name: 'Tape Tennis Ball (6 pack)', qty: 2, price: 650 },
];

export default function settingsPage({ settings, section }) {
    return {
        section,
        saved: clone(settings),
        s: clone(settings),
        lines: SAMPLE_LINES,
        password: { current: '', next: '', confirm: '', show: false, touched: false },
        signOutOpen: false,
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
            if (!this.s.account.name.trim()) e.account_name = 'Enter your name.';
            return e;
        },

        get errorCount() {
            return Object.keys(this.errors).length;
        },

        save() {
            if (this.errorCount) {
                this.toast('Fix the highlighted fields first.', 'error');
                return;
            }
            this.saving = true;
            setTimeout(() => {
                this.saved = clone(this.s);
                this.saving = false;
                this.toast('Settings saved.');
            }, 500);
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
            reader.onload = () => (this.s.shop.logo = reader.result);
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
            return this.password.touched ? this.passwordErrors[field] : null;
        },

        changePassword() {
            this.password.touched = true;
            if (Object.keys(this.passwordErrors).length) return;
            this.password = { current: '', next: '', confirm: '', show: false, touched: false };
            this.toast('Password changed. Use it next time you sign in.');
        },

        signOutOthers() {
            this.signOutOpen = false;
            this.toast('Signed out of all other devices.');
        },
    };
}
