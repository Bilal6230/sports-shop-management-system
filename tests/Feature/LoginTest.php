<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    private function signIn(string $username, string $password = 'password', array $extra = [])
    {
        return $this->from('/login')->post('/login', ['username' => $username, 'password' => $password, ...$extra]);
    }

    public function test_home_redirects_to_login_and_the_screen_renders(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('Welcome back')->assertDontSee('Test accounts');
    }

    public function test_username_and_password_are_required(): void
    {
        $this->post('/login', [])->assertSessionHasErrors(['username', 'password']);
    }

    public function test_staff_sign_in_with_username_and_password(): void
    {
        $user = User::factory()->create(['username' => 'ali']);

        $this->signIn(' ALI ')->assertRedirect(route('pos'));

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('activity_log', ['user_id' => $user->id, 'type' => 'login']);
    }

    public function test_wrong_password_and_unknown_username_get_the_same_message(): void
    {
        User::factory()->create(['username' => 'ali']);

        $this->signIn('ali', 'wrong')->assertSessionHasErrors(['username' => 'Wrong username or password.']);
        $this->signIn('nobody', 'wrong')->assertSessionHasErrors(['username' => 'Wrong username or password.']);
        $this->assertGuest();
    }

    public function test_five_wrong_passwords_lock_the_username_for_a_minute(): void
    {
        User::factory()->create(['username' => 'ali']);

        foreach (range(1, 5) as $_) {
            $this->signIn('ali', 'wrong');
        }
        $this->signIn('ali');
        $this->assertGuest();
        $this->assertSame(1, Activity::where('type', 'security')->count());

        $this->travel(61)->seconds();
        $this->signIn('ali');
        $this->assertAuthenticated();
    }

    public function test_deactivated_staff_cannot_sign_in(): void
    {
        User::factory()->create(['username' => 'usman', 'is_active' => false]);

        $this->signIn('usman')->assertSessionHasErrors(['username' => 'This account is deactivated. Ask the shop owner.']);
        $this->signIn('usman', 'wrong')->assertSessionHasErrors(['username' => 'Wrong username or password.']);
        $this->assertGuest();
    }

    public function test_staff_deactivated_while_signed_in_are_signed_out(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/pos')->assertOk();

        $user->update(['is_active' => false]);

        $this->get('/pos')->assertRedirect(route('login'))->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_resetting_a_password_ends_open_sessions(): void
    {
        $user = User::factory()->create(['username' => 'ali']);
        $this->signIn('ali');
        $this->get('/pos')->assertOk();

        $user->fresh()->update(['password' => 'a-new-password']);
        $this->app['auth']->forgetGuards();

        $this->get('/pos')->assertRedirect(route('login'));
    }

    public function test_every_page_needs_a_signed_in_user(): void
    {
        foreach (['/pos', '/dashboard', '/products', '/sales', '/staff', '/settings', '/new-password', '/design-system'] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
        $this->putJson('/staff/roles')->assertUnauthorized();
    }

    public function test_signing_out_ends_the_session(): void
    {
        $this->actingAs(User::factory()->create())->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_a_given_password_must_be_changed_first(): void
    {
        $user = User::factory()->create(['must_change_password' => true]);

        $this->actingAs($user)->get('/pos')->assertRedirect(route('password.new'));
        $this->patchJson('/account', ['name' => 'X'])->assertForbidden();
        $this->get('/new-password')->assertOk()->assertSee('Choose your own password');

        $this->post('/new-password', ['password' => 'password', 'password_confirmation' => 'password'])->assertSessionHasErrors('password');
        $this->post('/new-password', ['password' => 'my-own-one', 'password_confirmation' => 'different'])->assertSessionHasErrors('password');
        $this->post('/new-password', ['password' => 'my-own-one', 'password_confirmation' => 'my-own-one'])->assertRedirect(route('pos'));

        $this->assertFalse($user->fresh()->must_change_password);
        $this->get('/pos')->assertOk();
        $this->get('/new-password')->assertRedirect(route('pos'));
    }

    public function test_seeder_adds_test_accounts_but_not_in_production(): void
    {
        $this->app['env'] = 'production';
        (new DatabaseSeeder)->run();
        $this->assertSame(0, User::count());

        $this->app['env'] = 'local';
        (new DatabaseSeeder)->run();
        (new DatabaseSeeder)->run();
        $this->assertSame(5, User::count());
        $this->app['env'] = 'testing';
        $this->signIn('owner')->assertRedirect(route('pos'));
    }

    public function test_owner_account_can_be_created_once_from_the_command_line(): void
    {
        $this->artisan('shop:create-owner')
            ->expectsQuestion('Owner’s name', 'Shahzaib')
            ->expectsQuestion('Username for signing in', 'shahzaib')
            ->expectsQuestion('Password (at least 8 characters)', 'long-enough')
            ->assertSuccessful();

        $this->assertTrue(User::firstWhere('username', 'shahzaib')->isOwner());
        $this->artisan('shop:create-owner')->assertFailed();
    }
}
