<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Totals are whole rupees. The discount is on the whole bill, after any bargained prices.
        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->string('token', 32)->unique(); // Made by the POS for each bill, so sending it twice saves it once.
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('price_list', 20);
            $table->unsignedBigInteger('subtotal');
            $table->unsignedBigInteger('discount')->default(0);
            $table->unsignedBigInteger('total');
            $table->timestamps();
            $table->index('created_at');
        });

        Schema::create('sale_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_size_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('list_price'); // The product's price that day.
            $table->unsignedInteger('price'); // What the customer agreed to pay, before the bill discount.
            $table->decimal('unit_cost', 12, 2); // The average cost that day, for the profit.
        });

        // Apart from the sale, because a bill on udhar will be paid later or in parts.
        Schema::create('sale_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('amount'); // What the shop keeps.
            $table->unsignedBigInteger('received'); // What the customer handed over. The rest is change.
            $table->string('account', 20);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sale_payments');
        Schema::dropIfExists('sale_items');
        Schema::dropIfExists('sales');
    }
};
