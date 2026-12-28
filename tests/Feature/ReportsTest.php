<?php

namespace Tests\Feature;

use App\Http\Controllers\ReportController;
use App\Models\Category;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Product;
use App\Models\ProductSize;
use App\Models\Purchase;
use App\Models\Role;
use App\Models\Sale;
use App\Models\SaleReturn;
use App\Models\SupplierReturn;
use App\Models\User;
use App\Support\Period;
use App\Support\SalesFigures;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The dashboard and the reports, which add up the same records. */
class ReportsTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private ProductSize $ball;

    private ProductSize $bat;

    protected function setUp(): void
    {
        parent::setUp();

        // A Wednesday.
        $this->travelTo('2026-03-18 15:00:00');
        $this->owner = User::factory()->role('owner')->create();
        $this->actingAs($this->owner);

        $this->travelTo('2026-02-01 10:00:00');
        $this->ball = $this->product('BL-001', 'Tennis Ball', 100, 200, 100);
        $this->bat = $this->product('BT-001', 'Cricket Bat', 1000, 1500, 10);
        $this->travelTo('2026-03-18 15:00:00');
    }

    private function product(string $code, string $name, float $cost, int $price, int $stock): ProductSize
    {
        $product = Product::create([
            'code' => $code, 'name' => $name, 'category_id' => Category::first()->id,
            'average_cost' => $cost, 'retail_price' => $price, 'wholesale_price' => $price, 'min_stock' => 2,
        ]);
        $size = $product->allSizes()->create();
        $size->moveStock($this->owner, 'opening', $stock);

        return $size;
    }

    /** @param  list<array{0: ProductSize, 1: int, 2?: int}>  $lines  Size, quantity and the bargained price. */
    private function sale(array $lines, int $discount = 0, string $account = 'Cash', ?User $by = null): Sale
    {
        return Sale::record($by ?? $this->owner, [
            'token' => bin2hex(random_bytes(16)), 'price_list' => 'retail', 'discount' => $discount, 'account' => $account, 'received' => 1000000,
            'items' => array_map(fn ($line) => [
                'size_id' => $line[0]->id, 'quantity' => $line[1],
                'list_price' => $line[0]->product->retail_price, 'price' => $line[2] ?? $line[0]->product->retail_price,
            ], $lines),
        ]);
    }

    /** @param  list<array{size_id: int, quantity: int, price: int}>  $issued */
    private function bringBack(Sale $sale, int $line, int $quantity, int $amount, array $issued = [], bool $damaged = false): SaleReturn
    {
        return SaleReturn::record($this->owner, $sale, [
            'token' => bin2hex(random_bytes(16)), 'reason' => 'Wrong size', 'damaged' => $damaged, 'amount' => $amount, 'account' => 'Cash',
            'items' => [['id' => $sale->items()->orderBy('id')->pluck('id')[$line], 'quantity' => $quantity]], 'issued' => $issued,
        ]);
    }

    private function expense(int $amount, string $day, string $category = 'Rent'): Expense
    {
        return Expense::record($this->owner, [
            'token' => bin2hex(random_bytes(16)), 'expense_category_id' => ExpenseCategory::where('name', $category)->value('id'),
            'description' => 'Paid', 'amount' => $amount, 'account' => 'Cash', 'spent_on' => $day,
        ]);
    }

    /**
     * @param  array<string, string>  $query
     * @return array<string, mixed>
     */
    private function report(string $report, array $query = []): array
    {
        return $this->getJson('/reports/show?'.http_build_query(['report' => $report, 'period' => 'today', ...$query]))->assertOk()->json();
    }

    /** @param  array<string, mixed>  $report */
    private function line(array $report, string $label, string $key = 'label'): array
    {
        return collect($report['rows'])->firstWhere($key, $label);
    }

    public function test_sales_count_bargaining_discounts_returns_and_exchanges(): void
    {
        $sale = $this->sale([[$this->ball, 10, 180], [$this->bat, 1]], 300); // List 3500, agreed 3300, paid 3000. Cost 2000.
        $this->sale([[$this->ball, 1]], 0, 'Bank')->cancel($this->owner, 'Mistake');
        $this->bringBack($sale, 0, 5, -818); // 900 less its part of the discount. Cost 500.
        $this->bringBack($sale, 1, 1, -764, [['size_id' => $this->ball->id, 'quantity' => 3, 'price' => 200]]); // 1364 back, 600 taken.

        $report = $this->report('sales');
        $this->assertEquals([
            'period' => 'Total', 'invoices' => 1, 'billed' => 3000, 'units' => 11 - 5 - 1 + 3,
            'gross' => 4100, 'discount' => 500, 'returns' => 2182, 'net' => 1418, 'cost' => 800, 'profit' => 618,
        ], $report['total']);
        $this->assertSame('Rs. 1,418', $report['side']['rows'][0]['value']); // All the money that came in is the net sales.
        $this->assertSame('Rs. 0', $report['side']['rows'][1]['value']);
        $this->assertSame(['Wed, 18 Mar'], array_column($report['rows'], 'period'));
    }

    public function test_goods_brought_back_count_on_the_day_they_come_back(): void
    {
        $this->travelTo('2026-03-16 11:00:00');
        $sale = $this->sale([[$this->bat, 2]]);
        $this->travelTo('2026-03-18 15:00:00');
        $this->bringBack($sale, 0, 1, -1500);

        // Sales History has the same totals, but the bill itself still shows what is left of it.
        $this->getJson('/sales/list?tab=sales&range=7d')->assertJsonPath('summary.today', -1500)->assertJsonPath('summary.week', 1500)
            ->assertJsonPath('rows.0.net', 1500)->assertJsonPath('sum', 1500);

        $rows = collect($this->report('sales', ['period' => 'week'])['rows'])->keyBy('period');
        $this->assertSame(['Wed, 18 Mar', 'Tue, 17 Mar', 'Mon, 16 Mar'], $rows->keys()->all());
        $this->assertEquals([3000, 1000], [$rows['Mon, 16 Mar']['net'], $rows['Mon, 16 Mar']['profit']]);
        $this->assertEquals([0, 0], [$rows['Tue, 17 Mar']['net'], $rows['Tue, 17 Mar']['units']]);
        $this->assertEquals([-1500, -500, -1], [$rows['Wed, 18 Mar']['net'], $rows['Wed, 18 Mar']['profit'], $rows['Wed, 18 Mar']['units']]);
    }

    public function test_sales_can_be_shown_by_week_and_month(): void
    {
        $this->travelTo('2026-03-01 11:00:00');
        $this->sale([[$this->ball, 1]]);
        $this->travelTo('2026-03-18 15:00:00');
        $this->sale([[$this->ball, 2]]);

        $weeks = $this->report('sales', ['period' => 'month', 'group' => 'week']);
        $this->assertSame(['Week of 16 Mar 2026', 'Week of 9 Mar 2026', 'Week of 2 Mar 2026', 'Week of 23 Feb 2026'], array_column($weeks['rows'], 'period'));
        $this->assertSame([400, 0, 0, 200], array_column($weeks['rows'], 'net'));

        $months = $this->report('sales', ['period' => 'year', 'group' => 'month']);
        $this->assertSame([600, 0, 0], array_column($months['rows'], 'net'));

        // Too many days to list one by one.
        $long = $this->report('sales', ['period' => 'custom', 'from' => '2024-01-01', 'to' => '2026-03-18']);
        $this->assertCount(27, $long['rows']);
        $this->assertStringContainsString('by month', $long['note']);
    }

    public function test_profit_takes_off_costs_damaged_stock_and_expenses(): void
    {
        $sale = $this->sale([[$this->bat, 2]]); // 3000, cost 2000
        $this->bringBack($sale, 0, 1, -1500, damaged: true); // Its cost of 1000 is lost.
        $this->ball->moveStock($this->owner, 'lost', -2); // 200
        $this->ball->countStock($this->owner, 150); // A corrected count isn't profit.
        $this->expense(300, '2026-03-18');
        $this->expense(50, '2026-03-18', 'Food');
        $this->expense(999, '2026-03-17');
        $this->expense(777, '2026-03-18')->remove($this->owner);

        $report = $this->report('profit');
        $amounts = array_column(array_filter($report['rows'], fn ($row) => isset($row['amount'])), 'amount', 'label');
        $this->assertEquals([
            'Gross sales' => 3000, 'Less discounts and bargaining' => 0, 'Less returns' => -1500, 'Net sales' => 1500,
            'Cost of goods sold' => -1000, 'Gross profit' => 500, 'Rent' => -300, 'Food' => -50,
            'Damaged stock (1 unit)' => -1000, 'Lost or misplaced stock (2 units)' => -200, 'Total expenses and losses' => -1550, 'Net loss' => -1050,
        ], $amounts);
        $this->assertSame(['Damaged and lost stock', 'Rs. 1,200', '240.0% of the gross profit', 'bad'], array_values($report['kpis'][3]));

        $this->get('/dashboard')->assertSee('Lost or misplaced stock')->assertViewHas('net_profit', -1050.0)
            ->assertViewHas('losses', ['damaged' => ['units' => 1, 'cost' => 1000.0], 'lost' => ['units' => 2, 'cost' => 200.0], 'cost' => 1200.0]);
    }

    public function test_stock_is_worked_back_to_the_period(): void
    {
        $this->travelTo('2026-03-17 11:00:00');
        $sale = $this->sale([[$this->ball, 10]]);
        $this->bringBack($sale, 0, 1, -200, damaged: true);
        $this->ball->countStock($this->owner, 95);
        $this->travelTo('2026-03-18 15:00:00');
        $this->sale([[$this->ball, 94]]);

        $row = $this->line($this->report('stock', ['period' => 'yesterday']), 'Tennis Ball', 'name');
        $this->assertSame([100, 0, 9, 1, 5, 95, 'Low stock'], array_values(collect($row)->only(['opening', 'received', 'sold', 'lost', 'adjusted', 'closing', 'status'])->all()));

        $today = $this->line($this->report('stock'), 'Tennis Ball', 'name');
        $this->assertSame([95, 94, 1], [$today['opening'], $today['sold'], $today['closing']]);
    }

    public function test_valuation_uses_the_average_cost(): void
    {
        $report = $this->report('valuation');
        $this->assertEquals(['category' => 'Total', 'products' => 2, 'units' => 110, 'cost' => 20000, 'retail' => 35000, 'profit' => 15000, 'margin' => 42.86], $report['total']);
        $this->assertTrue($report['ignoresPeriod']);
    }

    public function test_purchases_show_bilti_payments_and_returns(): void
    {
        $buy = fn (string $day, array $changes = []) => Purchase::record($this->owner, [
            'supplier' => 'Sialkot Traders', 'received_on' => $day, 'paid' => 0,
            'items' => [['size_id' => $this->ball->id, 'quantity' => 10, 'unit_cost' => 100]], ...$changes,
        ]);
        $buy('2026-03-17', ['paid' => 600, 'paid_from' => 'Bank']);
        $purchase = $buy('2026-03-18', ['paid' => 400, 'paid_from' => 'Bank', 'bilti' => 150, 'bilti_paid_from' => 'Cash']);
        SupplierReturn::record($this->owner, $purchase, ['returned_on' => '2026-03-18', 'refund_to' => null, 'items' => [['id' => $purchase->items()->value('id'), 'quantity' => 2]]]);
        $buy('2026-03-18')->cancel($this->owner, 'Mistake');

        $report = $this->report('purchases');
        $this->assertSame(['reference' => 'Total', 'units' => 10, 'goods' => 1000, 'bilti' => 150, 'total' => 1150, 'paid' => 400], $report['total']);
        $this->assertCount(1, $report['rows']);
        $this->assertSame(['Rs. 1,150', 'Rs. 400', 'Rs. 200', 'Sialkot Traders'], array_column($report['kpis'], 'value'));
        $this->assertSame('Rs. 1,150', $report['side']['rows'][0]['value']);
    }

    public function test_expenses_are_added_up_by_category(): void
    {
        $this->expense(300, '2026-03-12');
        $this->expense(400, '2026-03-18', 'Food');
        $this->expense(100, '2026-03-11');

        $report = $this->report('expenses', ['period' => '7d']);
        $this->assertSame(700, $report['total']['amount']);
        $this->assertSame(['Food', 'Rent'], $report['chart']['labels']);
        $this->assertSame(['Rs. 700', 'Rs. 100', 'Food', 'Rs. 700'], array_column($report['kpis'], 'value'));
    }

    public function test_best_and_slow_sellers(): void
    {
        $this->product('NT-001', 'Net', 500, 900, 4);
        $this->product('CP-001', 'Cap', 500, 900, 1);
        $this->sale([[$this->ball, 5], [$this->bat, 1]], 250); // 10% off
        $this->sale([[ProductSize::whereRelation('product', 'code', 'CP-001')->sole(), 1]]); // Sold out, so not slow.

        $this->assertSame(['Tennis Ball', 'Cricket Bat', 'Cap'], array_column($this->report('best')['rows'], 'name'));
        $byRevenue = $this->report('best', ['rank' => 'revenue'])['rows'];
        $this->assertSame(['Cricket Bat', 'Tennis Ball', 'Cap'], array_column($byRevenue, 'name'));
        $this->assertEquals([1350, 350, 9], [$byRevenue[0]['revenue'], $byRevenue[0]['profit'], $byRevenue[0]['stock']]);

        $slow = $this->report('slow');
        $this->assertSame(['Net', 'Cricket Bat', 'Tennis Ball'], array_column($slow['rows'], 'name'));
        $this->assertSame(['Never', '18 Mar 2026'], [$slow['rows'][0]['last'], $slow['rows'][1]['last']]);
        $this->assertSame('Rs. 2,000', $slow['kpis'][1]['value']);
    }

    public function test_every_report_works_in_an_empty_shop(): void
    {
        $this->travelTo('2020-01-01 10:00:00');
        foreach (['stock_movements', 'product_sizes', 'products'] as $table) {
            $this->app['db']->table($table)->delete();
        }

        foreach (collect(ReportController::REPORTS)->flatMap(fn ($group) => $group)->keys() as $report) {
            $this->assertCount($report === 'profit' ? 5 : 4, $this->report($report)['kpis'], $report);
        }
        $this->get('/dashboard')->assertOk()->assertSee('No sales yet')->assertSee('No products yet.')->assertSee('Nothing sold this month yet.');
    }

    public function test_custom_dates(): void
    {
        $dates = fn (string $from, string $to) => $this->report('sales', ['period' => 'custom', 'from' => $from, 'to' => $to])['dates'];
        $this->assertSame(['2026-03-01', '2026-03-05'], $dates('2026-03-05', '2026-03-01'));
        $this->assertSame(['2026-03-10', '2026-03-18'], $dates('2026-03-10', '2026-12-31'));

        $this->getJson('/reports/show?report=sales&period=custom&from=2026-03-01')->assertJsonValidationErrors(['to' => 'Choose both dates.']);
        $this->getJson('/reports/show?report=__construct&period=today')->assertJsonValidationErrors('report');
    }

    public function test_the_page_opens_the_requested_report(): void
    {
        $this->get('/reports')->assertOk()->assertSee('Profit & loss')->assertSee('Slow sellers')->assertViewHas('report', 'sales');
        $this->get('/reports?report=valuation')->assertOk()->assertViewHas('report', 'valuation');
        $this->get('/reports?report=nope')->assertOk()->assertViewHas('report', 'sales');
    }

    public function test_the_dashboard_compares_with_the_same_time_before(): void
    {
        $this->travelTo('2026-03-17 11:00:00');
        $this->sale([[$this->ball, 5]]);
        $this->travelTo('2026-03-17 18:00:00');
        $this->sale([[$this->ball, 20]]); // Later than it is now, so not compared with.
        $this->travelTo('2026-03-18 15:00:00');
        $this->sale([[$this->ball, 6]]);
        $this->expense(250, '2026-03-18');

        $figures = $this->get('/dashboard')->assertOk()->assertSee('Today’s sales')->viewData('figures');
        $this->assertEquals([1200, 20], [$figures['net']['value'], round($figures['net']['change'], 2)]);
        $this->assertEquals([600, 20], [$figures['profit']['value'], round($figures['profit']['change'], 2)]);
        $this->assertSame([250, null, 'Rs. 0 yesterday by this time'], array_values($figures['expenses']));

        $this->get('/dashboard?period=week')->assertSee('This week’s sales')->assertViewHas('figures', fn ($figures) => $figures['net']['value'] === 6200);
        $this->get('/dashboard?period[]=week')->assertOk()->assertViewHas('period', 'today');
        $this->assertSame(1200, SalesFigures::total(Period::named('today'))['net']);
    }

    public function test_the_month_is_compared_up_to_the_same_day(): void
    {
        $this->travelTo('2026-03-31 15:00:00');
        $before = Period::before('month');
        $this->assertSame(['2026-02-01', '2026-02-28'], $before->dates());
        $this->assertSame(['2026-02-01', '2026-02-28'], Period::named('lastMonth')->dates());
    }

    public function test_the_dashboard_lists_short_stock_and_best_sellers(): void
    {
        $this->sale([[$this->bat, 9], [$this->ball, 1]]);

        $this->get('/dashboard')->assertOk()
            ->assertViewHas('stock', fn ($stock) => $stock['low'] === 1 && $stock['out'] === 0 && $stock['units'] === 100 && $stock['value'] === 10900.0 && $stock['short']->first()->is($this->bat))
            ->assertViewHas('best_sellers', fn ($best) => array_column($best, 'name') === ['Cricket Bat', 'Tennis Ball'])
            ->assertViewHas('trend', fn ($trend) => count($trend) === 14 && end($trend)['sales'] === 13700);
    }

    public function test_only_allowed_staff_see_the_figures(): void
    {
        $this->sale([[$this->ball, 1]]);
        $cashier = User::factory()->create();
        $this->actingAs($cashier)->get('/dashboard')->assertForbidden();
        $this->getJson('/reports/show?report=profit&period=today')->assertForbidden();

        // Reports don't include the cash balances or other people's bills.
        Role::where('key', 'cashier')->first()->update(['permissions' => ['reports.view', 'pos.sell']]);
        $this->actingAs($cashier->fresh())->get('/dashboard')->assertOk()->assertDontSee('Cash balance')->assertDontSee('INV-00001')->assertSee('0 invoices today');
        $this->getJson('/reports/show?report=profit&period=today')->assertOk();
    }
}
