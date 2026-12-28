<?php

namespace App\Support;

use App\Models\CashAccount;
use App\Models\Category;
use App\Models\Expense;
use App\Models\Product;
use App\Models\ProductSize;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\StockMovement;
use App\Models\SupplierPayment;
use App\Models\SupplierReturn;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Every report on the Reports page. Each one returns the same shape, which one
 * template shows: summary cards (`kpis`), an optional `chart` and breakdown
 * (`side`), and a table (`columns`, `rows` and `total`).
 */
final class Reports
{
    /** The longest lists. The totals always count everything. */
    private const LIST_LIMIT = 500;

    private const SLOW_LIMIT = 50;

    /** Longer periods aren't shown by day. */
    private const MAX_DAYS = 366;

    /** @param  'units'|'revenue'|'profit'  $rank */
    public function __construct(private readonly Period $period, private string $group = 'day', private readonly string $rank = 'units') {}

    /** @return array<string, mixed> */
    public function sales(): array
    {
        $days = $this->period->days();
        $tooLong = $this->group === 'day' && count($days) > self::MAX_DAYS;
        if ($tooLong) {
            $this->group = 'month';
        }

        $daily = SalesFigures::daily($this->period);
        $total = SalesFigures::add($daily);

        // Every day of the period, so days without sales still show.
        $rows = collect($days)
            ->groupBy(fn (CarbonImmutable $day) => $this->bucket($day))
            ->map(fn (Collection $days, string $label) => ['period' => $label, ...SalesFigures::add($days->map(fn ($day) => $daily[$day->toDateString()] ?? null)->filter())])
            ->values();

        $received = DB::table('sale_payments as p')
            ->join('sales as s', 's.id', '=', 'p.sale_id')
            ->where('s.status', '!=', 'cancelled')
            ->whereBetween('p.created_at', $this->period->times())
            ->groupBy('p.account')
            ->selectRaw('p.account, SUM(p.amount) as amount, COUNT(CASE WHEN p.sale_return_id IS NULL THEN 1 END) as invoices')
            ->get()->keyBy('account');

        return [
            'kpis' => [
                self::kpi('Net sales', rs($total['net']), self::count($total['invoices'], 'invoice')),
                self::kpi('Profit', rs($total['profit']), $total['net'] > 0 ? self::percent($total['profit'], $total['net']).' margin, before expenses' : 'Before expenses', $total['profit'] < 0 ? 'bad' : null),
                self::kpi('Average bill', rs($total['invoices'] ? $total['billed'] / $total['invoices'] : 0), self::count($total['units'], 'unit').' sold'),
                self::kpi('Discounts and returns', rs($total['discount'] + $total['returns']), rs($total['discount']).' off · '.rs($total['returns']).' returned'),
            ],
            'chart' => [
                'type' => 'combo',
                'labels' => $rows->pluck('period')->map(fn (string $label) => str_replace('Week of ', '', $label)),
                'series' => [
                    ['label' => 'Net sales', 'data' => $rows->pluck('net')],
                    ['label' => 'Profit', 'data' => $rows->pluck('profit')],
                ],
            ],
            'columns' => [
                self::column('period', ucfirst($this->group)),
                self::column('invoices', 'Invoices', 'int'),
                self::column('units', 'Units', 'int'),
                self::column('gross', 'Gross sales', 'rs'),
                self::column('discount', 'Discounts', 'rs'),
                self::column('returns', 'Returns', 'rs'),
                self::column('net', 'Net sales', 'rs', strong: true),
                self::column('profit', 'Profit', 'rs'),
            ],
            'rows' => $rows->reverse()->values(),
            'total' => ['period' => 'Total', ...$total],
            'side' => [
                'title' => 'Money received',
                'rows' => collect(CashAccount::ALL)->map(fn (array $account, string $name) => [
                    'label' => $account['label'],
                    'value' => rs((int) ($received[$name]->amount ?? 0)),
                    'hint' => self::count((int) ($received[$name]->invoices ?? 0), 'invoice'),
                    'share' => self::share((int) ($received[$name]->amount ?? 0), $received->sum(fn ($row) => max(0, $row->amount))),
                ])->values(),
            ],
            'note' => 'Gross sales are at list prices, and discounts include bargaining. Returns count on the day the goods came back, and goods given in an exchange count as sales. Cancelled sales are left out.'
                .($tooLong ? ' Shown by month, because the period is longer than a year.' : ''),
        ];
    }

    /** @return array<string, mixed> */
    public function profit(): array
    {
        $sales = SalesFigures::total($this->period);
        $categories = $this->expensesByCategory();
        $expenses = $categories->sum('amount');
        $losses = SalesFigures::losses($this->period);
        $net = round($sales['profit'] - $losses['cost'] - $expenses, 2);

        $line = fn (string $label, int|float $amount, ?string $style = null) => [
            'label' => $label,
            'amount' => $amount,
            'share' => $sales['net'] > 0 ? round($amount / $sales['net'] * 100, 2) : null,
            ...($style ? ['style' => $style] : ['indent' => true]),
        ];

        return [
            'kpis' => [
                self::kpi('Net sales', rs($sales['net']), self::count($sales['invoices'], 'invoice')),
                self::kpi('Gross profit', rs($sales['profit']), $sales['net'] > 0 ? self::percent($sales['profit'], $sales['net']).' of sales' : 'No sales', $sales['profit'] < 0 ? 'bad' : null),
                self::kpi('Expenses', rs($expenses), self::count($categories->sum('count'), 'expense')),
                self::kpi('Damaged and lost stock', rs($losses['cost']), $losses['cost'] > 0 && $sales['profit'] > 0 ? self::percent($losses['cost'], $sales['profit']).' of the gross profit' : self::count($losses['damaged']['units'] + $losses['lost']['units'], 'unit'), $losses['cost'] > 0 ? 'bad' : null),
                self::kpi('Net profit', rs($net), $net >= 0 ? 'Profit for the period' : 'Loss for the period', $net >= 0 ? 'good' : 'bad'),
            ],
            'statement' => true,
            'columns' => [
                self::column('label', ''),
                self::column('amount', 'Amount', 'rs'),
                self::column('share', '% of sales', 'pct'),
            ],
            'rows' => [
                ['label' => 'Sales', 'style' => 'heading'],
                $line('Gross sales', $sales['gross']),
                $line('Less discounts and bargaining', -$sales['discount']),
                $line('Less returns', -$sales['returns']),
                $line('Net sales', $sales['net'], 'subtotal'),
                $line('Cost of goods sold', -$sales['cost']),
                $line('Gross profit', $sales['profit'], 'subtotal'),
                ['label' => 'Expenses and losses', 'style' => 'heading'],
                ...$categories->map(fn (array $category) => $line($category['label'], -$category['amount'])),
                $line('Damaged stock ('.self::count($losses['damaged']['units'], 'unit').')', -$losses['damaged']['cost']),
                $line('Lost or misplaced stock ('.self::count($losses['lost']['units'], 'unit').')', -$losses['lost']['cost']),
                $line('Total expenses and losses', -$expenses - $losses['cost'], 'subtotal'),
                $line($net >= 0 ? 'Net profit' : 'Net loss', $net, 'total'),
            ],
            'note' => 'Cost of goods is the average cost at the time of each sale, with the bilti in it. Purchases are stock, not expenses, so they do not appear here. Damaged and lost stock is at its average cost, and includes what customers brought back damaged. Stock found or corrected in a count does not change the profit.',
        ];
    }

    /** @return array<string, mixed> */
    public function stock(): array
    {
        $moved = fn (Builder $query) => $query->join('product_sizes as z', 'z.id', '=', 'stock_movements.product_size_id')->toBase();

        $later = $moved(StockMovement::where('stock_movements.created_at', '>', $this->period->to))
            ->groupBy('z.product_id')
            ->selectRaw('z.product_id, SUM(stock_movements.quantity) as units')
            ->pluck('units', 'product_id');
        $during = $moved(StockMovement::whereBetween('stock_movements.created_at', $this->period->times()))
            ->groupBy('z.product_id', 'stock_movements.type')
            ->selectRaw('z.product_id, stock_movements.type, SUM(stock_movements.quantity) as units')
            ->get()->groupBy('product_id')->map->pluck('units', 'type');

        $rows = Product::with(['category', 'allSizes'])->orderBy('name')->get()->map(function (Product $product) use ($later, $during) {
            $sum = fn (string ...$types) => (int) collect($during[$product->id] ?? [])->only($types)->sum();
            $stock = $product->allSizes->sum('stock');
            $closing = $stock - (int) ($later[$product->id] ?? 0);

            return [
                'name' => $product->name,
                'code' => $product->code,
                'category' => $product->category->name,
                'opening' => $closing - (int) collect($during[$product->id] ?? [])->sum(),
                'received' => $sum('opening', 'purchase', 'supplier_return'),
                'sold' => -$sum('sale', 'return'),
                'lost' => -$sum('damaged', 'lost'),
                'adjusted' => $sum('found', 'count'),
                'closing' => $closing,
                'status' => match (true) {
                    $stock <= 0 => 'Out of stock',
                    // One size running out matters, even when the others are fine.
                    $product->allSizes->where('is_active', true)->contains(fn (ProductSize $size) => $size->stock <= $product->min_stock) => 'Low stock',
                    default => 'Available',
                },
                'is_active' => $product->is_active,
            ];
        })
            // A product that's no longer sold only matters while something happened to it.
            ->filter(fn (array $row) => $row['is_active'] || $row['opening'] || $row['closing'] || $row['received'])
            ->map(fn (array $row) => collect($row)->except('is_active')->all())->values();
        $total = self::totals($rows, ['opening', 'received', 'sold', 'lost', 'adjusted', 'closing']);

        return [
            'kpis' => [
                self::kpi('Units in stock', number_format($total['closing']), self::count($rows->count(), 'product').', at the end of the period'),
                self::kpi('Units received', number_format($total['received']), 'Purchases and opening stock'),
                self::kpi('Units sold', number_format($total['sold']), 'After returns'),
                self::kpi('Damaged or lost', number_format($total['lost']), 'Removed from stock', $total['lost'] > 0 ? 'bad' : null),
            ],
            'columns' => [
                self::column('name', 'Product', sub: 'code'),
                self::column('category', 'Category'),
                self::column('opening', 'Opening', 'int'),
                self::column('received', 'In', 'int'),
                self::column('sold', 'Sold', 'int'),
                self::column('lost', 'Damaged / lost', 'int'),
                self::column('adjusted', 'Count adj.', 'signed'),
                self::column('closing', 'Closing', 'int', strong: true),
                self::column('status', 'Now', 'status'),
            ],
            'rows' => $rows,
            'total' => ['name' => 'Total', ...$total],
            'note' => 'Opening and closing are the stock at the start and end of the period, worked back from the stock movements. “In” is less what was sent back to parties, and “Sold” is less what customers brought back.',
        ];
    }

    /** @return array<string, mixed> */
    public function valuation(): array
    {
        $products = Product::withSum('allSizes as stock', 'stock')->get()->filter(fn (Product $product) => $product->is_active || $product->stock != 0)->groupBy('category_id');

        $rows = Category::orderBy('id')->get()->map(function (Category $category) use ($products) {
            $list = $products[$category->id] ?? collect();
            $cost = round($list->sum(fn (Product $product) => $product->stock * $product->average_cost), 2);
            $retail = $list->sum(fn (Product $product) => $product->stock * $product->retail_price);

            return [
                'category' => $category->name, 'products' => $list->count(), 'units' => (int) $list->sum('stock'),
                'cost' => $cost, 'retail' => $retail, 'profit' => round($retail - $cost, 2),
                'margin' => $retail ? round(($retail - $cost) / $retail * 100, 2) : null,
            ];
        })->where('products', '>', 0)->sortByDesc('cost')->values();
        $total = self::totals($rows, ['products', 'units', 'cost', 'retail', 'profit']);

        return [
            'kpis' => [
                self::kpi('Stock at cost', rs($total['cost']), self::count($total['units'], 'unit')),
                self::kpi('Stock at retail', rs($total['retail']), 'If everything sold at retail'),
                self::kpi('Potential profit', rs($total['profit']), $total['retail'] ? self::percent($total['profit'], $total['retail']).' margin' : 'No stock'),
                self::kpi('Largest category', $total['cost'] ? $rows[0]['category'] : '—', $total['cost'] ? self::percent($rows[0]['cost'], $total['cost'], 0).' of stock value' : 'No stock'),
            ],
            'chart' => $total['cost'] ? ['type' => 'hbar', 'labels' => $rows->pluck('category'), 'series' => [['label' => 'Stock at cost', 'data' => $rows->pluck('cost')]]] : null,
            'columns' => [
                self::column('category', 'Category'),
                self::column('products', 'Products', 'int'),
                self::column('units', 'Units', 'int'),
                self::column('cost', 'At cost', 'rs', strong: true),
                self::column('retail', 'At retail', 'rs'),
                self::column('profit', 'Potential profit', 'rs'),
                self::column('margin', 'Margin', 'pct'),
            ],
            'rows' => $rows,
            'total' => ['category' => 'Total', ...$total, 'margin' => $total['retail'] ? round($total['profit'] / $total['retail'] * 100, 2) : null],
            'note' => 'Valued at the stock of this moment, using each product’s average cost and current retail price. The period does not apply.',
            'ignoresPeriod' => true,
        ];
    }

    /** @return array<string, mixed> */
    public function purchases(): array
    {
        $live = fn (string $model, string $date) => $this->period->onDate($model::query()->whereNull('cancelled_at'), $date);

        $total = $live(Purchase::class, 'received_on')->toBase()->selectRaw('COUNT(*) as count, COALESCE(SUM(goods_total), 0) as goods, COALESCE(SUM(bilti), 0) as bilti')->first();
        $spent = (int) $total->goods + (int) $total->bilti;
        $units = (int) PurchaseItem::whereHas('purchase', fn (Builder $query) => $this->period->onDate($query->whereNull('cancelled_at'), 'received_on'))->sum('quantity');
        $returned = (int) $live(SupplierReturn::class, 'returned_on')->sum('total');
        $paid = (int) $live(SupplierPayment::class, 'paid_on')->sum('amount');
        $paidWithBills = (int) SupplierPayment::whereNull('cancelled_at')->whereHas('purchase', fn (Builder $query) => $this->period->onDate($query->whereNull('cancelled_at'), 'received_on'))->sum('amount');

        $parties = $live(Purchase::class, 'received_on')->with('supplier')
            ->groupBy('supplier_id')
            ->selectRaw('supplier_id, COUNT(*) as count, SUM(goods_total + bilti) as amount')
            ->orderByDesc('amount')->get();

        $rows = $live(Purchase::class, 'received_on')
            ->with('supplier')->withSum('items as units', 'quantity')
            ->withSum(['payments as paid' => fn (Builder $query) => $query->whereNull('cancelled_at')], 'amount')
            ->latest('received_on')->latest('id')->limit(self::LIST_LIMIT)->get();

        return [
            'kpis' => [
                self::kpi('Total purchased', rs($spent), self::count((int) $total->count, 'purchase').($total->bilti ? ', with '.rs((int) $total->bilti).' bilti' : '')),
                self::kpi('Paid to parties', rs($paid), 'Less refunds, for new and old bills'),
                self::kpi('Returned to parties', rs($returned), 'Goods sent back'),
                self::kpi('Top party', $parties->first()?->supplier->name ?? '—', $parties->isEmpty() ? 'No purchases' : rs((int) $parties->first()->amount)),
            ],
            'columns' => [
                self::column('reference', 'Purchase', mono: true),
                self::column('date', 'Date'),
                self::column('supplier', 'Party'),
                self::column('units', 'Units', 'int'),
                self::column('goods', 'Goods', 'rs'),
                self::column('bilti', 'Bilti', 'rs'),
                self::column('total', 'Total', 'rs', strong: true),
                self::column('paid', 'Paid with bill', 'rs'),
            ],
            'rows' => $rows->map(fn (Purchase $purchase) => [
                'reference' => $purchase->reference(),
                'date' => $purchase->received_on->format('D, j M Y'),
                'supplier' => $purchase->supplier->name,
                'units' => (int) $purchase->units,
                'goods' => $purchase->goods_total,
                'bilti' => $purchase->bilti,
                'total' => $purchase->goods_total + $purchase->bilti,
                'paid' => (int) $purchase->paid,
            ]),
            'total' => ['reference' => 'Total', 'units' => $units, 'goods' => (int) $total->goods, 'bilti' => (int) $total->bilti, 'total' => $spent, 'paid' => $paidWithBills],
            'side' => $parties->isEmpty() ? null : ['title' => 'By party', 'rows' => $parties->map(fn (Purchase $row) => [
                'label' => $row->supplier->name,
                'value' => rs((int) $row->amount),
                'hint' => self::count((int) $row->count, 'purchase'),
                'share' => self::share((int) $row->amount, $spent),
            ])],
            'note' => '“Paid with bill” is what was paid to the party while recording the purchase. Later payments are in the party’s khata.'.self::cut($rows->count(), (int) $total->count),
        ];
    }

    /** @return array<string, mixed> */
    public function expenses(): array
    {
        $categories = $this->expensesByCategory();
        $total = $categories->sum('amount');
        $count = $categories->sum('count');
        $days = count($this->period->days());

        $live = fn () => $this->period->onDate(Expense::live(), 'spent_on');
        $cash = (int) $live()->where('account', 'Cash')->sum('amount');
        $rows = $live()->with('category')->latest('spent_on')->latest('id')->limit(self::LIST_LIMIT)->get();

        return [
            'kpis' => [
                self::kpi('Total expenses', rs($total), self::count($count, 'expense')),
                self::kpi('Per day', rs($total / $days), 'Over '.self::count($days, 'day')),
                self::kpi('Largest category', $categories->first()['label'] ?? '—', $total ? rs($categories->first()['amount']).' · '.self::percent($categories->first()['amount'], $total, 0) : 'No expenses'),
                self::kpi('Paid in cash', rs($cash), 'From the shop cash'),
            ],
            'chart' => $total ? ['type' => 'hbar', 'labels' => $categories->pluck('label'), 'series' => [['label' => 'Spent', 'data' => $categories->pluck('amount')]]] : null,
            'columns' => [
                self::column('reference', 'Expense', mono: true),
                self::column('date', 'Date'),
                self::column('category', 'Category'),
                self::column('description', 'Description'),
                self::column('account', 'Paid from'),
                self::column('amount', 'Amount', 'rs', strong: true),
            ],
            'rows' => $rows->map(fn (Expense $expense) => [
                'reference' => $expense->reference(),
                'date' => $expense->spent_on->format('D, j M Y'),
                'category' => $expense->category?->name,
                'description' => $expense->description,
                'account' => CashAccount::ALL[$expense->account]['label'],
                'amount' => $expense->amount,
            ]),
            'total' => ['reference' => 'Total', 'amount' => $total],
            'note' => self::cut($rows->count(), $count) ?: null,
        ];
    }

    /** @return array<string, mixed> */
    public function best(): array
    {
        $sold = SalesFigures::byProduct($this->period)->where('units', '>', 0)->sortByDesc($this->rank)->values();
        $products = Product::with('category')->withSum('allSizes as stock', 'stock')->findMany($sold->pluck('product_id'))->keyBy('id');

        $rows = $sold->map(fn (object $row, int $index) => [
            'rank' => $index + 1,
            'name' => $products[$row->product_id]->name,
            'code' => $products[$row->product_id]->code,
            'category' => $products[$row->product_id]->category->name,
            'units' => $row->units,
            'revenue' => $row->revenue,
            'profit' => $row->profit,
            'stock' => (int) $products[$row->product_id]->stock,
        ]);
        $top = $rows->take(10);
        $revenue = $rows->sum('revenue');

        return [
            'kpis' => [
                self::kpi('Best seller', $rows[0]['name'] ?? '—', $rows->isEmpty() ? 'No sales' : self::count($rows[0]['units'], 'unit').' · '.rs($rows[0]['revenue'])),
                self::kpi('Products sold', number_format($rows->count()), 'of '.number_format(Product::where('is_active', true)->count()).' on sale'),
                self::kpi('Top 10 share', $revenue > 0 ? self::percent($rows->sortByDesc('revenue')->take(10)->sum('revenue'), $revenue, 0) : '—', 'Of revenue in the period'),
                self::kpi('Units sold', number_format($rows->sum('units')), 'After returns'),
            ],
            'chart' => $top->isEmpty() ? null : ['type' => 'hbar', 'labels' => $top->pluck('name'), 'series' => [[
                'label' => ['units' => 'Units sold', 'revenue' => 'Revenue', 'profit' => 'Profit'][$this->rank],
                'data' => $top->pluck($this->rank),
                'money' => $this->rank !== 'units',
            ]]],
            'columns' => [
                self::column('rank', '#', 'int', align: null),
                self::column('name', 'Product', sub: 'code'),
                self::column('category', 'Category'),
                self::column('units', 'Units', 'int', strong: $this->rank === 'units'),
                self::column('revenue', 'Revenue', 'rs', strong: $this->rank === 'revenue'),
                self::column('profit', 'Profit', 'rs', strong: $this->rank === 'profit'),
                self::column('stock', 'In stock', 'int'),
            ],
            'rows' => $rows,
            'note' => 'After discounts and returns. The discount on a bill is shared over its products by value.',
        ];
    }

    /** @return array<string, mixed> */
    public function slow(): array
    {
        $sold = SalesFigures::byProduct($this->period);
        $last = DB::table('sale_items as i')
            ->join('sales as s', 's.id', '=', 'i.sale_id')
            ->leftJoin('sale_returns as r', 'r.id', '=', 'i.sale_return_id')
            ->where('s.status', '!=', 'cancelled')
            ->groupBy('i.product_id')
            ->selectRaw('i.product_id, MAX(COALESCE(r.created_at, s.created_at)) as at')
            ->pluck('at', 'product_id');

        $all = Product::with('category')->withSum('allSizes as stock', 'stock')->where('is_active', true)->get()
            ->filter(fn (Product $product) => $product->stock > 0)
            ->map(fn (Product $product) => [
                'name' => $product->name,
                'code' => $product->code,
                'category' => $product->category->name,
                'units' => max(0, $sold[$product->id]->units ?? 0),
                'stock' => (int) $product->stock,
                'value' => round($product->stock * $product->average_cost, 2),
                'last' => isset($last[$product->id]) ? CarbonImmutable::parse($last[$product->id])->format('j M Y') : 'Never',
            ])
            ->sortBy([['units', 'asc'], ['value', 'desc']])->values();
        $unsold = $all->where('units', 0);

        return [
            'kpis' => [
                self::kpi('Not sold in period', number_format($unsold->count()), 'of '.self::count($all->count(), 'product').' in stock', $unsold->isEmpty() ? null : 'bad'),
                self::kpi('Cash tied up', rs($unsold->sum('value')), 'Stock of unsold products, at cost'),
                self::kpi('Slowest seller', $all[0]['name'] ?? '—', $all->isEmpty() ? 'No stock' : "{$all[0]['units']} sold · {$all[0]['stock']} in stock"),
                self::kpi('Period', self::count(count($this->period->days()), 'day'), $this->period->label()),
            ],
            'columns' => [
                self::column('name', 'Product', sub: 'code'),
                self::column('category', 'Category'),
                self::column('units', 'Sold', 'int', strong: true),
                self::column('stock', 'In stock', 'int'),
                self::column('value', 'Stock at cost', 'rs'),
                self::column('last', 'Last sold'),
            ],
            'rows' => $all->take(self::SLOW_LIMIT),
            'note' => 'Slowest first, and then the most money tied up. Consider a discount or bundle for these.'.($all->count() > self::SLOW_LIMIT ? ' Shows the '.self::SLOW_LIMIT.' slowest.' : ''),
        ];
    }

    /** @return Collection<int, array{label: string, amount: int, count: int}> Largest first. */
    private function expensesByCategory(): Collection
    {
        $expenses = DB::table('expenses as e')
            ->leftJoin('expense_categories as c', 'c.id', '=', 'e.expense_category_id')
            ->whereNull('e.cancelled_at');

        return $this->period->onDate($expenses, 'e.spent_on')
            ->groupBy('c.id', 'c.name')
            ->selectRaw('c.name, SUM(e.amount) as amount, COUNT(*) as count')
            ->get()
            ->map(fn (object $row) => ['label' => $row->name ?? 'Other', 'amount' => (int) $row->amount, 'count' => (int) $row->count])
            ->sortByDesc('amount')->values();
    }

    private function bucket(CarbonImmutable $day): string
    {
        return match ($this->group) {
            'month' => $day->format('F Y'),
            'week' => 'Week of '.Period::monday($day)->format('j M Y'),
            default => $day->format('D, j M'),
        };
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     * @param  list<string>  $keys
     * @return array<string, int|float>
     */
    private static function totals(Collection $rows, array $keys): array
    {
        return collect($keys)->mapWithKeys(fn (string $key) => [$key => $rows->sum($key)])->all();
    }

    /** @return array<string, ?string> */
    private static function kpi(string $label, string $value, string $hint, ?string $tone = null): array
    {
        return compact('label', 'value', 'hint', 'tone');
    }

    /** @return array<string, mixed> Numbers are on the right unless `$align` says otherwise. */
    private static function column(string $key, string $label, string $format = 'text', bool $strong = false, ?string $sub = null, bool $mono = false, ?string $align = 'right'): array
    {
        return ['align' => in_array($format, ['int', 'rs', 'pct', 'signed'], true) ? $align : null] + compact('key', 'label', 'format', 'strong', 'sub', 'mono');
    }

    private static function count(int $count, string $noun): string
    {
        return number_format($count)." {$noun}".($count === 1 ? '' : 's');
    }

    private static function percent(int|float $part, int|float $whole, int $decimals = 1): string
    {
        return number_format($part / $whole * 100, $decimals).'%';
    }

    /** The width of a bar, from 0 to 100. */
    private static function share(int|float $part, int|float $whole): float
    {
        return $whole > 0 ? round(max(0, $part) / $whole * 100, 1) : 0;
    }

    private static function cut(int $shown, int $count): string
    {
        return $shown < $count ? ' The list shows the newest '.number_format($shown).' of '.number_format($count).'; the totals count all of them.' : '';
    }
}
