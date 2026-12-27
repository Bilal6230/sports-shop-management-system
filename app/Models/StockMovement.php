<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One change to the stock of a size. Rows are only ever added.
 */
#[Fillable(['user_id', 'type', 'quantity', 'balance_after', 'unit_cost', 'note', 'document'])]
class StockMovement extends Model
{
    public const UPDATED_AT = null;

    /** Movement types: label and badge tone. */
    public const TYPES = [
        'sale' => ['label' => 'Sale', 'tone' => 'zinc'],
        'purchase' => ['label' => 'Purchase', 'tone' => 'brand'],
        'supplier_return' => ['label' => 'Returned to party', 'tone' => 'amber'],
        'return' => ['label' => 'Customer return', 'tone' => 'sky'],
        'damaged' => ['label' => 'Damaged', 'tone' => 'red'],
        'lost' => ['label' => 'Lost', 'tone' => 'red'],
        'found' => ['label' => 'Found', 'tone' => 'sky'],
        'count' => ['label' => 'Stock count', 'tone' => 'violet'],
        'opening' => ['label' => 'Opening stock', 'tone' => 'amber'],
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['unit_cost' => 'float'];
    }

    /** @return BelongsTo<ProductSize, $this> */
    public function size(): BelongsTo
    {
        return $this->belongsTo(ProductSize::class, 'product_size_id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reference(): string
    {
        return $this->document ?? ($this->type === 'opening' ? 'Opening stock' : sprintf('ADJ-%05d', $this->id));
    }
}
