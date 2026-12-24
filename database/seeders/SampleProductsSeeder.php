<?php

namespace Database\Seeders;

use App\Demo\DemoProducts;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Sample products for development: the ones from the dummy screens, plus
 * shoes, shirts and trousers in sizes. Does nothing once there are products.
 */
class SampleProductsSeeder extends Seeder
{
    /** Code => size => stock */
    private const SIZES = [
        'SW-018' => ['S' => 6, 'M' => 12, 'L' => 11, 'XL' => 6],
        'SW-019' => ['30' => 3, '32' => 0, '34' => 8, '36' => 5],
        'SH-025' => ['39' => 2, '40' => 6, '41' => 9, '42' => 0, '43' => 7, '44' => 4],
    ];

    public function run(): void
    {
        $owner = User::whereRelation('role', 'key', 'owner')->first();

        if (! $owner || Product::exists()) {
            return;
        }

        DB::transaction(function () use ($owner) {
            foreach (DemoProducts::brands() as $brand) {
                Brand::firstOrCreate(['name' => $brand['name']], ['country' => $brand['country']]);
            }

            $products = [
                ...DemoProducts::all(),
                [
                    'code' => 'SH-025', 'barcode' => null, 'name' => 'Running Shoes', 'category' => 'Sportswear', 'brand' => 'Nike',
                    'purchase_price' => 4500, 'retail_price' => 6800, 'wholesale_price' => 6100, 'stock' => 0, 'min_stock' => 3, 'is_active' => true,
                ],
            ];

            foreach ($products as $row) {
                $product = Product::create([
                    'code' => $row['code'],
                    'name' => $row['name'],
                    'category_id' => Category::firstOrCreate(['name' => $row['category']], ['icon' => 'tag', 'tone' => 'zinc'])->id,
                    'brand_id' => Brand::where('name', $row['brand'])->value('id'),
                    'average_cost' => $row['purchase_price'],
                    'retail_price' => $row['retail_price'],
                    'wholesale_price' => $row['wholesale_price'],
                    'min_stock' => $row['min_stock'],
                    'is_active' => $row['is_active'],
                ]);

                $sizes = self::SIZES[$row['code']] ?? ['' => $row['stock']];
                foreach ($sizes as $name => $stock) {
                    $size = $product->allSizes()->create([
                        'name' => (string) $name,
                        'barcode' => count($sizes) === 1 ? $row['barcode'] : null,
                        'position' => array_search($name, array_keys($sizes), true),
                    ]);
                    if ($stock > 0) {
                        $size->moveStock($owner, 'opening', $stock);
                    }
                }
            }
        });
    }
}
