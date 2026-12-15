<?php

namespace Tests\Feature;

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
        return collect(['inventory', 'purchases', 'sales', 'expenses', 'cash', 'reports', 'staff', 'settings'])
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
