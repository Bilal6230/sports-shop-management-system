<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Test accounts, sample products and purchases for development. Never seeds a real shop: create its owner
 * with `php artisan shop:create-owner` instead.
 */
class DatabaseSeeder extends Seeder
{
    public const PASSWORD = 'password';

    private const STAFF = [
        ['Shop Owner', 'owner', '0300 1234567', 'owner', true],
        ['Imran Sheikh', 'imran', '0321 4455667', 'manager', true],
        ['Ali R.', 'ali', '0333 9876543', 'cashier', true],
        ['Sana K.', 'sana', '0345 1122334', 'cashier', true],
        ['Usman Tariq', 'usman', '0301 7788990', 'cashier', false],
    ];

    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            $this->command?->warn('Test data is only created when APP_ENV is local. Run "php artisan shop:create-owner" for a real shop.');

            return;
        }

        $roles = Role::pluck('id', 'key');

        foreach (self::STAFF as [$name, $username, $phone, $role, $active]) {
            User::firstOrCreate(['username' => $username], [
                'name' => $name,
                'phone' => $phone,
                'role_id' => $roles[$role],
                'password' => self::PASSWORD,
                'is_active' => $active,
            ]);
        }

        $this->call([SampleProductsSeeder::class, SamplePurchasesSeeder::class]);
    }
}
