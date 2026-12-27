<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One line of a purchase: some units of one size at the party's price. */
#[Fillable(['product_id', 'product_size_id', 'quantity', 'unit_cost', 'bilti_share', 'average_before'])]
class PurchaseItem extends Model
{
    public $timestamps = false;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['unit_cost' => 'float', 'bilti_share' => 'float', 'average_before' => 'float'];
    }

    /** @return BelongsTo<Purchase, $this> */
    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class);
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** @return BelongsTo<ProductSize, $this> */
    public function size(): BelongsTo
    {
        return $this->belongsTo(ProductSize::class, 'product_size_id');
    }

    /** @return HasMany<SupplierReturnItem, $this> */
    public function returnItems(): HasMany
    {
        return $this->hasMany(SupplierReturnItem::class);
    }

    /** @param  Builder<self>  $query */
    public function scopeLive(Builder $query): void
    {
        $query->whereRelation('purchase', 'cancelled_at', null);
    }

    /**
     * Loads `returned`, the units already sent back.
     *
     * @param  Builder<self>  $query
     */
    public function scopeWithReturned(Builder $query): void
    {
        $query->withSum(['returnItems as returned' => fn (Builder $query) => $query->whereRelation('supplierReturn', 'cancelled_at', null)], 'quantity');
    }

    /** What one unit really cost the shop, with its part of the bilti. */
    public function landedCost(): float
    {
        return round($this->unit_cost + $this->bilti_share / $this->quantity, 2);
    }
}
