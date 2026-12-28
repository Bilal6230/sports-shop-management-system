/**
 * Products page: catalogue table, categories and brands.
 *
 * Every change is saved on the server, which checks it again and answers with
 * the fresh lists. Stock and barcodes belong to a product's sizes.
 */
import { downloadCsv, send } from './helpers';
import { barcodeSvg, LABEL_PAPERS, printLabels } from './labels';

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
    category_id: '',
    brand_id: '',
    purchase_price: '',
    has_purchases: false,
    retail_price: '',
    wholesale_price: '',
    min_stock: 0,
    is_active: true,
    has_sizes: false,
    sizes: [],
};

const MAX_SIZES = 60;

let nextKey = 1;
const newSize = (name = '') => ({ key: nextKey++, id: null, name, barcode: '', opening_stock: '' });

const same = (a, b) => String(a ?? '').trim().toLowerCase() === String(b ?? '').trim().toLowerCase();

/** Turn "39-45" or "S, M, L" into a list of sizes. */
function parseSizes(text) {
    return text
        .split(',')
        .map((part) => part.trim())
        .filter(Boolean)
        .flatMap((part) => {
            const [, from, to] = part.match(/^(\d{1,3})\s*[-–]\s*(\d{1,3})$/) ?? [];
            const count = to - from + 1;
            return count > 1 && count <= MAX_SIZES ? Array.from({ length: count }, (_, i) => String(Number(from) + i)) : [part];
        });
}

export default function productsPage({ products, categories, brands, tab, lowStock }) {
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
        columns: { category: true, brand: true, purchase: true, wholesale: true, margin: true, stock: true },
        loading: true,

        // Popups
        formOpen: false,
        form: { ...EMPTY_PRODUCT },
        touched: {},
        serverErrors: {},
        sizeInput: '',
        saving: false,
        confirm: { open: false, ids: [], activate: false },
        catOpen: false,
        catForm: { id: null, name: '', icon: 'tag' },
        brandOpen: false,
        brandForm: { id: null, name: '', country: '' },
        deleteTarget: null,

        // Barcode labels
        labels: { open: false, rows: [], paper: 'roll-50x25', price: true },
        labelPapers: LABEL_PAPERS,
        labelSheet: [],

        init() {
            this.loading = false;

            // "Edit product" on the Inventory page opens the form here.
            const url = new URL(window.location);
            const edit = this.product(Number(url.searchParams.get('edit')));
            if (edit) this.$nextTick(() => this.openEdit(edit));
            url.searchParams.delete('edit');
            window.history.replaceState({}, '', url);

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
            if (p.stock <= 0) return 'out';
            // One size running out matters, even when the others are fine.
            if (p.sizes.some((size) => size.stock <= p.min_stock)) return 'low';
            return 'available';
        },

        hasSizes(p) {
            return p.sizes.some((size) => size.name !== '');
        },

        sizesLabel(p) {
            return p.sizes.map((size) => size.name).join(', ');
        },

        margin(p) {
            if (!p.retail_price) return 0;
            return ((p.retail_price - p.purchase_price) / p.retail_price) * 100;
        },

        get averageMargin() {
            const active = this.products.filter((p) => p.is_active);
            return active.length ? (active.reduce((sum, p) => sum + this.margin(p), 0) / active.length).toFixed(1) + '%' : '—';
        },

        get filtered() {
            const q = this.search.trim().toLowerCase();
            const list = this.products.filter((p) => {
                if (this.filterStatus === 'active' && !p.is_active) return false;
                if (this.filterStatus === 'inactive' && p.is_active) return false;
                if (this.filterCategory && p.category_id !== Number(this.filterCategory)) return false;
                if (this.filterBrand && p.brand_id !== Number(this.filterBrand)) return false;
                if (this.filterStock && this.stockStatus(p) !== this.filterStock) return false;
                if (!q) return true;
                return [p.name, p.code, ...p.sizes.map((size) => size.barcode), p.brand, this.categoryName(p.category_id)].some((v) => String(v).toLowerCase().includes(q));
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
            const header = ['Code', 'Name', 'Size', 'Barcode', 'Category', 'Brand', 'Purchase price', 'Retail price', 'Wholesale price', 'Stock', 'Min stock', 'Status'];
            const lines = rows.flatMap((p) => p.sizes.map((size) => [p.code, p.name, size.name, size.barcode, this.categoryName(p.category_id), p.brand, p.purchase_price, p.retail_price, p.wholesale_price, size.stock, p.min_stock, p.is_active ? 'Active' : 'Inactive']));
            downloadCsv('products.csv', [header, ...lines]);
            this.toast(`Exported ${rows.length} products.`);
        },

        // ---- Activate / deactivate --------------------------------------

        askStatus(ids, activate) {
            this.confirm = { open: true, ids, activate };
        },

        async applyStatus() {
            const { ids, activate } = this.confirm;
            const name = ids.length === 1 ? this.product(ids[0]).name : `${ids.length} products`;
            const { data } = await this.submit('PUT', '/products/status', { ids, is_active: activate });
            if (!data) return;
            this.toast(`${name} ${activate ? 'activated' : 'deactivated'}.`);
            this.confirm.open = false;
            this.selected = [];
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

        // ---- Product form -----------------------------------------------

        openCreate() {
            const next = Math.max(0, ...this.products.map((p) => p.id)) + 1;
            this.showForm({ ...EMPTY_PRODUCT, min_stock: lowStock, code: `PRD-${String(next).padStart(3, '0')}`, sizes: [newSize()] });
        },

        openEdit(p) {
            this.showForm({
                ...EMPTY_PRODUCT,
                ...p,
                brand_id: p.brand_id ?? '',
                has_sizes: this.hasSizes(p),
                sizes: p.sizes.map((size) => ({ ...newSize(), ...size })),
            });
        },

        showForm(form) {
            this.form = form;
            this.touched = {};
            this.serverErrors = {};
            this.sizeInput = '';
            this.formOpen = true;
        },

        // ---- Sizes in the form --------------------------------------------

        // Going back to a single stock count is only possible with one saved size left.
        get canToggleSizes() {
            return !this.form.has_sizes || this.form.sizes.filter((size) => size.id).length <= 1;
        },

        toggleSizes() {
            if (!this.canToggleSizes) return;
            const saved = this.form.sizes.find((size) => size.id);
            this.form.has_sizes = !this.form.has_sizes;
            this.serverErrors = {};
            if (this.form.has_sizes) {
                // Stock that is already counted stays in the list, to be given a size.
                this.form.sizes = saved ? [saved] : [];
                this.$nextTick(() => document.getElementById('pf-sizes')?.focus());
            } else {
                this.form.sizes = [saved ? { ...saved, name: '' } : newSize()];
            }
        },

        addSizes() {
            const taken = new Set(this.form.sizes.map((size) => size.name.trim().toLowerCase()));
            for (const name of parseSizes(this.sizeInput)) {
                if (taken.has(name.toLowerCase()) || this.form.sizes.length >= MAX_SIZES) continue;
                taken.add(name.toLowerCase());
                this.form.sizes.push(newSize(name));
            }
            this.sizeInput = '';
            this.serverErrors = {};
        },

        removeSize(key) {
            this.form.sizes = this.form.sizes.filter((size) => size.key !== key);
            this.serverErrors = {};
        },

        get formStock() {
            return this.form.sizes.reduce((sum, size) => sum + (size.id ? size.stock : Number(size.opening_stock) || 0), 0);
        },

        // First problem with one row of the size list.
        sizeError(size, index) {
            if (!this.touched._submit) return null;
            return this.sizeProblem(size) ?? ['id', 'name', 'opening_stock', 'barcode'].map((field) => this.serverErrors[`sizes.${index}.${field}`]).find(Boolean) ?? null;
        },

        sizeProblem(size) {
            const others = this.form.sizes.filter((s) => s.key !== size.key);
            if (this.form.has_sizes) {
                if (!size.name.trim()) return 'Enter the size.';
                if (others.some((s) => same(s.name, size.name))) return 'This size is listed twice.';
            }
            const opening = Number(size.opening_stock);
            if (!size.id && (opening < 0 || !Number.isInteger(opening))) return 'Stock must be a whole number.';
            if (size.barcode?.trim()) {
                if (!/^[A-Za-z0-9-]+$/.test(size.barcode.trim())) return 'Use only letters, numbers and dashes in the barcode.';
                if (others.some((s) => same(s.barcode, size.barcode))) return 'This barcode is used twice.';
                if (this.products.some((p) => p.id !== this.form.id && p.sizes.some((s) => same(s.barcode, size.barcode)))) return 'Another product already uses this barcode.';
            }
            return null;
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
            if (!f.category_id) e.category_id = 'Choose a category.';
            if (!(Number(f.purchase_price) > 0)) e.purchase_price = 'Enter the purchase cost.';
            if (!(Number(f.retail_price) > 0)) e.retail_price = 'Enter the retail price.';
            else if (Number(f.retail_price) < Number(f.purchase_price)) e.retail_price = 'Retail price is below the purchase cost.';
            if (f.wholesale_price !== '' && Number(f.wholesale_price) > 0) {
                if (Number(f.wholesale_price) > Number(f.retail_price)) e.wholesale_price = 'Wholesale should not be above retail.';
                else if (Number(f.wholesale_price) < Number(f.purchase_price)) e.wholesale_price = 'Wholesale is below the purchase cost.';
            }
            if (!Number.isInteger(Number(f.retail_price))) e.retail_price ??= 'Use whole rupees.';
            if (!Number.isInteger(Number(f.wholesale_price))) e.wholesale_price ??= 'Use whole rupees.';
            if (f.min_stock === '' || Number(f.min_stock) < 0 || !Number.isInteger(Number(f.min_stock))) e.min_stock = 'Enter a whole number.';
            if (!f.sizes.length) e.sizes = 'Add at least one size.';
            else if (f.sizes.some((size) => this.sizeProblem(size))) e.sizes = 'Check the sizes marked in red.';
            return e;
        },

        error(field) {
            const problem = this.touched[field] || this.touched._submit ? this.formErrors[field] : null;
            return problem ?? this.serverErrors[field] ?? null;
        },

        async save() {
            if (this.sizeInput.trim()) this.addSizes();
            this.touched._submit = true;
            this.serverErrors = {};
            if (Object.keys(this.formErrors).length) return;

            const f = this.form;
            const body = {
                name: f.name.trim(),
                code: f.code,
                category_id: Number(f.category_id),
                brand_id: Number(f.brand_id) || null,
                purchase_price: Number(f.purchase_price),
                retail_price: Number(f.retail_price),
                wholesale_price: Number(f.wholesale_price) || null,
                min_stock: Number(f.min_stock),
                is_active: f.is_active,
                sizes: f.sizes.map((size) => ({
                    ...(size.id ? { id: size.id } : { opening_stock: Number(size.opening_stock) || 0 }),
                    name: size.name.trim(),
                    barcode: size.barcode?.trim(),
                })),
            };

            const { data, errors } = f.id ? await this.submit('PUT', `/products/${f.id}`, body) : await this.submit('POST', '/products', body);
            if (!data) {
                this.serverErrors = errors;
                return;
            }

            if (!f.id) {
                // Show the new product at the top.
                this.resetFilters();
                this.sortKey = 'id';
                this.sortDir = 'desc';
                this.page = 1;
            }
            this.formOpen = false;
            this.toast(f.id ? `${body.name} updated.` : `${body.name} added to the catalogue.`);
        },

        // ---- Barcode labels -------------------------------------------------

        openLabels(ids) {
            this.labels.rows = this.products
                .filter((p) => ids.includes(p.id))
                .flatMap((p) => p.sizes.map((size) => ({ id: size.id, name: p.name, size: size.name, barcode: size.barcode, price: p.retail_price, copies: Math.max(0, size.stock) })));
            this.labels.open = true;
        },

        labelCopies(row) {
            return Math.max(0, Math.floor(Number(row.copies) || 0));
        },

        get labelCount() {
            return this.labels.rows.reduce((sum, row) => sum + this.labelCopies(row), 0);
        },

        async printLabels() {
            const sheet = [];
            for (const row of this.labels.rows.filter((row) => this.labelCopies(row))) {
                const svg = await barcodeSvg(row.barcode);
                for (let i = 0; i < this.labelCopies(row); i++) sheet.push({ ...row, svg, key: `${row.id}-${i}` });
            }
            this.labelSheet = sheet;
            this.$nextTick(() => printLabels(this.labels.paper));
        },

        // ---- Categories and brands --------------------------------------

        categoryName(id) {
            return this.categories.find((c) => c.id === id)?.name ?? '—';
        },

        shareOf(brand) {
            return this.products.length ? (this.countIn('brand_id', brand.id) / this.products.length) * 100 : 0;
        },

        countIn(field, value) {
            return this.products.filter((p) => p[field] === value).length;
        },

        stockValueIn(categoryId) {
            return this.products.filter((p) => p.category_id === categoryId).reduce((sum, p) => sum + p.stock * p.purchase_price, 0);
        },

        openCategory(c = null) {
            this.catForm = c ? { ...c } : { id: null, name: '', icon: 'tag' };
            this.catOpen = true;
        },

        async saveCategory() {
            const { id, icon } = this.catForm;
            const name = this.catForm.name.trim();
            if (!name || this.categoryExists) return;
            const { data } = id ? await this.submit('PUT', `/categories/${id}`, { name, icon }) : await this.submit('POST', '/categories', { name, icon });
            if (!data) return;
            this.toast(`Category “${name}” saved.`);
            this.catOpen = false;
        },

        get categoryExists() {
            const name = this.catForm.name.trim().toLowerCase();
            return this.categories.some((c) => c.name.toLowerCase() === name && c.id !== this.catForm.id);
        },

        get brandsByUsage() {
            return [...this.brands].sort((x, y) => this.countIn('brand_id', y.id) - this.countIn('brand_id', x.id) || x.name.localeCompare(y.name));
        },

        openBrand(b = null) {
            this.brandForm = b ? { ...b } : { id: null, name: '', country: '' };
            this.brandOpen = true;
        },

        get brandExists() {
            const name = this.brandForm.name.trim().toLowerCase();
            return this.brands.some((b) => b.name.toLowerCase() === name && b.id !== this.brandForm.id);
        },

        async saveBrand() {
            const { id } = this.brandForm;
            const name = this.brandForm.name.trim();
            if (!name || this.brandExists) return;
            const body = { name, country: this.brandForm.country?.trim() || null };
            const { data } = id ? await this.submit('PUT', `/brands/${id}`, body) : await this.submit('POST', '/brands', body);
            if (!data) return;
            this.toast(`Brand “${name}” saved.`);
            this.brandOpen = false;
        },

        askDelete(kind, item) {
            this.deleteTarget = { kind, item };
        },

        async confirmDelete() {
            const { kind, item } = this.deleteTarget;
            const { data } = await this.submit('DELETE', `/${kind === 'category' ? 'categories' : 'brands'}/${item.id}`);
            if (!data) return;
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
