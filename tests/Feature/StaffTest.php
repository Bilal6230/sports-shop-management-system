<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StaffTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->role('owner')->create(['name' => 'Shop Owner', 'username' => 'owner']);
        $this->actingAs($this->owner);
    }

    /** @return array<string, mixed> */
    private function details(array $changes = []): array
    {
        return ['name' => 'Bilal Ahmed', 'username' => 'bilal', 'phone' => '03001234567', 'role' => 'cashier', ...$changes];
    }

    /** A manager the owner has trusted with staff accounts. */
    private function staffManager(): User
    {
        $role = Role::firstWhere('key', 'manager');
        $role->update(['permissions' => [...$role->permissions, 'staff.manage']]);

        return User::factory()->role('manager')->create();
    }

    public function test_page_lists_accounts_roles_and_activity(): void
    {
        User::factory()->create(['name' => 'Imran Sheikh']);

        $this->get('/staff')->assertOk()->assertSee('Imran Sheikh')->assertSee('Process returns and exchanges')->assertDontSee($this->owner->password);
        $this->get('/staff?tab=activity')->assertViewHas('tab', 'activity');
        $this->get('/staff?tab=nope')->assertViewHas('tab', 'accounts');
    }

    public function test_owner_adds_staff_who_must_choose_their_own_password(): void
    {
        $this->postJson('/staff', $this->details(['username' => 'Bilal', 'password' => 'temporary']))
            ->assertOk()
            ->assertJsonPath('staff.1.username', 'bilal')
            ->assertJsonPath('activity.0.action', 'Added a staff account');

        $user = User::firstWhere('username', 'bilal');
        $this->assertSame('0300 1234567', $user->phone);
        $this->assertTrue($user->must_change_password);
        $this->assertTrue(Hash::check('temporary', $user->password));
    }

    public function test_staff_details_are_checked(): void
    {
        $this->postJson('/staff', $this->details(['name' => '', 'username' => 'owner', 'phone' => '12', 'role' => 'nope', 'password' => 'short']))
            ->assertJsonValidationErrors(['name', 'username', 'phone', 'role', 'password']);
        $this->postJson('/staff', $this->details(['role' => 'owner', 'password' => 'temporary']))->assertJsonValidationErrors('role');
    }

    public function test_owner_edits_staff_and_changes_their_role(): void
    {
        $user = User::factory()->create();

        $this->patchJson("/staff/{$user->id}", $this->details(['role' => 'manager']))
            ->assertOk()
            ->assertJsonPath('activity.0.details', 'Bilal Ahmed is now Manager');
        $this->assertSame('manager', $user->fresh()->role->key);
    }

    public function test_owner_keeps_their_role_and_cannot_be_deactivated(): void
    {
        $this->patchJson("/staff/{$this->owner->id}", $this->details(['username' => 'owner', 'role' => 'cashier']))->assertJsonValidationErrors('role');
        $this->patchJson("/staff/{$this->owner->id}", $this->details(['username' => 'owner', 'role' => 'owner']))->assertOk();
        $this->putJson("/staff/{$this->owner->id}/status", ['is_active' => false])->assertForbidden();
    }

    public function test_owner_resets_passwords_and_deactivates_accounts(): void
    {
        $user = User::factory()->create();
        $token = $user->remember_token;

        $this->putJson("/staff/{$user->id}/password", ['password' => 'Bat-Ball-1234'])->assertOk();
        $user->refresh();
        $this->assertTrue($user->must_change_password);
        $this->assertTrue(Hash::check('Bat-Ball-1234', $user->password));
        $this->assertNotSame($token, $user->remember_token);

        $this->putJson("/staff/{$user->id}/status", ['is_active' => false])->assertOk();
        $this->assertFalse($user->fresh()->is_active);
        $this->putJson("/staff/{$user->id}/status", ['is_active' => true])->assertOk();
        $this->assertTrue($user->fresh()->is_active);
    }

    public function test_owner_changes_what_a_role_can_do(): void
    {
        $cashier = User::factory()->create();

        $this->putJson('/staff/roles', ['roles' => ['cashier' => ['reports.view', 'pos.sell']]])
            ->assertOk()
            ->assertJsonPath('activity.0.details', 'Cashier');
        $this->assertTrue($cashier->fresh()->can('reports.view'));
        $this->assertFalse($cashier->fresh()->can('pos.discount'));

        $this->putJson('/staff/roles', ['roles' => ['cashier' => ['nope']]])->assertUnprocessable();
        $this->putJson('/staff/roles', ['roles' => ['owner' => []]])->assertUnprocessable();
    }

    public function test_staff_managers_cannot_give_themselves_more_access(): void
    {
        $manager = $this->staffManager();
        $this->actingAs($manager);
        $this->get('/staff')->assertOk()->assertViewHas('canEditRoles', false);

        $this->putJson('/staff/roles', ['roles' => ['manager' => ['settings.manage']]])->assertForbidden();
        $this->putJson("/staff/{$this->owner->id}/password", ['password' => 'taken-over'])->assertForbidden();
        $this->patchJson("/staff/{$this->owner->id}", $this->details(['role' => 'owner']))->assertForbidden();
        $this->patchJson("/staff/{$manager->id}", $this->details(['role' => 'cashier']))->assertJsonValidationErrors('role');

        $cashier = User::factory()->create();
        $this->putJson("/staff/{$cashier->id}/password", ['password' => 'Bat-Ball-1234'])->assertOk();

        // A role that can do something they can't is out of reach.
        Role::where('key', 'cashier')->update(['permissions' => json_encode(['settings.manage'])]);
        $this->putJson("/staff/{$cashier->id}/password", ['password' => 'Bat-Ball-1234'])->assertForbidden();
        $this->postJson('/staff', $this->details(['password' => 'temporary']))->assertJsonValidationErrors('role');
    }

    public function test_cashiers_cannot_change_staff(): void
    {
        $this->actingAs(User::factory()->create());

        $this->postJson('/staff', $this->details(['password' => 'temporary']))->assertForbidden();
        $this->putJson("/staff/{$this->owner->id}/status", ['is_active' => false])->assertForbidden();
    }
}
