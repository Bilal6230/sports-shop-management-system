<?php

namespace Tests\Feature;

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
}
