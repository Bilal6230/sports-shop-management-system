/**
 * POS / New Sale screen state.
 *
 * The cart has one line for each size, because that's how stock is counted.
 * The server checks every price and the stock again when it saves the sale.
 */
import { PAPERS, longDate, matchesWords, newToken, printPage, send } from './helpers';

const MARGIN_KEY = 'ssms.pos.margin';

// Other counters sell too, so prices and stock are fetched again this often.
// It also keeps a POS that is left open signed in.
const REFRESH_EVERY = 5 * 60 * 1000;

/**
 * Bargaining rules. Nobody can sell below cost. Staff with the
 * "Bargain down to cost price" permission can go all the way to cost; others
 * stop at the cashier discount limit (Settings → Sales rules).
 */
export default function pos({ products, accounts, seller, paper, autoPrint }) {
    return {
        products,
        seller,
        accounts,
        PAPERS,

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

        // The product whose size is being chosen.
        sizing: null,

        payOpen: false,
        account: 'Cash',
        received: '',
        processing: false,
        payError: null,
        token: null,

        clearOpen: false,
        doneOpen: false,
        lastSale: null,
        printSize: paper,

        init() {
            // Arriving from the command palette with ?search=CODE adds that product.
            const code = new URLSearchParams(window.location.search).get('search');
            const product = code && this.products.find((p) => p.code === code);
            if (product) {
                this.choose(product);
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
            setInterval(() => !this.anyModal && this.refresh(), REFRESH_EVERY);
            this.$nextTick(() => this.$refs.search?.focus());
        },

        // ---- Catalogue -------------------------------------------------

        get filtered() {
            return this.products.filter((p) => this.matches(p));
        },

        // A product is found by any of its sizes: "running 42" or a barcode.
        matches(product) {
            if (product.gone || (this.category !== 'all' && product.category_id !== this.category)) return false;
            return !this.query.trim() || product.sizes.some((size) => this.sizeMatches(product, size));
        },

        sizeMatches(product, size) {
            return matchesWords(this.query, `${product.name} ${product.code} ${product.brand} ${size.name}`, size.barcode);
        },

        product(id) {
            return this.products.find((p) => p.id === id);
        },

        stock(product) {
            return product.sizes.reduce((sum, size) => sum + size.stock, 0);
        },

        price(product) {
            return this.priceMode === 'wholesale' ? product.wholesale_price : product.retail_price;
        },

        // The owner can allow selling more than the system says is left.
        canSell(size, units = 1) {
            return this.seller.canOversell || size.stock >= units;
        },

        inCart(product) {
            return this.cart.reduce((sum, line) => sum + (line.product.id === product.id ? line.qty : 0), 0);
        },

        sizeInCart(size) {
            return this.cart.find((line) => line.id === size.id)?.qty ?? 0;
        },

        // Enter in the search box: a scanned barcode adds exactly that size.
        // Anything else is added when only one size matches, and asks for the
        // size when only one product does.
        submitSearch() {
            const q = this.query.trim().toLowerCase();
            if (!q) return;
            const products = this.products.filter((p) => !p.gone);
            for (const product of products) {
                const size = product.sizes.find((s) => s.barcode.toLowerCase() === q);
                if (size) {
                    this.pick(product, size);
                    this.query = '';
                    return;
                }
            }

            const target = products.find((p) => p.code.toLowerCase() === q) ?? (this.filtered.length === 1 ? this.filtered[0] : null);
            if (!target) {
                this.toast(`No single match for “${this.query}”. Pick the item from the list.`, 'warning');
                return;
            }
            const sizes = target.sizes.filter((size) => this.sizeMatches(target, size));
            sizes.length === 1 ? this.pick(target, sizes[0]) : this.choose(target);
            this.query = '';
        },

        /** Take fresh prices and stock, and bring the bill in line with them. */
        async refresh() {
            const { data } = await send('GET', '/pos/products');
            if (data) this.update(data);
        },

        // Updates the products in place, because the tiles and the cart lines point at them.
        update({ products: fresh, seller, accounts }) {
            this.seller = seller;
            this.accounts = accounts;
            if (!accounts.includes(this.account)) this.account = 'Cash';
            if (this.priceMode === 'wholesale' && !seller.canSellWholesale) {
                this.priceMode = 'retail';
                for (const line of this.cart) line.bargained = null;
                this.toast('Wholesale prices were turned off, so this bill is at retail prices now.', 'warning');
            }
            const byId = new Map(fresh.map((p) => [p.id, p]));
            for (const product of this.products) {
                const next = byId.get(product.id);
                product.gone = !next;
                if (!next) continue;
                const sizes = next.sizes.map((size) => {
                    const known = product.sizes.find((s) => s.id === size.id);
                    return known ? Object.assign(known, size) : size;
                });
                Object.assign(product, next, { sizes });
            }
            this.checkCart();
        },

        checkCart() {
            for (const line of [...this.cart]) {
                const sold = !line.product.gone && line.product.sizes.some((size) => size.id === line.id);
                if (!sold || !this.canSell(line.size)) {
                    this.remove(line);
                    this.toast(`${line.name} was removed from the bill, because it’s ${sold ? 'sold out' : 'no longer on sale'}.`, 'warning');
                    continue;
                }
                if (!this.canSell(line.size, line.qty)) this.setQty(line, line.qty);
                if (line.bargained !== null && (line.bargained >= this.price(line.product) || line.bargained < this.floorPrice(line))) {
                    line.bargained = null;
                    this.toast(`The price of ${line.product.name} changed, so its bargained price was removed.`, 'warning');
                }
            }
            this.checkDiscount();
        },

        // A bill discount given earlier may now go below cost; drop it so the total stays safe.
        checkDiscount() {
            if (!this.discountAmount || this.discountAmount <= this.billRoom) return;
            this.discount = { type: 'percent', value: 0 };
            this.toast('Bill discount removed, because now it would go below the lowest price.', 'warning');
        },

        // ---- Cart ------------------------------------------------------

        // Tapping a product adds it, or first asks which size.
        choose(product) {
            if (product.sizes.length === 1) return this.pick(product, product.sizes[0]);
            this.sizing = product;
        },

        pick(product, size) {
            this.add(product, size);
            this.sizing = null;
        },

        add(product, size) {
            const name = product.name + (size.name ? `, size ${size.name}` : '');
            if (!this.canSell(size)) {
                this.toast(`${name} is out of stock.`, 'error');
                return;
            }
            if (!this.cart.length) this.token = newToken();
            const line = this.cart.find((l) => l.id === size.id);
            if (line) {
                this.setQty(line, line.qty + 1);
            } else {
                this.cart.unshift({ id: size.id, name, code: product.code, qty: 1, product, size, bargained: null });
            }
            this.flash = size.id;
            setTimeout(() => (this.flash = null), 450);
        },

        setQty(line, qty) {
            qty = Math.floor(Number(qty) || 0);
            if (qty <= 0) return this.remove(line);
            if (!this.canSell(line.size, qty)) {
                this.toast(`Only ${line.size.stock} in stock for ${line.name}.`, 'warning');
                qty = line.size.stock;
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
            const limit = this.seller.canGoToCost ? Infinity : Math.floor((this.cart.reduce((sum, l) => sum + this.price(l.product) * l.qty, 0) * this.seller.maxDiscountPercent) / 100) - this.lineSavings;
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
            if (price < this.floorPrice(line)) {
                if (this.seller.canSeeMargin && price < this.cost(line)) return `That's below the cost of ${this.rs(this.cost(line))}. You'd lose ${this.rs(this.cost(line) - price)} on each.`;
                const limit = Math.ceil((list * (100 - this.seller.maxDiscountPercent)) / 100);
                return this.seller.canGoToCost || this.floorPrice(line) > limit
                    ? `The lowest price for this item is ${this.rs(this.floorPrice(line))}.`
                    : `You can go down to ${this.rs(this.floorPrice(line))} (${this.seller.maxDiscountPercent}% off). Ask a manager to go lower.`;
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
            this.checkDiscount();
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
            return `You can take off up to ${this.rs(this.billRoom)} (${this.seller.maxDiscountPercent}% of the bill). Ask a manager for more.`;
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
            this.account = 'Cash';
            this.received = '';
            this.payError = null;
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
            return this.account === 'Cash' ? Math.floor(Number(this.received) || 0) : this.total;
        },

        get change() {
            return Math.max(this.receivedAmount - this.total, 0);
        },

        get canComplete() {
            return this.cart.length > 0 && this.receivedAmount >= this.total && !this.processing;
        },

        // `processing` blocks a second click or Enter. If the answer gets lost on
        // the way back, sending the bill again returns the sale already saved.
        async complete() {
            if (!this.canComplete) return;
            this.processing = true;
            this.payError = null;
            const { data, message } = await send('POST', '/pos/sales', {
                token: this.token,
                price_list: this.priceMode,
                items: this.cart.map((l) => ({ size_id: l.id, quantity: l.qty, list_price: this.price(l.product), price: this.unitPrice(l) })),
                discount: this.discountAmount,
                account: this.account,
                received: this.account === 'Cash' ? this.receivedAmount : null,
            });

            if (data) {
                this.lastSale = data.sale;
                this.clearCart();
                this.update(data);
                this.payOpen = false;
                this.doneOpen = true;
                if (autoPrint) this.print(paper);
            } else {
                // Most often the stock or a price changed, so show the bill as it is now.
                this.payError = message;
                await this.refresh();
                if (!this.cart.length) {
                    this.payOpen = false;
                    this.toast(message, 'error');
                }
            }
            this.processing = false;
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
            return this.discountOpen || this.payOpen || this.clearOpen || this.doneOpen || !!this.bargainLine || !!this.sizing;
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

        longDate,

        rs(amount) {
            return 'Rs. ' + Math.round(amount).toLocaleString('en-PK');
        },

        toast(message, type = 'success') {
            this.$store.toasts.push(message, { type });
        },
    };
}
