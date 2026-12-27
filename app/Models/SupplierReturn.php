<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Goods sent back to a party, at the price they were bought for. The bilti
 * isn't returned, and the average cost of the units that stay doesn't change.
 */
#[Fillable(['supplier_id', 'purchase_id', 'user_id', 'returned_on', 'total', 'note', 'cancelled_at'])]
class SupplierReturn extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['returned_on' => 'date', 'cancelled_at' => 'datetime'];
    }

    /** @return BelongsTo<Purchase, $this> */
    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class);
    }

    /** @return HasMany<SupplierReturnItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(SupplierReturnItem::class);
    }

    /** @return HasOne<SupplierPayment, $this> */
    public function refund(): HasOne
    {
        return $this->hasOne(SupplierPayment::class);
    }

    public function reference(): string
    {
        return sprintf('PRN-%04d', $this->id);
    }

    /**
     * Take the goods out of stock, and off the khata or back as money.
     *
     * @param  array{returned_on: string, refund_to: ?string, note?: ?string, items: list<array{id: int, quantity: int}>}  $data
     */
    public static function record(User $user, Purchase $purchase, array $data): self
    {
        return DB::transaction(function () use ($user, $purchase, $data) {
            $purchase = $purchase->lockLive();
            $items = $purchase->items()->withReturned()->with(['product', 'size'])->get()->keyBy('id');
            $value = 0;

            foreach ($data['items'] as $row) {
                $item = $items[$row['id']] ?? throw ValidationException::withMessages(['items' => 'This product isn’t part of the purchase.']);
                $left = $item->quantity - (int) $item->returned;
                if ($row['quantity'] > $left) {
                    throw ValidationException::withMessages(['items' => "{$item->size->fullName()}: only {$left} left to return from this purchase."]);
                }
                $value += $row['quantity'] * $item->unit_cost;
            }

            $return = self::create([
                'supplier_id' => $purchase->supplier_id,
                'purchase_id' => $purchase->id,
                'user_id' => $user->id,
                'returned_on' => $data['returned_on'],
                'total' => (int) round($value),
                'note' => $data['note'] ?? null,
            ]);

            // Always in the same order, so two saves can't wait for each other.
            foreach (collect($data['items'])->sortBy(fn ($row) => $items[$row['id']]->product_size_id) as $row) {
                $size = $items[$row['id']]->size;
                $return->items()->create(['purchase_item_id' => $row['id'], 'quantity' => $row['quantity']]);
                $size->requireStock($row['quantity']);
                $size->moveStock($user, 'supplier_return', -$row['quantity'], $return->note, document: $return->reference());
            }

            if ($data['refund_to'] && $return->total > 0) {
                $return->refund()->create([
                    'supplier_id' => $return->supplier_id,
                    'user_id' => $user->id,
                    'amount' => -$return->total,
                    'account' => $data['refund_to'],
                    'paid_on' => $data['returned_on'],
                    'note' => 'Refund for '.$return->reference(),
                ]);
            }

            Activity::record($user, 'purchase', 'Returned goods to a party', "{$return->reference()}: {$purchase->supplier->name}, ".rs($return->total).($data['refund_to'] ? " back in {$data['refund_to']}" : ' off the khata'));

            return $return;
        });
    }

    /** Undo a return that was entered by mistake. */
    public function cancel(User $user): void
    {
        DB::transaction(function () use ($user) {
            // Before the return, the same order as when a return or cancelled purchase is saved.
            Purchase::whereKey($this->purchase_id)->lockForUpdate()->first();
            $return = self::whereKey($this->id)->lockForUpdate()->with('items.purchaseItem.size.product')->firstOrFail();
            if ($return->cancelled_at) {
                throw ValidationException::withMessages(['return' => 'This return is already cancelled.']);
            }

            foreach ($return->items->sortBy('purchaseItem.product_size_id') as $item) {
                $item->purchaseItem->size->moveStock($user, 'supplier_return', $item->quantity, 'Return cancelled', document: $return->reference());
            }
            $return->update(['cancelled_at' => now()]);
            $return->refund()->update(['cancelled_at' => now()]);
            Activity::record($user, 'purchase', 'Cancelled a return to a party', $return->reference());
        });
    }
}
