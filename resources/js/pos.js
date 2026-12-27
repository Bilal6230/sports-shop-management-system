/**
 * POS / New Sale screen state.
 *
 * Stage A: everything runs in the browser on dummy products, and completing a
 * sale only simulates saving. In Stage B the `complete()` call posts to the
 * server, which saves the sale, stock and cash in one database transaction.
 */
import { printPage } from './helpers';

const PAYMENT_METHODS = [
    { id: 'cash', label: 'Cash', icon: 'banknote' },
    { id: 'bank', label: 'Bank / Card', icon: 'landmark' },
    { id: 'jazzcash', label: 'JazzCash', icon: 'smartphone' },
    { id: 'easypaisa', label: 'Easypaisa', icon: 'smartphone' },
];

const MARGIN_KEY = 'ssms.pos.margin';

/**
 * Bargaining rules. Nobody can sell below cost. Staff with the
 * "Bargain down to cost price" permission can go all the way to cost; others
 * stop at the cashier discount limit (Settings → Sales rules).
 */
export default function pos({ products, nextInvoice, seller }) {
    return {
        products,
        seller,
        methods: PAYMENT_METHODS,
        maxDiscountPercent: seller.maxDiscountPercent,

        // Cost and margin are hidden until switched on, because customers can see the screen.
        showMargin: false,

        bargainLine: null,
        bargainInput: '',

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
            this.showMargin = seller.canSeeMargin && localStorage.getItem(MARGIN_KEY) === '1';
            this.$watch('showMargin', (on) => localStorage.setItem(MARGIN_KEY, on ? '1' : '0'));
            // Bargained prices were agreed against one price list, so switching lists resets them.
            this.$watch('priceMode', () => {
                if (!this.cart.some((l) => l.bargained !== null)) return;
                for (const line of this.cart) line.bargained = null;
                this.toast('Bargained prices were reset for the new price list.', 'warning');
            });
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
                this.cart.unshift({ id: product.id, name: product.name, code: product.code, stock: product.stock, qty: 1, product, bargained: null });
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

        // Price per item on this line: the bargained price if one was agreed.
        unitPrice(line) {
            return line.bargained ?? this.price(line.product);
        },

        lineTotal(line) {
            return this.unitPrice(line) * line.qty;
        },

        // ---- Margin and bargaining ---------------------------------------

        get marginVisible() {
            return this.seller.canSeeMargin && this.showMargin;
        },

        toggleMargin() {
            if (!this.seller.canSeeMargin) return;
            this.showMargin = !this.showMargin;
        },

        // Only sent to staff who may see margins; anything using it checks that first.
        cost(line) {
            return line.product.purchase_price ?? 0;
        },

        // Lowest price per item this user may agree for a line. The server works
        // it out, because staff without the margin permission never get the cost.
        floorPrice(line) {
            return line.product.floor[this.priceMode];
        },

        // Profit per item at a price, and as a share of that price.
        margin(line, price = this.unitPrice(line)) {
            const amount = price - this.cost(line);
            return { amount, percent: price > 0 ? (amount / price) * 100 : 0 };
        },

        // Green while there's plenty of room, amber when it gets thin, red at cost.
        marginTone(percent) {
            if (percent <= 0.5) return 'red';
            if (percent < 15) return 'amber';
            return 'brand';
        },

        get costTotal() {
            return this.cart.reduce((sum, l) => sum + this.cost(l) * l.qty, 0);
        },

        get profit() {
            const amount = this.total - this.costTotal;
            return { amount, percent: this.total > 0 ? (amount / this.total) * 100 : 0 };
        },

        // Most the whole bill can still come down without going below cost
        // (or past the user's limit), after any bargained line prices.
        get billRoom() {
            const floor = this.cart.reduce((sum, l) => sum + this.floorPrice(l) * l.qty, 0);
            const limit = this.seller.canGoToCost ? Infinity : Math.floor((this.cart.reduce((sum, l) => sum + this.price(l.product) * l.qty, 0) * this.maxDiscountPercent) / 100) - this.lineSavings;
            return Math.max(0, Math.min(this.subtotal - floor, limit));
        },

        // Money already taken off by bargained line prices.
        get lineSavings() {
            return this.cart.reduce((sum, l) => sum + (this.price(l.product) - this.unitPrice(l)) * l.qty, 0);
        },

        openBargain(line) {
            this.bargainLine = line;
            this.bargainInput = this.unitPrice(line);
        },

        get bargainPrice() {
            return Math.round(Number(this.bargainInput) || 0);
        },

        get bargainError() {
            const line = this.bargainLine;
            if (!line) return null;
            const price = this.bargainPrice;
            const list = this.price(line.product);
            if (price <= 0) return 'Enter the price per item.';
            if (price > list) return `That's above the ${this.priceMode} price of ${this.rs(list)}.`;
            if (price < this.cost(line) && this.seller.canSeeMargin) return `That's below the cost of ${this.rs(this.cost(line))}. You'd lose ${this.rs(this.cost(line) - price)} on each.`;
            if (price < this.floorPrice(line)) {
                const limit = Math.ceil((list * (100 - this.maxDiscountPercent)) / 100);
                return this.seller.canGoToCost || this.floorPrice(line) > limit
                    ? `The lowest price for this item is ${this.rs(this.floorPrice(line))}.`
                    : `You can go down to ${this.rs(this.floorPrice(line))} (${this.maxDiscountPercent}% off). Ask a manager to go lower.`;
            }
            return null;
        },

        bargainPreset(percentOff) {
            const line = this.bargainLine;
            const list = this.price(line.product);
            this.bargainInput = percentOff === 'floor' ? this.floorPrice(line) : Math.max(this.floorPrice(line), Math.round((list * (1 - percentOff / 100)) / 10) * 10);
        },

        applyBargain() {
            if (this.bargainError) return;
            const line = this.bargainLine;
            const list = this.price(line.product);
            line.bargained = this.bargainPrice === list ? null : this.bargainPrice;
            // A bill discount taken earlier may now go below cost; drop it so the total stays safe.
            if (this.discountAmount > this.billRoom) {
                this.discount = { type: 'percent', value: 0 };
                this.toast('Bill discount removed, because with this price it would go below cost.', 'warning');
            }
            this.bargainLine = null;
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

        get discountPreview() {
            const value = Number(this.discountInput) || 0;
            return Math.round(this.discountType === 'percent' ? (this.subtotal * value) / 100 : value);
        },

        get discountError() {
            const value = Number(this.discountInput) || 0;
            if (value < 0) return 'Discount cannot be negative.';
            if (this.discountPreview <= this.billRoom) return null;
            if (this.seller.canSeeMargin && this.subtotal - this.discountPreview < this.costTotal) {
                return `That takes the bill below cost. The most you can take off is ${this.rs(this.billRoom)}.`;
            }
            if (this.seller.canGoToCost) return `The most you can take off is ${this.rs(this.billRoom)}.`;
            return `You can take off up to ${this.rs(this.billRoom)} (${this.maxDiscountPercent}% of the bill). Ask a manager for more.`;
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
                    lines: this.cart.map((l) => ({ name: l.name, code: l.code, qty: l.qty, price: this.unitPrice(l), listPrice: this.price(l.product), total: this.lineTotal(l) })),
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
            this.$nextTick(printPage);
        },

        // ---- Keyboard --------------------------------------------------

        get anyModal() {
            return this.discountOpen || this.payOpen || this.clearOpen || this.doneOpen || !!this.bargainLine;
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
            } else if (event.key === 'F6' && !this.anyModal) {
                event.preventDefault();
                this.toggleMargin();
            } else if (event.key === 'F9' && !this.anyModal && this.seller.canSellWholesale) {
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
