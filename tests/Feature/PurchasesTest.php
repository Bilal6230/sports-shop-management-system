<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductSize;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Models\SupplierReturn;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class PurchasesTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Product $shoes;

    private ProductSize $size41;

    private ProductSize $size42;

    private ProductSize $ball;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->role('owner')->create(['name' => 'Shop Owner']);
        $this->actingAs($this->owner);

        $this->shoes = $this->product('SH-001', 'Running Shoes', 2000, 3000);
        $this->size41 = $this->shoes->allSizes()->create(['name' => '41']);
        $this->size42 = $this->shoes->allSizes()->create(['name' => '42', 'position' => 1]);
        $this->ball = $this->product('BL-001', 'Tennis Ball', 100, 180)->allSizes()->create();
        $this->size41->moveStock($this->owner, 'opening', 10);
    }

    private function product(string $code, string $name, int $cost, int $retail): Product
    {
        return Product::create([
            'code' => $code, 'name' => $name, 'category_id' => Category::first()->id,
            'average_cost' => $cost, 'retail_price' => $retail, 'wholesale_price' => $retail, 'min_stock' => 2,
        ]);
    }

    /** @param  array<int, array{ProductSize, int, int|float}>  $lines */
    private function purchase(array $lines, array $changes = []): TestResponse
    {
        return $this->postJson('/purchases', [
            'token' => Str::random(32),
            'supplier' => 'Sialkot Traders',
            'received_on' => today()->toDateString(),
            'items' => array_map(fn ($line) => ['size_id' => $line[0]->id, 'quantity' => $line[1], 'unit_cost' => $line[2]], $lines),
            'paid' => 0,
            ...$changes,
        ]);
    }

    private function balance(): int
    {
        return Supplier::withTotals()->sole()->balance();
    }

    private function giveBack(int $quantity, ?string $refund = null, ?Purchase $purchase = null): TestResponse
    {
        $purchase ??= Purchase::latest('id')->first();

        return $this->postJson("/purchases/{$purchase->id}/returns", [
            'token' => Str::random(32), 'returned_on' => today()->toDateString(), 'refund_to' => $refund,
            'items' => [['id' => $purchase->items()->first()->id, 'quantity' => $quantity]],
        ]);
    }

    private function cancel(Purchase $purchase, ?string $reason): TestResponse
    {
        return $this->putJson("/purchases/{$purchase->id}/cancel", ['reason' => $reason]);
    }

    public function test_an_empty_page_opens_on_either_tab(): void
    {
        $this->get('/purchases')->assertOk()->assertSee('No purchases yet')->assertViewHas('tab', 'purchases');
        $this->get('/purchases?tab=parties')->assertOk()->assertViewHas('tab', 'parties');
        $this->get('/purchases?tab=nonsense')->assertViewHas('tab', 'purchases');
    }

    public function test_a_purchase_adds_stock_and_opens_a_khata(): void
    {
        $this->purchase([[$this->size42, 5, 2200], [$this->ball, 10, 100]], ['supplier_invoice' => 'B-1', 'paid' => 4000, 'paid_from' => 'Cash'])
            ->assertOk()
            ->assertJsonPath('purchases.0.goods_total', 12000)
            ->assertJsonPath('purchases.0.paid', 4000)
            ->assertJsonPath('suppliers.0.name', 'Sialkot Traders')
            ->assertJsonPath('suppliers.0.balance', 8000)
            ->assertJsonPath('products.1.last_cost', 2200);

        $this->assertSame([10, 5, 10], [$this->size41->fresh()->stock, $this->size42->fresh()->stock, $this->ball->fresh()->stock]);
        $movement = $this->size42->fresh()->latestMovement;
        $reference = Purchase::sole()->reference();
        $this->assertSame(['purchase', 2200.0, $reference], [$movement->type, $movement->unit_cost, $movement->reference()]);
        $this->assertSame("{$reference}: Sialkot Traders, Rs. 12,000", Activity::latest('id')->first()->details);
    }

    public function test_the_average_cost_counts_the_stock_of_every_size(): void
    {
        // 10 pairs at 2,000 in stock, 5 more at 2,300.
        $this->purchase([[$this->size42, 5, 2300]]);
        $this->assertSame(2100.0, $this->shoes->fresh()->average_cost);

        // Two sizes on one bill count together: 15 at 2,100 and 5 at 2,500.
        $this->purchase([[$this->size41, 2, 2500], [$this->size42, 3, 2500]]);
        $this->assertSame(2200.0, $this->shoes->fresh()->average_cost);
    }

    public function test_bilti_is_part_of_the_cost_but_kept_apart(): void
    {
        // Goods of 9,000 and 1,000, so the shoes carry nine tenths of the bilti.
        $this->purchase([[$this->size42, 4, 2250], [$this->ball, 10, 100]], ['bilti' => 1000, 'bilti_number' => '20418', 'bilti_paid_from' => 'Cash'])
            ->assertOk()
            ->assertJsonPath('purchases.0.goods_total', 10000)
            ->assertJsonPath('purchases.0.bilti', 1000)
            ->assertJsonPath('purchases.0.total', 11000)
            ->assertJsonPath('purchases.0.items.0.unit_cost', 2250)
            ->assertJsonPath('purchases.0.items.0.landed_cost', 2475)
            ->assertJsonPath('purchases.0.items.1.landed_cost', 110)
            // The shop paid the transporter, so the party isn't owed the bilti.
            ->assertJsonPath('suppliers.0.balance', 10000);

        $this->assertSame(110.0, $this->ball->product->fresh()->average_cost);
        $this->assertSame(2135.71, $this->shoes->fresh()->average_cost); // (10 × 2,000 + 9,900) / 14
    }

    public function test_bilti_on_the_partys_bill_goes_on_the_khata(): void
    {
        $this->purchase([[$this->ball, 10, 100]], ['bilti' => 200, 'bilti_paid_from' => 'Party'])->assertJsonPath('suppliers.0.balance', 1200);
        $this->purchase([[$this->ball, 10, 100]], ['bilti' => 200])->assertJsonValidationErrors('bilti_paid_from');
    }

    public function test_bilti_shares_always_add_up(): void
    {
        foreach ([[100, [1, 1, 1]], [99999, [333, 1, 7777, 2]], [0, [5, 5]], [1, [9, 9, 9]]] as [$bilti, $values]) {
            $shares = Purchase::splitBilti($bilti, $values);
            $this->assertSame($bilti, array_sum($shares));
            $this->assertGreaterThanOrEqual(0, min($shares));
        }
    }

    public function test_bad_purchases_are_refused(): void
    {
        $this->purchase([])->assertJsonValidationErrors('items');
        $this->purchase([[$this->ball, 0, 100]])->assertJsonValidationErrors('items.0.quantity');
        $this->purchase([[$this->ball, 1, 0]])->assertJsonValidationErrors('items.0.unit_cost');
        $this->purchase([[$this->ball, 1, 100], [$this->ball, 1, 100]])->assertJsonValidationErrors('items.0.size_id');
        $this->purchase([[$this->ball, 1, 100]], ['supplier' => ' '])->assertJsonValidationErrors('supplier');
        $this->purchase([[$this->ball, 1, 100]], ['received_on' => today()->addDay()->toDateString()])->assertJsonValidationErrors('received_on');
        $this->purchase([[$this->ball, 1, 100]], ['paid' => 50])->assertJsonValidationErrors('paid_from');
        $this->purchase([[$this->ball, 1, 100]], ['paid' => 101, 'paid_from' => 'Cash'])->assertJsonValidationErrors('paid');

        $this->assertSame([0, 0, 0], [Purchase::count(), Supplier::count(), $this->ball->fresh()->stock]);
    }

    public function test_the_same_bill_cannot_be_saved_twice(): void
    {
        $this->purchase([[$this->ball, 1, 100]], ['supplier_invoice' => 'B-7'])->assertOk();
        $this->purchase([[$this->ball, 1, 100]], ['supplier_invoice' => 'b-7', 'supplier' => 'sialkot traders'])->assertJsonValidationErrors(['supplier_invoice' => 'already saved as '.Purchase::first()->reference()]);
        $this->purchase([[$this->ball, 1, 100]], ['supplier_invoice' => 'B-7', 'supplier' => 'Other Party'])->assertOk();
        $this->purchase([[$this->ball, 1, 100]], ['supplier' => 'SIALKOT TRADERS '])->assertOk();

        $this->assertSame(2, Supplier::count());
    }

    public function test_a_form_sent_again_after_a_lost_connection_is_saved_once(): void
    {
        // With a bill number too: sending it again isn't the same bill typed in twice.
        $form = ['token' => Str::random(32), 'supplier_invoice' => 'B-7'];
        $id = $this->purchase([[$this->ball, 5, 100]], $form)->assertOk()->json('saved_id');
        $this->purchase([[$this->ball, 5, 100]], $form)->assertOk()->assertJsonPath('saved_id', $id);
        $this->purchase([[$this->ball, 6, 100]], $form)->assertJsonValidationErrors(['token' => 'already saved, before you changed it']);
        $this->assertSame([1, 5, 500], [Purchase::count(), $this->ball->fresh()->stock, $this->balance()]);

        $return = ['token' => Str::random(32), 'returned_on' => today()->toDateString(), 'refund_to' => null, 'items' => [['id' => Purchase::sole()->items()->sole()->id, 'quantity' => 1]]];
        $payment = ['token' => Str::random(32), 'direction' => 'paid', 'amount' => 50, 'account' => 'Cash', 'paid_on' => today()->toDateString()];
        foreach (range(1, 2) as $_) {
            $this->postJson("/purchases/{$id}/returns", $return)->assertOk();
            $this->postJson('/suppliers/'.Supplier::sole()->id.'/payments', $payment)->assertOk();
        }
        $this->assertSame([1, 1, 4, 350], [SupplierReturn::count(), SupplierPayment::count(), $this->ball->fresh()->stock, $this->balance()]);
    }

    public function test_a_refused_form_can_be_corrected_and_sent_again(): void
    {
        $form = ['token' => Str::random(32), 'paid' => 900, 'paid_from' => 'Cash'];
        $this->purchase([[$this->ball, 5, 100]], $form)->assertJsonValidationErrorFor('paid');
        $this->purchase([[$this->ball, 5, 100]], [...$form, 'paid' => 500])->assertOk();
        $this->assertSame([1, 0], [Purchase::count(), $this->balance()]);
    }

    public function test_the_cost_follows_purchases_instead_of_the_product_form(): void
    {
        $form = fn () => [
            'name' => 'Tennis Ball', 'code' => 'BL-001', 'category_id' => Category::first()->id, 'purchase_price' => 50,
            'retail_price' => 200, 'min_stock' => 5, 'is_active' => true, 'sizes' => [['id' => $this->ball->id, 'name' => '']],
        ];
        $this->purchase([[$this->ball, 10, 120]]);
        $this->putJson("/products/{$this->ball->product_id}", $form())->assertOk();
        $this->assertSame([120.0, 200], [$this->ball->product->fresh()->average_cost, $this->ball->product->fresh()->retail_price]);

        $this->cancel(Purchase::sole(), 'Mistake')->assertOk();
        $this->putJson("/products/{$this->ball->product_id}", $form())->assertOk();
        $this->assertSame(50.0, $this->ball->product->fresh()->average_cost);
    }

    public function test_goods_can_go_back_off_the_khata_or_for_money(): void
    {
        $this->purchase([[$this->size42, 5, 2300]], ['bilti' => 500, 'bilti_paid_from' => 'Cash']);
        $average = $this->shoes->fresh()->average_cost;

        $this->giveBack(2)->assertOk()->assertJsonPath('suppliers.0.balance', 6900)->assertJsonPath('purchases.0.items.0.returned', 2);
        $this->giveBack(1, 'Cash')->assertOk()->assertJsonPath('suppliers.0.balance', 6900);
        $this->assertSame(-2300, SupplierPayment::sole()->amount);
        $this->giveBack(3)->assertJsonValidationErrors(['items' => 'only 2 left to return']);

        $this->assertSame([2, $average], [$this->size42->fresh()->stock, $this->shoes->fresh()->average_cost]);
        $this->assertSame(SupplierReturn::latest('id')->first()->reference(), $this->size42->fresh()->latestMovement->reference());

        // Sold or lost goods can't go back.
        $this->size42->fresh()->moveStock($this->owner, 'lost', -1);
        $this->giveBack(2)->assertJsonValidationErrors(['items' => 'only 1 of these 2']);
    }

    public function test_a_return_can_be_cancelled_with_its_refund(): void
    {
        $this->purchase([[$this->ball, 10, 100]]);
        $this->giveBack(4, 'Bank');
        $payment = SupplierPayment::sole();
        $this->putJson("/supplier-payments/{$payment->id}/cancel")->assertJsonValidationErrors('payment');

        $return = SupplierReturn::sole();
        $this->putJson("/supplier-returns/{$return->id}/cancel")->assertOk()->assertJsonPath('suppliers.0.balance', 1000);
        $this->assertNotNull($payment->fresh()->cancelled_at);
        $this->assertSame(10, $this->ball->fresh()->stock);
        $this->putJson("/supplier-returns/{$return->id}/cancel")->assertJsonValidationErrors('return');
    }

    public function test_cancelling_a_purchase_undoes_everything(): void
    {
        $this->purchase([[$this->size41, 2, 2600], [$this->size42, 3, 2600]], ['bilti' => 300, 'bilti_paid_from' => 'Party', 'paid' => 5000, 'paid_from' => 'Bank']);
        $this->cancel(Purchase::sole(), null)->assertJsonValidationErrors('reason');
        $this->cancel(Purchase::sole(), 'Wrong party')->assertOk()->assertJsonPath('purchases.0.cancelled', true)->assertJsonPath('suppliers.0.balance', 0);

        $this->assertSame([10, 0, 2000.0], [$this->size41->fresh()->stock, $this->size42->fresh()->stock, $this->shoes->fresh()->average_cost]);
        $this->assertSame([], Supplier::sole()->khata());
        $this->cancel(Purchase::sole(), 'Again')->assertJsonValidationErrors('purchase');
    }

    public function test_a_purchase_that_was_built_on_cannot_be_cancelled(): void
    {
        $cancel = fn (Purchase $purchase) => $this->cancel($purchase, 'Mistake');

        $this->purchase([[$this->ball, 5, 100]]);
        $this->purchase([[$this->ball, 5, 130]]);
        [$first, $second] = Purchase::orderBy('id')->get();
        $cancel($first)->assertJsonValidationErrors(['purchase' => "bought again in {$second->reference()}"]);

        $this->giveBack(1);
        $cancel($second)->assertJsonValidationErrors(['purchase' => 'Cancel that return first']);
        SupplierReturn::sole()->cancel($this->owner);

        $this->ball->fresh()->moveStock($this->owner, 'lost', -6);
        $cancel($second)->assertJsonValidationErrors(['items' => 'only 4 of these 5']);
        $this->assertSame(4, $this->ball->fresh()->stock);
        $this->assertSame(115.0, $this->ball->product->fresh()->average_cost);
    }

    public function test_the_khata_keeps_a_running_balance(): void
    {
        $this->postJson('/suppliers', ['name' => 'Sialkot Traders', 'phone' => '0300 1', 'opening_balance' => 5000])->assertOk()->assertJsonPath('suppliers.0.balance', 5000);
        $id = Supplier::sole()->id;
        $yesterday = today()->subDay()->toDateString();

        $this->purchase([[$this->ball, 100, 100]], ['paid' => 4000, 'paid_from' => 'Cash']);
        $this->travel(5)->minutes();
        $this->giveBack(10);
        $this->postJson("/suppliers/{$id}/payments", ['token' => Str::random(32), 'direction' => 'paid', 'amount' => 3000, 'account' => 'Bank', 'paid_on' => $yesterday])->assertOk()->assertJsonPath('suppliers.0.balance', 7000);

        $khata = $this->getJson("/suppliers/{$id}/khata")->assertOk()->json('khata');
        $this->assertSame(['payment', 'purchase', 'payment', 'return'], array_column($khata, 'type'));
        $this->assertSame([2000, 12000, 8000, 7000], array_column($khata, 'balance'));
        $this->assertSame($this->balance(), end($khata)['balance']);

        $payment = $khata[0]['id'];
        $this->putJson("/supplier-payments/{$payment}/cancel")->assertOk()->assertJsonPath('suppliers.0.balance', 10000);
        $this->putJson("/supplier-payments/{$payment}/cancel")->assertOk()->assertJsonPath('suppliers.0.balance', 10000);

        $this->postJson("/suppliers/{$id}/payments", ['token' => Str::random(32), 'direction' => 'paid', 'amount' => 12000, 'account' => 'Cash', 'paid_on' => $yesterday])->assertJsonPath('suppliers.0.balance', -2000);
        $this->postJson("/suppliers/{$id}/payments", ['token' => Str::random(32), 'direction' => 'received', 'amount' => 2000, 'account' => 'Cash', 'paid_on' => $yesterday])->assertJsonPath('suppliers.0.balance', 0);
    }

    public function test_parties_can_be_edited_and_unused_ones_deleted(): void
    {
        $this->postJson('/suppliers', ['name' => 'Typo Tradrs', 'opening_balance' => 0])->assertOk();
        $this->postJson('/suppliers', ['name' => 'Typo Tradrs', 'opening_balance' => 0])->assertJsonValidationErrors('name');
        $party = Supplier::sole();
        $this->putJson("/suppliers/{$party->id}", ['name' => 'Sialkot Traders', 'opening_balance' => -500])->assertOk()->assertJsonPath('suppliers.0.balance', -500);

        $this->purchase([[$this->ball, 1, 100]]);
        $this->deleteJson("/suppliers/{$party->id}")->assertJsonValidationErrors('supplier');

        $unused = Supplier::create(['name' => 'Unused']);
        $this->deleteJson("/suppliers/{$unused->id}")->assertOk()->assertJsonCount(1, 'suppliers');
    }

    public function test_cashiers_cannot_touch_purchases_or_khata(): void
    {
        $this->purchase([[$this->ball, 1, 100]]);
        $this->actingAs(User::factory()->create());

        $this->purchase([[$this->ball, 1, 100]])->assertForbidden();
        $this->giveBack(1)->assertForbidden();
        $this->cancel(Purchase::sole(), 'x')->assertForbidden();
        $party = Supplier::sole()->id;
        $this->getJson("/suppliers/{$party}/khata")->assertForbidden();
        $this->postJson("/suppliers/{$party}/payments", [])->assertForbidden();
    }

    public function test_the_sample_purchases_add_up(): void
    {
        $this->shoes->allSizes()->get()->each(fn ($size) => $size->movements()->delete());
        ProductSize::query()->delete();
        Product::query()->delete();
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(2, Purchase::count());
        $balances = Supplier::withTotals()->get()->mapWithKeys(fn ($s) => [$s->name => $s->balance()])->all();
        $this->assertSame(['Sialkot Sports Traders' => 64800, 'Hall Road Sportswear' => 0], $balances);
        $this->get('/purchases')->assertOk();
    }
}
