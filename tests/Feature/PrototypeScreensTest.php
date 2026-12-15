<?php

namespace Tests\Feature;

use App\Demo\DemoInventory;
use App\Demo\DemoProducts;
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
    public static function upcomingScreens(): array
    {
        return collect(['purchases', 'sales', 'expenses', 'cash', 'reports', 'staff', 'settings'])
            ->mapWithKeys(fn ($route) => [$route => [$route]])
            ->all();
    }

    #[DataProvider('upcomingScreens')]
    public function test_every_sidebar_link_opens_a_page(string $route): void
    {
        $this->get(route($route))->assertOk()->assertSee('Designed in phase');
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

    public function test_design_system_page_renders(): void
    {
        $this->get('/design-system')->assertOk()->assertSee('Design system');
    }

    public function test_error_pages_can_be_previewed(): void
    {
        $this->get('/preview/403')->assertForbidden()->assertSee('have access to this page');
        $this->get('/preview/404')->assertNotFound()->assertSee('Page not found');
    }
}
