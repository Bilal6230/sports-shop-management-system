<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A party the shop buys from, with a running account (khata).
 *
 * The balance is never stored: it's the opening balance plus the bills, minus
 * the returns and payments. Above zero the shop owes the party.
 */
#[Fillable(['name', 'phone', 'address', 'opening_balance'])]
class Supplier extends Model
{
    /** @var array<string, mixed> */
    protected $attributes = ['opening_balance' => 0];

    /** Finds a party by its name however it's capitalised, or adds it. */
    public static function named(string $name): self
    {
        $name = trim($name);

        return self::whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->first() ?? self::create(['name' => $name]);
    }

    /** @return HasMany<Purchase, $this> */
    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class);
    }

    /** @return HasMany<SupplierReturn, $this> */
    public function returns(): HasMany
    {
        return $this->hasMany(SupplierReturn::class);
    }

    /** @return HasMany<SupplierPayment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(SupplierPayment::class);
    }

    /**
     * Loads what balance() needs.
     *
     * @param  Builder<self>  $query
     */
    public function scopeWithTotals(Builder $query): void
    {
        $live = fn (Builder $query) => $query->whereNull('cancelled_at');

        $query->withSum(['purchases as billed' => $live], 'bill_total')
            ->withSum(['returns as returned' => $live], 'total')
            ->withSum(['payments as paid' => $live], 'amount');
    }

    /** Only for a party loaded with withTotals(). */
    public function balance(): int
    {
        return $this->opening_balance + (int) $this->billed - (int) $this->returned - (int) $this->paid;
    }

    /**
     * Every line of the khata, oldest first, with the balance after it.
     *
     * @return list<array<string, mixed>>
     */
    public function khata(): array
    {
        $rows = collect();

        foreach ($this->purchases()->whereNull('cancelled_at')->withSum('items', 'quantity')->get() as $purchase) {
            $rows->push([
                'type' => 'purchase', 'id' => $purchase->id, 'reference' => $purchase->reference(),
                'date' => $purchase->received_on, 'at' => $purchase->created_at, 'amount' => $purchase->bill_total,
                'details' => collect([
                    $purchase->supplier_invoice ? "Bill {$purchase->supplier_invoice}" : null,
                    $purchase->items_sum_quantity.($purchase->items_sum_quantity == 1 ? ' unit' : ' units'),
                    $purchase->bilti_paid_from === Purchase::PARTY ? 'with bilti '.rs($purchase->bilti) : null,
                ])->filter()->join(' · '),
            ]);
        }

        foreach ($this->returns()->with('purchase')->whereNull('cancelled_at')->get() as $return) {
            $rows->push([
                'type' => 'return', 'id' => $return->id, 'reference' => $return->reference(),
                'date' => $return->returned_on, 'at' => $return->created_at, 'amount' => -$return->total,
                'details' => 'From '.$return->purchase->reference().($return->note ? " · {$return->note}" : ''),
            ]);
        }

        foreach ($this->payments()->whereNull('cancelled_at')->get() as $payment) {
            $rows->push([
                'type' => $payment->amount > 0 ? 'payment' : 'refund', 'id' => $payment->id, 'reference' => $payment->reference(),
                'date' => $payment->paid_on, 'at' => $payment->created_at, 'amount' => -$payment->amount,
                'details' => $payment->account.($payment->note ? " · {$payment->note}" : ''),
                'is_return_refund' => $payment->supplier_return_id !== null,
            ]);
        }

        $balance = $this->opening_balance;

        // Rows were added in the order they belong when the times are equal: the bill, then its payment.
        return $rows->sortBy([['date', 'asc'], ['at', 'asc']])->values()->map(function (array $row) use (&$balance) {
            $balance += $row['amount'];

            return [...$row, 'date' => $row['date']->format('Y-m-d\T00:00:00'), 'at' => $row['at']->toIso8601String(), 'balance' => $balance];
        })->all();
    }
}
