<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        config(['session.driver' => 'database']);
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    private function addSessionElsewhere(): void
    {
        DB::table('sessions')->insert([
            'id' => 'phone',
            'user_id' => $this->user->id,
            'user_agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 Version/18.0 Mobile/15E148 Safari/604.1',
            'payload' => '',
            'last_activity' => now()->subHour()->timestamp,
        ]);
    }

    public function test_staff_change_their_own_name(): void
    {
        $this->patchJson('/account', ['name' => 'New Name', 'role_id' => 1])->assertOk()->assertJson(['name' => 'New Name']);
        $this->assertSame('New Name', $this->user->fresh()->name);
        $this->assertSame('cashier', $this->user->fresh()->role->key);
    }

    public function test_changing_password_needs_the_current_one(): void
    {
        $this->putJson('/account/password', ['current' => 'wrong', 'next' => 'brand-new-one'])->assertJsonValidationErrors('current');
        $this->putJson('/account/password', ['current' => 'password', 'next' => 'password'])->assertJsonValidationErrors('next');
    }

    public function test_changing_password_signs_out_other_devices_only(): void
    {
        $this->addSessionElsewhere();
        $this->get('/pos')->assertOk();

        $this->putJson('/account/password', ['current' => 'password', 'next' => 'brand-new-one'])->assertOk();

        $this->assertTrue(Hash::check('brand-new-one', $this->user->fresh()->password));
        $this->assertDatabaseMissing('sessions', ['id' => 'phone']);
        $this->get('/pos')->assertOk();
    }

    public function test_other_devices_are_listed_and_can_be_signed_out(): void
    {
        $this->addSessionElsewhere();
        $this->get('/settings')->assertViewHas('devices', fn ($d) => count($d) === 2 && $d[1]['name'] === 'Safari on iPhone');

        $this->deleteJson('/account/sessions', ['password' => 'wrong'])->assertUnprocessable();
        $this->deleteJson('/account/sessions', ['password' => 'password'])->assertOk();

        $this->assertDatabaseMissing('sessions', ['id' => 'phone']);
        $this->get('/settings')->assertOk();
    }
}
