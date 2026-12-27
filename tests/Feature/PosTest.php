<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductSize;
use App\Models\Role;
use App\Models\Sale;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class PosTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $cashier;

    private Product $shoes;

    private ProductSize $size41;

    private ProductSize $size42;

    private ProductSize $ball;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->role('owner')->create(['name' => 'Shop Owner']);
        $this->cashier = User::factory()->create(['name' => 'Ali R.']);

        $this->shoes = $this->product('SH-001', 'Running Shoes', 2000.4, 3000, 2600);
        $this->size41 = $this->shoes->allSizes()->create(['name' => '41']);
        $this->size42 = $this->shoes->allSizes()->create(['name' => '42', 'position' => 1]);
        $this->ball = $this->product('BL-001', 'Tennis Ball', 100, 180, 150)->allSizes()->create();
        $this->size41->moveStock($this->owner, 'opening', 5);
        $this->size42->moveStock($this->owner, 'opening', 2);
        $this->ball->moveStock($this->owner, 'opening', 50);

        $this->actingAs($this->cashier);
    }

    private function product(string $code, string $name, float $cost, int $retail, int $wholesale): Product
    {
        return Product::create([
            'code' => $code, 'name' => $name, 'category_id' => Category::first()->id,
            'average_cost' => $cost, 'retail_price' => $retail, 'wholesale_price' => $wholesale, 'min_stock' => 2,
        ]);
    }

    /**
     * @param  list<array{0: ProductSize, 1: int, 2?: int}>  $lines  Size, quantity and the bargained price.
     * @param  array<string, mixed>  $changes
     */
    private function sell(array $lines, array $changes = []): TestResponse
    {
        $list = ($changes['price_list'] ?? 'retail').'_price';

        return $this->postJson('/pos/sales', [
            'token' => bin2hex(random_bytes(16)),
            'price_list' => 'retail',
            'items' => array_map(fn ($line) => [
                'size_id' => $line[0]->id, 'quantity' => $line[1],
                'list_price' => $line[0]->product->$list, 'price' => $line[2] ?? $line[0]->product->$list,
            ], $lines),
            'discount' => 0,
            'account' => 'Cash',
            'received' => 100000,
            ...$changes,
        ]);
    }

    private function assertNothingSold(): void
    {
        $this->assertSame(0, Sale::count());
        $this->assertSame(0, StockMovement::where('type', 'sale')->count());
        $this->assertSame([5, 2, 50], [$this->size41->fresh()->stock, $this->size42->fresh()->stock, $this->ball->fresh()->stock]);
    }

    public function test_a_sale_saves_the_bill_and_takes_stock_out_of_each_size(): void
    {
        $this->sell([[$this->size41, 1, 2800], [$this->size42, 2], [$this->ball, 3]], ['discount' => 40, 'received' => 10000])
            ->assertOk()
            ->assertJsonPath('sale.invoice', Sale::sole()->reference())
            ->assertJsonPath('sale.cashier', 'Ali R.')
            ->assertJsonPath('sale.lines.0.name', 'Running Shoes, size 41')
            ->assertJsonPath('sale.total', 9300)
            ->assertJsonPath('sale.change', 700)
            ->assertJsonPath('products.0.sizes.1.stock', 0);

        $sale = Sale::sole();
        $this->assertSame([9340, 40, 9300], [$sale->subtotal, $sale->discount, $sale->total]);
        $this->assertSame([$this->cashier->id, 'retail'], [$sale->user_id, $sale->price_list]);
        $this->assertSame(['Cash', 9300, 10000], array_values($sale->payments()->sole()->only(['account', 'amount', 'received'])));

        $line = $sale->items()->orderBy('id')->first();
        $this->assertSame([3000, 2800, 2000.4], [$line->list_price, $line->price, $line->unit_cost]);

        $this->assertSame([4, 0, 47], [$this->size41->fresh()->stock, $this->size42->fresh()->stock, $this->ball->fresh()->stock]);
        $movement = $this->size42->latestMovement()->first();
        $this->assertSame(['sale', -2, 0, $sale->reference()], [$movement->type, $movement->quantity, $movement->balance_after, $movement->reference()]);
        $this->assertStringContainsString('Rs. 9,300, Cash, Rs. 240 off', Activity::where('type', 'sale')->sole()->details);
    }

    public function test_a_later_cost_change_does_not_touch_the_profit_of_a_sale(): void
    {
        $this->sell([[$this->size41, 1]])->assertOk();
        $this->shoes->update(['average_cost' => 2500]);

        $this->assertSame(2000.4, Sale::sole()->items()->sole()->unit_cost);
    }

    public function test_the_same_bill_sent_twice_is_saved_once(): void
    {
        $token = ['token' => str_repeat('a1', 16)];
        $first = $this->sell([[$this->size42, 2]], $token)->assertOk()->json('sale');

        // The size is sold out now, but this is the bill that took the last ones.
        $this->assertSame($first, $this->sell([[$this->size42, 2]], $token)->assertOk()->json('sale'));
        $this->assertSame([1, 0], [Sale::count(), $this->size42->fresh()->stock]);

        $this->sell([[$this->size41, 1]], $token)->assertUnprocessable()->assertJsonValidationErrors(['items' => 'already saved as']);
        $this->sell([[$this->size42, 2]], [...$token, 'account' => 'Bank'])->assertUnprocessable();
        $this->assertSame([1, 5], [Sale::count(), $this->size41->fresh()->stock]);
    }

    public function test_more_than_the_stock_of_a_size_cannot_be_sold(): void
    {
        $this->sell([[$this->ball, 1], [$this->size42, 3]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['items' => 'Running Shoes, size 42: only 2 of these 3 are still in stock.']);

        $this->assertNothingSold();
    }

    public function test_prices_can_be_bargained_down_to_cost_and_no_further(): void
    {
        $this->sell([[$this->size41, 1, 2000]])->assertJsonValidationErrors(['items' => 'The lowest price for Running Shoes is Rs. 2,001.']);
        $this->sell([[$this->size41, 1, 2100]], ['discount' => 100])->assertJsonValidationErrors(['discount' => 'The most you can take off this bill is Rs. 99.']);
        $this->sell([[$this->size41, 1, 3100]])->assertJsonValidationErrors('items');
        $this->assertNothingSold();

        $this->sell([[$this->size41, 1, 2100]], ['discount' => 99])->assertOk();
    }

    public function test_sellers_without_the_bargaining_permission_stop_at_ten_percent(): void
    {
        Role::where('key', 'cashier')->update(['permissions' => json_encode(['pos.sell'])]);
        $this->actingAs($this->cashier->fresh());

        $this->sell([[$this->size41, 1, 2699]])->assertJsonValidationErrors('items');
        $this->sell([[$this->size41, 1]], ['discount' => 301])->assertJsonValidationErrors('discount');
        $this->sell([[$this->size41, 1, 2700]])->assertOk();
    }

    public function test_an_item_that_now_costs_more_than_its_price_still_sells_at_full_price(): void
    {
        $this->shoes->update(['average_cost' => 3200]);

        $this->sell([[$this->size41, 1, 2999]])->assertJsonValidationErrors('items');
        $this->sell([[$this->size41, 1]])->assertOk();
    }

    public function test_a_price_changed_meanwhile_stops_the_sale(): void
    {
        $this->sell([[$this->size41, 1]], ['items' => [['size_id' => $this->size41->id, 'quantity' => 1, 'list_price' => 2900, 'price' => 2900]]])
            ->assertJsonValidationErrors(['items' => 'The price of Running Shoes is now Rs. 3,000.']);
        $this->assertNothingSold();
    }

    public function test_items_taken_off_sale_cannot_be_sold(): void
    {
        $this->shoes->update(['is_active' => false]);

        $this->sell([[$this->size41, 1]])->assertJsonValidationErrors(['items' => 'no longer on sale']);
        $this->get('/pos')->assertViewHas('products', fn ($products) => array_column($products, 'code') === ['BL-001']);
    }

    public function test_cash_must_cover_the_bill_and_other_accounts_take_exactly_the_bill(): void
    {
        $this->sell([[$this->size41, 1]], ['received' => 2900])->assertJsonValidationErrors(['received' => 'Rs. 100 is still due']);
        $this->sell([[$this->size41, 1]], ['received' => null])->assertJsonValidationErrors('received');
        $this->sell([[$this->size41, 1]], ['account' => 'Card'])->assertJsonValidationErrors('account');
        $this->assertNothingSold();

        $this->sell([[$this->size41, 1]], ['account' => 'JazzCash', 'received' => null])->assertOk()->assertJsonPath('sale.received', 3000)->assertJsonPath('sale.change', 0);
    }

    public function test_only_staff_with_the_permission_sell_at_wholesale(): void
    {
        $this->sell([[$this->size41, 1]], ['price_list' => 'wholesale'])->assertForbidden();
        $this->assertNothingSold();

        $this->actingAs(User::factory()->role('manager')->create())->sell([[$this->size41, 1]], ['price_list' => 'wholesale'])->assertOk()->assertJsonPath('sale.total', 2600);
        $this->assertSame('wholesale', Sale::sole()->price_list);
    }

    public function test_the_pos_needs_its_permission(): void
    {
        Role::where('key', 'cashier')->update(['permissions' => '[]']);
        $this->actingAs($this->cashier->fresh());

        $this->get('/pos')->assertForbidden();
        $this->getJson('/pos/products')->assertForbidden();
        $this->sell([[$this->size41, 1]])->assertForbidden();
    }

    public function test_cost_and_wholesale_prices_are_not_sent_to_cashiers(): void
    {
        $this->get('/pos')
            ->assertOk()
            ->assertSee('Running Shoes')
            ->assertDontSee('purchase_price')
            ->assertDontSee('wholesale_price')
            ->assertViewHas('products', fn ($products) => $products[0]['floor'] === ['retail' => 2001]);

        foreach ([$this->getJson('/pos/products'), $this->sell([[$this->size41, 1]])] as $response) {
            $this->assertStringNotContainsString('purchase_price', $response->assertOk()->content());
            $this->assertStringNotContainsString('unit_cost', $response->content());
            $this->assertStringNotContainsString('wholesale_price', $response->content());
        }
    }

    public function test_managers_see_cost_and_wholesale_prices(): void
    {
        $this->actingAs(User::factory()->role('manager')->create())->get('/pos')
            ->assertViewHas('products', fn ($products) => $products[0]['purchase_price'] === 2000.4 && $products[0]['floor'] === ['retail' => 2001, 'wholesale' => 2001])
            ->assertViewHas('seller', fn ($seller) => $seller['canSeeMargin'] && $seller['canSellWholesale']);
    }
}
