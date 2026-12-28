<?php

namespace App\Models;

use App\Support\Barcode;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * One size of a product, with its own stock and barcode. A product that
 * doesn't come in sizes has a single one with an empty name.
 *
 * `stock` is only ever changed by moveStock() and countStock(), so it always
 * matches the movements.
 */
#[Fillable(['name', 'barcode', 'position', 'is_active'])]
class ProductSize extends Model
{
    /** @var array<string, mixed> */
    protected $attributes = [
        'name' => '',
        'stock' => 0,
        'is_active' => true,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    protected static function booted(): void
    {
        // The shop's items have no barcodes of their own, so every size gets one.
        static::saved(function (self $size) {
            if ($size->barcode === null) {
                $size->barcode = Barcode::forSize($size);
                $size->saveQuietly();
            }
        });
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** @return HasMany<StockMovement, $this> */
    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /** @return HasOne<StockMovement, $this> */
    public function latestMovement(): HasOne
    {
        return $this->hasOne(StockMovement::class)->latestOfMany();
    }

    /**
     * What needs reordering, for the alerts. Products that are no longer sold don't.
     *
     * @return array{out: Collection<int, self>, low: Collection<int, self>}
     */
    public static function shortages(): array
    {
        $short = self::with('product')
            ->where('is_active', true)
            ->whereHas('product', fn (Builder $query) => $query->where('is_active', true)->whereColumn('product_sizes.stock', '<=', 'products.min_stock'))
            ->orderBy('stock')->orderBy('id')
            ->get();
        [$out, $low] = $short->partition(fn (self $size) => $size->stock <= 0);

        return ['out' => $out, 'low' => $low];
    }

    public function fullName(): string
    {
        return $this->product->name.($this->name === '' ? '' : ", size {$this->name}");
    }

    /** Stop with a message that names the item when there isn't enough of it. */
    public function requireStock(int $quantity): void
    {
        $stock = (int) self::whereKey($this->id)->lockForUpdate()->value('stock');

        if ($stock < $quantity) {
            throw ValidationException::withMessages(['items' => "{$this->fullName()}: only {$stock} of these {$quantity} are still in stock."]);
        }
    }

    /** The same for selling, where the owner can allow going below zero. */
    public function requireStockToSell(int $quantity): void
    {
        if (! setting('sales.allow_negative_stock')) {
            $this->requireStock($quantity);
        }
    }

    public function cannotRemoveMessage(): string
    {
        $size = $this->name === '' ? 'This product without a size' : "Size {$this->name}";

        return "{$size} still has {$this->stock} in stock. Set its stock to zero in Inventory before you remove it.";
    }

    /** Add stock, or take it away with a negative quantity. */
    public function moveStock(User $user, string $type, int $quantity, ?string $note = null, ?float $unitCost = null, ?string $document = null, bool $mayGoBelowZero = false): StockMovement
    {
        return $this->changeStock($user, $type, fn () => $quantity, $note, $unitCost, $document, $mayGoBelowZero);
    }

    /** Set the stock to what was counted on the shelf. */
    public function countStock(User $user, int $counted, ?string $note = null): StockMovement
    {
        return $this->changeStock($user, 'count', fn (int $stock) => $counted - $stock, $note);
    }

    /**
     * @param  callable(int): int  $change  Gets the current stock, returns how much to add.
     * @param  ?float  $unitCost  The product's average cost when left out.
     */
    private function changeStock(User $user, string $type, callable $change, ?string $note, ?float $unitCost = null, ?string $document = null, bool $mayGoBelowZero = false): StockMovement
    {
        return DB::transaction(function () use ($user, $type, $change, $note, $unitCost, $document, $mayGoBelowZero) {
            // Lock the row, so two people can't both use the last item.
            $stock = (int) self::whereKey($this->id)->lockForUpdate()->value('stock');
            $quantity = $change($stock);

            if ($quantity === 0) {
                throw ValidationException::withMessages(['quantity' => 'This matches the current stock, so there is nothing to change.']);
            }

            // Adding is always fine, also when it isn't enough to get back to zero.
            if (! $mayGoBelowZero && $quantity < 0 && $stock + $quantity < 0) {
                throw ValidationException::withMessages(['quantity' => 'Only '.max(0, $stock).' in stock.']);
            }

            $this->stock = $stock + $quantity;
            $this->save();

            return $this->movements()->create([
                'user_id' => $user->id,
                'type' => $type,
                'quantity' => $quantity,
                'balance_after' => $this->stock,
                'unit_cost' => $unitCost ?? $this->product->average_cost,
                'note' => $note,
                'document' => $document,
            ]);
        });
    }
}
