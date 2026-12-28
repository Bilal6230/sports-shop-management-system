<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row for each section of the Settings page. A section nobody saved yet has no row.
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key', 30)->primary();
            $table->text('value'); // JSON
            $table->timestamps();
        });

        // The owner can choose the prefix and the next number, so a bill keeps the number it was printed with.
        Schema::table('sales', function (Blueprint $table) {
            $table->unsignedBigInteger('number')->nullable()->after('id');
            $table->string('invoice', 20)->nullable()->after('number');
        });

        DB::table('sales')->select('id')->orderBy('id')->each(
            fn ($sale) => DB::table('sales')->where('id', $sale->id)->update(['number' => $sale->id, 'invoice' => sprintf('INV-%05d', $sale->id)]),
        );

        Schema::table('sales', function (Blueprint $table) {
            $table->unsignedBigInteger('number')->nullable(false)->unique()->change();
            $table->string('invoice', 20)->nullable(false)->unique()->change();
        });

        // The number the next bill gets. Each sale locks this row, so two bills never share one.
        DB::table('settings')->insert(['key' => 'next_invoice', 'value' => (string) (DB::table('sales')->max('id') + 1), 'created_at' => now(), 'updated_at' => now()]);

        // Below zero is possible once the owner allows selling when out of stock.
        Schema::table('product_sizes', fn (Blueprint $table) => $table->integer('stock')->default(0)->change());
        Schema::table('stock_movements', fn (Blueprint $table) => $table->integer('balance_after')->change());
    }

    public function down(): void
    {
        Schema::table('stock_movements', fn (Blueprint $table) => $table->unsignedInteger('balance_after')->change());
        Schema::table('product_sizes', fn (Blueprint $table) => $table->unsignedInteger('stock')->default(0)->change());
        Schema::table('sales', function (Blueprint $table) {
            $table->dropUnique(['number']);
            $table->dropUnique(['invoice']);
            $table->dropColumn(['number', 'invoice']);
        });
        Schema::dropIfExists('settings');
    }
};
