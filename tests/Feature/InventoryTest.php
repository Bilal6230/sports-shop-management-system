<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductSize;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class InventoryTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private ProductSize $size;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->role('owner')->create(['name' => 'Shop Owner']);
        $this->actingAs($this->owner);

        $product = Product::create([
            'code' => 'SH-001', 'name' => 'Running Shoes', 'category_id' => Category::first()->id,
            'average_cost' => 2000, 'retail_price' => 3000, 'wholesale_price' => 2800, 'min_stock' => 2,
        ]);
        $this->size = $product->allSizes()->create(['name' => '42']);
        $this->size->moveStock($this->owner, 'opening', 10);
        $product->allSizes()->create(['name' => '43', 'position' => 1]);
    }

    private function adjust(string $type, int $quantity, ?string $note = null, ?int $size = null, ?string $token = null)
    {
        return $this->postJson('/inventory/adjustments', ['token' => $token ?? Str::random(32), 'size_id' => $size ?? $this->size->id, 'type' => $type, 'quantity' => $quantity, 'note' => $note]);
    }

    public function test_page_lists_every_size_with_its_own_stock(): void
    {
        $this->get('/inventory')
            ->assertOk()
            ->assertViewHas('tab', 'stock')
            ->assertViewHas('items', fn ($items) => array_column($items, 'stock', 'size') === [42 => 10, 43 => 0])
            ->assertViewHas('movements', fn ($rows) => $rows[0]['reference'] === 'Opening stock' && $rows[0]['user'] === 'Shop Owner');

        $this->get('/inventory?tab=movements&stock=nonsense')->assertViewHas('tab', 'movements')->assertViewHas('stockFilter', '');
        $this->get('/inventory?stock=low')->assertViewHas('stockFilter', 'low');
    }

    public function test_adjustments_change_only_that_size_and_are_recorded(): void
    {
        $this->adjust('damaged', 2, 'Sole came off')
            ->assertOk()
            ->assertJsonPath('items.0.stock', 8)
            ->assertJsonPath('items.0.last_movement.quantity', -2)
            ->assertJsonPath('items.1.stock', 0)
            ->assertJsonPath('movements.0.balance_after', 8)
            ->assertJsonPath('movements.0.note', 'Sole came off');
        $this->adjust('lost', 1, 'Missing')->assertJsonPath('items.0.stock', 7);
        $this->adjust('found', 3)->assertJsonPath('items.0.stock', 10);
        $this->adjust('count', 6)->assertJsonPath('items.0.stock', 6)->assertJsonPath('movements.0.quantity', -4);
        $this->adjust('count', 0)->assertJsonPath('items.0.stock', 0);

        $this->assertSame('Running Shoes, size 42: -6 stock count, now 0', Activity::latest('id')->first()->details);
        $this->assertSame(0, (int) $this->size->movements()->sum('quantity'));
    }

    public function test_an_adjustment_sent_again_is_saved_once(): void
    {
        $token = Str::random(32);
        $this->adjust('damaged', 2, 'Flood', token: $token)->assertOk();
        $this->adjust('damaged', 2, 'Flood', token: $token)->assertOk()->assertJsonPath('items.0.stock', 8);
        $this->adjust('damaged', 3, 'Flood', token: $token)->assertJsonValidationErrorFor('token');
        $this->assertSame(1, StockMovement::where('type', 'damaged')->count());
    }

    public function test_the_alerts_name_what_is_really_short(): void
    {
        $this->get('/inventory')->assertSee('1 item out of stock')->assertSee('Running Shoes, size 43')->assertDontSee('running low');
        $this->adjust('count', 2)->assertOk();
        $this->get('/inventory')->assertSee('1 item running low');

        // Nobody reorders what isn't sold any more.
        $this->size->product->update(['is_active' => false]);
        $this->get('/inventory')->assertSee('Nothing needs reordering.')->assertDontSee('out of stock</span>', false);
    }

    public function test_stock_never_goes_below_zero(): void
    {
        $this->adjust('damaged', 11, 'Flood')->assertJsonValidationErrors(['quantity' => 'Only 10 in stock.']);

        $this->assertSame(10, $this->size->fresh()->stock);
        $this->assertSame(1, StockMovement::count());
    }

    public function test_stock_is_checked_against_the_database_not_an_old_copy(): void
    {
        $old = ProductSize::find($this->size->id);
        $this->size->moveStock($this->owner, 'lost', -9);

        $this->assertSame(0, $old->moveStock($this->owner, 'lost', -1)->balance_after);
    }

    public function test_bad_adjustments_are_refused(): void
    {
        $this->adjust('damaged', 1)->assertJsonValidationErrors(['note']);
        $this->adjust('found', 0)->assertJsonValidationErrors(['quantity']);
        $this->adjust('found', -5)->assertJsonValidationErrors(['quantity']);
        $this->adjust('count', 10)->assertJsonValidationErrors(['quantity']);
        $this->adjust('sale', 1)->assertJsonValidationErrors(['type']);
        $this->adjust('found', 1, size: 999)->assertJsonValidationErrors(['size_id']);
    }

    public function test_an_items_history_goes_back_further_than_the_page(): void
    {
        StockMovement::query()->update(['created_at' => now()->subDays(200)]);
        $this->adjust('found', 1);

        $this->get('/inventory')->assertViewHas('movements', fn ($rows) => count($rows) === 1);
        $this->getJson("/inventory/{$this->size->id}/history")->assertOk()->assertJsonCount(2, 'movements')->assertJsonPath('movements.1.type', 'opening');
    }

    public function test_cashiers_cannot_adjust_stock(): void
    {
        $this->actingAs(User::factory()->create());

        $this->adjust('found', 1)->assertForbidden();
        $this->getJson("/inventory/{$this->size->id}/history")->assertForbidden();
    }
}
