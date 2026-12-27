<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expense_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50)->unique();
            $table->string('icon', 30);
            $table->string('tone', 20);
            $table->timestamps();
        });

        // Amounts are whole rupees.
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->string('token', 32)->unique(); // Made by the form, so sending it twice saves it once.
            // Only empty on a deleted expense whose category was deleted later.
            $table->foreignId('expense_category_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('description', 150);
            $table->unsignedBigInteger('amount');
            $table->string('account', 20);
            $table->date('spent_on')->index();
            $table->string('note')->nullable();
            $table->timestamp('cancelled_at')->nullable(); // Deleted on the screen, but kept here.
            $table->timestamps();
        });

        // Money moved from one of the shop's accounts to another, like cash put in the bank.
        Schema::create('cash_transfers', function (Blueprint $table) {
            $table->id();
            $table->string('token', 32)->unique();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('from_account', 20);
            $table->string('to_account', 20);
            $table->unsignedBigInteger('amount');
            $table->date('moved_on')->index();
            $table->string('note')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
        });

        // Only what each account started with. Its balance is added up from the records.
        Schema::create('cash_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('name', 20)->unique();
            $table->bigInteger('opening_balance')->default(0);
            $table->timestamp('opening_set_at')->nullable();
            $table->timestamps();
        });

        // Cash Management looks these up by day.
        Schema::table('sale_payments', fn (Blueprint $table) => $table->index('created_at'));

        $now = ['created_at' => now(), 'updated_at' => now()];

        foreach (['Cash', 'Bank', 'JazzCash', 'Easypaisa'] as $name) {
            DB::table('cash_accounts')->insert(['name' => $name, ...$now]);
        }

        // The first four are from the client's own list.
        $categories = [
            ['Daily kharcha', 'coins', 'emerald'],
            ['Rent', 'store', 'violet'],
            ['Food', 'receipt-text', 'rose'],
            ['Salaries', 'users', 'sky'],
            ['Electricity', 'zap', 'amber'],
            ['Transport', 'truck', 'emerald'],
            ['Internet & phone', 'smartphone', 'zinc'],
            ['Repairs', 'construction', 'rose'],
        ];

        foreach ($categories as [$name, $icon, $tone]) {
            DB::table('expense_categories')->insert(['name' => $name, 'icon' => $icon, 'tone' => $tone, ...$now]);
        }
    }

    public function down(): void
    {
        Schema::table('sale_payments', fn (Blueprint $table) => $table->dropIndex(['created_at']));
        Schema::dropIfExists('cash_accounts');
        Schema::dropIfExists('cash_transfers');
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('expense_categories');
    }
};
