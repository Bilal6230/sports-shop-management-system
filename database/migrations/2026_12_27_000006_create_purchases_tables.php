<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The parties the shop buys from. A balance above zero is money the shop owes.
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('phone', 30)->nullable();
            $table->string('address', 150)->nullable();
            $table->bigInteger('opening_balance')->default(0); // From before the system was used.
            $table->timestamps();
        });

        // Totals are whole rupees, like the bills themselves.
        Schema::create('purchases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('supplier_invoice', 50)->nullable();
            $table->date('received_on')->index();
            $table->unsignedBigInteger('goods_total');
            $table->unsignedBigInteger('bilti')->default(0); // Freight for bringing the goods in.
            $table->string('bilti_number', 50)->nullable();
            $table->string('bilti_paid_from', 20)->nullable(); // An account, or "Party" when it's on their bill.
            $table->unsignedBigInteger('bill_total'); // What the party charges: the goods, and bilti if it's on their bill.
            $table->string('note')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancel_reason')->nullable();
            $table->timestamps();
        });

        Schema::create('purchase_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_size_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->decimal('unit_cost', 12, 2); // The party's price.
            $table->decimal('bilti_share', 14, 2)->default(0); // This line's part of the bilti.
            $table->decimal('average_before', 12, 2); // The product's average cost, put back if the purchase is cancelled.
        });

        Schema::create('supplier_returns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained()->restrictOnDelete();
            $table->foreignId('purchase_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->date('returned_on');
            $table->unsignedBigInteger('total');
            $table->string('note')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
        });

        Schema::create('supplier_return_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_return_id')->constrained()->restrictOnDelete();
            $table->foreignId('purchase_item_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('quantity');
        });

        // Money paid to a party. Negative when the party gave money back.
        Schema::create('supplier_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained()->restrictOnDelete();
            $table->foreignId('purchase_id')->nullable()->constrained()->restrictOnDelete(); // Paid while recording this purchase.
            $table->foreignId('supplier_return_id')->nullable()->constrained()->restrictOnDelete(); // Refund of this return.
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->bigInteger('amount');
            $table->string('account', 20);
            $table->date('paid_on')->index();
            $table->string('note')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
        });

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->string('document', 30)->nullable()->after('note'); // The purchase or return behind it, e.g. PUR-0001.
        });
    }

    public function down(): void
    {
        Schema::table('stock_movements', fn (Blueprint $table) => $table->dropColumn('document'));
        Schema::dropIfExists('supplier_payments');
        Schema::dropIfExists('supplier_return_items');
        Schema::dropIfExists('supplier_returns');
        Schema::dropIfExists('purchase_items');
        Schema::dropIfExists('purchases');
        Schema::dropIfExists('suppliers');
    }
};
