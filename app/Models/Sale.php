<?php

namespace App\Models;

use App\Support\ShopSettings;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * A bill made at the POS. Saving one takes the stock out of each size, and
 * keeps the average cost of that moment so its profit never changes later.
 *
 * The bill itself never changes. What the customer brings back or swaps is
 * kept beside it in sale_returns.
 */
#[Fillable(['number', 'invoice', 'token', 'user_id', 'price_list', 'subtotal', 'discount', 'total', 'status', 'cancelled_at', 'cancelled_by', 'cancel_reason'])]
class Sale extends Model
{
    public const PRICE_LISTS = ['retail', 'wholesale'];

    /** `status` => [label, badge tone] */
    public const STATUSES = [
        'completed' => ['Completed', 'brand'],
        'partial' => ['Part returned', 'amber'],
        'returned' => ['Returned', 'red'],
        'exchanged' => ['Exchanged', 'violet'],
        'cancelled' => ['Cancelled', 'zinc'],
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['cancelled_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<User, $this> */
    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    /**
     * The lines of the bill.
     *
     * @return HasMany<SaleItem, $this>
     */
    public function items(): HasMany
    {
        return $this->allItems()->whereNull('sale_return_id');
    }

    /**
     * Also what the customer took later in an exchange.
     *
     * @return HasMany<SaleItem, $this>
     */
    public function allItems(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    /**
     * What was paid for the bill. Money for returns and exchanges belongs to those.
     *
     * @return HasMany<SalePayment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(SalePayment::class)->whereNull('sale_return_id');
    }

    /** @return HasMany<SaleReturn, $this> */
    public function returns(): HasMany
    {
        return $this->hasMany(SaleReturn::class);
    }

    /**
     * Without the permission to see all sales, staff only have their own.
     *
     * @param  Builder<self>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $query->unless($user->hasPermission('sales.view'), fn (Builder $query) => $query->where('user_id', $user->id));
    }

    public function reference(): string
    {
        return $this->invoice;
    }

    /**
     * Find bills by "INV-00012", "inv12" or "12". A bill keeps the prefix it was
     * printed with, so this also finds the ones from before the prefix changed.
     */
    public static function whereInvoice(Builder|QueryBuilder $query, string $word, string $number = 'number', string $invoice = 'invoice'): void
    {
        if (! preg_match('/^([a-z0-9-]*[a-z-])?0*(\d{1,12})$/i', $word, $match)) {
            $query->whereRaw('1 = 0');

            return;
        }

        $query->where($number, (int) $match[2])
            ->when(rtrim($match[1], '-'), fn ($query, string $prefix) => $query->whereLike($invoice, "{$prefix}%"));
    }

    /** Customers can only pay into, or be paid from, an account that is turned on. */
    public static function requireOpenAccount(string $account): void
    {
        self::refuseIf(! in_array($account, app(ShopSettings::class)->openAccounts(), true), 'account', "{$account} is turned off in Settings. Choose another way to pay.");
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

            // Only checked for a new bill. One sent again was saved before these were turned off.
            self::refuseIf($data['price_list'] === 'wholesale' && ! setting('sales.allow_wholesale'), 'price_list', 'Wholesale prices are turned off in Settings. Check the bill and try again.');
            self::requireOpenAccount($data['account']);

            $subtotal = $lowest = 0;

            foreach ($rows as $sizeId => $row) {
                $size = $sizes[$sizeId]->setRelation('product', $products[$sizes[$sizeId]->product_id]);
                $listPrice = $size->product->{"{$data['price_list']}_price"};
                $floor = $size->product->floorPrice($user, $listPrice);

                self::refuseIf(! $size->is_active || ! $size->product->is_active, 'items', "{$size->fullName()} is no longer on sale.");
                self::refuseIf($row['list_price'] !== $listPrice, 'items', "The price of {$size->product->name} is now ".rs($listPrice).'. Check the bill and try again.');
                self::refuseIf($row['price'] > $listPrice, 'items', "{$size->product->name} can’t be sold above its price of ".rs($listPrice).'.');
                self::refuseIf($row['price'] < $floor, 'items', "The lowest price for {$size->product->name} is ".rs($floor).'.');
                $size->requireStockToSell($row['quantity']);

                $subtotal += $row['quantity'] * $row['price'];
                $lowest += $row['quantity'] * $floor;
            }

            $total = $subtotal - $data['discount'];
            $received = $data['account'] === 'Cash' ? (int) $data['received'] : $total;

            self::refuseIf($total < $lowest, 'discount', 'The most you can take off this bill is '.rs($subtotal - $lowest).'.');
            self::refuseIf($received < $total, 'received', 'The bill is '.rs($total).', so '.rs($total - $received).' is still due.');

            $number = app(ShopSettings::class)->takeInvoiceNumber();
            $sale = self::create([
                'number' => $number,
                'invoice' => setting('receipt.prefix').sprintf('%05d', $number),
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
                $size->moveStock($user, 'sale', -$row['quantity'], null, $cost, $sale->reference(), setting('sales.allow_negative_stock'));
            }

            $sale->payments()->create(['user_id' => $user->id, 'amount' => $total, 'received' => $received, 'account' => $data['account']]);

            $off = $rows->sum(fn ($row) => $row['quantity'] * $row['list_price']) - $total;
            Activity::record($user, 'sale', 'Made a sale', "{$sale->reference()}: ".rs($total).", {$data['account']}".($off ? ', '.rs($off).' off' : ''));

            return $sale;
        });
    }

    /** Whether this user may still take goods of this sale back, or swap them. */
    public function canTakeBack(User $user): bool
    {
        return $user->isOwner() || $this->created_at->startOfDay()->gte(today()->subDays(setting('sales.return_days')));
    }

    public static function tooOldMessage(): string
    {
        $days = setting('sales.return_days');

        return ($days === 0 ? 'This bill is not from today' : "This bill is more than {$days} ".Str::plural('day', $days).' old').', so only the owner can return or exchange its goods.';
    }

    /** Staff cancel their own sales, and only on the same day. Later the goods have to be returned. */
    public function canCancel(User $user): bool
    {
        return $this->status === 'completed'
            && $this->created_at->isToday()
            && ($this->user_id === $user->id || $user->hasPermission('sales.cancel'));
    }

    /** Undo a sale that was made by mistake: the goods go back into stock and its money no longer counts. */
    public function cancel(User $user, string $reason): void
    {
        DB::transaction(function () use ($user, $reason) {
            $sale = self::whereKey($this->id)->lockForUpdate()->firstOrFail();

            self::refuseIf($sale->status === 'cancelled', 'sale', "{$sale->reference()} is already cancelled.");
            self::refuseIf($sale->status !== 'completed', 'sale', 'Goods from this bill were already returned or exchanged. Return the rest instead.');
            self::refuseIf(! $sale->canCancel($user), 'sale', 'A sale can only be cancelled on the day it was made. Return the goods instead.');

            // Always in the same order, so two saves can't wait for each other.
            foreach ($sale->items()->with('size.product')->orderBy('product_size_id')->get() as $item) {
                $item->size->is_active = true;
                $item->size->moveStock($user, 'sale', $item->quantity, 'Sale cancelled', $item->unit_cost, $sale->reference());
            }

            $sale->update(['status' => 'cancelled', 'cancelled_at' => now(), 'cancelled_by' => $user->id, 'cancel_reason' => $reason]);
            Activity::record($user, 'sale', 'Cancelled a sale', mb_strimwidth("{$sale->reference()}, ".rs($sale->total).": {$reason}", 0, 250, '…'));
        });
    }

    public function refreshStatus(): void
    {
        $left = $this->allItems()->withReturned()->get()->sum(fn (SaleItem $item) => $item->quantity - (int) $item->returned);

        $this->update(['status' => match (true) {
            $left === 0 => 'returned',
            $this->returns()->where('type', 'exchange')->exists() => 'exchanged',
            default => 'partial',
        }]);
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

    public static function refuseIf(bool $wrong, string $field, string $message): void
    {
        if ($wrong) {
            throw ValidationException::withMessages([$field => $message]);
        }
    }
}
