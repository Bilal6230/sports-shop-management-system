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
    Filler,
} from 'chart.js';

Chart.register(BarController, BarElement, LineController, LineElement, PointElement, CategoryScale, LinearScale, Tooltip, Filler);

const rupees = (value) => `Rs. ${Math.round(value).toLocaleString('en-PK')}`;
const compact = (value) => (value >= 1000 ? `${Math.round(value / 1000)}k` : value);

/**
 * Daily sales (bars) with profit (line) for the dashboard.
 * Colours follow the design tokens and re-read on theme change.
 */
export function salesTrendChart(points) {
    return {
        chart: null,

        palette() {
            const dark = document.documentElement.classList.contains('dark');
            return {
                sales: dark ? '#22b86f' : '#079452',
                salesToday: dark ? '#22b86f' : '#079452',
                salesMuted: dark ? 'rgba(34, 184, 111, 0.45)' : 'rgba(7, 148, 82, 0.4)',
                profit: dark ? '#818cf8' : '#6366f1',
                grid: dark ? 'rgba(255,255,255,0.06)' : 'rgba(9,9,11,0.06)',
                text: dark ? '#a1a1aa' : '#71717a',
                tooltipBg: dark ? '#27272a' : '#18181b',
            };
        },

        init() {
            this.render();
            window.addEventListener('theme-changed', () => this.render());
        },

        render() {
            const c = this.palette();
            const last = points.length - 1;
            this.chart?.destroy();

            this.chart = new Chart(this.$refs.canvas, {
                data: {
                    labels: points.map((p) => p.label),
                    datasets: [
                        {
                            type: 'line',
                            label: 'Profit',
                            data: points.map((p) => p.profit),
                            borderColor: c.profit,
                            backgroundColor: c.profit,
                            borderWidth: 2,
                            pointRadius: 0,
                            pointHoverRadius: 4,
                            tension: 0.35,
                            order: 0,
                        },
                        {
                            type: 'bar',
                            label: 'Sales',
                            data: points.map((p) => p.sales),
                            backgroundColor: points.map((_, i) => (i === last ? c.salesToday : c.salesMuted)),
                            hoverBackgroundColor: c.sales,
                            borderRadius: 4,
                            borderSkipped: false,
                            maxBarThickness: 28,
                            order: 1,
                        },
                    ],
                },
                options: {
                    maintainAspectRatio: false,
                    animation: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? false : { duration: 500 },
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: c.tooltipBg,
                            padding: 10,
                            cornerRadius: 8,
                            boxPadding: 4,
                            usePointStyle: true,
                            callbacks: { label: (ctx) => ` ${ctx.dataset.label}: ${rupees(ctx.parsed.y)}` },
                        },
                    },
                    scales: {
                        x: { grid: { display: false }, border: { display: false }, ticks: { color: c.text, font: { size: 11 } } },
                        y: {
                            beginAtZero: true,
                            border: { display: false },
                            grid: { color: c.grid },
                            ticks: { color: c.text, font: { size: 11 }, maxTicksLimit: 5, callback: compact },
                        },
                    },
                },
            });
        },
    };
}
