/**
 * Reports page: one page, every report.
 *
 * Each report is built in the browser from the same demo records the other
 * screens use, so the numbers agree everywhere. Every report returns the same
 * shape (summary cards, an optional chart, and a table), which one Blade
 * template renders. In Stage B the same shape comes from a report endpoint.
 */
import {
    Chart,
    BarController,
    BarElement,
    LineController,
    LineElement,
    PointElement,
    CategoryScale,
    LinearScale,
    Tooltip,
} from 'chart.js';
import { rs, downloadCsv } from './helpers';

Chart.register(BarController, BarElement, LineController, LineElement, PointElement, CategoryScale, LinearScale, Tooltip);

const DAY = 86400000;

const startOfDay = (d) => {
    const x = new Date(d);
    x.setHours(0, 0, 0, 0);
    return x;
};
const endOfDay = (d) => new Date(startOfDay(d).getTime() + DAY - 1);
const ymd = (d) => [d.getFullYear(), d.getMonth() + 1, d.getDate()].map((n) => String(n).padStart(2, '0')).join('-');
const fmtDay = (d) => d.toLocaleDateString('en-PK', { weekday: 'short', day: 'numeric', month: 'short' });
const fmtShort = (d) => d.toLocaleDateString('en-PK', { day: 'numeric', month: 'short' });

export const PERIODS = {
    today: 'Today',
    yesterday: 'Yesterday',
    week: 'This week',
    '7d': 'Last 7 days',
    month: 'This month',
    lastMonth: 'Last month',
    '30d': 'Last 30 days',
    custom: 'Custom dates',
};

const FORMATS = {
    rs: (v) => rs(v),
    int: (v) => Math.round(v).toLocaleString('en-PK'),
    pct: (v) => (v === null || Number.isNaN(v) ? '—' : `${v.toFixed(1)}%`),
    text: (v) => v ?? '—',
    signed: (v) => (v > 0 ? '+' : v < 0 ? '−' : '') + Math.abs(Math.round(v)).toLocaleString('en-PK'),
};

export default function reportsPage({ data, report, titles, descriptions }) {
    const productById = Object.fromEntries(data.products.map((p) => [p.id, p]));
    // Kept outside Alpine's reactive state: Chart.js breaks when wrapped in a proxy.
    let chart = null;
    let pending = null;
    let runs = 0;

    return {
        ...data,
        report,
        titles,
        descriptions,
        periods: PERIODS,
        period: '7d',
        from: ymd(new Date(Date.now() - 6 * DAY)),
        to: ymd(new Date()),
        groupBy: 'day',
        rankBy: 'units',
        loading: true,
        res: null,

        init() {
            setTimeout(() => {
                this.loading = false;
                this.$nextTick(() => this.drawChart());
            }, 450);
            this.$watch('report', (value) => {
                const url = new URL(window.location);
                value === 'sales' ? url.searchParams.delete('report') : url.searchParams.set('report', value);
                window.history.replaceState({}, '', url);
            });
            for (const key of ['report', 'period', 'from', 'to', 'groupBy', 'rankBy']) this.$watch(key, () => this.scheduleChart());
            window.addEventListener('theme-changed', () => this.scheduleChart());
        },

        // ---- Period -----------------------------------------------------

        get range() {
            const now = new Date();
            const today = startOfDay(now);
            switch (this.period) {
                case 'today':
                    return { from: today, to: endOfDay(now) };
                case 'yesterday':
                    return { from: new Date(today - DAY), to: new Date(today - 1) };
                case 'week': {
                    const monday = new Date(today - ((today.getDay() + 6) % 7) * DAY);
                    return { from: monday, to: endOfDay(now) };
                }
                case 'month':
                    return { from: new Date(now.getFullYear(), now.getMonth(), 1), to: endOfDay(now) };
                case 'lastMonth':
                    return { from: new Date(now.getFullYear(), now.getMonth() - 1, 1), to: new Date(new Date(now.getFullYear(), now.getMonth(), 1) - 1) };
                case '30d':
                    return { from: new Date(today - 29 * DAY), to: endOfDay(now) };
                case 'custom': {
                    const from = this.from ? startOfDay(`${this.from}T00:00`) : today;
                    const to = this.to ? endOfDay(`${this.to}T00:00`) : endOfDay(now);
                    return from <= to ? { from, to } : { from: startOfDay(to), to: endOfDay(from) };
                }
                default:
                    return { from: new Date(today - 6 * DAY), to: endOfDay(now) };
            }
        },

        get rangeLabel() {
            const { from, to } = this.range;
            if (ymd(from) === ymd(to)) return fmtDay(from);
            return `${fmtShort(from)} – ${to.toLocaleDateString('en-PK', { day: 'numeric', month: 'short', year: 'numeric' })}`;
        },

        get days() {
            const { from, to } = this.range;
            return Math.round((startOfDay(to) - startOfDay(from)) / DAY) + 1;
        },

        within(iso) {
            const t = new Date(iso);
            return t >= this.range.from && t <= this.range.to;
        },

        // Grouping key and label for a date, by day, week (from Monday) or month.
        bucket(date) {
            const d = startOfDay(date);
            if (this.groupBy === 'month') return { key: `${d.getFullYear()}-${d.getMonth()}`, label: d.toLocaleDateString('en-PK', { month: 'long', year: 'numeric' }) };
            if (this.groupBy === 'week') {
                const monday = new Date(d - ((d.getDay() + 6) % 7) * DAY);
                return { key: ymd(monday), label: `Week of ${fmtShort(monday)}` };
            }
            return { key: ymd(d), label: fmtDay(d) };
        },

        // Every bucket in the range, so days with no sales still show.
        get buckets() {
            const list = [];
            const seen = new Set();
            for (let t = startOfDay(this.range.from).getTime(); t <= this.range.to.getTime(); t += DAY) {
                const b = this.bucket(new Date(t));
                if (!seen.has(b.key)) {
                    seen.add(b.key);
                    list.push(b);
                }
            }
            return list;
        },

        // ---- Building blocks --------------------------------------------

        get periodSales() {
            return this.sales.filter((s) => this.within(s.created_at));
        },

        get periodReturns() {
            return this.returns.filter((r) => this.within(r.created_at));
        },

        get periodExchanges() {
            return this.exchanges.filter((e) => this.within(e.created_at));
        },

        itemCost(saleId, productId) {
            const sale = this.sales.find((s) => s.id === saleId);
            return sale?.items.find((i) => i.product_id === productId)?.cost ?? productById[productId]?.purchase_price ?? 0;
        },

        // Sales figures for one bucket of time (or the whole period).
        salesFigures(inBucket = () => true) {
            const sales = this.periodSales.filter((s) => inBucket(s.created_at));
            const returns = this.periodReturns.filter((r) => inBucket(r.created_at));
            const exchanges = this.periodExchanges.filter((e) => inBucket(e.created_at));

            const gross = sales.reduce((s, x) => s + x.subtotal, 0);
            const discount = sales.reduce((s, x) => s + x.discount, 0);
            const refunds = returns.reduce((s, r) => s + r.refund, 0);
            const exchangeNet = exchanges.reduce((s, e) => s + e.difference, 0);
            const net = gross - discount - refunds + exchangeNet;

            const cost =
                sales.reduce((s, x) => s + x.cost, 0) -
                returns.reduce((s, r) => s + r.items.reduce((c, i) => c + i.qty * this.itemCost(r.sale_id, i.product_id), 0), 0) +
                exchanges.reduce((s, e) => s + e.issued.reduce((c, i) => c + i.qty * (productById[i.product_id]?.purchase_price ?? 0), 0) - e.returned.reduce((c, i) => c + i.qty * this.itemCost(e.sale_id, i.product_id), 0), 0);

            return {
                invoices: sales.length,
                units: sales.reduce((s, x) => s + x.items.reduce((u, i) => u + i.qty, 0), 0),
                gross,
                discount,
                refunds,
                net,
                cost,
                profit: net - cost,
            };
        },

        // Units, revenue and profit per product in the period, after returns.
        get productSales() {
            const rows = Object.fromEntries(this.products.map((p) => [p.id, { product: p, units: 0, revenue: 0, profit: 0, last: null }]));
            for (const s of this.periodSales) {
                const ratio = s.subtotal ? s.total / s.subtotal : 1;
                for (const i of s.items) {
                    const row = rows[i.product_id];
                    const kept = i.qty - i.returned;
                    row.units += kept;
                    row.revenue += kept * i.price * ratio;
                    row.profit += kept * (i.price * ratio - i.cost);
                }
            }
            for (const s of this.sales) {
                for (const i of s.items) {
                    const row = rows[i.product_id];
                    if (!row.last || s.created_at > row.last) row.last = s.created_at;
                }
            }
            return Object.values(rows);
        },

        // ---- Reports ----------------------------------------------------

        get result() {
            const result = this[`build_${this.report}`]();
            // A key unique to this run, so the table rebuilds its rows each time.
            const run = ++runs;
            result.rows = result.rows.map((row, i) => ({ ...row, _key: `${run}-${i}` }));
            return result;
        },

        get tableRows() {
            return this.res?.rows ?? [];
        },

        build_sales() {
            const total = this.salesFigures();
            const rows = this.buckets.map((b) => ({ period: b.label, ...this.salesFigures((iso) => this.bucket(new Date(iso)).key === b.key) }));
            const methods = ['Cash', 'Bank', 'JazzCash', 'Easypaisa'].map((m) => {
                const list = this.periodSales.filter((s) => s.payment === m);
                return { method: m, invoices: list.length, amount: list.reduce((s, x) => s + x.total, 0) };
            });
            return {
                kpis: [
                    { label: 'Net sales', value: rs(total.net), hint: `${total.invoices} invoices` },
                    { label: 'Profit', value: rs(total.profit), hint: total.net ? `${((total.profit / total.net) * 100).toFixed(1)}% margin` : 'No sales' },
                    { label: 'Average bill', value: rs(total.invoices ? (total.gross - total.discount) / total.invoices : 0), hint: `${total.units} units sold` },
                    { label: 'Discounts and refunds', value: rs(total.discount + total.refunds), hint: `${rs(total.discount)} off · ${rs(total.refunds)} refunded` },
                ],
                chart: {
                    type: 'combo',
                    labels: rows.map((r) => r.period.replace(/^Week of /, '')),
                    series: [
                        { label: 'Net sales', data: rows.map((r) => r.net) },
                        { label: 'Profit', data: rows.map((r) => r.profit) },
                    ],
                },
                columns: [
                    { key: 'period', label: this.groupBy === 'day' ? 'Day' : this.groupBy === 'week' ? 'Week' : 'Month', format: 'text' },
                    { key: 'invoices', label: 'Invoices', format: 'int', align: 'right' },
                    { key: 'units', label: 'Units', format: 'int', align: 'right' },
                    { key: 'gross', label: 'Gross sales', format: 'rs', align: 'right' },
                    { key: 'discount', label: 'Discounts', format: 'rs', align: 'right' },
                    { key: 'refunds', label: 'Refunds', format: 'rs', align: 'right' },
                    { key: 'net', label: 'Net sales', format: 'rs', align: 'right', strong: true },
                    { key: 'profit', label: 'Profit', format: 'rs', align: 'right' },
                ],
                rows: [...rows].reverse(),
                total: { period: 'Total', ...total },
                side: { title: 'By payment method', rows: methods.map((m) => ({ label: m.method, value: rs(m.amount), hint: `${m.invoices} invoices`, share: total.gross - total.discount ? (m.amount / (total.gross - total.discount)) * 100 : 0 })) },
                note: 'Net sales are after discounts and refunds, and include exchange differences.',
            };
        },

        build_profit() {
            const s = this.salesFigures();
            const expenses = this.expenses.filter((e) => this.within(e.created_at));
            const byCategory = this.expenseCategories
                .map((c) => ({ name: c.name, amount: expenses.filter((e) => e.category_id === c.id).reduce((t, e) => t + e.amount, 0) }))
                .filter((c) => c.amount)
                .sort((a, b) => b.amount - a.amount);
            const totalExpenses = byCategory.reduce((t, c) => t + c.amount, 0);
            const netProfit = s.profit - totalExpenses;
            const pct = (v) => (s.net ? (v / s.net) * 100 : null);

            return {
                kpis: [
                    { label: 'Net sales', value: rs(s.net), hint: `${s.invoices} invoices` },
                    { label: 'Gross profit', value: rs(s.profit), hint: s.net ? `${pct(s.profit).toFixed(1)}% of sales` : '—' },
                    { label: 'Expenses', value: rs(totalExpenses), hint: `${expenses.length} expenses` },
                    { label: 'Net profit', value: rs(netProfit), hint: netProfit >= 0 ? 'Profit for the period' : 'Loss for the period', tone: netProfit >= 0 ? 'good' : 'bad' },
                ],
                chart: null,
                statement: true,
                columns: [
                    { key: 'label', label: '', format: 'text' },
                    { key: 'amount', label: 'Amount', format: 'rs', align: 'right' },
                    { key: 'share', label: '% of sales', format: 'pct', align: 'right' },
                ],
                rows: [
                    { label: 'Sales', style: 'heading' },
                    { label: 'Gross sales', amount: s.gross, share: pct(s.gross), indent: true },
                    { label: 'Less discounts', amount: -s.discount, share: pct(-s.discount), indent: true },
                    { label: 'Less refunds, plus exchange differences', amount: s.net - s.gross + s.discount, share: pct(s.net - s.gross + s.discount), indent: true },
                    { label: 'Net sales', amount: s.net, share: pct(s.net), style: 'subtotal' },
                    { label: 'Cost of goods sold', amount: -s.cost, share: pct(-s.cost), indent: true },
                    { label: 'Gross profit', amount: s.profit, share: pct(s.profit), style: 'subtotal' },
                    { label: 'Expenses', style: 'heading' },
                    ...byCategory.map((c) => ({ label: c.name, amount: -c.amount, share: pct(-c.amount), indent: true })),
                    { label: 'Total expenses', amount: -totalExpenses, share: pct(-totalExpenses), style: 'subtotal' },
                    { label: netProfit >= 0 ? 'Net profit' : 'Net loss', amount: netProfit, share: pct(netProfit), style: 'total' },
                ],
                total: null,
                note: 'Cost of goods uses the purchase cost at the time of each sale. Purchases are stock, not expenses, so they do not appear here.',
            };
        },

        build_stock() {
            const moves = this.movements.filter((m) => this.within(m.created_at));
            const rows = this.products.map((p) => {
                const mine = moves.filter((m) => m.product_id === p.id);
                const sum = (types) => mine.filter((m) => types.includes(m.type)).reduce((t, m) => t + Math.abs(m.quantity), 0);
                const inUnits = mine.filter((m) => m.quantity > 0).reduce((t, m) => t + m.quantity, 0);
                const outUnits = mine.filter((m) => m.quantity < 0).reduce((t, m) => t - m.quantity, 0);
                return {
                    name: p.name,
                    code: p.code,
                    category: p.category,
                    opening: p.stock - inUnits + outUnits,
                    received: sum(['purchase', 'return', 'found', 'opening']),
                    sold: sum(['sale']),
                    lost: sum(['damaged', 'lost']),
                    adjusted: mine.filter((m) => m.type === 'count').reduce((t, m) => t + m.quantity, 0),
                    closing: p.stock,
                    status: p.stock === 0 ? 'Out of stock' : p.stock <= p.min_stock ? 'Low stock' : 'Available',
                };
            });
            const t = (k) => rows.reduce((s, r) => s + r[k], 0);
            return {
                kpis: [
                    { label: 'Units in stock', value: FORMATS.int(t('closing')), hint: `${rows.length} products` },
                    { label: 'Units received', value: FORMATS.int(t('received')), hint: 'Purchases, returns and found' },
                    { label: 'Units sold', value: FORMATS.int(t('sold')), hint: this.rangeLabel },
                    { label: 'Damaged or lost', value: FORMATS.int(t('lost')), hint: 'Removed from stock', tone: t('lost') ? 'bad' : null },
                ],
                chart: null,
                columns: [
                    { key: 'name', label: 'Product', format: 'text', sub: 'code' },
                    { key: 'category', label: 'Category', format: 'text' },
                    { key: 'opening', label: 'Opening', format: 'int', align: 'right' },
                    { key: 'received', label: 'In', format: 'int', align: 'right' },
                    { key: 'sold', label: 'Sold', format: 'int', align: 'right' },
                    { key: 'lost', label: 'Damaged / lost', format: 'int', align: 'right' },
                    { key: 'adjusted', label: 'Count adj.', format: 'signed', align: 'right' },
                    { key: 'closing', label: 'Closing', format: 'int', align: 'right', strong: true },
                    { key: 'status', label: 'Status', format: 'status' },
                ],
                rows: rows.sort((a, b) => a.name.localeCompare(b.name)),
                total: { name: 'Total', opening: t('opening'), received: t('received'), sold: t('sold'), lost: t('lost'), adjusted: t('adjusted'), closing: t('closing') },
                note: 'Opening is the stock at the start of the period, worked back from the movement history.',
            };
        },

        build_valuation() {
            const rows = this.categories.map((c) => {
                const list = this.products.filter((p) => p.category_id === c.id);
                const cost = list.reduce((s, p) => s + p.stock * p.purchase_price, 0);
                const retail = list.reduce((s, p) => s + p.stock * p.retail_price, 0);
                return { category: c.name, products: list.length, units: list.reduce((s, p) => s + p.stock, 0), cost, retail, profit: retail - cost, margin: retail ? ((retail - cost) / retail) * 100 : null };
            });
            const t = (k) => rows.reduce((s, r) => s + r[k], 0);
            const sorted = [...rows].sort((a, b) => b.cost - a.cost);
            return {
                kpis: [
                    { label: 'Stock at cost', value: rs(t('cost')), hint: `${FORMATS.int(t('units'))} units` },
                    { label: 'Stock at retail', value: rs(t('retail')), hint: 'If everything sold at retail' },
                    { label: 'Potential profit', value: rs(t('profit')), hint: `${((t('profit') / t('retail')) * 100).toFixed(1)}% margin` },
                    { label: 'Largest category', value: sorted[0].category, hint: `${((sorted[0].cost / t('cost')) * 100).toFixed(0)}% of stock value` },
                ],
                chart: { type: 'hbar', labels: sorted.map((r) => r.category), series: [{ label: 'Stock at cost', data: sorted.map((r) => r.cost) }] },
                columns: [
                    { key: 'category', label: 'Category', format: 'text' },
                    { key: 'products', label: 'Products', format: 'int', align: 'right' },
                    { key: 'units', label: 'Units', format: 'int', align: 'right' },
                    { key: 'cost', label: 'At cost', format: 'rs', align: 'right', strong: true },
                    { key: 'retail', label: 'At retail', format: 'rs', align: 'right' },
                    { key: 'profit', label: 'Potential profit', format: 'rs', align: 'right' },
                    { key: 'margin', label: 'Margin', format: 'pct', align: 'right' },
                ],
                rows: sorted,
                total: { category: 'Total', products: t('products'), units: t('units'), cost: t('cost'), retail: t('retail'), profit: t('profit'), margin: (t('profit') / t('retail')) * 100 },
                note: 'Valued at today’s stock, using each product’s current purchase and retail price. The period does not apply.',
                ignoresPeriod: true,
            };
        },

        build_purchases() {
            const list = this.purchases.filter((p) => this.within(p.created_at));
            const total = list.reduce((s, p) => s + p.total, 0);
            const suppliers = [...new Set(list.map((p) => p.supplier))]
                .map((name) => {
                    const mine = list.filter((p) => p.supplier === name);
                    return { label: name, amount: mine.reduce((s, p) => s + p.total, 0), count: mine.length };
                })
                .sort((a, b) => b.amount - a.amount);
            const units = list.reduce((s, p) => s + p.items.reduce((u, i) => u + i.qty, 0), 0);
            return {
                kpis: [
                    { label: 'Total purchased', value: rs(total), hint: `${list.length} purchases` },
                    { label: 'Units received', value: FORMATS.int(units), hint: `${new Set(list.flatMap((p) => p.items.map((i) => i.product_id))).size} different products` },
                    { label: 'Paid in cash', value: rs(list.filter((p) => p.paid_from === 'Cash').reduce((s, p) => s + p.total, 0)), hint: `Bank ${rs(list.filter((p) => p.paid_from === 'Bank').reduce((s, p) => s + p.total, 0))}` },
                    { label: 'Top supplier', value: suppliers[0]?.label ?? '—', hint: suppliers[0] ? rs(suppliers[0].amount) : 'No purchases' },
                ],
                chart: null,
                columns: [
                    { key: 'reference', label: 'Purchase', format: 'text', mono: true },
                    { key: 'date', label: 'Date', format: 'text' },
                    { key: 'supplier', label: 'Supplier', format: 'text' },
                    { key: 'items', label: 'Products', format: 'int', align: 'right' },
                    { key: 'units', label: 'Units', format: 'int', align: 'right' },
                    { key: 'paid_from', label: 'Paid from', format: 'text' },
                    { key: 'total', label: 'Total', format: 'rs', align: 'right', strong: true },
                ],
                rows: list.map((p) => ({ reference: p.reference, date: fmtDay(new Date(p.created_at)), supplier: p.supplier, items: p.items.length, units: p.items.reduce((u, i) => u + i.qty, 0), paid_from: p.paid_from, total: p.total })),
                total: { reference: 'Total', items: null, units, total },
                side: { title: 'By supplier', rows: suppliers.map((s) => ({ label: s.label, value: rs(s.amount), hint: `${s.count} purchases`, share: total ? (s.amount / total) * 100 : 0 })) },
            };
        },

        build_expenses() {
            const list = this.expenses.filter((e) => this.within(e.created_at));
            const total = list.reduce((s, e) => s + e.amount, 0);
            const byCategory = this.expenseCategories
                .map((c) => ({ label: c.name, amount: list.filter((e) => e.category_id === c.id).reduce((s, e) => s + e.amount, 0), count: list.filter((e) => e.category_id === c.id).length }))
                .filter((c) => c.amount)
                .sort((a, b) => b.amount - a.amount);
            return {
                kpis: [
                    { label: 'Total expenses', value: rs(total), hint: `${list.length} expenses` },
                    { label: 'Per day', value: rs(total / this.days), hint: `Over ${this.days} days` },
                    { label: 'Largest category', value: byCategory[0]?.label ?? '—', hint: byCategory[0] ? `${rs(byCategory[0].amount)} · ${((byCategory[0].amount / total) * 100).toFixed(0)}%` : 'No expenses' },
                    { label: 'Paid in cash', value: rs(list.filter((e) => e.paid_from === 'Cash').reduce((s, e) => s + e.amount, 0)), hint: 'From the shop drawer' },
                ],
                chart: byCategory.length ? { type: 'hbar', labels: byCategory.map((c) => c.label), series: [{ label: 'Spent', data: byCategory.map((c) => c.amount) }] } : null,
                columns: [
                    { key: 'reference', label: 'Expense', format: 'text', mono: true },
                    { key: 'date', label: 'Date', format: 'text' },
                    { key: 'category', label: 'Category', format: 'text' },
                    { key: 'description', label: 'Description', format: 'text' },
                    { key: 'paid_from', label: 'Paid from', format: 'text' },
                    { key: 'amount', label: 'Amount', format: 'rs', align: 'right', strong: true },
                ],
                rows: list.map((e) => ({ reference: e.reference, date: fmtDay(new Date(e.created_at)), category: this.expenseCategories.find((c) => c.id === e.category_id)?.name, description: e.description, paid_from: e.paid_from, amount: e.amount })),
                total: { reference: 'Total', amount: total },
            };
        },

        build_best() {
            const key = this.rankBy;
            const rows = this.productSales.filter((r) => r.units > 0).sort((a, b) => b[key] - a[key]);
            const top = rows.slice(0, 10);
            const totalRevenue = rows.reduce((s, r) => s + r.revenue, 0);
            return {
                kpis: [
                    { label: 'Best seller', value: rows[0]?.product.name ?? '—', hint: rows[0] ? `${rows[0].units} units · ${rs(rows[0].revenue)}` : 'No sales' },
                    { label: 'Products sold', value: FORMATS.int(rows.length), hint: `of ${this.products.length} in the catalogue` },
                    { label: 'Top 10 share', value: totalRevenue ? `${((top.reduce((s, r) => s + r.revenue, 0) / totalRevenue) * 100).toFixed(0)}%` : '—', hint: 'Of revenue in the period' },
                    { label: 'Units sold', value: FORMATS.int(rows.reduce((s, r) => s + r.units, 0)), hint: this.rangeLabel },
                ],
                chart: top.length ? { type: 'hbar', labels: top.map((r) => r.product.name), series: [{ label: { units: 'Units sold', revenue: 'Revenue', profit: 'Profit' }[key], data: top.map((r) => r[key]), money: key !== 'units' }] } : null,
                columns: [
                    { key: 'rank', label: '#', format: 'int' },
                    { key: 'name', label: 'Product', format: 'text', sub: 'code' },
                    { key: 'category', label: 'Category', format: 'text' },
                    { key: 'units', label: 'Units', format: 'int', align: 'right', strong: key === 'units' },
                    { key: 'revenue', label: 'Revenue', format: 'rs', align: 'right', strong: key === 'revenue' },
                    { key: 'profit', label: 'Profit', format: 'rs', align: 'right', strong: key === 'profit' },
                    { key: 'stock', label: 'In stock', format: 'int', align: 'right' },
                ],
                rows: rows.map((r, i) => ({ rank: i + 1, name: r.product.name, code: r.product.code, category: r.product.category, units: r.units, revenue: r.revenue, profit: r.profit, stock: r.product.stock })),
                total: null,
                ranking: true,
            };
        },

        build_slow() {
            const rows = this.productSales
                .filter((r) => r.product.is_active)
                .sort((a, b) => a.units - b.units || b.product.stock * b.product.purchase_price - a.product.stock * a.product.purchase_price);
            const unsold = rows.filter((r) => r.units === 0);
            const tied = unsold.reduce((s, r) => s + r.product.stock * r.product.purchase_price, 0);
            return {
                kpis: [
                    { label: 'Not sold in period', value: FORMATS.int(unsold.length), hint: `of ${rows.length} active products`, tone: unsold.length ? 'bad' : null },
                    { label: 'Cash tied up', value: rs(tied), hint: 'Stock of unsold products, at cost' },
                    { label: 'Slowest seller', value: rows[0]?.product.name ?? '—', hint: rows[0] ? `${rows[0].units} sold · ${rows[0].product.stock} in stock` : '' },
                    { label: 'Period', value: `${this.days} days`, hint: this.rangeLabel },
                ],
                chart: null,
                columns: [
                    { key: 'name', label: 'Product', format: 'text', sub: 'code' },
                    { key: 'category', label: 'Category', format: 'text' },
                    { key: 'units', label: 'Sold', format: 'int', align: 'right', strong: true },
                    { key: 'stock', label: 'In stock', format: 'int', align: 'right' },
                    { key: 'value', label: 'Stock at cost', format: 'rs', align: 'right' },
                    { key: 'last', label: 'Last sold', format: 'text' },
                ],
                rows: rows.slice(0, 12).map((r) => ({ name: r.product.name, code: r.product.code, category: r.product.category, units: r.units, stock: r.product.stock, value: r.product.stock * r.product.purchase_price, last: r.last ? fmtShort(new Date(r.last)) : 'Never' })),
                total: null,
                note: 'Consider a discount or bundle for products with stock that are not selling.',
            };
        },

        // ---- Output -----------------------------------------------------

        format(col, row) {
            const v = row[col.key];
            if (v === undefined || v === null) return '';
            return (FORMATS[col.format] ?? FORMATS.text)(v);
        },

        exportCsv(name) {
            const r = this.result;
            const cols = r.columns;
            const plain = (col, row) => {
                const v = row[col.key];
                return v === undefined || v === null ? '' : typeof v === 'number' ? Math.round(v * 100) / 100 : v;
            };
            const lines = [cols.map((c) => c.label || 'Item'), ...r.rows.map((row) => cols.map((c) => plain(c, row)))];
            if (r.total) lines.push(cols.map((c) => plain(c, r.total)));
            downloadCsv(`${name.toLowerCase().replaceAll(/[^a-z0-9]+/g, '-')}-${ymd(this.range.from)}-to-${ymd(this.range.to)}.csv`, lines);
            this.$store.toasts.push(`${name} report exported. It opens in Excel.`, { type: 'success' });
        },

        print() {
            window.print();
        },

        // ---- Chart ------------------------------------------------------

        // Several settings can change at once; draw once after they settle.
        scheduleChart() {
            cancelAnimationFrame(pending);
            pending = requestAnimationFrame(() => this.drawChart());
        },

        drawChart() {
            const spec = this.result.chart;
            const canvas = this.$refs.chart;
            chart?.destroy();
            chart = null;
            if (!spec || !canvas || this.loading) return;

            const dark = document.documentElement.classList.contains('dark');
            const c = {
                primary: dark ? '#22b86f' : '#079452',
                muted: dark ? 'rgba(34, 184, 111, 0.55)' : 'rgba(7, 148, 82, 0.45)',
                profit: dark ? '#818cf8' : '#6366f1',
                grid: dark ? 'rgba(255,255,255,0.06)' : 'rgba(9,9,11,0.06)',
                text: dark ? '#a1a1aa' : '#71717a',
                tooltip: dark ? '#27272a' : '#18181b',
            };
            const money = spec.type === 'combo' || spec.series[0].money !== false;
            const tick = (v) => (money ? (Math.abs(v) >= 1000 ? `${Math.round(v / 1000)}k` : v) : v);
            const horizontal = spec.type === 'hbar';

            const datasets =
                spec.type === 'combo'
                    ? [
                          { type: 'line', label: spec.series[1].label, data: spec.series[1].data, borderColor: c.profit, backgroundColor: c.profit, borderWidth: 2, pointRadius: spec.labels.length > 20 ? 0 : 3, pointHoverRadius: 5, tension: 0.3, order: 0 },
                          { type: 'bar', label: spec.series[0].label, data: spec.series[0].data, backgroundColor: c.muted, hoverBackgroundColor: c.primary, borderRadius: 4, borderSkipped: false, maxBarThickness: 36, order: 1 },
                      ]
                    : [{ type: 'bar', label: spec.series[0].label, data: spec.series[0].data, backgroundColor: c.primary, borderRadius: 4, borderSkipped: false, maxBarThickness: 22 }];

            chart = new Chart(canvas, {
                data: { labels: spec.labels, datasets },
                options: {
                    indexAxis: horizontal ? 'y' : 'x',
                    maintainAspectRatio: false,
                    animation: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? false : { duration: 400 },
                    interaction: { mode: 'index', intersect: false, axis: horizontal ? 'y' : 'x' },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: c.tooltip,
                            padding: 10,
                            cornerRadius: 8,
                            boxPadding: 4,
                            usePointStyle: true,
                            callbacks: { label: (ctx) => ` ${ctx.dataset.label}: ${money ? rs(horizontal ? ctx.parsed.x : ctx.parsed.y) : (horizontal ? ctx.parsed.x : ctx.parsed.y).toLocaleString('en-PK')}` },
                        },
                    },
                    scales: {
                        x: horizontal
                            ? { beginAtZero: true, border: { display: false }, grid: { color: c.grid }, ticks: { color: c.text, font: { size: 11 }, maxTicksLimit: 6, callback: tick } }
                            : { grid: { display: false }, border: { display: false }, ticks: { color: c.text, font: { size: 11 }, maxRotation: 0, autoSkipPadding: 12 } },
                        y: horizontal
                            ? { grid: { display: false }, border: { display: false }, ticks: { color: c.text, font: { size: 12 } } }
                            : { beginAtZero: true, border: { display: false }, grid: { color: c.grid }, ticks: { color: c.text, font: { size: 11 }, maxTicksLimit: 5, callback: tick } },
                    },
                },
            });
        },
    };
}
