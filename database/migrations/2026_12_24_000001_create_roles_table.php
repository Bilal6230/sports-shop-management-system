<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('key', 30)->unique();
            $table->string('name', 50);
            $table->string('description');
            $table->boolean('is_locked')->default(false);
            $table->json('permissions'); // Keys from App\Support\Permissions.
            $table->timestamps();
        });

        // The app can't run without its roles, so they ship with the table.
        $roles = [
            ['owner', 'Owner', 'Full access to everything, including staff and settings.', true, []],
            ['manager', 'Manager', 'Runs the shop day to day: stock, purchases, returns and reports.', false, [
                'pos.sell', 'pos.margin', 'pos.discount', 'pos.wholesale', 'sales.return', 'sales.view',
                'products.manage', 'inventory.adjust', 'purchases.manage', 'expenses.manage', 'cash.view', 'reports.view',
            ]],
            // Prices are bargained with each customer, so cashiers have no fixed discount limit.
            ['cashier', 'Cashier', 'Makes sales at the counter and sees their own sales.', false, ['pos.sell', 'pos.discount']],
        ];

        foreach ($roles as [$key, $name, $description, $locked, $permissions]) {
            DB::table('roles')->insert([
                'key' => $key,
                'name' => $name,
                'description' => $description,
                'is_locked' => $locked,
                'permissions' => json_encode($permissions),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('roles');
    }
};
