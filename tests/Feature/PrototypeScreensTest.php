<?php

namespace Tests\Feature;

use App\Demo\DemoCash;
use App\Demo\DemoExpenses;
use App\Demo\DemoInventory;
use App\Demo\DemoProducts;
use App\Demo\DemoPurchases;
use App\Demo\DemoSales;
use App\Demo\DemoStaff;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PrototypeScreensTest extends TestCase
{
    public function test_home_redirects_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
    }

    public function test_login_screen_renders(): void
    {
        $this->get('/login')->assertOk()->assertSee('Welcome back');
    }

    public function test_login_requires_username_and_password(): void
    {
        $this->post('/login', [])->assertSessionHasErrors(['username', 'password']);
    }

    public function test_any_credentials_sign_in_to_the_pos(): void
    {
        $this->post('/login', ['username' => 'owner', 'password' => 'secret'])
            ->assertRedirect(route('pos'));
    }

    public function test_pos_lists_demo_products(): void
    {
        $this->get('/pos')
            ->assertOk()
            ->assertSee('Scan barcode or search')
            ->assertSee('Kashmir Willow Cricket Bat')
            ->assertSee('Take payment');
    }

    public function test_dashboard_shows_todays_figures(): void
    {
        $this->get('/dashboard')
            ->assertOk()
            ->assertSee("Today's sales")
            ->assertSee('Low stock alerts')
            ->assertSee('Best-selling products');
    }

    /** @return array<string, array{string}> */
    public static function sidebarRoutes(): array
    {
        // Data providers run before the app boots, so read the config file directly.
        $shop = require dirname(__DIR__, 2).'/config/shop.php';

        return collect($shop['navigation'])
            ->flatten(1)
            ->mapWithKeys(fn ($item) => [$item['route'] => [$item['route']]])
            ->all();
    }

    #[DataProvider('sidebarRoutes')]
    public function test_every_sidebar_link_opens_a_page(string $route): void
    {
        $this->get(route($route))->assertOk()->assertDontSee('Designed in phase');
    }

    public function test_products_page_lists_catalogue_categories_and_brands(): void
    {
        $this->get('/products')
            ->assertOk()
            ->assertSee('Add product')
            ->assertSee('English Willow Cricket Bat')
            ->assertSee('Gray-Nicolls')
            ->assertSee('Sportswear');
    }

    public function test_demo_brands_have_unique_ids(): void
    {
        $ids = array_column(DemoProducts::brands(), 'id');

        $this->assertCount(12, $ids);
        $this->assertSame($ids, array_unique($ids));
    }

    public function test_products_page_opens_on_the_requested_tab(): void
    {
        $this->get('/products?tab=brands')->assertOk()->assertViewHas('tab', 'brands');
        $this->get('/products?tab=nonsense')->assertOk()->assertViewHas('tab', 'products');
    }

    public function test_pos_hides_inactive_products(): void
    {
        $this->get('/pos')->assertOk()->assertDontSee('Badminton Net')->assertSee('Graphite Badminton Racket');
    }

    public function test_inventory_page_shows_stock_and_movements(): void
    {
        $this->get('/inventory')
            ->assertOk()
            ->assertSee('Inventory')
            ->assertSee('Movement history')
            ->assertSee('English Willow Cricket Bat')
            ->assertViewHas('tab', 'stock');

        $this->get('/inventory?tab=movements&stock=nonsense')->assertOk()->assertViewHas('tab', 'movements')->assertViewHas('stockFilter', '');
        $this->get('/inventory?stock=low')->assertOk()->assertViewHas('stockFilter', 'low');
    }

    public function test_stock_movements_add_up_to_current_stock(): void
    {
        $movements = DemoInventory::movements();
        $balances = [];

        // Oldest first, each movement's balance is the previous balance plus its change.
        foreach (array_reverse($movements) as $movement) {
            $balance = ($balances[$movement['product_id']] ?? 0) + $movement['quantity'];
            $this->assertSame($balance, $movement['balance_after']);
            $this->assertGreaterThanOrEqual(0, $balance);
            $balances[$movement['product_id']] = $balance;
        }

        foreach (DemoProducts::all() as $product) {
            $this->assertSame($product['stock'], $balances[$product['id']] ?? 0, $product['name']);
        }

        $this->assertCount(count($movements), array_unique(array_column($movements, 'id')));

        $references = array_column(array_filter($movements, fn ($m) => $m['type'] !== 'opening'), 'reference');
        $this->assertSame($references, array_values(array_unique($references)));
    }

    public function test_purchases_page_lists_purchase_history(): void
    {
        $first = DemoPurchases::all()[0];

        $this->get('/purchases')->assertOk()->assertSee('New purchase')->assertSee($first['reference']);
    }

    public function test_purchase_totals_match_their_lines(): void
    {
        foreach (DemoPurchases::all() as $purchase) {
            $this->assertNotEmpty($purchase['items']);
            $this->assertSame($purchase['total'], array_sum(array_map(fn ($i) => $i['qty'] * $i['cost'], $purchase['items'])));
        }
    }

    public function test_sales_history_opens_on_the_requested_tab(): void
    {
        $this->get('/sales')->assertOk()->assertSee('Sales History')->assertSee('INV-01287')->assertViewHas('tab', 'sales');
        $this->get('/sales?tab=returns')->assertOk()->assertViewHas('tab', 'returns');
        $this->get('/sales?tab=nonsense')->assertOk()->assertViewHas('tab', 'sales');
    }

    public function test_returns_and_exchanges_match_their_sales(): void
    {
        $sales = collect(DemoSales::sales())->keyBy('id');

        foreach ($sales as $sale) {
            $this->assertSame($sale['total'], $sale['subtotal'] - $sale['discount']);
            foreach ($sale['items'] as $item) {
                $this->assertLessThanOrEqual($item['qty'], $item['returned']);
            }
        }

        foreach (DemoSales::returns() as $return) {
            $sale = $sales[$return['sale_id']];
            $this->assertSame($sale['invoice'], $return['invoice']);
            $this->assertContains($sale['status'], ['returned', 'partial']);
            $this->assertLessThanOrEqual($sale['total'], $return['refund']);
            $this->assertGreaterThan($sale['created_at'], $return['created_at']);
        }

        foreach (DemoSales::exchanges() as $exchange) {
            $this->assertSame('exchanged', $sales[$exchange['sale_id']]['status']);
            $this->assertSame($exchange['issued_value'] - $exchange['returned_value'], $exchange['difference']);
        }
    }

    public function test_expenses_page_lists_expenses_and_categories(): void
    {
        $this->get('/expenses')->assertOk()->assertSee('Add expense')->assertSee('Electricity')->assertViewHas('tab', 'expenses');
        $this->get('/expenses?tab=categories')->assertOk()->assertViewHas('tab', 'categories');
    }

    public function test_expenses_are_never_in_the_future(): void
    {
        $categories = array_column(DemoExpenses::categories(), 'id');

        foreach (DemoExpenses::all() as $expense) {
            $this->assertLessThanOrEqual(now()->toIso8601String(), $expense['created_at']);
            $this->assertContains($expense['category_id'], $categories);
            $this->assertGreaterThan(0, $expense['amount']);
        }
    }

    public function test_cash_page_shows_balances_and_activity(): void
    {
        $this->get('/cash')->assertOk()->assertSee('Total recorded balance')->assertViewHas('account', '');
        $this->get('/cash?account=Bank')->assertOk()->assertViewHas('account', 'Bank');
        $this->get('/cash?account=Nope')->assertOk()->assertViewHas('account', '');
    }

    public function test_cash_ledger_balances_add_up_and_stay_positive(): void
    {
        $balances = DemoCash::opening();

        foreach (array_reverse(DemoCash::transactions()) as $row) {
            $balances[$row['account']] += $row['amount'];
            $this->assertSame($balances[$row['account']], $row['balance_after']);
            $this->assertGreaterThanOrEqual(0, $row['balance_after'], $row['reference']);
        }

        $this->assertSame(DemoCash::balances(), $balances);
    }

    public function test_reports_page_opens_the_requested_report(): void
    {
        $this->get('/reports')->assertOk()->assertSee('Profit & loss')->assertSee('Slow sellers')->assertViewHas('report', 'sales');
        $this->get('/reports?report=valuation')->assertOk()->assertViewHas('report', 'valuation');
        $this->get('/reports?report=nope')->assertOk()->assertViewHas('report', 'sales');
    }

    public function test_design_system_page_renders(): void
    {
        $this->get('/design-system')->assertOk()->assertSee('Design system');
    }

    public function test_error_pages_can_be_previewed(): void
    {
        $this->get('/preview/403')->assertForbidden()->assertSee('have access to this page');
        $this->get('/preview/404')->assertNotFound()->assertSee('Page not found');
    }

    public function test_staff_page_lists_accounts_roles_and_activity(): void
    {
        $this->get('/staff')
            ->assertOk()
            ->assertSee('Add staff')
            ->assertSee('Imran Sheikh')
            ->assertSee('Roles &amp; permissions', false)
            ->assertSee('Process returns and exchanges');

        $this->get('/staff?tab=activity')->assertOk()->assertViewHas('tab', 'activity');
        $this->get('/staff?tab=nope')->assertOk()->assertViewHas('tab', 'accounts');
    }

    public function test_owner_role_has_every_permission_and_usernames_are_unique(): void
    {
        $all = collect(DemoStaff::PERMISSIONS)->flatMap(fn ($group) => array_keys($group));
        $roles = collect(DemoStaff::roles())->keyBy('key');

        $this->assertEqualsCanonicalizing($all->all(), $roles['owner']['permissions']);
        $this->assertTrue($roles['owner']['locked']);
        foreach ($roles as $role) {
            $this->assertEmpty(array_diff($role['permissions'], $all->all()), "{$role['key']} has an unknown permission");
        }

        $staff = collect(DemoStaff::all());
        $this->assertSame($staff->count(), $staff->pluck('username')->unique()->count());
        $this->assertSame(1, $staff->where('role', 'owner')->count());
        $this->assertEmpty($staff->pluck('role')->diff($roles->keys()));
    }

    public function test_staff_activity_is_newest_first_and_points_at_real_staff(): void
    {
        $activity = DemoStaff::activity();
        $ids = collect(DemoStaff::all())->pluck('id');

        $this->assertNotEmpty($activity);
        $times = array_column($activity, 'created_at');
        $sorted = $times;
        rsort($sorted);
        $this->assertSame($sorted, $times);
        $this->assertEmpty(collect($activity)->pluck('user_id')->diff($ids));
        $this->assertSame(count($activity), collect($activity)->pluck('id')->unique()->count());
        $this->assertTrue(collect($activity)->every(fn ($a) => $a['created_at'] <= now()->toIso8601String()));
    }

    public function test_settings_page_shows_every_section(): void
    {
        $this->get('/settings')
            ->assertOk()
            ->assertSee('Shop profile')
            ->assertSee('Invoice &amp; receipt', false)
            ->assertSee('Cashier discount limit')
            ->assertSee('Payment accounts')
            ->assertSee('Change password')
            ->assertSee(config('shop.name'));

        $this->get('/settings?section=receipt')->assertOk()->assertViewHas('section', 'receipt');
    }

    public function test_owner_sees_margins_and_can_bargain_down_to_cost(): void
    {
        $this->get('/pos')
            ->assertOk()
            ->assertViewHas('seller', fn ($s) => $s['role'] === 'Owner' && $s['canSeeMargin'] && $s['canGoToCost']);
    }

    public function test_cashier_cannot_see_margins_or_bargain_past_the_limit(): void
    {
        $this->post('/login', ['username' => 'ali', 'password' => 'secret']);

        $this->get('/pos')
            ->assertOk()
            ->assertViewHas('seller', fn ($s) => $s['name'] === 'Ali R.' && ! $s['canSeeMargin'] && ! $s['canGoToCost'] && $s['maxDiscountPercent'] === 10);
    }

    public function test_every_product_sells_above_cost(): void
    {
        foreach (DemoProducts::all() as $product) {
            $this->assertGreaterThan($product['purchase_price'], $product['retail_price'], $product['name']);
            $this->assertGreaterThanOrEqual($product['purchase_price'], $product['wholesale_price'], $product['name']);
        }
    }
}
