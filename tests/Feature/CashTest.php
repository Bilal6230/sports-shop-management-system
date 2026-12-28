<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\CashAccount;
use App\Models\CashTransfer;
use App\Models\Category;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Product;
use App\Models\ProductSize;
use App\Models\Purchase;
use App\Models\Role;
use App\Models\Sale;
use App\Models\SaleReturn;
use App\Models\Supplier;
use App\Models\SupplierReturn;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class CashTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private ProductSize $ball;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-03-31 15:00:00');
        $this->owner = User::factory()->role('owner')->create();
        $this->actingAs($this->owner);

        $product = Product::create([
            'code' => 'BL-001', 'name' => 'Tennis Ball', 'category_id' => Category::first()->id,
            'average_cost' => 100, 'retail_price' => 200, 'wholesale_price' => 150, 'min_stock' => 2,
        ]);
        $this->ball = $product->allSizes()->create();
        $this->ball->moveStock($this->owner, 'opening', 100);
    }

    private function token(): string
    {
        return bin2hex(random_bytes(16));
    }

    private function sale(int $quantity, string $account = 'Cash'): Sale
    {
        return Sale::record($this->owner, [
            'token' => $this->token(), 'price_list' => 'retail', 'discount' => 0, 'account' => $account, 'received' => 100000,
            'items' => [['size_id' => $this->ball->id, 'quantity' => $quantity, 'list_price' => 200, 'price' => 200]],
        ]);
    }

    private function goBack(Sale $sale, int $quantity, int $taken = 0, string $account = 'Cash'): SaleReturn
    {
        return SaleReturn::record($this->owner, $sale, [
            'token' => $this->token(), 'reason' => 'Wrong size', 'damaged' => false, 'amount' => ($taken - $quantity) * 200, 'account' => $account,
            'items' => [['id' => $sale->items()->value('id'), 'quantity' => $quantity]],
            'issued' => $taken ? [['size_id' => $this->ball->id, 'quantity' => $taken, 'price' => 200]] : [],
        ]);
    }

    /** @param  array<string, mixed>  $changes */
    private function purchase(array $changes = []): Purchase
    {
        return Purchase::record($this->owner, [
            'supplier' => 'Sialkot Traders', 'received_on' => '2026-03-31', 'paid' => 0,
            'items' => [['size_id' => $this->ball->id, 'quantity' => 10, 'unit_cost' => 100]], ...$changes,
        ]);
    }

    private function expense(int $amount, string $day = '2026-03-31'): Expense
    {
        return Expense::record($this->owner, [
            'token' => $this->token(), 'expense_category_id' => ExpenseCategory::value('id'), 'description' => 'Tea',
            'amount' => $amount, 'account' => 'Cash', 'spent_on' => $day,
        ]);
    }

    /** @param  array<string, mixed>  $changes */
    private function transfer(array $changes = []): TestResponse
    {
        return $this->postJson('/cash/transfers', [
            'token' => $this->token(), 'from_account' => 'Cash', 'to_account' => 'Bank', 'amount' => 500, 'moved_on' => '2026-03-31', ...$changes,
        ]);
    }

    private function list(array $query = []): TestResponse
    {
        return $this->getJson('/cash/list?'.http_build_query($query))->assertOk();
    }

    public function test_the_page_opens_on_the_requested_account(): void
    {
        $account = fn (string $account) => fn ($config) => $config['account'] === $account;
        $this->get('/cash')->assertOk()->assertSee('Total recorded balance')->assertSee('Move money')->assertViewHas('config', $account(''));
        $this->get('/cash?account=Bank')->assertViewHas('config', $account('Bank'));
        $this->get('/cash?account=Nope')->assertViewHas('config', $account(''));
        $this->list()->assertJsonPath('rows', [])->assertJsonPath('since', null)->assertJsonPath('summary', ['money_in' => 0, 'money_out' => 0]);
    }

    public function test_every_kind_of_money_counts(): void
    {
        $this->putJson('/cash/opening', ['Cash' => 10000, 'Bank' => 5000, 'JazzCash' => 0, 'Easypaisa' => 0])->assertOk();

        $sale = $this->sale(10); // Cash +2000
        $this->goBack($sale, 2, 0, 'JazzCash'); // JazzCash -400
        $this->goBack($sale, 1, 3); // Cash +400
        $this->sale(1, 'Easypaisa'); // Easypaisa +200
        $purchase = $this->purchase(['paid' => 600, 'paid_from' => 'Bank', 'bilti' => 150, 'bilti_paid_from' => 'Cash']); // Bank -600, Cash -150
        $this->purchase(['bilti' => 90, 'bilti_paid_from' => Purchase::PARTY]); // On the khata
        $party = Supplier::sole();
        $this->postJson("/suppliers/{$party->id}/payments", ['token' => $this->token(), 'direction' => 'paid', 'amount' => 300, 'account' => 'Bank', 'paid_on' => '2026-03-30'])->assertOk(); // Bank -300
        $this->postJson("/suppliers/{$party->id}/payments", ['token' => $this->token(), 'direction' => 'received', 'amount' => 50, 'account' => 'Cash', 'paid_on' => '2026-03-31'])->assertOk(); // Cash +50
        SupplierReturn::record($this->owner, $purchase, ['returned_on' => '2026-03-31', 'refund_to' => 'Cash', 'items' => [['id' => $purchase->items()->value('id'), 'quantity' => 1]]]); // Cash +100
        $this->expense(700); // Cash -700
        $this->transfer()->assertOk(); // Cash -500, Bank +500

        $expected = ['Cash' => 11200, 'Bank' => 4600, 'JazzCash' => -400, 'Easypaisa' => 200];
        $this->assertSame($expected, CashAccount::balances());

        $response = $this->list()->assertJsonPath('balances', $expected)->assertJsonPath('total', 12)->assertJsonPath('since', '2026-03-30');
        $this->assertSame(array_sum($expected) - 15000, $response['summary']['money_in'] - $response['summary']['money_out']);
        $this->assertSame(['money_in' => 2750, 'money_out' => 2150], $response['summary']); // Without the transfer
        $this->assertSame(['bilti' => 1, 'exchange' => 1, 'expense' => 1, 'party' => 3, 'purchase' => 1, 'return' => 1, 'sale' => 2, 'transfer' => 2], collect($response['rows'])->countBy('type')->sortKeys()->all());

        // Read from the oldest up, every row carries on from the one before it.
        $running = CashAccount::openings();
        foreach (array_reverse($response['rows']) as $row) {
            $running[$row['account']] += $row['amount'];
            $this->assertSame($running[$row['account']], $row['balance_after'], $row['reference']);
        }
        $this->assertSame($expected, $running);
    }

    public function test_cancelled_records_drop_out(): void
    {
        $this->sale(5)->cancel($this->owner, 'Mistake');
        $this->purchase(['paid' => 500, 'paid_from' => 'Cash', 'bilti' => 100, 'bilti_paid_from' => 'Cash'])->cancel($this->owner, 'Mistake');
        $this->expense(300)->remove($this->owner);
        $this->transfer()->assertOk();
        $this->putJson('/cash/transfers/1/cancel')->assertOk();
        $this->putJson('/cash/transfers/1/cancel')->assertOk();

        $this->list()->assertJsonPath('total', 0);
        $this->assertSame([0, 0, 0, 0], array_values(CashAccount::balances()));
        $this->assertSame(1, Activity::where('action', 'Cancelled a transfer')->count());
    }

    public function test_the_balance_after_is_right_on_every_page_and_filter(): void
    {
        foreach (range(1, 18) as $day) {
            $this->travelTo("2026-03-{$day} 11:00:00");
            $this->sale(1);
            $this->travel(5)->minutes();
            $this->expense(50, "2026-03-{$day}");
        }
        // Typed in later for an earlier day: it belongs to that day, without a time.
        $this->travelTo('2026-03-20 11:00:00');
        $this->expense(1000, '2026-03-05');

        $first = $this->list()->assertJsonPath('total', 37)->assertJsonPath('pages', 3);
        $this->assertSame(1700, $first['rows'][0]['balance_after']);
        $last = $this->list(['page' => 3])['rows'];
        $this->assertSame(200, end($last)['balance_after']);

        $expenses = $this->list(['type' => 'expense', 'page' => 2])['rows'];
        $this->assertSame(150, end($expenses)['balance_after']);

        $late = $this->list(['search' => 'EXP-0019'])->assertJsonPath('total', 1)['rows'][0];
        $this->assertSame('2026-03-05', $late['day']);
        $this->assertNull($late['time']);
        $this->assertSame(-250, $late['balance_after']);

        $csv = explode("\n", trim($this->get('/cash/export?type=expense')->assertOk()->streamedContent()));
        $this->assertCount(20, $csv);
        $this->assertSame('2026-03-05,Expense,EXP-0019,Tea,"Shop cash",-1000,-250', $csv[14]);
    }

    public function test_the_list_can_be_filtered_and_searched(): void
    {
        $sale = $this->sale(3);
        $this->travel(5)->minutes();
        $this->goBack($sale, 1);
        $this->sale(1, 'Bank');
        $this->purchase(['paid' => 500, 'paid_from' => 'Bank']);
        $this->travelTo('2026-04-20 10:00:00');
        $this->transfer(['moved_on' => '2026-04-20', 'note' => 'Slip 77']);

        $this->list(['account' => 'Bank'])->assertJsonPath('total', 3)->assertJsonPath('summary', ['money_in' => 700, 'money_out' => 500]);
        $this->list(['type' => 'transfer'])->assertJsonPath('total', 2)->assertJsonPath('rows.0.description', 'Shop cash to Bank · Slip 77')->assertJsonPath('summary.money_in', 500);
        $this->list(['range' => '7d'])->assertJsonPath('total', 2)->assertJsonPath('flows.Bank.money_in', 500)->assertJsonPath('summary.money_in', 0);
        $this->list(['search' => 'INV-00001'])->assertJsonPath('total', 2)->assertJsonPath('rows.0.description', 'Refund for INV-00001')->assertJsonPath('rows.1.description', 'Tennis Ball');
        $this->list(['search' => 'sialkot'])->assertJsonPath('rows.0.reference', 'PUR-0001')->assertJsonPath('total', 1);
        $this->list(['search' => 'slip 77'])->assertJsonPath('total', 2);
        $this->list(['search' => 'pay-1'])->assertJsonPath('total', 0);
    }

    public function test_a_transfer_needs_two_accounts_and_is_saved_once(): void
    {
        $this->transfer(['to_account' => 'Cash'])->assertJsonValidationErrorFor('to_account');
        $this->transfer(['amount' => 0])->assertJsonValidationErrorFor('amount');
        $this->transfer(['moved_on' => '2026-04-01'])->assertJsonValidationErrorFor('moved_on');

        $token = $this->token();
        $this->transfer(['token' => $token])->assertOk()->assertJsonPath('balances.Bank', 500);
        $this->transfer(['token' => $token])->assertOk()->assertJsonPath('balances.Bank', 500);
        $this->transfer(['token' => $token, 'amount' => 900])->assertJsonValidationErrorFor('transfer');
        $this->assertSame(1, CashTransfer::count());
    }

    public function test_starting_balances_are_logged(): void
    {
        $this->sale(1);
        $this->list()->assertJsonPath('opening_set', false);
        $this->putJson('/cash/opening', ['Cash' => 60000, 'Bank' => -200, 'JazzCash' => 0, 'Easypaisa' => 0])
            ->assertOk()->assertJsonPath('balances.Cash', 60200)->assertJsonPath('opening_set', true);
        $this->assertSame('Cash Rs. 0 to Rs. 60,000, Bank Rs. 0 to −Rs. 200', Activity::where('type', 'cash')->sole()->details);
        $this->putJson('/cash/opening', ['Cash' => 1])->assertJsonValidationErrorFor('Bank');
        $this->get('/settings?section=payments')->assertSee('Starting balance Rs. 60,000');
    }

    public function test_only_the_owner_moves_money_until_a_role_is_allowed_to(): void
    {
        $manager = User::factory()->role('manager')->create();
        $this->actingAs($manager)->get('/cash')->assertOk()->assertDontSee('Move money');
        $this->transfer()->assertForbidden();
        $this->putJson('/cash/opening', [])->assertForbidden();
        $this->list();

        Role::where('key', 'manager')->update(['permissions' => json_encode(['cash.view', 'cash.manage'])]);
        $this->actingAs($manager->fresh());
        $this->transfer()->assertOk();

        $this->actingAs(User::factory()->create())->getJson('/cash/list')->assertForbidden();
    }
}
