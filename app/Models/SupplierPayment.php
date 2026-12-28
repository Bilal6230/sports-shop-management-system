<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Money paid to a party, or received from it when the amount is negative.
 */
#[Fillable(['supplier_id', 'purchase_id', 'supplier_return_id', 'user_id', 'amount', 'account', 'paid_on', 'note', 'cancelled_at'])]
class SupplierPayment extends Model
{
    /** The accounts stock can be paid from. */
    public const ACCOUNTS = ['Cash', 'Bank'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['paid_on' => 'date', 'cancelled_at' => 'datetime'];
    }

    /** @return BelongsTo<Supplier, $this> */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /** @return BelongsTo<Purchase, $this> */
    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class);
    }

    public function reference(): string
    {
        return sprintf('PAY-%04d', $this->id);
    }
}
