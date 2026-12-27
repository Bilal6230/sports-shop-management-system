<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50)->unique();
            $table->string('icon', 30);
            $table->string('tone', 20);
            $table->timestamps();
        });

        Schema::create('brands', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50)->unique();
            $table->string('country', 50)->nullable();
            $table->timestamps();
        });

        // Prices are whole rupees. The cost is an average, so it can have paisa.
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 150);
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->foreignId('brand_id')->nullable()->constrained()->restrictOnDelete();
            $table->decimal('average_cost', 12, 2);
            $table->unsignedInteger('retail_price');
            $table->unsignedInteger('wholesale_price');
            $table->unsignedInteger('min_stock')->default(0); // For each size.
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Stock and barcodes belong to a size. A product without sizes has one row with an empty name.
        Schema::create('product_sizes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->string('name', 30)->default('');
            $table->string('barcode', 30)->nullable()->unique();
            $table->unsignedInteger('stock')->default(0);
            $table->unsignedSmallInteger('position')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Categories the shop starts with. The owner can rename, add and delete them.
        $categories = [
            ['Cricket', 'trophy', 'emerald'],
            ['Football', 'volleyball', 'sky'],
            ['Badminton', 'zap', 'violet'],
            ['Fitness', 'dumbbell', 'rose'],
            ['Sportswear', 'shirt', 'amber'],
            ['Accessories', 'tag', 'zinc'],
        ];

        foreach ($categories as [$name, $icon, $tone]) {
            DB::table('categories')->insert(['name' => $name, 'icon' => $icon, 'tone' => $tone, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('product_sizes');
        Schema::dropIfExists('products');
        Schema::dropIfExists('brands');
        Schema::dropIfExists('categories');
    }
};
