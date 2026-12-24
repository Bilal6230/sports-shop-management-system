<?php

namespace Tests\Feature;

use App\Demo\DemoSales;
use App\Models\Role;
use App\Models\User;
use App\Support\Permissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PermissionsTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{string, list<string>}> */
    public static function pagesByRole(): array
    {
        return [
            'owner' => ['owner', ['pos', 'dashboard', 'products', 'inventory', 'purchases', 'sales', 'expenses', 'cash', 'reports', 'staff', 'settings']],
            'manager' => ['manager', ['pos', 'dashboard', 'products', 'inventory', 'purchases', 'sales', 'expenses', 'cash', 'reports']],
            'cashier' => ['cashier', ['pos', 'sales']],
        ];
    }

    /** @param  list<string>  $allowed */
    #[DataProvider('pagesByRole')]
    public function test_each_role_only_sees_and_opens_its_own_pages(string $role, array $allowed): void
    {
        $this->actingAs(User::factory()->role($role)->create());
        $sidebar = $this->get('/sales')->assertOk();

        foreach (collect(config('shop.navigation'))->flatten(1) as $item) {
            $link = '<a
                                href="'.route($item['route']).'"';
            $canOpen = in_array($item['route'], $allowed, true);

            $canOpen ? $sidebar->assertSee($link, false) : $sidebar->assertDontSee($link, false);

            // Everyone can open Settings, because My account is there.
            $this->get(route($item['route']))->assertStatus($canOpen || $item['route'] === 'settings' ? 200 : 403);
        }
    }

    public function test_the_owner_always_has_every_permission(): void
    {
        $owner = User::factory()->role('owner')->create();
        Role::where('key', 'owner')->update(['permissions' => '[]']);

        foreach (Permissions::keys() as $permission) {
            $this->assertTrue($owner->fresh()->can($permission));
        }
    }

    public function test_cashiers_only_get_the_settings_of_their_own_account(): void
    {
        $this->actingAs(User::factory()->create())->get('/settings?section=shop')
            ->assertOk()
            ->assertSee('Change password')
            ->assertDontSee('Shop profile')
            ->assertViewHas('section', 'account')
            ->assertViewHas('settings', fn ($settings) => array_keys($settings) === ['account']);
    }

    public function test_cost_and_wholesale_prices_are_not_sent_to_cashiers(): void
    {
        $this->actingAs(User::factory()->create())->get('/pos')
            ->assertOk()
            ->assertDontSee('purchase_price')
            ->assertDontSee('wholesale_price')
            ->assertViewHas('seller', fn ($s) => ! $s['canSeeMargin'] && $s['canGoToCost']);

        $this->get('/sales')->assertOk()->assertDontSee('purchase_price')->assertViewHas('sales', fn ($sales) => ! str_contains(json_encode($sales), '"cost"'));
    }

    public function test_managers_see_cost_and_wholesale_prices(): void
    {
        $this->actingAs(User::factory()->role('manager')->create())->get('/pos')
            ->assertViewHas('products', fn ($p) => isset($p[0]['purchase_price'], $p[0]['floor']['wholesale']))
            ->assertViewHas('seller', fn ($s) => $s['canSeeMargin'] && $s['canSellWholesale']);
    }

    public function test_the_lowest_price_follows_the_bargaining_permission(): void
    {
        $cashier = User::factory()->create();
        $manager = User::factory()->role('manager')->create();

        $costs = collect($this->actingAs($manager)->get('/pos')->viewData('products'))->pluck('purchase_price', 'id');
        foreach ($this->actingAs($cashier)->get('/pos')->viewData('products') as $product) {
            $this->assertSame($costs[$product['id']], $product['floor']['retail']);
        }

        Role::where('key', 'cashier')->update(['permissions' => json_encode(['pos.sell'])]);
        foreach ($this->actingAs($cashier->fresh())->get('/pos')->viewData('products') as $product) {
            $this->assertSame(max($costs[$product['id']], (int) ceil($product['retail_price'] * 90 / 100)), $product['floor']['retail']);
        }
    }

    public function test_cashiers_only_see_their_own_sales(): void
    {
        $this->actingAs(User::factory()->create(['name' => 'Ali R.']))->get('/sales')
            ->assertViewHas('sales', fn ($sales) => $sales !== [] && collect($sales)->every(fn ($s) => $s['cashier'] === 'Ali R.'))
            ->assertViewHas('returns', fn ($returns) => count($returns) < count(DemoSales::returns()));
    }
}
