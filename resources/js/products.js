/**
 * Products page: catalogue table, categories and brands.
 *
 * Stage A: everything runs in the browser on dummy data and nothing is
 * saved. In Stage B each save() posts to the server and the table reloads
 * from the database; the field names already match the planned tables.
 */
const PAGE_SIZE = 10;

// Category colour tiles. Full class names so Tailwind generates them.
const TONES = {
    emerald: 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400',
    sky: 'bg-sky-50 text-sky-600 dark:bg-sky-500/10 dark:text-sky-400',
    violet: 'bg-violet-50 text-violet-600 dark:bg-violet-500/10 dark:text-violet-400',
    rose: 'bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-400',
    amber: 'bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400',
    zinc: 'bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300',
};

const EMPTY_PRODUCT = {
    id: null,
    name: '',
    code: '',
    barcode: '',
    category_id: '',
    brand: '',
    purchase_price: '',
    retail_price: '',
    wholesale_price: '',
    min_stock: 5,
    opening_stock: 0,
    is_active: true,
};

export default function productsPage({ products, categories, brands, tab }) {
    return {
        tab,
        products,
        categories,
        brands,

        // Table state
        search: '',
        filterCategory: '',
        filterBrand: '',
        filterStatus: 'active',
        filterStock: '',
        sortKey: 'name',
        sortDir: 'asc',
        page: 1,
        selected: [],
        columns: { barcode: false, category: true, brand: true, purchase: true, wholesale: true, margin: true, stock: true },
        loading: true,

        // Popups
        formOpen: false,
        form: { ...EMPTY_PRODUCT },
        touched: {},
        confirm: { open: false, ids: [], activate: false },
        catOpen: false,
        catForm: { id: null, name: '', icon: 'tag' },
        brandOpen: false,
        brandForm: { id: null, name: '', country: '' },
        deleteTarget: null,

        init() {
            // A short skeleton shows the loading state the real API will have.
            setTimeout(() => (this.loading = false), 450);
            this.$watch('tab', (value) => {
                const url = new URL(window.location);
                value === 'products' ? url.searchParams.delete('tab') : url.searchParams.set('tab', value);
                window.history.replaceState({}, '', url);
            });
            for (const key of ['search', 'filterCategory', 'filterBrand', 'filterStatus', 'filterStock']) {
                this.$watch(key, () => {
                    this.page = 1;
                    this.selected = [];
                });
            }
        },

        // ---- Table ------------------------------------------------------

        stockStatus(p) {
            if (p.stock === 0) return 'out';
            if (p.stock <= p.min_stock) return 'low';
            return 'available';
        },

        margin(p) {
            if (!p.retail_price) return 0;
            return ((p.retail_price - p.purchase_price) / p.retail_price) * 100;
        },

        get filtered() {
            const q = this.search.trim().toLowerCase();
            const list = this.products.filter((p) => {
                if (this.filterStatus === 'active' && !p.is_active) return false;
                if (this.filterStatus === 'inactive' && p.is_active) return false;
                if (this.filterCategory && p.category_id !== Number(this.filterCategory)) return false;
                if (this.filterBrand && p.brand !== this.filterBrand) return false;
                if (this.filterStock && this.stockStatus(p) !== this.filterStock) return false;
                if (!q) return true;
                return [p.name, p.code, p.barcode, p.brand, this.categoryName(p.category_id)].some((v) => String(v).toLowerCase().includes(q));
            });

            const dir = this.sortDir === 'asc' ? 1 : -1;
            const value = (p) => (this.sortKey === 'margin' ? this.margin(p) : this.sortKey === 'category' ? this.categoryName(p.category_id) : p[this.sortKey]);
            return list.sort((a, b) => {
                const x = value(a);
                const y = value(b);
                return (typeof x === 'string' ? x.localeCompare(y) : x - y) * dir;
            });
        },

        get pageCount() {
            return Math.max(1, Math.ceil(this.filtered.length / PAGE_SIZE));
        },

        get rows() {
            const start = (this.page - 1) * PAGE_SIZE;
            return this.filtered.slice(start, start + PAGE_SIZE);
        },

        get rangeLabel() {
            const total = this.filtered.length;
            if (!total) return 'No products';
            const start = (this.page - 1) * PAGE_SIZE + 1;
            return `${start}–${Math.min(start + PAGE_SIZE - 1, total)} of ${total}`;
        },

        get activeFilterCount() {
            return [this.filterCategory, this.filterBrand, this.filterStock].filter(Boolean).length + (this.filterStatus !== 'active' ? 1 : 0);
        },

        resetFilters() {
            this.search = '';
            this.filterCategory = '';
            this.filterBrand = '';
            this.filterStock = '';
            this.filterStatus = 'active';
        },

        sortBy(key) {
            if (this.sortKey === key) {
                this.sortDir = this.sortDir === 'asc' ? 'desc' : 'asc';
            } else {
                this.sortKey = key;
                this.sortDir = ['name', 'code', 'brand', 'category'].includes(key) ? 'asc' : 'desc';
            }
        },

        ariaSort(key) {
            return this.sortKey === key ? (this.sortDir === 'asc' ? 'ascending' : 'descending') : 'none';
        },

        // ---- Selection --------------------------------------------------

        get allOnPageSelected() {
            return this.rows.length > 0 && this.rows.every((p) => this.selected.includes(p.id));
        },

        toggleAll() {
            const ids = this.rows.map((p) => p.id);
            this.selected = this.allOnPageSelected ? this.selected.filter((id) => !ids.includes(id)) : [...new Set([...this.selected, ...ids])];
        },

        toggle(id) {
            this.selected = this.selected.includes(id) ? this.selected.filter((x) => x !== id) : [...this.selected, id];
        },

        exportSelected() {
            const rows = this.products.filter((p) => this.selected.includes(p.id));
            const header = ['Code', 'Barcode', 'Name', 'Category', 'Brand', 'Purchase price', 'Retail price', 'Wholesale price', 'Stock', 'Min stock', 'Status'];
            const csv = [header, ...rows.map((p) => [p.code, p.barcode, p.name, this.categoryName(p.category_id), p.brand, p.purchase_price, p.retail_price, p.wholesale_price, p.stock, p.min_stock, p.is_active ? 'Active' : 'Inactive'])]
                .map((r) => r.map((v) => `"${String(v).replaceAll('"', '""')}"`).join(','))
                .join('\n');
            const link = document.createElement('a');
            link.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv' }));
            link.download = 'products.csv';
            link.click();
            this.toast(`Exported ${rows.length} products.`);
        },

        // ---- Activate / deactivate --------------------------------------

        askStatus(ids, activate) {
            this.confirm = { open: true, ids, activate };
        },

        applyStatus() {
            const { ids, activate } = this.confirm;
            for (const p of this.products) if (ids.includes(p.id)) p.is_active = activate;
            this.toast(`${ids.length === 1 ? this.product(ids[0]).name : ids.length + ' products'} ${activate ? 'activated' : 'deactivated'}.`);
            this.confirm.open = false;
            this.selected = [];
        },

        // ---- Product form -----------------------------------------------

        openCreate() {
            const next = Math.max(...this.products.map((p) => p.id)) + 1;
            this.form = { ...EMPTY_PRODUCT, code: `PRD-${String(next).padStart(3, '0')}` };
            this.touched = {};
            this.formOpen = true;
        },

        openEdit(p) {
            this.form = { ...EMPTY_PRODUCT, ...p };
            this.touched = {};
            this.formOpen = true;
        },

        generateBarcode() {
            // EAN-13 with the 896 (Pakistan) prefix and a valid check digit.
            const body = '8964' + String(Math.floor(Math.random() * 1e8)).padStart(8, '0');
            const sum = [...body].reduce((acc, d, i) => acc + Number(d) * (i % 2 ? 3 : 1), 0);
            this.form.barcode = body + ((10 - (sum % 10)) % 10);
        },

        get formMargin() {
            const cost = Number(this.form.purchase_price);
            const retail = Number(this.form.retail_price);
            if (!cost || !retail) return null;
            return { amount: retail - cost, percent: ((retail - cost) / retail) * 100 };
        },

        get formErrors() {
            const f = this.form;
            const e = {};
            if (!f.name.trim()) e.name = 'Enter the product name.';
            if (!f.code.trim()) e.code = 'Enter a product code.';
            else if (this.products.some((p) => p.code.toLowerCase() === f.code.trim().toLowerCase() && p.id !== f.id)) e.code = 'Another product already uses this code.';
            if (f.barcode && this.products.some((p) => p.barcode === f.barcode && p.id !== f.id)) e.barcode = 'Another product already uses this barcode.';
            if (!f.category_id) e.category_id = 'Choose a category.';
            if (!f.brand) e.brand = 'Choose a brand.';
            if (!(Number(f.purchase_price) > 0)) e.purchase_price = 'Enter the purchase cost.';
            if (!(Number(f.retail_price) > 0)) e.retail_price = 'Enter the retail price.';
            else if (Number(f.retail_price) < Number(f.purchase_price)) e.retail_price = 'Retail price is below the purchase cost.';
            if (f.wholesale_price !== '' && Number(f.wholesale_price) > 0) {
                if (Number(f.wholesale_price) > Number(f.retail_price)) e.wholesale_price = 'Wholesale should not be above retail.';
                else if (Number(f.wholesale_price) < Number(f.purchase_price)) e.wholesale_price = 'Wholesale is below the purchase cost.';
            }
            if (Number(f.min_stock) < 0) e.min_stock = 'Cannot be negative.';
            return e;
        },

        error(field) {
            return this.touched[field] || this.touched._submit ? this.formErrors[field] : null;
        },

        save() {
            this.touched._submit = true;
            if (Object.keys(this.formErrors).length) return;

            const f = this.form;
            const category = this.categories.find((c) => c.id === Number(f.category_id));
            const record = {
                ...f,
                category_id: Number(f.category_id),
                category: category.name,
                icon: category.icon,
                tone: category.tone,
                purchase_price: Number(f.purchase_price),
                retail_price: Number(f.retail_price),
                wholesale_price: Number(f.wholesale_price) || Number(f.retail_price),
                min_stock: Number(f.min_stock) || 0,
                updated_at: new Date().toISOString(),
            };

            if (f.id) {
                Object.assign(this.product(f.id), record);
                this.toast(`${record.name} updated.`);
            } else {
                record.id = Math.max(...this.products.map((p) => p.id)) + 1;
                record.stock = Number(f.opening_stock) || 0;
                this.products.unshift(record);
                this.resetFilters();
                this.sortKey = 'updated_at';
                this.sortDir = 'desc';
                this.page = 1;
                this.toast(`${record.name} added to the catalogue.`);
            }
            this.formOpen = false;
        },

        // ---- Categories and brands --------------------------------------

        categoryName(id) {
            return this.categories.find((c) => c.id === id)?.name ?? '—';
        },

        countIn(field, value) {
            return this.products.filter((p) => p[field] === value).length;
        },

        stockValueIn(categoryId) {
            return this.products.filter((p) => p.category_id === categoryId).reduce((sum, p) => sum + p.stock * p.purchase_price, 0);
        },

        openCategory(c = null) {
            this.catForm = c ? { ...c } : { id: null, name: '', icon: 'tag', tone: 'zinc' };
            this.catOpen = true;
        },

        saveCategory() {
            const name = this.catForm.name.trim();
            if (!name || this.categoryExists) return;
            if (this.catForm.id) {
                Object.assign(this.categories.find((c) => c.id === this.catForm.id), { ...this.catForm, name });
            } else {
                this.categories.push({ ...this.catForm, name, id: Math.max(...this.categories.map((c) => c.id)) + 1 });
            }
            this.toast(`Category “${name}” saved.`);
            this.catOpen = false;
        },

        get categoryExists() {
            const name = this.catForm.name.trim().toLowerCase();
            return this.categories.some((c) => c.name.toLowerCase() === name && c.id !== this.catForm.id);
        },

        get brandsByUsage() {
            return [...this.brands].sort((x, y) => this.countIn('brand', y.name) - this.countIn('brand', x.name) || x.name.localeCompare(y.name));
        },

        openBrand(b = null) {
            this.brandForm = b ? { ...b } : { id: null, name: '', country: '' };
            this.brandOpen = true;
        },

        get brandExists() {
            const name = this.brandForm.name.trim().toLowerCase();
            return this.brands.some((b) => b.name.toLowerCase() === name && b.id !== this.brandForm.id);
        },

        saveBrand() {
            const name = this.brandForm.name.trim();
            if (!name || this.brandExists) return;
            if (this.brandForm.id) {
                const brand = this.brands.find((b) => b.id === this.brandForm.id);
                for (const p of this.products) if (p.brand === brand.name) p.brand = name;
                Object.assign(brand, { ...this.brandForm, name });
            } else {
                this.brands.push({ ...this.brandForm, name, id: Math.max(...this.brands.map((b) => b.id)) + 1 });
            }
            this.toast(`Brand “${name}” saved.`);
            this.brandOpen = false;
        },

        askDelete(kind, item) {
            this.deleteTarget = { kind, item };
        },

        confirmDelete() {
            const { kind, item } = this.deleteTarget;
            if (kind === 'category') this.categories = this.categories.filter((c) => c.id !== item.id);
            else this.brands = this.brands.filter((b) => b.id !== item.id);
            this.toast(`${kind === 'category' ? 'Category' : 'Brand'} “${item.name}” deleted.`);
            this.deleteTarget = null;
        },

        // ---- Helpers ----------------------------------------------------

        tone(name) {
            return TONES[name] ?? TONES.zinc;
        },

        product(id) {
            return this.products.find((p) => p.id === id);
        },

        rs(amount) {
            return 'Rs. ' + Math.round(amount).toLocaleString('en-PK');
        },

        ago(iso) {
            const days = Math.floor((Date.now() - new Date(iso)) / 86400000);
            if (days <= 0) return 'Today';
            if (days === 1) return 'Yesterday';
            if (days < 30) return `${days} days ago`;
            return new Date(iso).toLocaleDateString('en-PK', { day: 'numeric', month: 'short' });
        },

        toast(message, type = 'success') {
            this.$store.toasts.push(message, { type });
        },
    };
}
