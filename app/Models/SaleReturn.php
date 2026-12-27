<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

/**
 * Goods a customer brought back from a sale. In an exchange they also took
 * other goods, which join the sale so they can be brought back too.
 *
 * Goods come back at what the customer really paid, after any bargained price
 * and bill discount. The product's average cost doesn't change.
 */
#[Fillable(['token', 'sale_id', 'user_id', 'type', 'reason', 'damaged', 'returned_value', 'issued_value'])]
class SaleReturn extends Model
{
    public const REASONS = ['Wrong size', 'Faulty item', 'Customer changed mind', 'Bought by mistake', 'Other'];

    /** After this many days only the owner can take goods back. Moves to Settings → Sales rules. */
    public const DAYS = 7;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['damaged' => 'boolean'];
    }

    /** @return BelongsTo<Sale, $this> */
    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<SaleReturnItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(SaleReturnItem::class);
    }

    /**
     * What the customer took instead.
     *
     * @return HasMany<SaleItem, $this>
     */
    public function issued(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    /**
     * The refund (below zero), or what the customer paid on top.
     *
     * @return HasOne<SalePayment, $this>
     */
    public function payment(): HasOne
    {
        return $this->hasOne(SalePayment::class);
    }

    public function reference(): string
    {
        return sprintf($this->type === 'exchange' ? 'EXC-%05d' : 'RET-%05d', $this->id);
    }

    /** Above zero the customer paid it, below zero they got it back. */
    public function difference(): int
    {
        return $this->issued_value - $this->returned_value;
    }

    /**
     * `amount` is the difference the screen showed. It's checked here, so the
     * money that changes hands is always the money that gets saved.
     *
     * @param  array{token: string, reason: string, damaged: bool, amount: int, account?: ?string, items: list<array{id: int, quantity: int}>, issued?: list<array{size_id: int, quantity: int, price: int}>}  $data
     */
    public static function record(User $user, Sale $sale, array $data): self
    {
        $data['issued'] ??= [];

        return DB::transaction(function () use ($user, $sale, $data) {
            $sale = Sale::whereKey($sale->id)->lockForUpdate()->firstOrFail();

            // Looked up after the lock, so a second click waits here for the first one to finish.
            if ($saved = self::firstWhere('token', $data['token'])) {
                return $saved->requireSame($sale, $data);
            }

            Sale::refuseIf($sale->cancelled_at !== null, 'items', "{$sale->reference()} is cancelled.");
            Sale::refuseIf(! $sale->canTakeBack($user), 'items', 'This bill is more than '.self::DAYS.' days old, so only the owner can take its goods back.');

            $items = $sale->allItems()->withReturned()->orderBy('id')->get()->keyBy('id');
            $back = collect($data['items'])->pluck('quantity', 'id');
            $issued = collect($data['issued'])->keyBy('size_id');
            foreach ($back->keys() as $id) {
                Sale::refuseIf(! $items->has($id), 'items', 'This product isn’t part of the bill.');
            }

            // Products first and then sizes, the order sales and purchases lock them in too.
            $sizeIds = $items->only($back->keys()->all())->pluck('product_size_id')->merge($issued->keys())->unique();
            $products = Product::whereKey(ProductSize::whereKey($sizeIds)->pluck('product_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $sizes = ProductSize::whereKey($sizeIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $sizes->each(fn (ProductSize $size) => $size->setRelation('product', $products[$size->product_id]));

            foreach ($back as $id => $quantity) {
                $left = $items[$id]->quantity - (int) $items[$id]->returned;
                Sale::refuseIf($quantity > $left, 'items', "{$sizes[$items[$id]->product_size_id]->fullName()}: only {$left} left to bring back from this bill.");
            }

            $returnedValue = self::valueOf($sale, $items, $back->all());
            $issuedValue = $issued->sum(fn ($row) => $row['quantity'] * $row['price']);
            foreach ($issued as $sizeId => $row) {
                $taken = $issued->filter(fn ($other, $id) => $sizes[$id]->product_id === $sizes[$sizeId]->product_id)->sum('quantity');
                self::checkPrice($user, $sale, $sizes[$sizeId], $row['price'], $taken, $items->only($back->keys()->all()), $back->all());
            }

            $difference = $issuedValue - $returnedValue;
            Sale::refuseIf($difference !== $data['amount'], 'amount', 'The amount is now '.rs(abs($difference)).($difference < 0 ? ' to give back' : ' to pay').'. Open the bill again and check it.');
            Sale::refuseIf($difference !== 0 && empty($data['account']), 'account', 'Choose cash, bank or wallet.');

            $return = self::create([
                'token' => $data['token'],
                'sale_id' => $sale->id,
                'user_id' => $user->id,
                'type' => $issued->isEmpty() ? 'return' : 'exchange',
                'reason' => $data['reason'],
                'damaged' => $data['damaged'],
                'returned_value' => $returnedValue,
                'issued_value' => $issuedValue,
            ]);

            foreach ($back as $id => $quantity) {
                $item = $items[$id];
                $size = $sizes[$item->product_size_id];
                $return->items()->create(['sale_item_id' => $id, 'quantity' => $quantity]);

                // A size taken off sale comes back with its stock, or nobody would see it.
                $size->is_active = $size->is_active || ! $return->damaged;
                $size->moveStock($user, 'return', $quantity, $return->reason, $item->unit_cost, $return->reference());
                if ($return->damaged) {
                    $size->moveStock($user, 'damaged', -$quantity, "Brought back: {$return->reason}", $item->unit_cost, $return->reference());
                }
            }

            foreach ($issued as $sizeId => $row) {
                $size = $sizes[$sizeId];
                $size->requireStock($row['quantity']);
                $return->issued()->create([
                    'sale_id' => $sale->id,
                    'product_id' => $size->product_id,
                    'product_size_id' => $sizeId,
                    'quantity' => $row['quantity'],
                    'list_price' => max($row['price'], $size->product->{"{$sale->price_list}_price"}),
                    'price' => $row['price'],
                    'unit_cost' => $size->product->average_cost,
                ]);
                $size->moveStock($user, 'sale', -$row['quantity'], 'Given in an exchange', $size->product->average_cost, $return->reference());
            }

            if ($difference !== 0) {
                $return->payment()->create(['sale_id' => $sale->id, 'user_id' => $user->id, 'amount' => $difference, 'received' => $difference, 'account' => $data['account']]);
            }

            $sale->refreshStatus();
            Activity::record($user, 'return', $return->type === 'exchange' ? 'Exchanged goods' : 'Took goods back', "{$return->reference()} on {$sale->reference()}: ".match (true) {
                $difference > 0 => rs($difference)." paid by {$data['account']}",
                $difference < 0 => rs(-$difference)." given back by {$data['account']}",
                default => 'even swap',
            }.", {$return->reason}");

            return $return;
        });
    }

    /**
     * What the customer paid for these units. The bill's discount is shared by
     * value, counted from the first return on, so the refunds of a whole bill
     * always add up to exactly what was paid. sales.js does the same sum.
     *
     * @param  Collection<int, SaleItem>  $items  Every line of the sale, with `returned`.
     * @param  array<int, int>  $back  Units by line.
     */
    private static function valueOf(Sale $sale, Collection $items, array $back): int
    {
        $onBill = $items->whereNull('sale_return_id');
        $before = $onBill->sum(fn (SaleItem $item) => (int) $item->returned * $item->price);
        $after = $before + $onBill->sum(fn (SaleItem $item) => ($back[$item->id] ?? 0) * $item->price);
        $paid = fn (int $value) => $sale->subtotal ? (int) round($sale->total * $value / $sale->subtotal) : 0;

        return $paid($after) - $paid($before)
            + $items->whereNotNull('sale_return_id')->sum(fn (SaleItem $item) => ($back[$item->id] ?? 0) * $item->price);
    }

    /**
     * New goods follow the POS rules. Swapping a product for another size of it
     * may also keep the price the customer paid, whatever it costs today.
     *
     * @param  int  $taken  Units of this product being taken, in any size.
     * @param  Collection<int, SaleItem>  $returned
     * @param  array<int, int>  $back
     */
    private static function checkPrice(User $user, Sale $sale, ProductSize $size, int $price, int $taken, Collection $returned, array $back): void
    {
        $product = $size->product;
        Sale::refuseIf(! $size->is_active || ! $product->is_active, 'issued', "{$size->fullName()} is no longer on sale.");

        $highest = $product->{"{$sale->price_list}_price"};
        $lowest = $product->floorPrice($user, $highest);

        $same = $returned->where('product_id', $product->id);
        $units = $same->sum(fn (SaleItem $item) => $back[$item->id]);
        if ($units >= $taken) {
            $paid = $same->sum(fn (SaleItem $item) => $back[$item->id] * $item->price * ($item->sale_return_id || ! $sale->subtotal ? 1 : $sale->total / $sale->subtotal)) / $units;
            $lowest = min($lowest, (int) floor($paid + 0.0001));
            $highest = max($highest, (int) ceil($paid - 0.0001));
        }

        Sale::refuseIf($price > $highest, 'issued', "{$product->name} can’t be sold above its price of ".rs($highest).'.');
        Sale::refuseIf($price < $lowest, 'issued', "The lowest price for {$product->name} is ".rs($lowest).'.');
    }

    /**
     * This return, if the form sent again is the one it was made from.
     *
     * @param  array{amount: int, reason: string, damaged: bool, account?: ?string, items: list<array{id: int, quantity: int}>, issued: list<array{size_id: int, quantity: int, price: int}>}  $data
     */
    private function requireSame(Sale $sale, array $data): self
    {
        $sent = [
            collect($data['items'])->pluck('quantity', 'id')->sortKeys()->all(),
            collect($data['issued'])->mapWithKeys(fn ($row) => [$row['size_id'] => [$row['quantity'], $row['price']]])->sortKeys()->all(),
            $data['amount'], $data['reason'], $data['damaged'], $data['amount'] ? $data['account'] ?? null : null,
        ];
        $saved = [
            $this->items->pluck('quantity', 'sale_item_id')->sortKeys()->all(),
            $this->issued->mapWithKeys(fn (SaleItem $item) => [$item->product_size_id => [$item->quantity, $item->price]])->sortKeys()->all(),
            $this->difference(), $this->reason, $this->damaged, $this->payment?->account,
        ];

        Sale::refuseIf($this->sale_id !== $sale->id || $sent !== $saved, 'items', "This was already saved as {$this->reference()}, before you changed it. Close this and open the bill again.");

        return $this;
    }
}
