<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductSize;
use App\Models\Role;
use App\Models\Sale;
use App\Models\SalePayment;
use App\Models\SaleReturn;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class SalesTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $manager;

    private User $cashier;

    private Product $shoes;

    private ProductSize $size41;

    private ProductSize $size42;

    private ProductSize $ball;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(today()->setTime(15, 0));
        $this->owner = User::factory()->role('owner')->create(['name' => 'Shop Owner']);
        $this->manager = User::factory()->role('manager')->create(['name' => 'Imran']);
        $this->cashier = User::factory()->create(['name' => 'Ali R.']);

        $this->shoes = $this->product('SH-001', 'Running Shoes', 2000, 3000, 2600);
        $this->size41 = $this->shoes->allSizes()->create(['name' => '41']);
        $this->size42 = $this->shoes->allSizes()->create(['name' => '42', 'position' => 1]);
        $this->ball = $this->product('BL-001', 'Tennis Ball', 100, 180, 150)->allSizes()->create();
        $this->size41->moveStock($this->owner, 'opening', 5);
        $this->size42->moveStock($this->owner, 'opening', 2);
        $this->ball->moveStock($this->owner, 'opening', 50);

        $this->actingAs($this->manager);
    }

    private function product(string $code, string $name, float $cost, int $retail, int $wholesale): Product
    {
        return Product::create([
            'code' => $code, 'name' => $name, 'category_id' => Category::first()->id,
            'average_cost' => $cost, 'retail_price' => $retail, 'wholesale_price' => $wholesale, 'min_stock' => 2,
        ]);
    }

    /** @param  list<array{0: ProductSize, 1: int, 2?: int}>  $lines  Size, quantity and the bargained price. */
    private function sale(array $lines, int $discount = 0, string $account = 'Cash', ?User $by = null, string $list = 'retail'): Sale
    {
        return Sale::record($by ?? $this->cashier, [
            'token' => bin2hex(random_bytes(16)),
            'price_list' => $list,
            'items' => array_map(fn ($line) => [
                'size_id' => $line[0]->id, 'quantity' => $line[1],
                'list_price' => $line[0]->product->{"{$list}_price"}, 'price' => $line[2] ?? $line[0]->product->{"{$list}_price"},
            ], $lines),
            'discount' => $discount,
            'account' => $account,
            'received' => 100000,
        ]);
    }

    /**
     * @param  array<int, int>  $back  Units by the line's place on the bill.
     * @param  list<array{0: ProductSize, 1: int, 2: int}>  $issued  Size, quantity and price.
     * @param  array<string, mixed>  $changes
     */
    private function bringBack(Sale $sale, array $back, int $amount, array $issued = [], array $changes = []): TestResponse
    {
        $lines = $sale->allItems()->orderBy('id')->pluck('id');

        return $this->postJson("/sales/{$sale->id}/returns", [
            'token' => bin2hex(random_bytes(16)),
            'reason' => 'Wrong size',
            'damaged' => false,
            'amount' => $amount,
            'account' => 'Cash',
            'items' => collect($back)->map(fn ($quantity, $line) => ['id' => $lines[$line], 'quantity' => $quantity])->values()->all(),
            'issued' => array_map(fn ($line) => ['size_id' => $line[0]->id, 'quantity' => $line[1], 'price' => $line[2]], $issued),
            ...$changes,
        ]);
    }

    /** @return list<int> */
    private function stock(): array
    {
        return [$this->size41->fresh()->stock, $this->size42->fresh()->stock, $this->ball->fresh()->stock];
    }

    /** @param  array<string, mixed>  $filters */
    private function invoices(array $filters = []): array
    {
        return array_column($this->getJson('/sales/list?'.http_build_query(['tab' => 'sales', ...$filters]))->assertOk()->json('rows'), 'id');
    }

    // ---- History --------------------------------------------------------

    public function test_the_list_shows_real_sales_with_their_figures(): void
    {
        $this->travel(-10)->days();
        $old = $this->sale([[$this->ball, 1]]);
        $this->travelBack();
        $this->travelTo(today()->setTime(15, 0));
        $sale = $this->sale([[$this->size41, 1, 2800], [$this->ball, 2]], 60, 'JazzCash');

        $this->get('/sales')->assertOk()->assertSee('Sales History');
        $this->getJson('/sales/list?tab=sales&range=7d')->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('sum', 3100)
            ->assertJsonPath('rows.0.invoice', $sale->reference())
            ->assertJsonPath('rows.0.cashier', 'Ali R.')
            ->assertJsonPath('rows.0.account', 'JazzCash')
            ->assertJsonPath('rows.0.status', 'completed')
            ->assertJsonPath('rows.0.items.0.name', 'Running Shoes, size 41')
            ->assertJsonPath('summary.today', 3100)
            ->assertJsonPath('summary.week_count', 1);
        $this->assertSame([$sale->id, $old->id], $this->invoices(['range' => 'all']));
    }

    public function test_sales_are_found_by_invoice_product_size_barcode_cashier_and_filters(): void
    {
        $shoes = $this->sale([[$this->size42, 1]]);
        $ball = $this->sale([[$this->ball, 1]], 0, 'Bank', $this->owner);

        $this->assertSame([$shoes->id], $this->invoices(['search' => $shoes->reference()]));
        $this->assertSame([$shoes->id], $this->invoices(['search' => 'running 42 ali']));
        $this->assertSame([], $this->invoices(['search' => 'running 41']));
        $this->assertSame([$ball->id], $this->invoices(['search' => $this->ball->barcode]));
        $this->assertSame([$ball->id], $this->invoices(['search' => 'owner']));
        $this->assertSame([$ball->id], $this->invoices(['account' => 'Bank']));
        $this->assertSame([], $this->invoices(['status' => 'returned']));
        $this->getJson('/sales/list?tab=sales&status=nope')->assertUnprocessable();
    }

    public function test_long_histories_are_paged(): void
    {
        for ($i = 0; $i < 13; $i++) {
            $this->sale([[$this->ball, 1]]);
        }

        $this->getJson('/sales/list?tab=sales')->assertJsonCount(12, 'rows')->assertJsonPath('total', 13)->assertJsonPath('pages', 2)->assertJsonPath('sum', 13 * 180);
        $this->getJson('/sales/list?tab=sales&page=2')->assertJsonCount(1, 'rows');
    }

    public function test_cashiers_only_see_their_own_sales_and_never_the_cost(): void
    {
        $own = $this->sale([[$this->size41, 1]]);
        $other = $this->sale([[$this->ball, 1]], by: $this->owner);
        $this->bringBack($other, [0 => 1], -180)->assertOk();

        $this->actingAs($this->cashier);
        $this->assertSame([$own->id], $this->invoices());
        $response = $this->getJson('/sales/list?tab=returns')->assertJsonPath('total', 0)->assertJsonPath('summary.returns_count', 0);
        $this->assertStringNotContainsString('cost', $response->content().$this->getJson("/sales/{$own->id}")->assertOk()->content());
        $this->getJson("/sales/{$other->id}")->assertForbidden();
        $this->assertStringNotContainsString($other->reference(), $this->get('/sales/export')->assertOk()->streamedContent());
    }

    public function test_the_export_has_every_sale_that_matches(): void
    {
        $sale = $this->sale([[$this->size41, 2]], 100);
        $this->bringBack($sale, [0 => 1], -2950)->assertOk();
        $this->sale([[$this->ball, 1]], 0, 'Bank');

        $csv = $this->get('/sales/export?account=Cash')->assertOk()->streamedContent();
        $this->assertStringContainsString("{$sale->reference()},", $csv);
        $this->assertStringContainsString('6000,100,5900,2950,Cash,"Ali R.","Part returned"', $csv);
        $this->assertCount(2, explode("\n", trim($csv)));
    }

    // ---- Returns --------------------------------------------------------

    public function test_a_return_puts_goods_back_and_refunds_what_was_paid(): void
    {
        $sale = $this->sale([[$this->size41, 2, 2800], [$this->ball, 1]]);

        $this->bringBack($sale, [0 => 1], -2800, changes: ['account' => 'Bank'])->assertOk()
            ->assertJsonPath('saved.reference', SaleReturn::sole()->reference())
            ->assertJsonPath('sale.status', 'partial')
            ->assertJsonPath('sale.net', 2980)
            ->assertJsonPath('sale.items.0.returned', 1);

        $this->assertSame([4, 2, 49], $this->stock());
        $refund = SalePayment::whereNotNull('sale_return_id')->sole();
        $this->assertSame([-2800, 'Bank'], [$refund->amount, $refund->account]);
        $movement = $this->size41->latestMovement()->first();
        $this->assertSame(['return', 1, SaleReturn::sole()->reference(), 2000.0], [$movement->type, $movement->quantity, $movement->reference(), $movement->unit_cost]);
        $this->assertStringContainsString('Rs. 2,800 given back by Bank, Wrong size', Activity::where('type', 'return')->sole()->details);

        // The bill itself stays as it was.
        $this->assertSame([5780, 5780, 1], [$sale->fresh()->total, $sale->payments()->sole()->amount, $sale->payments()->count()]);

        $this->bringBack($sale, [0 => 1, 1 => 1], -2980)->assertOk()->assertJsonPath('sale.status', 'returned')->assertJsonPath('sale.net', 0);
        $this->getJson('/sales/list?tab=returns&search=running')->assertJsonPath('total', 2)->assertJsonPath('summary.refunds', 5780);
    }

    public function test_the_bill_discount_is_shared_and_refunds_never_pass_what_was_paid(): void
    {
        // Three balls for Rs. 500 instead of 540: 166.67 each.
        $sale = $this->sale([[$this->ball, 3]], 40);

        foreach ([-167, -166, -167] as $refund) {
            $this->bringBack($sale, [0 => 1], $refund)->assertOk();
        }
        $this->assertSame(-500, (int) SalePayment::where('amount', '<', 0)->sum('amount'));
    }

    public function test_damaged_goods_do_not_go_back_on_sale(): void
    {
        $sale = $this->sale([[$this->size41, 1]]);

        $this->bringBack($sale, [0 => 1], -3000, changes: ['reason' => 'Faulty item', 'damaged' => true])->assertOk();

        $this->assertSame(4, $this->size41->fresh()->stock);
        $this->assertSame(['return', 'damaged'], $this->size41->movements()->orderByDesc('id')->limit(2)->pluck('type')->reverse()->values()->all());
    }

    public function test_more_than_was_sold_cannot_come_back(): void
    {
        $sale = $this->sale([[$this->size41, 2]]);
        $this->bringBack($sale, [0 => 1], -3000)->assertOk();

        $this->bringBack($sale, [0 => 2], -6000)->assertJsonValidationErrors(['items' => 'only 1 left to bring back']);
        $other = $this->sale([[$this->ball, 1]]);
        $this->bringBack($sale, [], -180, changes: ['items' => [['id' => $other->items()->value('id'), 'quantity' => 1]]])->assertJsonValidationErrors(['items' => 'isn’t part of the bill']);
        $this->assertSame([1, 4], [SaleReturn::count(), $this->size41->fresh()->stock]);
    }

    public function test_the_money_must_be_what_the_screen_showed(): void
    {
        $sale = $this->sale([[$this->size41, 1]], 100);

        $this->bringBack($sale, [0 => 1], -3000)->assertJsonValidationErrors(['amount' => 'The amount is now Rs. 2,900 to give back.']);
        $this->bringBack($sale, [0 => 1], -2900, changes: ['account' => null])->assertJsonValidationErrors('account');
        $this->assertSame(0, SaleReturn::count());
    }

    public function test_the_same_return_sent_twice_is_saved_once(): void
    {
        $sale = $this->sale([[$this->ball, 3]]);
        $token = ['token' => str_repeat('a1', 16)];

        $this->bringBack($sale, [0 => 1], -180, changes: $token)->assertOk();
        $this->bringBack($sale, [0 => 1], -180, changes: $token)->assertOk()->assertJsonPath('saved.reference', SaleReturn::sole()->reference());
        $this->bringBack($sale, [0 => 2], -360, changes: $token)->assertJsonValidationErrors(['items' => 'already saved as RET-']);
        $this->assertSame([1, 48], [SaleReturn::count(), $this->ball->fresh()->stock]);
    }

    public function test_only_the_owner_takes_goods_back_after_seven_days(): void
    {
        $sale = $this->sale([[$this->ball, 3]]);

        $this->travel(7)->days();
        $this->bringBack($sale, [0 => 1], -180)->assertOk();
        $this->travel(1)->days();
        $this->bringBack($sale, [0 => 1], -180)->assertJsonValidationErrors(['items' => 'only the owner']);
        $this->getJson("/sales/{$sale->id}")->assertJsonPath('sale.too_old', true);
        $this->actingAs($this->owner);
        $this->bringBack($sale, [0 => 1], -180)->assertOk();
    }

    public function test_returns_need_the_permission(): void
    {
        $sale = $this->sale([[$this->size41, 1]]);

        $this->actingAs($this->cashier);
        $this->bringBack($sale, [0 => 1], -3000)->assertForbidden();
        $this->getJson('/sales/products')->assertForbidden();

        // With it, but without seeing everyone's sales, only their own bills.
        Role::where('key', 'cashier')->update(['permissions' => json_encode(['pos.sell', 'sales.return'])]);
        $this->actingAs($this->cashier->fresh());
        $other = $this->sale([[$this->ball, 1]], by: $this->owner);
        $this->bringBack($other, [0 => 1], -180)->assertForbidden();
        $this->bringBack($sale, [0 => 1], -3000)->assertOk();
    }

    public function test_a_size_taken_off_sale_comes_back_with_its_stock(): void
    {
        $sale = $this->sale([[$this->size42, 2]]);
        $this->size42->fresh()->update(['is_active' => false]);

        $this->bringBack($sale, [0 => 1], -3000)->assertOk();
        $this->assertSame([true, 1], array_values($this->size42->fresh()->only(['is_active', 'stock'])));
    }

    // ---- Exchanges ------------------------------------------------------

    public function test_an_exchange_moves_stock_both_ways_and_settles_the_difference(): void
    {
        $sale = $this->sale([[$this->ball, 1]]);

        $this->bringBack($sale, [0 => 1], 2720, [[$this->size41, 1, 2900]], ['account' => 'Easypaisa'])->assertOk()
            ->assertJsonPath('saved.reference', SaleReturn::sole()->reference())
            ->assertJsonPath('saved.difference', 2720)
            ->assertJsonPath('sale.status', 'exchanged')
            ->assertJsonPath('sale.net', 2900)
            ->assertJsonPath('sale.items.1.exchange', SaleReturn::sole()->reference());

        $this->assertSame([4, 2, 50], $this->stock());
        $this->assertSame(2720, SalePayment::where('account', 'Easypaisa')->sole()->amount);
        $this->assertSame([3000, 2900, 2000.0], array_values($sale->allItems()->latest('id')->first()->only(['list_price', 'price', 'unit_cost'])));
        $this->assertSame(1, $sale->items()->count());

        // Customers get money back when they take something cheaper.
        $this->bringBack($sale, [1 => 1], -2720, [[$this->ball, 1, 180]])->assertOk()->assertJsonPath('sale.net', 180);
        $this->getJson('/sales/list?tab=exchanges')->assertJsonPath('total', 2)->assertJsonPath('rows.0.reference', SaleReturn::latest('id')->first()->reference())->assertJsonPath('summary.exchanges_count', 2);
        $this->getJson('/sales/list?tab=sales')->assertJsonPath('sum', 180);
    }

    public function test_another_size_keeps_the_price_the_customer_paid(): void
    {
        $sale = $this->sale([[$this->size41, 1, 2100]]);

        // Both the cost and the price moved since.
        $this->shoes->update(['average_cost' => 2500, 'retail_price' => 3500]);
        $this->bringBack($sale, [0 => 1], 0, [[$this->size42, 1, 2100]], ['account' => null])->assertOk();
        $this->assertSame([5, 1, 50], $this->stock());
        $this->assertSame(1, SalePayment::count());

        // It also works when the shoes became cheaper, and the new pair can come back too.
        $this->shoes->update(['average_cost' => 1500, 'retail_price' => 2000]);
        $this->bringBack($sale, [1 => 1], 0, [[$this->size41, 1, 2100]])->assertOk();
        $this->bringBack($sale, [2 => 1], -2100)->assertOk()->assertJsonPath('sale.status', 'returned')->assertJsonPath('sale.net', 0);
        $this->assertSame([5, 2, 50], $this->stock());
    }

    public function test_the_price_paid_does_not_cover_extra_units_or_other_products(): void
    {
        $sale = $this->sale([[$this->size41, 1, 2100]]);
        $this->shoes->update(['average_cost' => 2500]);

        $this->bringBack($sale, [0 => 1], 2100, [[$this->size42, 2, 2100]])->assertJsonValidationErrors(['issued' => 'The lowest price for Running Shoes is Rs. 2,500.']);
        $this->bringBack($sale, [0 => 1], -2010, [[$this->ball, 1, 90]])->assertJsonValidationErrors(['issued' => 'The lowest price for Tennis Ball is Rs. 100.']);
        $this->bringBack($sale, [0 => 1], -1900, [[$this->ball, 1, 200]])->assertJsonValidationErrors(['issued' => 'above its price']);
        $this->assertSame([4, 2, 50], $this->stock());
    }

    public function test_an_exchange_needs_the_stock(): void
    {
        $sale = $this->sale([[$this->size41, 3]]);

        $this->bringBack($sale, [0 => 3], 0, [[$this->size42, 3, 3000]])->assertJsonValidationErrors(['items' => 'Running Shoes, size 42: only 2 of these 3']);
        $this->assertSame([[2, 2, 50], 0], [$this->stock(), SaleReturn::count()]);
    }

    public function test_a_faulty_item_is_swapped_for_the_same_size(): void
    {
        $sale = $this->sale([[$this->size42, 1]]);

        $this->bringBack($sale, [0 => 1], 0, [[$this->size42, 1, 3000]], ['reason' => 'Faulty item', 'damaged' => true])->assertOk();
        $this->assertSame(0, $this->size42->fresh()->stock);
    }

    public function test_wholesale_bills_are_exchanged_at_wholesale_prices(): void
    {
        $sale = $this->sale([[$this->ball, 1]], by: $this->manager, list: 'wholesale');
        $this->bringBack($sale, [0 => 1], 2850, [[$this->size41, 1, 3000]])->assertJsonValidationErrors(['issued' => 'above its price of Rs. 2,600']);
        $this->bringBack($sale, [0 => 1], 2450, [[$this->size41, 1, 2600]])->assertOk();

        Role::where('key', 'manager')->update(['permissions' => json_encode(['sales.return', 'sales.view'])]);
        $this->actingAs($this->manager->fresh());
        $this->bringBack($sale, [1 => 1], 0, [[$this->size42, 1, 2600]])->assertForbidden();
        $this->assertStringNotContainsString('wholesale_price', $this->getJson('/sales/products')->assertOk()->content());
    }

    // ---- Cancelling -----------------------------------------------------

    public function test_cashiers_cancel_their_own_sale_on_the_same_day(): void
    {
        $sale = $this->sale([[$this->size42, 2], [$this->ball, 1]]);
        $this->actingAs($this->cashier);

        $this->putJson("/sales/{$sale->id}/cancel", ['reason' => ''])->assertJsonValidationErrors('reason');
        $this->putJson("/sales/{$sale->id}/cancel", ['reason' => 'Wrong size added'])->assertOk()
            ->assertJsonPath('sale.status', 'cancelled')
            ->assertJsonPath('sale.net', 0)
            ->assertJsonPath('sale.cancelled.by', 'Ali R.')
            ->assertJsonPath('sale.can_cancel', false);

        $this->assertSame([5, 2, 50], $this->stock());
        $this->assertStringContainsString('Wrong size added', Activity::where('action', 'Cancelled a sale')->sole()->details);
        $this->getJson('/sales/list?tab=sales')->assertJsonPath('total', 1)->assertJsonPath('sum', 0)->assertJsonPath('summary.today_count', 0);
        $this->putJson("/sales/{$sale->id}/cancel", ['reason' => 'Again'])->assertJsonValidationErrors(['sale' => 'already cancelled']);
        $this->actingAs($this->manager)->bringBack($sale, [0 => 1], -3000)->assertJsonValidationErrors(['items' => 'is cancelled']);
        $this->assertSame([5, 2, 50], $this->stock());
    }

    public function test_only_the_owner_cancels_someone_elses_sale(): void
    {
        $sale = $this->sale([[$this->ball, 1]]);

        $this->getJson("/sales/{$sale->id}")->assertJsonPath('sale.can_cancel', false);
        $this->putJson("/sales/{$sale->id}/cancel", ['reason' => 'Mistake'])->assertForbidden();
        $this->actingAs($this->owner)->putJson("/sales/{$sale->id}/cancel", ['reason' => 'Mistake'])->assertOk();
    }

    public function test_a_sale_cannot_be_cancelled_later_or_after_a_return(): void
    {
        $sale = $this->sale([[$this->ball, 2]]);
        $returned = $this->sale([[$this->ball, 2]]);
        $this->bringBack($returned, [0 => 1], -180)->assertOk();

        $this->actingAs($this->owner);
        $this->putJson("/sales/{$returned->id}/cancel", ['reason' => 'Mistake'])->assertJsonValidationErrors(['sale' => 'Return the rest instead']);
        $this->travel(1)->days();
        $this->putJson("/sales/{$sale->id}/cancel", ['reason' => 'Mistake'])->assertJsonValidationErrors(['sale' => 'on the day it was made']);
        $this->assertSame(47, $this->ball->fresh()->stock);
    }

    public function test_the_bill_sent_again_after_an_exchange_is_still_the_same_bill(): void
    {
        $data = ['token' => str_repeat('b2', 16), 'price_list' => 'retail', 'items' => [['size_id' => $this->size41->id, 'quantity' => 1, 'list_price' => 3000, 'price' => 3000]], 'discount' => 0, 'account' => 'Cash', 'received' => 3000];
        $sale = Sale::record($this->cashier, $data);
        $this->bringBack($sale, [0 => 1], 0, [[$this->size42, 1, 3000]])->assertOk();

        $this->actingAs($this->cashier)->postJson('/pos/sales', $data)->assertOk()->assertJsonPath('sale.invoice', $sale->reference())->assertJsonCount(1, 'sale.lines');
        $this->assertSame(1, Sale::count());
    }
}
