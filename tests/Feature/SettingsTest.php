<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductSize;
use App\Models\Purchase;
use App\Models\Role;
use App\Models\Sale;
use App\Models\SaleReturn;
use App\Models\User;
use App\Support\ShopSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $cashier;

    private Product $product;

    private ProductSize $ball;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->owner = User::factory()->role('owner')->create();
        $this->cashier = User::factory()->create();
        $this->product = Product::create([
            'code' => 'BALL', 'name' => 'Tennis Ball', 'category_id' => Category::first()->id,
            'average_cost' => 100, 'retail_price' => 200, 'wholesale_price' => 150, 'min_stock' => 2,
        ]);
        $this->ball = $this->product->allSizes()->create();
        $this->ball->moveStock($this->owner, 'opening', 3);

        $this->actingAs($this->owner);
    }

    /** @param  array<string, mixed>  $changes  On top of what is set now. */
    private function change(string $section, array $changes): TestResponse
    {
        return $this->putJson('/settings', [$section => [...setting($section), ...$changes]]);
    }

    /** @param  array<string, mixed>  $changes */
    private function sell(int $quantity = 1, array $changes = [], int $price = 200): TestResponse
    {
        return $this->postJson('/pos/sales', [
            'token' => bin2hex(random_bytes(16)), 'price_list' => 'retail', 'discount' => 0, 'account' => 'Cash', 'received' => 100000,
            'items' => [['size_id' => $this->ball->id, 'quantity' => $quantity, 'list_price' => 200, 'price' => $price]],
            ...$changes,
        ]);
    }

    private function image(string $type = 'png'): string
    {
        $image = imagecreatetruecolor(20, 20);
        ob_start();
        ['png' => imagepng(...), 'gif' => imagegif(...)][$type]($image);

        return "data:image/{$type};base64,".base64_encode(ob_get_clean());
    }

    public function test_shop_details_are_saved_and_used_everywhere(): void
    {
        $this->change('shop', ['name' => 'New Sports', 'tagline' => 'Bats and balls', 'phone' => '0301 7654321', 'email' => 'hello@example.com', 'ntn' => '1234567-8', 'address' => null])
            ->assertOk()
            ->assertJsonPath('settings.shop.name', 'New Sports')
            ->assertJsonPath('settings.shop.address', '');

        $this->get('/pos')->assertSee('New Sports')->assertSee('Bats and balls')->assertSee('Tel: 0301 7654321')->assertSee('NTN: 1234567-8')->assertSee('hello@example.com')->assertDontSee('Arifwala');
        $this->get('/purchases')->assertSee('Tel: 0301 7654321');

        $activity = Activity::where('type', 'settings')->sole();
        $this->assertSame([$this->owner->id, 'Shop name, Tagline, Address, Phone, Email, NTN'], [$activity->user_id, $activity->details]);

        auth()->logout();
        $this->get('/login')->assertSee('New Sports');
    }

    public function test_only_staff_with_the_permission_change_settings(): void
    {
        $this->actingAs($this->cashier)->change('shop', ['name' => 'Mine now'])->assertForbidden();
        $this->assertSame('Shahzaib Sports', setting('shop.name'));
    }

    public function test_wrong_values_are_refused_and_nothing_is_saved(): void
    {
        $this->putJson('/settings', [
            'shop' => [...setting('shop'), 'name' => ' ', 'phone' => '', 'email' => 'nope'],
            'receipt' => [...setting('receipt'), 'paper' => 'A5', 'prefix' => 'B1'],
            'sales' => [...setting('sales'), 'max_discount' => 101, 'return_days' => -1, 'low_stock_default' => 1.5],
            'payments' => ['Bank' => ['enabled' => true]],
            'logo' => 'data:image/png;base64,'.base64_encode('<script>'),
        ])->assertUnprocessable()->assertJsonValidationErrors([
            'shop.name' => 'printed on every receipt', 'shop.phone', 'shop.email', 'receipt.paper', 'receipt.prefix' => 'ending with a letter',
            'sales.max_discount' => 'from 0 to 100', 'sales.return_days', 'sales.low_stock_default', 'payments', 'logo' => 'Choose an image',
        ]);
        $this->change('receipt', ['prefix' => 'ret-'])->assertJsonValidationErrors(['receipt.prefix' => 'already used']);
        $this->putJson('/settings', ['logo' => $this->image('gif')])->assertJsonValidationErrors('logo');

        $this->assertSame(['next_invoice'], DB::table('settings')->pluck('key')->all());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_a_logo_is_uploaded_replaced_and_taken_off(): void
    {
        $url = $this->putJson('/settings', ['logo' => $this->image()])->assertOk()->assertJsonPath('settings.shop.logo_uploaded', true)->json('settings.shop.logo');
        $this->get('/pos')->assertSee($url)->assertDontSee(config('shop.logo_receipt'));

        auth()->logout();
        $this->get('/login')->assertSee($url);
        $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/png');

        // Changing something else keeps it.
        $this->actingAs($this->owner)->change('shop', ['name' => 'Other'])->assertJsonPath('settings.shop.logo', $url);

        $this->putJson('/settings', ['logo' => $this->image()])->assertOk();
        $this->get($url)->assertNotFound();
        $this->assertCount(1, Storage::disk('local')->allFiles());

        $this->putJson('/settings', ['logo' => null])->assertJsonPath('settings.shop.logo', asset(config('shop.logo')));
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_the_receipt_follows_the_settings(): void
    {
        $this->get('/pos')->assertSee(config('shop.logo_receipt'))->assertSee('Cashier</span>', false)->assertSee('Receipt (80 mm)');

        $this->change('receipt', ['paper' => '58mm', 'show_logo' => false, 'show_address' => false, 'show_cashier' => false, 'auto_print' => true, 'footer' => 'Shukriya!'])->assertOk();

        foreach (['/pos', '/sales'] as $page) {
            $this->get($page)->assertDontSee(config('shop.logo_receipt'))->assertDontSee('Tel: ')->assertDontSee('Cashier</span>', false)->assertSee('Shukriya!');
        }
        $this->get('/pos')->assertSee('Receipt (58 mm)')->assertViewHas('autoPrint', true);
    }

    public function test_bills_get_the_chosen_number_and_old_ones_keep_theirs(): void
    {
        $this->sell()->assertJsonPath('sale.invoice', 'INV-00001');

        $this->change('receipt', ['prefix' => 'ss-', 'next_number' => 500])->assertOk()->assertJsonPath('settings.receipt.prefix', 'SS-');
        $this->assertStringContainsString('Next invoice number 2 to 500, Invoice prefix INV- to SS-', Activity::where('type', 'settings')->sole()->details);

        $this->sell()->assertJsonPath('sale.invoice', 'SS-00500');
        // A screen that was opened before that sale leaves the number out.
        $this->change('receipt', ['footer' => 'Bye'])->assertOk()->assertJsonPath('settings.receipt.next_number', 501);
        $this->change('receipt', ['next_number' => 500])->assertJsonValidationErrors(['receipt.next_number' => '501 or higher']);

        // A refused bill doesn't use up a number.
        $this->sell(50)->assertUnprocessable();
        $this->assertSame(501, app(ShopSettings::class)->nextInvoice());

        foreach (['INV-00001' => 'INV-00001', 'inv1' => 'INV-00001', '1' => 'INV-00001', 'ss-500' => 'SS-00500', '500' => 'SS-00500'] as $search => $invoice) {
            $this->getJson("/sales/list?tab=sales&search={$search}")->assertJsonPath('total', 1)->assertJsonPath('rows.0.invoice', $invoice);
            $this->getJson("/cash/list?search={$search}")->assertJsonPath('total', 1)->assertJsonPath('rows.0.reference', $invoice);
        }
        $this->getJson('/sales/list?tab=sales&search=inv500')->assertJsonPath('total', 0);
    }

    public function test_the_discount_limit_counts_for_cashiers(): void
    {
        // Cashiers may bargain down to cost, until the owner takes that away.
        $this->get('/settings')->assertSee('Not in use now');
        Role::where('key', 'cashier')->sole()->update(['permissions' => ['pos.sell']]);
        $this->get('/settings')->assertDontSee('Not in use now')->assertViewHas('limitedRoles', ['Cashier']);

        $this->actingAs($this->cashier->fresh())->sell(price: 170)->assertJsonValidationErrors(['items' => 'Rs. 180']);

        $this->actingAs($this->owner)->change('sales', ['max_discount' => 15])->assertOk();
        $this->assertStringContainsString('Cashier discount limit 10 to 15', Activity::where('type', 'settings')->sole()->details);

        $this->actingAs($this->cashier->fresh())->sell(price: 170)->assertOk()->assertJsonPath('seller.maxDiscountPercent', 15);
        $this->sell(price: 169)->assertUnprocessable();
    }

    public function test_wholesale_can_be_turned_off(): void
    {
        $bill = ['price_list' => 'wholesale', 'token' => str_repeat('a1', 16), 'items' => [['size_id' => $this->ball->id, 'quantity' => 1, 'list_price' => 150, 'price' => 150]]];
        $this->sell(changes: $bill)->assertOk();
        $this->change('sales', ['allow_wholesale' => false])->assertOk();

        // The same bill sent again was already saved, so it still gets its answer.
        $this->sell(changes: $bill)->assertOk()->assertJsonPath('seller.canSellWholesale', false);
        $this->sell(changes: [...$bill, 'token' => str_repeat('b2', 16)])->assertJsonValidationErrors(['price_list' => 'turned off']);
        $this->assertSame(1, Sale::count());
    }

    public function test_the_return_window_can_be_changed(): void
    {
        $this->sell()->assertOk();
        $sale = Sale::sole();
        $this->travel(3)->days();

        $this->assertTrue($sale->canTakeBack($this->cashier));
        $this->change('sales', ['return_days' => 2])->assertOk();
        $this->assertFalse($sale->canTakeBack($this->cashier));
        $this->assertTrue($sale->canTakeBack($this->owner));
        $this->get('/sales')->assertSee('more than 2 days old');

        $this->change('sales', ['return_days' => 0])->assertOk();
        $this->get('/sales')->assertSee('not from today');
    }

    public function test_accounts_that_are_off_take_no_money_but_keep_their_history(): void
    {
        $this->sell(changes: ['account' => 'JazzCash'])->assertOk();
        $payments = setting('payments');
        $payments['JazzCash']['enabled'] = false;
        $payments['Bank']['details'] = 'Meezan 0123';
        $this->putJson('/settings', ['payments' => $payments])->assertOk();
        $this->assertSame('Bank details, JazzCash off', Activity::where('type', 'settings')->sole()->details);

        $this->get('/pos')->assertViewHas('accounts', ['Cash', 'Bank', 'Easypaisa'])->assertSee('Bank: Meezan 0123');
        $this->sell(changes: ['account' => 'JazzCash'])->assertJsonValidationErrors(['account' => 'JazzCash is turned off']);
        $this->getJson('/sales/list?tab=sales&account=JazzCash')->assertJsonPath('total', 1);

        $sale = Sale::sole();
        $back = fn (string $account) => $this->postJson("/sales/{$sale->id}/returns", [
            'token' => bin2hex(random_bytes(16)), 'reason' => 'Other', 'damaged' => false, 'amount' => -200, 'account' => $account,
            'items' => [['id' => $sale->items()->sole()->id, 'quantity' => 1]], 'issued' => [],
        ]);
        $back('JazzCash')->assertJsonValidationErrors('account');
        $back('Cash')->assertOk();
    }

    public function test_selling_when_out_of_stock_can_be_allowed(): void
    {
        $this->sell(5)->assertJsonValidationErrors(['items' => 'only 3']);
        $this->change('sales', ['allow_negative_stock' => true])->assertOk();
        $this->sell(5)->assertOk()->assertJsonPath('seller.canOversell', true);
        $this->assertSame(-2, $this->ball->fresh()->stock);

        foreach (['/inventory', '/products', '/dashboard', '/reports'] as $page) {
            $this->get($page)->assertOk();
        }

        // Only a sale may go below zero.
        $this->postJson('/inventory/adjustments', ['size_id' => $this->ball->id, 'type' => 'damaged', 'quantity' => 1])->assertUnprocessable();

        // A damaged item coming back leaves the stock as it was.
        $sale = Sale::sole();
        SaleReturn::record($this->owner, $sale, ['token' => str_repeat('c', 32), 'reason' => 'Faulty item', 'damaged' => true, 'amount' => -200, 'account' => 'Cash', 'items' => [['id' => $sale->items()->sole()->id, 'quantity' => 1]]]);
        $this->assertSame(-2, $this->ball->fresh()->stock);

        // The goods already sold don't pull the average cost of new ones.
        Purchase::record($this->owner, ['supplier' => 'Sialkot Traders', 'received_on' => today()->toDateString(), 'paid' => 0, 'items' => [['size_id' => $this->ball->id, 'quantity' => 1, 'unit_cost' => 120]]]);
        $this->assertSame([-1, 120.0], [$this->ball->fresh()->stock, $this->product->fresh()->average_cost]);

        // Turning it off again doesn't get in the way of putting things right.
        $this->change('sales', ['allow_negative_stock' => false])->assertOk();
        $this->sell()->assertUnprocessable();
        $this->ball->fresh()->countStock($this->owner, 4);
        $this->sell()->assertOk();
        $this->assertSame(3, $this->ball->fresh()->stock);
    }

    public function test_new_products_start_with_the_default_low_stock_level(): void
    {
        $this->change('sales', ['low_stock_default' => 8])->assertOk();
        $this->get('/products')->assertViewHas('lowStock', 8);
    }

    public function test_the_app_still_names_the_shop_before_the_table_exists(): void
    {
        Schema::drop('settings');

        $this->get('/preview/404')->assertNotFound()->assertSee('Shahzaib Sports');
    }
}
