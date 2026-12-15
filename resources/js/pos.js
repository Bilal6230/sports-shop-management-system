/**
 * POS / New Sale screen state.
 *
 * Stage A: everything runs in the browser on dummy products, and completing a
 * sale only simulates saving. In Stage B the `complete()` call posts to the
 * server, which saves the sale, stock and cash in one database transaction.
 */
const PAYMENT_METHODS = [
    { id: 'cash', label: 'Cash', icon: 'banknote' },
    { id: 'bank', label: 'Bank / Card', icon: 'landmark' },
    { id: 'jazzcash', label: 'JazzCash', icon: 'smartphone' },
    { id: 'easypaisa', label: 'Easypaisa', icon: 'smartphone' },
];

// Demo rule: a cashier may give up to 10% off a bill without a manager.
const MAX_DISCOUNT_PERCENT = 10;

export default function pos({ products, nextInvoice }) {
    return {
        products,
        methods: PAYMENT_METHODS,
        maxDiscountPercent: MAX_DISCOUNT_PERCENT,

        query: '',
        category: 'all',
        priceMode: 'retail',
        cart: [],
        flash: null,
        cartOpen: false,

        discountOpen: false,
        discountType: 'percent',
        discountInput: '',
        discount: { type: 'percent', value: 0 },

        payOpen: false,
        method: 'cash',
        received: '',
        processing: false,

        clearOpen: false,
        doneOpen: false,
        lastSale: null,
        invoiceNo: nextInvoice,
        printSize: '80mm',

        init() {
            // Arriving from the command palette with ?search=CODE adds that product.
            const code = new URLSearchParams(window.location.search).get('search');
            const product = code && this.products.find((p) => p.code === code);
            if (product) {
                this.add(product);
                window.history.replaceState({}, '', window.location.pathname);
            }
            this.$nextTick(() => this.$refs.search?.focus());
        },

        // ---- Catalogue -------------------------------------------------

        get filtered() {
            const q = this.query.trim().toLowerCase();
            return this.products.filter((p) => {
                if (this.category !== 'all' && p.category_id !== this.category) return false;
                if (!q) return true;
                return p.name.toLowerCase().includes(q) || p.code.toLowerCase().includes(q) || p.barcode.includes(q) || p.brand.toLowerCase().includes(q);
            });
        },

        matches(id) {
            return this.filtered.some((p) => p.id === id);
        },

        product(id) {
            return this.products.find((p) => p.id === id);
        },

        price(product) {
            return this.priceMode === 'wholesale' ? product.wholesale_price : product.retail_price;
        },

        inCart(product) {
            return this.cart.find((line) => line.id === product.id)?.qty ?? 0;
        },

        // Enter in the search box: an exact barcode or code adds the item
        // straight to the cart (how a scanner behaves); otherwise the single
        // remaining match is added.
        submitSearch() {
            const q = this.query.trim().toLowerCase();
            if (!q) return;
            const exact = this.products.find((p) => p.barcode === q || p.code.toLowerCase() === q);
            const target = exact ?? (this.filtered.length === 1 ? this.filtered[0] : null);
            if (target) {
                this.add(target);
                this.query = '';
            } else {
                this.toast(`No single match for “${this.query}”. Pick the item from the list.`, 'warning');
            }
        },

        // ---- Cart ------------------------------------------------------

        add(product) {
            if (product.stock === 0) {
                this.toast(`${product.name} is out of stock.`, 'error');
                return;
            }
            const line = this.cart.find((l) => l.id === product.id);
            if (line) {
                this.setQty(line, line.qty + 1);
            } else {
                this.cart.unshift({ id: product.id, name: product.name, code: product.code, stock: product.stock, qty: 1, product });
            }
            this.flash = product.id;
            setTimeout(() => (this.flash = null), 450);
        },

        setQty(line, qty) {
            qty = Math.floor(Number(qty) || 0);
            if (qty <= 0) return this.remove(line);
            if (qty > line.stock) {
                this.toast(`Only ${line.stock} in stock for ${line.name}.`, 'warning');
                qty = line.stock;
            }
            line.qty = qty;
        },

        remove(line) {
            this.cart = this.cart.filter((l) => l !== line);
        },

        lineTotal(line) {
            return this.price(line.product) * line.qty;
        },

        get itemCount() {
            return this.cart.reduce((sum, l) => sum + l.qty, 0);
        },

        get subtotal() {
            return this.cart.reduce((sum, l) => sum + this.lineTotal(l), 0);
        },

        get discountAmount() {
            const { type, value } = this.discount;
            const amount = type === 'percent' ? (this.subtotal * value) / 100 : value;
            return Math.min(Math.round(amount), this.subtotal);
        },

        get total() {
            return this.subtotal - this.discountAmount;
        },

        clearCart() {
            this.cart = [];
            this.discount = { type: 'percent', value: 0 };
            this.clearOpen = false;
            this.$nextTick(() => this.$refs.search?.focus());
        },

        // ---- Discount --------------------------------------------------

        openDiscount() {
            if (!this.cart.length) return;
            this.discountType = this.discount.type;
            this.discountInput = this.discount.value || '';
            this.discountOpen = true;
        },

        get discountError() {
            const value = Number(this.discountInput) || 0;
            if (value < 0) return 'Discount cannot be negative.';
            const percent = this.discountType === 'percent' ? value : (value / Math.max(this.subtotal, 1)) * 100;
            if (percent > this.maxDiscountPercent) return `Cashiers can give up to ${this.maxDiscountPercent}%. Ask a manager for more.`;
            return null;
        },

        applyDiscount() {
            if (this.discountError) return;
            this.discount = { type: this.discountType, value: Number(this.discountInput) || 0 };
            this.discountOpen = false;
        },

        // ---- Payment ---------------------------------------------------

        openPay() {
            if (!this.cart.length) {
                this.toast('Add at least one product to take payment.', 'warning');
                return;
            }
            this.method = 'cash';
            this.received = '';
            this.cartOpen = false;
            this.payOpen = true;
            this.$nextTick(() => this.$refs.received?.focus());
        },

        get quickCash() {
            const t = this.total;
            const options = [t];
            for (const step of [500, 1000, 5000]) {
                const rounded = Math.ceil(t / step) * step;
                if (rounded > t && !options.includes(rounded)) options.push(rounded);
            }
            return options.slice(0, 4);
        },

        get receivedAmount() {
            return this.method === 'cash' ? Number(this.received) || 0 : this.total;
        },

        get change() {
            return Math.max(this.receivedAmount - this.total, 0);
        },

        get canComplete() {
            return this.cart.length > 0 && this.receivedAmount >= this.total && !this.processing;
        },

        // `processing` blocks a second click or Enter, which is how the
        // prototype shows the planned duplicate-sale protection.
        complete() {
            if (!this.canComplete) return;
            this.processing = true;
            setTimeout(() => {
                const method = this.methods.find((m) => m.id === this.method);
                this.lastSale = {
                    invoice: this.invoiceNo,
                    date: new Date().toLocaleString('en-PK', { dateStyle: 'medium', timeStyle: 'short' }),
                    priceMode: this.priceMode,
                    lines: this.cart.map((l) => ({ name: l.name, code: l.code, qty: l.qty, price: this.price(l.product), total: this.lineTotal(l) })),
                    itemCount: this.itemCount,
                    subtotal: this.subtotal,
                    discount: this.discountAmount,
                    total: this.total,
                    method: method.label,
                    received: this.receivedAmount,
                    change: this.change,
                };
                // Reflect the stock deduction in the catalogue.
                for (const line of this.cart) line.product.stock -= line.qty;
                this.invoiceNo = 'INV-' + String(Number(this.invoiceNo.slice(4)) + 1).padStart(5, '0');
                this.cart = [];
                this.discount = { type: 'percent', value: 0 };
                this.processing = false;
                this.payOpen = false;
                this.doneOpen = true;
            }, 650);
        },

        newSale() {
            this.doneOpen = false;
            this.$nextTick(() => this.$refs.search?.focus());
        },

        print(size) {
            this.printSize = size;
            this.$nextTick(() => window.print());
        },

        // ---- Keyboard --------------------------------------------------

        get anyModal() {
            return this.discountOpen || this.payOpen || this.clearOpen || this.doneOpen;
        },

        onKey(event) {
            if (event.key === 'F2') {
                event.preventDefault();
                this.$refs.search?.focus();
            } else if (event.key === 'F4' && !this.anyModal) {
                event.preventDefault();
                this.openDiscount();
            } else if (event.key === 'F8') {
                event.preventDefault();
                this.payOpen ? this.complete() : !this.anyModal && this.openPay();
            } else if (event.key === 'F9' && !this.anyModal) {
                event.preventDefault();
                this.priceMode = this.priceMode === 'retail' ? 'wholesale' : 'retail';
            } else if (event.key === 'Delete' && event.shiftKey && this.cart.length && !this.anyModal) {
                event.preventDefault();
                this.clearOpen = true;
            }
        },

        // ---- Helpers ---------------------------------------------------

        rs(amount) {
            return 'Rs. ' + Math.round(amount).toLocaleString('en-PK');
        },

        toast(message, type = 'success') {
            this.$store.toasts.push(message, { type });
        },
    };
}
