<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * An item in the catalogue. All its sizes share the same prices and average
 * cost; each size has its own stock and barcode.
 */
#[Fillable(['code', 'name', 'category_id', 'brand_id', 'average_cost', 'retail_price', 'wholesale_price', 'min_stock', 'is_active'])]
class Product extends Model
{
    /** How far staff without the "Bargain down to cost price" permission can go. Moves to Settings → Sales rules. */
    public const MAX_DISCOUNT_PERCENT = 10;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'average_cost' => 'float',
            'is_active' => 'boolean',
        ];
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return BelongsTo<Brand, $this> */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /**
     * The sizes on sale. Removed sizes stay in the table for their history.
     *
     * @return HasMany<ProductSize, $this>
     */
    public function sizes(): HasMany
    {
        return $this->allSizes()->where('is_active', true)->orderBy('position')->orderBy('id');
    }

    /** @return HasMany<ProductSize, $this> */
    public function allSizes(): HasMany
    {
        return $this->hasMany(ProductSize::class);
    }

    /**
     * Purchases that weren't cancelled. Once there is one, the average cost
     * follows the purchases and can't be typed in any more.
     *
     * @return HasMany<PurchaseItem, $this>
     */
    public function purchaseItems(): HasMany
    {
        return $this->hasMany(PurchaseItem::class)->live();
    }

    /**
     * The lowest price per item this seller may agree to. Nobody bargains below
     * cost, but a price that is itself below cost can still be charged in full.
     */
    public function floorPrice(User $seller, int $price): int
    {
        $limit = $seller->hasPermission('pos.discount') ? 0 : (int) ceil($price * (100 - self::MAX_DISCOUNT_PERCENT) / 100);

        return min($price, max((int) ceil($this->average_cost), $limit));
    }
}
