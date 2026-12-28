/**
 * Reports page: one page, every report.
 *
 * The server works out each report from the shop's records (app/Support/Reports.php)
 * and always answers in the same shape: summary cards, an optional chart and
 * breakdown, and a table. One Blade template shows them all.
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
import { rs, today, send, downloadCsv } from './helpers';

Chart.register(BarController, BarElement, LineController, LineElement, PointElement, CategoryScale, LinearScale, Tooltip);

const FORMATS = {
    rs: (v) => rs(v),
    int: (v) => Math.round(v).toLocaleString('en-PK'),
    pct: (v) => `${v < 0 ? '−' : ''}${Math.abs(v).toFixed(1)}%`,
    text: (v) => v,
    signed: (v) => (v > 0 ? '+' : v < 0 ? '−' : '') + Math.abs(Math.round(v)).toLocaleString('en-PK'),
};

export default function reportsPage({ report, titles, descriptions, periods }) {
    // Kept outside Alpine's reactive state: Chart.js breaks when wrapped in a proxy.
    let chart = null;

    return {
        report,
        titles,
        descriptions,
        periods,
        period: '7d',
        from: today(),
        to: today(),
        groupBy: 'day',
        rankBy: 'units',
        loading: true,
        error: null,
        res: null,
        runs: 0,

        init() {
            this.$watch('report', (value) => {
                const url = new URL(window.location);
                value === 'sales' ? url.searchParams.delete('report') : url.searchParams.set('report', value);
                window.history.replaceState({}, '', url);
                this.res = null;
            });
            for (const key of ['report', 'period', 'from', 'to', 'groupBy', 'rankBy']) this.$watch(key, () => this.load());
            window.addEventListener('theme-changed', () => this.drawChart());
            this.load();
        },

        async load() {
            const run = ++this.runs;
            this.loading = true;
            this.error = null;
            const query = { report: this.report, period: this.period, from: this.from, to: this.to, group: this.groupBy, rank: this.rankBy };
            const { data, message } = await send('GET', '/reports/show?' + new URLSearchParams(query));
            if (run !== this.runs) return; // Something else was picked meanwhile.

            this.loading = false;
            this.error = data ? null : message;
            // A key unique to this run, so the table rebuilds its rows each time.
            this.res = data ? { ...data, rows: data.rows.map((row, i) => ({ ...row, _key: `${run}-${i}` })) } : null;
            this.$nextTick(() => this.drawChart());
        },

        // Four empty cards while the first figures are on their way.
        get kpis() {
            return this.res?.kpis ?? Array.from({ length: 4 }, () => ({ label: '\u00a0', value: '', hint: '' }));
        },

        get tableRows() {
            return this.res?.rows ?? [];
        },

        get rangeLabel() {
            return this.res?.ignoresPeriod ? 'As of today' : (this.res?.range ?? '');
        },

        // ---- Output -----------------------------------------------------

        format(col, row) {
            const v = row[col.key];
            if (v === undefined || v === null) return '';
            return (FORMATS[col.format] ?? FORMATS.text)(v);
        },

        exportCsv(name) {
            const r = this.res;
            if (!r) return;
            const cols = r.columns;
            const plain = (col, row) => {
                const v = row[col.key];
                return v === undefined || v === null ? '' : typeof v === 'number' ? Math.round(v * 100) / 100 : v;
            };
            const lines = [cols.map((c) => c.label || 'Item'), ...r.rows.map((row) => cols.map((c) => plain(c, row)))];
            if (r.total) lines.push(cols.map((c) => plain(c, r.total)));
            downloadCsv(`${name.toLowerCase().replaceAll(/[^a-z0-9]+/g, '-')}-${r.ignoresPeriod ? today() : r.dates.join('-to-')}.csv`, lines);
            this.$store.toasts.push(`${name} report exported. It opens in Excel.`, { type: 'success' });
        },

        print() {
            window.print();
        },

        // ---- Chart ------------------------------------------------------

        drawChart() {
            const spec = this.res?.chart;
            const canvas = this.$refs.chart;
            chart?.destroy();
            chart = null;
            if (!spec || !canvas) return;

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
