<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * A bill made at the POS. Saving one takes the stock out of each size, and
 * keeps the average cost of that moment so its profit never changes later.
 */
#[Fillable(['token', 'user_id', 'price_list', 'subtotal', 'discount', 'total'])]
class Sale extends Model
{
    public const PRICE_LISTS = ['retail', 'wholesale'];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<SaleItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    /** @return HasMany<SalePayment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(SalePayment::class);
    }

    public function reference(): string
    {
        return sprintf('INV-%05d', $this->id);
    }

    /**
     * Prices are checked again here, because the screen may be out of date.
     * When the POS sends the same bill again, it gets the sale it already made.
     *
     * @param  array{token: string, price_list: string, discount: int, account: string, received?: ?int, items: list<array{size_id: int, quantity: int, list_price: int, price: int}>}  $data
     */
    public static function record(User $user, array $data): self
    {
        $rows = collect($data['items'])->keyBy('size_id');
        $productIds = ProductSize::whereKey($rows->keys())->distinct()->pluck('product_id');

        return DB::transaction(function () use ($user, $data, $rows, $productIds) {
            // Products first and then sizes, the order purchases lock them in too.
            $products = Product::whereKey($productIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $sizes = ProductSize::whereKey($rows->keys())->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            // Looked up after the locks, so a second click waits here for the first one to finish.
            if ($saved = self::firstWhere('token', $data['token'])) {
                return $saved->requireSame($user, $data);
            }

            $subtotal = $lowest = 0;

            foreach ($rows as $sizeId => $row) {
                $size = $sizes[$sizeId]->setRelation('product', $products[$sizes[$sizeId]->product_id]);
                $listPrice = $size->product->{"{$data['price_list']}_price"};
                $floor = $size->product->floorPrice($user, $listPrice);

                self::refuseIf(! $size->is_active || ! $size->product->is_active, 'items', "{$size->fullName()} is no longer on sale.");
                self::refuseIf($row['list_price'] !== $listPrice, 'items', "The price of {$size->product->name} is now ".rs($listPrice).'. Check the bill and try again.');
                self::refuseIf($row['price'] > $listPrice, 'items', "{$size->product->name} can’t be sold above its price of ".rs($listPrice).'.');
                self::refuseIf($row['price'] < $floor, 'items', "The lowest price for {$size->product->name} is ".rs($floor).'.');
                $size->requireStock($row['quantity']);

                $subtotal += $row['quantity'] * $row['price'];
                $lowest += $row['quantity'] * $floor;
            }

            $total = $subtotal - $data['discount'];
            $received = $data['account'] === 'Cash' ? (int) $data['received'] : $total;

            self::refuseIf($total < $lowest, 'discount', 'The most you can take off this bill is '.rs($subtotal - $lowest).'.');
            self::refuseIf($received < $total, 'received', 'The bill is '.rs($total).', so '.rs($total - $received).' is still due.');

            $sale = self::create([
                'token' => $data['token'],
                'user_id' => $user->id,
                'price_list' => $data['price_list'],
                'subtotal' => $subtotal,
                'discount' => $data['discount'],
                'total' => $total,
            ]);

            foreach ($rows as $sizeId => $row) {
                $size = $sizes[$sizeId];
                $cost = $size->product->average_cost;

                $sale->items()->create([
                    'product_id' => $size->product_id,
                    'product_size_id' => $sizeId,
                    'quantity' => $row['quantity'],
                    'list_price' => $row['list_price'],
                    'price' => $row['price'],
                    'unit_cost' => $cost,
                ]);
                $size->moveStock($user, 'sale', -$row['quantity'], null, $cost, $sale->reference());
            }

            $sale->payments()->create(['user_id' => $user->id, 'amount' => $total, 'received' => $received, 'account' => $data['account']]);

            $off = $rows->sum(fn ($row) => $row['quantity'] * $row['list_price']) - $total;
            Activity::record($user, 'sale', 'Made a sale', "{$sale->reference()}: ".rs($total).", {$data['account']}".($off ? ', '.rs($off).' off' : ''));

            return $sale;
        });
    }

    /**
     * This sale, if the bill sent again is the one it was made from.
     *
     * @param  array{discount: int, account: string, items: list<array{size_id: int, quantity: int, price: int}>}  $data
     */
    private function requireSame(User $user, array $data): self
    {
        $sent = collect($data['items'])->mapWithKeys(fn ($row) => [$row['size_id'] => [$row['quantity'], $row['price']]])->sortKeys();
        $saved = $this->items->mapWithKeys(fn (SaleItem $item) => [$item->product_size_id => [$item->quantity, $item->price]])->sortKeys();

        self::refuseIf(
            $this->user_id !== $user->id || $this->discount !== $data['discount'] || $this->payments->first()->account !== $data['account'] || $sent->all() !== $saved->all(),
            'items',
            "This bill was already saved as {$this->reference()} for ".rs($this->total).', before you changed it. Clear the cart and start a new bill.',
        );

        return $this;
    }

    private static function refuseIf(bool $wrong, string $field, string $message): void
    {
        if ($wrong) {
            throw ValidationException::withMessages([$field => $message]);
        }
    }
}
