<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Support\Barcode;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->role('owner')->create(['name' => 'Shop Owner']));
    }

    /** @return array<string, mixed> */
    private function shoes(array $changes = []): array
    {
        return [
            'name' => 'Running Shoes',
            'code' => 'sh-001',
            'category_id' => Category::firstWhere('name', 'Sportswear')->id,
            'brand_id' => null,
            'purchase_price' => 2000,
            'retail_price' => 3000,
            'wholesale_price' => null,
            'min_stock' => 2,
            'is_active' => true,
            'sizes' => [
                ['name' => '41', 'opening_stock' => 5],
                ['name' => '42', 'opening_stock' => 0],
            ],
            ...$changes,
        ];
    }

    private function createShoes(array $changes = []): Product
    {
        $this->postJson('/products', $this->shoes($changes))->assertOk();

        return Product::latest('id')->first();
    }

    /** The product's sizes, as the form sends them back. */
    private function sizeRows(Product $product): array
    {
        return $product->sizes()->get()->map->only(['id', 'name', 'barcode'])->all();
    }

    public function test_a_new_shop_can_add_its_first_product(): void
    {
        $this->get('/products')->assertOk()->assertSee('No products yet');
        $this->get('/inventory')->assertOk()->assertSee('No stock yet');

        $this->postJson('/products', $this->shoes())
            ->assertOk()
            ->assertJsonPath('products.0.code', 'SH-001')
            ->assertJsonPath('products.0.wholesale_price', 3000)
            ->assertJsonPath('products.0.stock', 5)
            ->assertJsonPath('products.0.sizes.1.name', '42');

        $this->assertSame('Added a product', Activity::latest('id')->first()->action);
    }

    public function test_each_size_gets_its_own_stock_and_barcode(): void
    {
        [$first, $second] = $this->createShoes()->sizes()->get();

        $this->assertSame([5, 0], [$first->stock, $second->stock]);
        $this->assertSame(['opening', 5, 5, 2000.0], [$first->latestMovement->type, $first->latestMovement->quantity, $first->latestMovement->balance_after, $first->latestMovement->unit_cost]);
        $this->assertNull($second->latestMovement);

        $this->assertNotSame($first->barcode, $second->barcode);
        $this->assertMatchesRegularExpression('/^20\d{11}$/', $first->barcode);
    }

    public function test_barcodes_have_a_valid_check_digit(): void
    {
        $this->assertSame('4006381333931', Barcode::ean13('400638133393'));
        $this->assertSame('8964000100011', Barcode::ean13('896400010001'));
    }

    public function test_an_automatic_barcode_never_repeats_one_typed_in_by_hand(): void
    {
        $lastId = $this->createShoes()->sizes()->max('id');
        $next = Barcode::ean13('20'.str_pad((string) ($lastId + 2), 10, '0', STR_PAD_LEFT));

        $sizes = $this->createShoes(['code' => 'SH-2', 'sizes' => [['name' => '41', 'barcode' => $next], ['name' => '42']]])->sizes()->get();

        $this->assertSame($next, $sizes[0]->barcode);
        $this->assertStringStartsWith('21', $sizes[1]->barcode);
    }

    public function test_a_product_without_sizes_has_one_stock_count(): void
    {
        $product = $this->createShoes(['name' => 'Cricket Bat', 'sizes' => [['name' => '', 'opening_stock' => 3, 'barcode' => '8964000100011']]]);

        $this->assertSame(['', 3, '8964000100011'], array_values($product->sizes()->first()->only(['name', 'stock', 'barcode'])));
    }

    public function test_bad_details_are_refused(): void
    {
        $this->createShoes(['sizes' => [['name' => '40', 'barcode' => 'ABC-1']]]);

        $this->postJson('/products', $this->shoes(['retail_price' => 1500]))->assertJsonValidationErrors(['code', 'retail_price']);
        $this->postJson('/products', $this->shoes(['code' => 'SH-2', 'wholesale_price' => 3500]))->assertJsonValidationErrors(['wholesale_price']);
        $this->postJson('/products', $this->shoes(['code' => 'SH-2', 'sizes' => []]))->assertJsonValidationErrors(['sizes']);
        $this->postJson('/products', $this->shoes(['code' => 'SH-2', 'sizes' => [['name' => '40'], ['name' => '']]]))->assertJsonValidationErrors(['sizes.1.name']);
        $this->postJson('/products', $this->shoes(['code' => 'SH-2', 'sizes' => [['name' => 'xl'], ['name' => 'XL']]]))->assertJsonValidationErrors(['sizes.0.name']);
        $this->postJson('/products', $this->shoes(['code' => 'SH-2', 'sizes' => [['name' => '40', 'barcode' => 'ABC-1']]]))->assertJsonValidationErrors(['sizes.0.barcode']);
        $this->postJson('/products', $this->shoes(['code' => 'SH-2', 'sizes' => ['nonsense']]))->assertUnprocessable();

        $this->assertSame(1, Product::count());
    }

    public function test_editing_keeps_stock_and_adds_new_sizes(): void
    {
        $product = $this->createShoes();
        $rows = $this->sizeRows($product);
        $rows[1]['name'] = '42 Black';

        // Stock sent for a saved size is ignored: it only changes in Inventory.
        $rows[0]['opening_stock'] = 99;

        $this->putJson("/products/{$product->id}", $this->shoes(['retail_price' => 3200, 'sizes' => [...$rows, ['name' => '43', 'opening_stock' => 4]]]))
            ->assertOk()
            ->assertJsonPath('products.0.stock', 9);

        $this->assertSame(['41' => 5, '42 Black' => 0, '43' => 4], $product->sizes()->pluck('stock', 'name')->all());
        $this->assertStringContainsString('retail Rs. 3,000 to Rs. 3,200', Activity::latest('id')->first()->details);
    }

    public function test_a_size_with_stock_cannot_be_removed(): void
    {
        $product = $this->createShoes();
        $rows = $this->sizeRows($product);

        $this->putJson("/products/{$product->id}", $this->shoes(['sizes' => [$rows[1]]]))
            ->assertJsonValidationErrors(['sizes' => 'Size 41 still has 5 in stock']);
        $this->assertCount(2, $product->sizes()->get());
    }

    public function test_a_removed_size_continues_its_history_when_added_back(): void
    {
        $product = $this->createShoes();
        $rows = $this->sizeRows($product);

        $this->putJson("/products/{$product->id}", $this->shoes(['sizes' => [$rows[0]]]))->assertOk();
        $this->assertSame(['41'], $product->sizes()->pluck('name')->all());

        $this->putJson("/products/{$product->id}", $this->shoes(['sizes' => [$rows[0], ['name' => '42', 'opening_stock' => 1]]]))->assertOk();
        $this->assertSame([$rows[0]['id'], $rows[1]['id']], $product->sizes()->pluck('id')->all());
        $this->assertSame($rows[1]['barcode'], $product->sizes()->get()[1]->barcode);
    }

    public function test_a_product_cannot_take_another_products_size(): void
    {
        $mine = $this->createShoes();
        $other = $this->createShoes(['code' => 'SH-2']);

        $this->putJson("/products/{$mine->id}", $this->shoes(['sizes' => $this->sizeRows($other)]))->assertJsonValidationErrors(['sizes.0.id']);
    }

    public function test_products_are_deactivated_together(): void
    {
        $ids = [$this->createShoes()->id, $this->createShoes(['code' => 'SH-2'])->id];

        $this->putJson('/products/status', ['ids' => $ids, 'is_active' => false])->assertOk()->assertJsonPath('products.1.is_active', false);
        $this->assertSame(0, Product::where('is_active', true)->count());
        $this->assertSame(2, Activity::where('action', 'Deactivated a product')->count());
    }

    public function test_categories_can_be_added_renamed_and_deleted_when_unused(): void
    {
        $this->postJson('/categories', ['name' => 'Shoes', 'icon' => 'zap'])->assertOk()->assertJsonPath('categories.6.tone', 'violet');
        $shoes = Category::firstWhere('name', 'Shoes');

        $this->postJson('/categories', ['name' => 'Shoes', 'icon' => 'zap'])->assertJsonValidationErrors(['name']);
        $this->putJson("/categories/{$shoes->id}", ['name' => 'Footwear', 'icon' => 'tag'])->assertOk();

        $this->createShoes(['category_id' => $shoes->id]);
        $this->deleteJson("/categories/{$shoes->id}")->assertUnprocessable();

        Product::query()->update(['category_id' => 1]);
        $this->deleteJson("/categories/{$shoes->id}")->assertOk()->assertJsonCount(6, 'categories');
    }

    public function test_brands_can_be_added_renamed_and_deleted_when_unused(): void
    {
        $this->postJson('/brands', ['name' => 'Servis', 'country' => 'Pakistan'])->assertOk()->assertJsonPath('brands.0.name', 'Servis');
        $brand = Brand::first();

        $this->createShoes(['brand_id' => $brand->id]);
        $this->putJson("/brands/{$brand->id}", ['name' => 'Service'])->assertOk()->assertJsonPath('products.0.brand', 'Service');
        $this->deleteJson("/brands/{$brand->id}")->assertUnprocessable();

        Product::query()->update(['brand_id' => null]);
        $this->deleteJson("/brands/{$brand->id}")->assertOk()->assertJsonCount(0, 'brands');
    }

    public function test_cashiers_cannot_change_products(): void
    {
        $product = $this->createShoes();
        $this->actingAs(User::factory()->create());

        $this->getJson('/products')->assertForbidden();
        $this->postJson('/products', $this->shoes(['code' => 'SH-2']))->assertForbidden();
        $this->putJson("/products/{$product->id}", $this->shoes())->assertForbidden();
        $this->putJson('/products/status', ['ids' => [$product->id], 'is_active' => false])->assertForbidden();
        $this->postJson('/categories', ['name' => 'Shoes', 'icon' => 'tag'])->assertForbidden();
        $this->deleteJson('/categories/1')->assertForbidden();
        $this->postJson('/brands', ['name' => 'Nike'])->assertForbidden();
    }

    public function test_sample_products_are_added_once(): void
    {
        $this->seed(DatabaseSeeder::class);
        $count = Product::count();
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(25, $count);
        $this->assertSame(25, Product::count());
        $this->get('/products?tab=brands')->assertOk()->assertSee('Gray-Nicolls')->assertViewHas('tab', 'brands');
        $this->get('/products?tab=nonsense')->assertOk()->assertViewHas('tab', 'products');
    }
}
