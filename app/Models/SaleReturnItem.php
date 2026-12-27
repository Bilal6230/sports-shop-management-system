<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Some units of one line of a sale that the customer brought back. */
#[Fillable(['sale_item_id', 'quantity'])]
class SaleReturnItem extends Model
{
    public $timestamps = false;

    /** @return BelongsTo<SaleItem, $this> */
    public function saleItem(): BelongsTo
    {
        return $this->belongsTo(SaleItem::class);
    }
}
