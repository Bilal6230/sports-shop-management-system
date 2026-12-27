<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Money received for a sale, or given back when `amount` is below zero. */
#[Fillable(['sale_id', 'user_id', 'amount', 'received', 'account'])]
class SalePayment extends Model
{
    /** The accounts customers can pay into. */
    public const ACCOUNTS = ['Cash', 'Bank', 'JazzCash', 'Easypaisa'];

    /** @return BelongsTo<Sale, $this> */
    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }
}
