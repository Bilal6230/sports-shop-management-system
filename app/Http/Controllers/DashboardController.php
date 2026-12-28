<?php

namespace App\Http\Controllers;

use App\Models\CashAccount;
use App\Models\Expense;
use App\Models\Product;
use App\Models\ProductSize;
use App\Models\Sale;
use App\Models\User;
use App\Support\Period;
use App\Support\SalesFigures;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** How the shop is doing, added up from the records at the moment it's opened. */
class DashboardController extends Controller
{
    /** The periods to choose from: how they're named, and what they're compared with. */
    private const PERIODS = [
        'today' => ['Today', 'Today’s', 'yesterday by this time'],
        'week' => ['This week', 'This week’s', 'last week by this time'],
        'month' => ['This month', 'This month’s', 'last month by this date'],
    ];

    private const TREND_DAYS = 14;

    public function __invoke(Request $request): View
    {
        $name = $request->query('period');
        $name = is_string($name) && isset(self::PERIODS[$name]) ? $name : 'today';

        return view('pages.dashboard', [
            'period' => $name,
            'periods' => array_map(fn ($texts) => $texts[0], self::PERIODS),
            'whose' => self::PERIODS[$name][1],
            'figures' => $figures = $this->figures($name),
            'losses' => $losses = SalesFigures::losses(Period::named($name)),
            'net_profit' => $figures['profit']['value'] - $figures['expenses']['value'] - $losses['cost'],
            'stock' => $this->stock(),
            'cash' => $request->user()->hasPermission('cash.view') ? CashAccount::balances() : null,
            'trend' => $this->trend(),
            'best_sellers' => $this->bestSellers(),
            'recent_sales' => $this->recentSales($request->user()),
            'invoices_today' => Sale::visibleTo($request->user())->where('status', '!=', 'cancelled')->where('created_at', '>=', today())->count(),
        ]);
    }

    /** @return array<string, array{value: int|float, change: ?float, compared: string}> */
    private function figures(string $name): array
    {
        [$now, $before] = array_map(fn (Period $period) => [
            ...SalesFigures::total($period),
            'expenses' => (int) $period->onDate(Expense::live(), 'spent_on')->sum('amount'),
        ], [Period::named($name), Period::before($name)]);

        return collect(['net', 'profit', 'expenses'])->mapWithKeys(fn (string $key) => [$key => [
            'value' => $now[$key],
            // A percentage of nothing, or of a loss, says nothing. The amount itself is shown then.
            'change' => $before[$key] > 0 ? ($now[$key] - $before[$key]) / $before[$key] * 100 : null,
            'compared' => $before[$key] > 0 ? 'vs '.self::PERIODS[$name][2] : rs($before[$key]).' '.self::PERIODS[$name][2],
        ]])->all();
    }

    /**
     * Counted per size, like on the Inventory page.
     *
     * @return array<string, mixed>
     */
    private function stock(): array
    {
        $items = ProductSize::with('product')->where('is_active', true)->get();
        $short = $items->filter(fn (ProductSize $size) => $size->stock <= $size->product->min_stock)->sortBy('stock');

        return [
            'items' => $items->count(),
            'units' => $items->sum('stock'),
            'value' => $items->sum(fn (ProductSize $size) => $size->stock * $size->product->average_cost),
            'low' => $short->where('stock', '>', 0)->count(),
            'out' => $short->where('stock', '<=', 0)->count(),
            'short' => $short->take(6)->values(),
        ];
    }

    /** @return list<array{label: string, sales: int|float, profit: int|float}> */
    private function trend(): array
    {
        $period = new Period(CarbonImmutable::today()->subDays(self::TREND_DAYS - 1), CarbonImmutable::now()->endOfDay());
        $daily = SalesFigures::daily($period);

        return array_map(fn (CarbonImmutable $day) => [
            'label' => $day->format('D j'),
            'sales' => $daily[$day->toDateString()]['net'] ?? 0,
            'profit' => $daily[$day->toDateString()]['profit'] ?? 0,
        ], $period->days());
    }

    /** @return list<array{name: string, category: string, units: int, revenue: float}> */
    private function bestSellers(): array
    {
        $top = SalesFigures::byProduct(Period::named('month'))->where('revenue', '>', 0)->sortByDesc('revenue')->take(6);
        $products = Product::with('category')->findMany($top->keys())->keyBy('id');

        return $top->map(fn (object $row) => [
            'name' => $products[$row->product_id]->name,
            'category' => $products[$row->product_id]->category->name,
            'units' => $row->units,
            'revenue' => $row->revenue,
        ])->values()->all();
    }

    /** @return list<array<string, mixed>> */
    private function recentSales(User $user): array
    {
        return Sale::visibleTo($user)->with(['user', 'payments'])->withSum('items', 'quantity')->latest('id')->take(6)->get()->map(fn (Sale $sale) => [
            'invoice' => $sale->reference(),
            'time' => $sale->created_at->format($sale->created_at->isToday() ? 'g:i A' : 'j M, g:i A'),
            'items' => (int) $sale->items_sum_quantity,
            'payment' => $sale->payments->first()?->account,
            'cashier' => $sale->user->name,
            'total' => $sale->total,
            'status' => $sale->status,
        ])->all();
    }
}
