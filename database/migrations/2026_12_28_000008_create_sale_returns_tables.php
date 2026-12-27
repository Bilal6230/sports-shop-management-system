<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->string('status', 20)->default('completed')->index(); // Follows its returns, so the list can be filtered.
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('cancel_reason')->nullable();
        });

        // Goods a customer brought back, and for an exchange also what they took instead.
        Schema::create('sale_returns', function (Blueprint $table) {
            $table->id();
            $table->string('token', 32)->unique(); // Made by the form, so sending it twice saves it once.
            $table->foreignId('sale_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('type', 20); // return or exchange.
            $table->string('reason', 50);
            $table->boolean('damaged')->default(false); // The goods can't be sold again.
            $table->unsignedBigInteger('returned_value'); // What the customer had paid for them.
            $table->unsignedBigInteger('issued_value')->default(0);
            $table->timestamps();
            $table->index(['type', 'created_at']);
        });

        Schema::create('sale_return_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_return_id')->constrained()->restrictOnDelete();
            $table->foreignId('sale_item_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('quantity');
        });

        // Set on goods given in an exchange. They aren't part of the bill's own total.
        Schema::table('sale_items', function (Blueprint $table) {
            $table->foreignId('sale_return_id')->nullable()->constrained()->restrictOnDelete();
        });

        Schema::table('sale_payments', function (Blueprint $table) {
            $table->foreignId('sale_return_id')->nullable()->constrained()->restrictOnDelete();
            // Below zero for money given back.
            $table->bigInteger('amount')->change();
            $table->bigInteger('received')->change();
        });
    }

    public function down(): void
    {
        Schema::table('sale_payments', fn (Blueprint $table) => $table->dropConstrainedForeignId('sale_return_id'));
        Schema::dropIfExists('sale_return_items');
        Schema::table('sale_items', fn (Blueprint $table) => $table->dropConstrainedForeignId('sale_return_id'));
        Schema::dropIfExists('sale_returns');
        Schema::table('sales', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cancelled_by');
            $table->dropIndex(['status']);
            $table->dropColumn(['status', 'cancelled_at', 'cancel_reason']);
        });
    }
};
