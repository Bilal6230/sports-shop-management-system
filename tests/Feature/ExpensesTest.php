<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\CashAccount;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ExpensesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-03-31 15:00:00');
        $this->actingAs(User::factory()->role('manager')->create(['name' => 'Imran']));
    }

    /** @param  array<string, mixed>  $changes */
    private function fields(array $changes = []): array
    {
        return [
            'token' => bin2hex(random_bytes(16)), 'amount' => 1200, 'category_id' => $this->category('Food'), 'description' => 'Lunch for staff',
            'account' => 'Cash', 'spent_on' => '2026-03-31', 'note' => null, ...$changes,
        ];
    }

    /** @param  array<string, mixed>  $changes */
    private function spend(array $changes = []): TestResponse
    {
        return $this->postJson('/expenses', $this->fields($changes));
    }

    private function category(string $name): int
    {
        return ExpenseCategory::where('name', $name)->value('id');
    }

    public function test_the_page_opens_with_the_clients_categories(): void
    {
        $this->get('/expenses')->assertOk()->assertSee('Add expense')->assertViewHas('config', fn ($config) => $config['tab'] === 'expenses'
            && array_slice(array_column($config['categories'], 'name'), 0, 4) === ['Daily kharcha', 'Rent', 'Food', 'Salaries']);
        $this->get('/expenses?tab=categories')->assertViewHas('config', fn ($config) => $config['tab'] === 'categories');
    }

    public function test_an_expense_leaves_its_account(): void
    {
        $this->spend(['account' => 'Bank', 'amount' => 45000, 'category_id' => $this->category('Rent')])
            ->assertOk()->assertJsonPath('saved.reference', 'EXP-0001')->assertJsonPath('saved.user', 'Imran')->assertJsonPath('saved.date', '2026-03-31');

        // Nothing stops it going below zero: the money was already spent.
        $this->assertSame(['Cash' => 0, 'Bank' => -45000, 'JazzCash' => 0, 'Easypaisa' => 0], CashAccount::balances());
        $this->assertStringContainsString('Rs. 45,000 from Bank, Rent', Activity::where('action', 'Added an expense')->sole()->details);
    }

    public function test_a_second_click_saves_it_once(): void
    {
        $fields = $this->fields();
        $this->postJson('/expenses', $fields)->assertOk();
        $this->postJson('/expenses', $fields)->assertOk()->assertJsonPath('saved.id', 1);
        $this->assertSame(1, Expense::count());
        $this->assertSame(1, Activity::where('type', 'expense')->count());

        $this->postJson('/expenses', [...$fields, 'amount' => 900])->assertJsonValidationErrorFor('expense');
        $this->assertSame(1200, Expense::sole()->amount);
    }

    public function test_changing_and_deleting_moves_the_money_back(): void
    {
        $this->spend();
        $this->putJson('/expenses/1', $this->fields(['amount' => 700, 'account' => 'JazzCash']))->assertOk()->assertJsonPath('saved.amount', 700);
        $this->assertSame(0, CashAccount::balances()['Cash']);
        $this->assertSame(-700, CashAccount::balances()['JazzCash']);
        $this->assertStringContainsString('(was EXP-0001: Rs. 1,200 from Cash', Activity::where('action', 'Changed an expense')->sole()->details);

        $this->deleteJson('/expenses/1')->assertOk();
        $this->assertSame(0, array_sum(CashAccount::balances()));
        $this->getJson('/expenses/list')->assertJsonPath('total', 0)->assertJsonPath('summary.this_month', 0);

        // It's still in the database, but can't be touched any more.
        $this->assertNotNull(Expense::sole()->cancelled_at);
        $this->deleteJson('/expenses/1')->assertJsonValidationErrorFor('expense');
        $this->putJson('/expenses/1', $this->fields())->assertJsonValidationErrorFor('expense');
    }

    public function test_wrong_input_is_refused(): void
    {
        foreach (['amount' => 0, 'category_id' => 999, 'description' => ' ', 'account' => 'Wallet', 'spent_on' => '2026-04-01'] as $field => $value) {
            $this->spend([$field => $value])->assertJsonValidationErrorFor($field);
        }
        $this->spend(['amount' => 10.5])->assertJsonValidationErrorFor('amount');
        $this->assertSame(0, Expense::count());
    }

    public function test_the_list_is_filtered_and_added_up(): void
    {
        $rent = $this->category('Rent');
        $this->spend(['amount' => 500]);
        $this->spend(['amount' => 45000, 'category_id' => $rent, 'description' => 'Shop rent March', 'account' => 'Bank', 'spent_on' => '2026-03-01']);
        $this->spend(['amount' => 40000, 'category_id' => $rent, 'description' => 'Shop rent February', 'account' => 'Bank', 'spent_on' => '2026-02-28']);
        $this->spend(['amount' => 100, 'spent_on' => '2026-01-31']);

        $list = fn (array $query) => $this->getJson('/expenses/list?'.http_build_query($query))->assertOk();

        $list(['month' => 0])->assertJsonPath('total', 2)->assertJsonPath('sum', 45500)->assertJsonPath("by_category.{$rent}", 45000)
            ->assertJsonPath('summary', ['this_month' => 45500, 'month_count' => 2, 'last_month' => 40000, 'last_to_date' => 40000, 'today' => 500, 'today_count' => 1]);
        $list(['month' => 1])->assertJsonPath('rows.0.description', 'Shop rent February')->assertJsonPath('total', 1);
        $list(['month' => 2])->assertJsonPath('sum', 100);
        $list(['month' => 'all'])->assertJsonPath('total', 4);
        $list(['category' => $rent])->assertJsonPath('sum', 85000);
        $list(['account' => 'Cash'])->assertJsonPath('sum', 600);
        $list(['search' => 'rent march'])->assertJsonPath('total', 1);
        $list(['search' => 'EXP-0003'])->assertJsonPath('rows.0.id', 3)->assertJsonPath('total', 1);

        $csv = $this->get('/expenses/export?month=1')->assertOk()->streamedContent();
        $this->assertStringContainsString('EXP-0003,2026-02-28,Rent,"Shop rent February",40000,Bank,Imran,', $csv);
        $this->assertCount(2, explode("\n", trim($csv)));
    }

    public function test_categories_can_be_added_changed_and_deleted_when_unused(): void
    {
        $this->postJson('/expense-categories', ['name' => 'Advertising', 'icon' => 'tag'])->assertOk()->assertJsonPath('categories.8.name', 'Advertising');
        $id = $this->category('Advertising');
        $this->postJson('/expense-categories', ['name' => 'Advertising', 'icon' => 'tag'])->assertJsonValidationErrorFor('name');
        $this->putJson("/expense-categories/{$id}", ['name' => 'Banners', 'icon' => 'zap'])->assertOk()->assertJsonPath('categories.8.tone', 'amber');

        $this->spend(['category_id' => $id]);
        $this->deleteJson("/expense-categories/{$id}")->assertJsonValidationErrorFor('category');

        // A deleted expense doesn't hold on to its category.
        $this->deleteJson('/expenses/1')->assertOk();
        $this->deleteJson("/expense-categories/{$id}")->assertOk()->assertJsonCount(8, 'categories');
    }

    public function test_balances_are_only_sent_to_staff_who_may_see_them(): void
    {
        $this->getJson('/expenses/list')->assertJsonPath('balances.Cash', 0);

        Role::where('key', 'cashier')->update(['permissions' => json_encode(['expenses.manage'])]);
        $this->actingAs(User::factory()->create())->getJson('/expenses/list')->assertOk()->assertJsonPath('balances', null);
    }

    public function test_cashiers_cannot_record_expenses(): void
    {
        $this->actingAs(User::factory()->create());
        $this->spend()->assertForbidden();
        $this->getJson('/expenses/list')->assertForbidden();
        $this->postJson('/expense-categories', ['name' => 'X', 'icon' => 'tag'])->assertForbidden();
    }
}
