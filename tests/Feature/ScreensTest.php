<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Every screen opens, as the owner sees it.
 */
class ScreensTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->role('owner')->create());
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

    public function test_sales_history_opens_on_the_requested_tab(): void
    {
        $tab = fn (string $tab) => fn ($config) => $config['tab'] === $tab;
        $this->get('/sales')->assertOk()->assertSee('Sales History')->assertViewHas('config', $tab('sales'));
        $this->get('/sales?tab=returns')->assertOk()->assertViewHas('config', $tab('returns'));
        $this->get('/sales?tab=nonsense')->assertOk()->assertViewHas('config', $tab('sales'));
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

    public function test_settings_page_shows_every_section(): void
    {
        $this->get('/settings')
            ->assertOk()
            ->assertSee('Shop profile')
            ->assertSee('Invoice &amp; receipt', false)
            ->assertSee('Cashier discount limit')
            ->assertSee('Payment accounts')
            ->assertSee('Change password')
            ->assertSee(setting('shop.name'));

        $this->get('/settings?section=receipt')->assertOk()->assertViewHas('section', 'receipt');
    }

    public function test_the_shop_logo_is_shown_and_its_files_exist(): void
    {
        foreach ([config('shop.logo'), config('shop.logo_receipt'), 'images/icon-32.png', 'images/icon-180.png', 'images/icon-192.png'] as $file) {
            $this->assertFileExists(public_path($file));
        }

        $this->get('/pos')->assertSee('images/icon-192.png')->assertSee(config('shop.logo_receipt'));
        $this->get('/sales')->assertSee(config('shop.logo_receipt'));

        auth()->logout();
        $this->get('/login')->assertSee(config('shop.logo'));
    }
}
