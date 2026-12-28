<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Goods received from a party. Saving one adds the stock, moves the average
 * cost of the products, and puts the bill in the party's khata.
 *
 * Bilti (freight) is part of what the goods cost, but kept apart from the
 * party's prices so it can be shown on its own.
 */
#[Fillable(['supplier_id', 'user_id', 'supplier_invoice', 'received_on', 'goods_total', 'bilti', 'bilti_number', 'bilti_paid_from', 'bill_total', 'note', 'cancelled_at', 'cancel_reason'])]
class Purchase extends Model
{
    /** `bilti_paid_from` when the party paid the freight and put it on the bill. */
    public const PARTY = 'Party';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['received_on' => 'date', 'cancelled_at' => 'datetime'];
    }

    /** @return BelongsTo<Supplier, $this> */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<PurchaseItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(PurchaseItem::class);
    }

    /** @return HasMany<SupplierReturn, $this> */
    public function returns(): HasMany
    {
        return $this->hasMany(SupplierReturn::class);
    }

    /**
     * What was paid while recording the purchase. Later payments go to the khata as a whole.
     *
     * @return HasMany<SupplierPayment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(SupplierPayment::class);
    }

    public function reference(): string
    {
        return sprintf('PUR-%04d', $this->id);
    }

    /**
     * @param  array{supplier: string, supplier_invoice?: ?string, received_on: string, bilti?: ?int, bilti_number?: ?string, bilti_paid_from?: ?string, paid: int, paid_from?: ?string, note?: ?string, items: list<array{size_id: int, quantity: int, unit_cost: int|float|string}>}  $data
     */
    public static function record(User $user, array $data): self
    {
        return DB::transaction(function () use ($user, $data) {
            $rows = collect($data['items'])->keyBy('size_id');
            $productIds = ProductSize::whereKey($rows->keys())->distinct()->pluck('product_id');

            // Lock the products and all their sizes, because the average depends on the stock of every size.
            $products = Product::whereKey($productIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $sizes = ProductSize::whereIn('product_id', $productIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            $goods = $rows->map(fn ($row) => $row['quantity'] * self::paisa($row['unit_cost']));
            $bilti = (int) ($data['bilti'] ?? 0);
            $biltiFrom = $bilti > 0 ? $data['bilti_paid_from'] : null;
            $goodsTotal = (int) round($goods->sum() / 100);

            $purchase = self::create([
                'supplier_id' => Supplier::named($data['supplier'])->id,
                'user_id' => $user->id,
                'supplier_invoice' => $data['supplier_invoice'] ?? null,
                'received_on' => $data['received_on'],
                'goods_total' => $goodsTotal,
                'bilti' => $bilti,
                'bilti_number' => $data['bilti_number'] ?? null,
                'bilti_paid_from' => $biltiFrom,
                'bill_total' => $goodsTotal + ($biltiFrom === self::PARTY ? $bilti : 0),
                'note' => $data['note'] ?? null,
            ]);

            if ($data['paid'] > $purchase->bill_total) {
                throw ValidationException::withMessages(['paid' => 'This is more than the bill of '.rs($purchase->bill_total).'.']);
            }

            $shares = self::splitBilti($bilti * 100, $goods->all());

            foreach ($rows->groupBy(fn ($row) => $sizes[$row['size_id']]->product_id, preserveKeys: true)->sortKeys() as $productId => $lines) {
                $product = $products[$productId];
                $before = $product->average_cost;
                // Goods sold before they were entered are already gone, so they don't count.
                $stock = $sizes->where('product_id', $productId)->sum(fn (ProductSize $size) => max(0, $size->stock));
                $cost = $goods->only($lines->keys())->sum() + array_sum(array_intersect_key($shares, $lines->all()));

                $product->update(['average_cost' => round(($stock * self::paisa($before) + $cost) / ($stock + $lines->sum('quantity')) / 100, 2)]);

                foreach ($lines as $sizeId => $line) {
                    $item = $purchase->items()->create([
                        'product_id' => $productId,
                        'product_size_id' => $sizeId,
                        'quantity' => $line['quantity'],
                        'unit_cost' => $line['unit_cost'],
                        'bilti_share' => $shares[$sizeId] / 100,
                        'average_before' => $before,
                    ]);
                    $sizes[$sizeId]->moveStock($user, 'purchase', $line['quantity'], null, $item->landedCost(), $purchase->reference());
                }
            }

            if ($data['paid'] > 0) {
                $purchase->payments()->create([
                    'supplier_id' => $purchase->supplier_id,
                    'user_id' => $user->id,
                    'amount' => $data['paid'],
                    'account' => $data['paid_from'],
                    'paid_on' => $data['received_on'],
                    'note' => 'Paid with '.$purchase->reference(),
                ]);
            }

            Activity::record($user, 'purchase', 'Recorded a purchase', "{$purchase->reference()}: {$purchase->supplier->name}, ".rs($goodsTotal).($bilti ? ' + '.rs($bilti).' bilti' : ''));

            return $purchase;
        });
    }

    /**
     * Undo a purchase that was entered by mistake: the stock goes out again, the
     * average cost goes back to what it was, and the bill leaves the khata.
     */
    public function cancel(User $user, string $reason): void
    {
        DB::transaction(function () use ($user, $reason) {
            // Everything is locked before the checks, so they see what others saved while this waited.
            $purchase = $this->lockLive();
            $items = $purchase->items()->orderBy('product_id')->orderBy('product_size_id')->lockForUpdate()->get();
            $products = Product::whereKey($items->pluck('product_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $sizes = ProductSize::whereIn('product_id', $products->keys())->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            if ($purchase->returns()->whereNull('cancelled_at')->exists()) {
                throw ValidationException::withMessages(['purchase' => 'Some of these goods were returned to the party. Cancel that return first.']);
            }

            // The old average is only right if nothing was bought since.
            $later = PurchaseItem::live()->whereIn('product_id', $products->keys())->where('purchase_id', '>', $purchase->id)->with(['purchase', 'product'])->orderByDesc('purchase_id')->first();
            if ($later) {
                throw ValidationException::withMessages(['purchase' => "{$later->product->name} was bought again in {$later->purchase->reference()}. Cancel that purchase first, or return the goods instead."]);
            }

            foreach ($items as $item) {
                $size = $sizes[$item->product_size_id];
                $size->requireStock($item->quantity);
                $size->moveStock($user, 'purchase', -$item->quantity, 'Purchase cancelled', $item->landedCost(), $purchase->reference());
                $products[$item->product_id]->update(['average_cost' => $item->average_before]);
            }

            $purchase->update(['cancelled_at' => now(), 'cancel_reason' => $reason]);
            $purchase->payments()->whereNull('cancelled_at')->update(['cancelled_at' => now()]);
            Activity::record($user, 'purchase', 'Cancelled a purchase', mb_strimwidth("{$purchase->reference()}: {$reason}", 0, 250, '…'));
        });
    }

    /** This purchase, locked, or an error if it was cancelled meanwhile. */
    public function lockLive(): self
    {
        $purchase = self::whereKey($this->id)->lockForUpdate()->firstOrFail();

        if ($purchase->cancelled_at) {
            throw ValidationException::withMessages(['purchase' => "{$purchase->reference()} is cancelled."]);
        }

        return $purchase;
    }

    /**
     * Split the bilti over the lines by their value, so a bat carries more of it
     * than a ball. The parts always add up to the whole bilti.
     *
     * @param  array<int, int>  $values  Line values in paisa.
     * @return array<int, int> In paisa, with the same keys.
     */
    public static function splitBilti(int $bilti, array $values): array
    {
        $total = array_sum($values);
        $reached = $given = 0;

        return array_map(function (int $value) use ($bilti, $total, &$reached, &$given) {
            $reached += $value;
            $share = (int) round($bilti * ($reached / $total)) - $given;
            $given += $share;

            return $share;
        }, $values);
    }

    private static function paisa(int|float|string $rupees): int
    {
        return (int) round((float) $rupees * 100);
    }
}
