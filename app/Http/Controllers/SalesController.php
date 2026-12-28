<?php

namespace App\Http\Controllers;

use App\Models\ProductSize;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SalePayment;
use App\Models\SaleReturn;
use App\Models\User;
use App\Support\ShopSettings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Sales history. A shop makes thousands of bills, so the lists are searched and
 * paged here instead of in the browser.
 */
class SalesController extends Controller
{
    private const PER_PAGE = 12;

    /** Days before today that each range starts. */
    private const RANGES = ['today' => 0, '7d' => 6, '30d' => 29, 'all' => null];

    /** Everything a sale's row and details need. */
    private const WITH = ['user', 'canceller', 'payments', 'allItems.size.product', 'returns.sale', 'returns.user', 'returns.payment', 'returns.items.saleItem.size.product', 'returns.issued.size.product'];

    public function index(Request $request): View
    {
        return view('pages.sales.index', [
            'config' => [
                'tab' => in_array($request->query('tab'), ['returns', 'exchanges'], true) ? $request->query('tab') : 'sales',
                'accounts' => SalePayment::ACCOUNTS,
                'openAccounts' => app(ShopSettings::class)->openAccounts(),
                'canOversell' => setting('sales.allow_negative_stock'),
                'paper' => setting('receipt.paper'),
                'reasons' => SaleReturn::REASONS,
                'canWholesale' => $request->user()->hasPermission('pos.wholesale'),
            ],
            'statuses' => Sale::STATUSES,
        ]);
    }

    /** One page of sales, returns or exchanges, with the figures above the list. */
    public function list(Request $request): JsonResponse
    {
        $user = $request->user();
        $tab = $request->validate(['tab' => ['required', Rule::in(['sales', 'returns', 'exchanges'])]])['tab'];

        if ($tab === 'sales') {
            $query = $this->filtered($request);
            $sum = $this->net($query);
            $page = $query->with(self::WITH)->latest('id')->paginate(self::PER_PAGE);
            $rows = $page->getCollection()->map(fn (Sale $sale) => $this->row($sale, $user));
        } else {
            $query = $this->visibleReturns($user)->where('type', $tab === 'returns' ? 'return' : 'exchange');
            foreach ($this->words($request) as $word) {
                $query->where(fn (Builder $query) => $query
                    ->where('id', $this->number($word, 'RET|EXC'))
                    ->orWhereHas('sale', fn (Builder $query) => Sale::whereInvoice($query, $word))
                    ->orWhereLike('reason', "%{$word}%")
                    ->orWhereHas('items.saleItem', fn (Builder $query) => $this->whereItem($query, $word))
                    ->orWhereHas('issued', fn (Builder $query) => $this->whereItem($query, $word)));
            }
            $page = $query->with(['sale', 'user', 'payment', 'items.saleItem.size.product', 'issued.size.product'])->latest('id')->paginate(self::PER_PAGE);
            $rows = $page->getCollection()->map(self::returnRow(...));
        }

        return response()->json([
            'rows' => $rows->all(),
            'total' => $page->total(),
            'pages' => $page->lastPage(),
            'sum' => $sum ?? 0,
            'summary' => $this->summary($user),
        ]);
    }

    public function show(Request $request, Sale $sale): JsonResponse
    {
        $this->authorizeSale($request->user(), $sale);

        return $this->saleResponse($request, $sale);
    }

    /** What a customer can take in an exchange, with the stock of this moment. */
    public function products(Request $request): JsonResponse
    {
        $wholesale = $request->user()->hasPermission('pos.wholesale');

        return response()->json(['products' => ProductSize::with('product')
            ->where('is_active', true)
            ->whereRelation('product', 'is_active', true)
            ->orderBy('product_id')->orderBy('position')->orderBy('id')
            ->get()
            ->map(fn (ProductSize $size) => [
                'id' => $size->id,
                'product_id' => $size->product_id,
                'name' => $size->fullName(),
                'code' => $size->product->code,
                'barcode' => $size->barcode,
                'stock' => $size->stock,
                'retail_price' => $size->product->retail_price,
                ...($wholesale ? ['wholesale_price' => $size->product->wholesale_price] : []),
            ])->all()]);
    }

    /** Take goods back, or swap them for others. */
    public function storeReturn(Request $request, Sale $sale): JsonResponse
    {
        $user = $request->user();
        $this->authorizeSale($user, $sale);

        $data = $request->validate([
            'token' => ['required', 'string', 'size:32', 'alpha_num:ascii'],
            'reason' => ['required', Rule::in(SaleReturn::REASONS)],
            'damaged' => ['required', 'boolean:strict'],
            'amount' => ['required', 'integer:strict'],
            'account' => ['nullable', Rule::in(SalePayment::ACCOUNTS)],
            'items' => ['required', 'array', 'list', 'min:1'],
            'items.*.id' => ['required', 'integer:strict', 'distinct'],
            'items.*.quantity' => ['required', 'integer:strict', 'min:1'],
            'issued' => ['present', 'array', 'list', 'max:200'],
            'issued.*.size_id' => ['required', 'integer:strict', 'distinct', Rule::exists('product_sizes', 'id')],
            'issued.*.quantity' => ['required', 'integer:strict', 'min:1', 'max:100000'],
            'issued.*.price' => ['required', 'integer:strict', 'min:0', 'max:999999999'],
        ], ['reason.required' => 'Choose a reason.']);

        // The goods taken instead are sold at the bill's own price list.
        abort_if($data['issued'] && $sale->price_list === 'wholesale' && ! $user->hasPermission('pos.wholesale'), 403);

        $return = SaleReturn::record($user, $sale, $data);

        return $this->saleResponse($request, $sale, ['saved' => self::returnRow($return->load('payment'))]);
    }

    public function cancel(Request $request, Sale $sale): JsonResponse
    {
        $user = $request->user();
        $this->authorizeSale($user, $sale);
        abort_unless($sale->user_id === $user->id || $user->hasPermission('sales.cancel'), 403);

        $data = $request->validate(['reason' => ['required', 'string', 'max:255']], ['reason.required' => 'Write why you are cancelling it.']);
        $sale->cancel($user, $data['reason']);

        return $this->saleResponse($request, $sale);
    }

    /** Every sale that matches the filters, for Excel. */
    public function export(Request $request): StreamedResponse
    {
        $query = $this->filtered($request)->with(['user', 'payments', 'items', 'returns']);

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            $line = fn (array $cells) => fputcsv($out, $cells, escape: '');
            $line(['Invoice', 'Date', 'Products', 'Units', 'Subtotal', 'Discount', 'Total', 'After returns and exchanges', 'Payment', 'Cashier', 'Status', 'Cancel reason']);

            foreach ($query->lazyByIdDesc(500) as $sale) {
                $line([
                    $sale->reference(), $sale->created_at->format('Y-m-d H:i'), $sale->items->count(), $sale->items->sum('quantity'),
                    $sale->subtotal, $sale->discount, $sale->total, self::netOf($sale),
                    $sale->payments->first()->account, $sale->user->name, Sale::STATUSES[$sale->status][0], $sale->cancel_reason,
                ]);
            }
        }, 'sales.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function authorizeSale(User $user, Sale $sale): void
    {
        abort_unless($sale->user_id === $user->id || $user->hasPermission('sales.view'), 403);
    }

    /** @param  array<string, mixed>  $extra */
    private function saleResponse(Request $request, Sale $sale, array $extra = []): JsonResponse
    {
        return response()->json(['sale' => $this->row(Sale::with(self::WITH)->findOrFail($sale->id), $request->user()), ...$extra]);
    }

    // ---- Searching ------------------------------------------------------

    /** @return Builder<Sale> */
    private function filtered(Request $request): Builder
    {
        $filters = $request->validate([
            'range' => ['nullable', Rule::in(array_keys(self::RANGES))],
            'account' => ['nullable', Rule::in(SalePayment::ACCOUNTS)],
            'status' => ['nullable', Rule::in(array_keys(Sale::STATUSES))],
        ]);
        $days = self::RANGES[$filters['range'] ?? 'all'];

        $query = Sale::visibleTo($request->user())
            ->when($days !== null, fn (Builder $query) => $query->where('created_at', '>=', today()->subDays($days)))
            ->when($filters['account'] ?? null, fn (Builder $query, string $account) => $query->whereRelation('payments', 'account', $account))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status));

        // Every word must match something, so "running 42 ali" works.
        foreach ($this->words($request) as $word) {
            $query->where(fn (Builder $query) => $query
                ->where(fn (Builder $query) => Sale::whereInvoice($query, $word))
                ->orWhereHas('user', fn (Builder $query) => $query->whereLike('name', "%{$word}%"))
                ->orWhereHas('allItems', fn (Builder $query) => $this->whereItem($query, $word)));
        }

        return $query;
    }

    /** @return list<string> */
    private function words(Request $request): array
    {
        $search = $request->validate(['search' => ['nullable', 'string', 'max:100']])['search'] ?? '';

        return preg_split('/[\s,]+/', $search, flags: PREG_SPLIT_NO_EMPTY);
    }

    /** The id in "RET-00012", "ret12" or "12", or 0 which no row has. */
    private function number(string $word, string $prefixes): int
    {
        return preg_match("/^(?:(?:{$prefixes})-?)?0*(\d{1,12})$/i", $word, $match) ? (int) $match[1] : 0;
    }

    /**
     * A size only matches as a whole: "42" shouldn't find a 142.
     *
     * @param  Builder<SaleItem>  $query
     */
    private function whereItem(Builder $query, string $word): void
    {
        $query->where(fn (Builder $query) => $query
            ->whereHas('product', fn (Builder $query) => $query->whereLike('name', "%{$word}%")->orWhereLike('code', "%{$word}%"))
            ->orWhereHas('size', fn (Builder $query) => $query->whereLike('name', $word)->orWhere('barcode', $word)));
    }

    // ---- Figures --------------------------------------------------------

    /** @return Builder<SaleReturn> */
    private function visibleReturns(User $user): Builder
    {
        return SaleReturn::whereHas('sale', fn (Builder $query) => $query->visibleTo($user));
    }

    /**
     * What these bills are worth now, after everything that was brought back from them.
     *
     * @param  Builder<Sale>  $sales
     */
    private function net(Builder $sales): int
    {
        $sales = $sales->clone()->where('status', '!=', 'cancelled');
        $returns = SaleReturn::whereIn('sale_id', $sales->clone()->select('id'));

        return (int) $sales->sum('total') + (int) $returns->clone()->sum('issued_value') - (int) $returns->sum('returned_value');
    }

    /**
     * What was sold since that day. Like in the reports, what comes back is taken
     * off the day it comes back, not the day of its bill.
     */
    private function sold(User $user, int $days): int
    {
        $since = today()->subDays($days);
        $returns = $this->visibleReturns($user)->where('created_at', '>=', $since);

        return (int) Sale::visibleTo($user)->where('status', '!=', 'cancelled')->where('created_at', '>=', $since)->sum('total')
            + (int) $returns->clone()->sum('issued_value') - (int) $returns->sum('returned_value');
    }

    /** @return array<string, int> */
    private function summary(User $user): array
    {
        $since = fn (int $days) => Sale::visibleTo($user)->where('status', '!=', 'cancelled')->where('created_at', '>=', today()->subDays($days));
        $month = fn (string $type) => $this->visibleReturns($user)->where('type', $type)->where('created_at', '>=', today()->subDays(29));

        return [
            'today' => $this->sold($user, 0),
            'today_count' => $since(0)->count(),
            'week' => $this->sold($user, 6),
            'week_count' => $since(6)->count(),
            'refunds' => (int) $month('return')->sum('returned_value'),
            'returns_count' => $month('return')->count(),
            'exchanges_count' => $month('exchange')->count(),
        ];
    }

    private static function netOf(Sale $sale): int
    {
        return $sale->status === 'cancelled' ? 0 : $sale->total + $sale->returns->sum(fn (SaleReturn $return) => $return->difference());
    }

    // ---- Rows -----------------------------------------------------------

    /** @return array<string, mixed> */
    private function row(Sale $sale, User $viewer): array
    {
        $payment = $sale->payments->first();
        $returned = $sale->returns->flatMap->items->groupBy('sale_item_id')->map->sum('quantity');
        $exchanges = $sale->returns->keyBy('id');

        return [
            'id' => $sale->id,
            'invoice' => $sale->reference(),
            'created_at' => $sale->created_at->toIso8601String(),
            'cashier' => $sale->user->name,
            'price_list' => $sale->price_list,
            'items' => $sale->allItems->sortBy('id')->values()->map(fn (SaleItem $item) => [
                'id' => $item->id,
                'product_id' => $item->product_id,
                'name' => $item->size->fullName(),
                'qty' => $item->quantity,
                'price' => $item->price,
                'list_price' => $item->list_price,
                'returned' => (int) ($returned[$item->id] ?? 0),
                'exchange' => $item->sale_return_id ? $exchanges[$item->sale_return_id]->reference() : null,
            ])->all(),
            'subtotal' => $sale->subtotal,
            'discount' => $sale->discount,
            'total' => $sale->total,
            'net' => self::netOf($sale),
            'account' => $payment->account,
            'received' => $payment->received,
            'change' => $payment->received - $payment->amount,
            'status' => $sale->status,
            'returns' => $sale->returns->sortByDesc('id')->values()->map(self::returnRow(...))->all(),
            'cancelled' => $sale->cancelled_at ? [
                'at' => $sale->cancelled_at->toIso8601String(),
                'by' => $sale->canceller->name,
                'reason' => $sale->cancel_reason,
            ] : null,
            'can_cancel' => $sale->canCancel($viewer),
            'too_old' => ! $sale->canTakeBack($viewer),
        ];
    }

    /** @return array<string, mixed> */
    private static function returnRow(SaleReturn $return): array
    {
        return [
            'id' => $return->id,
            'reference' => $return->reference(),
            'type' => $return->type,
            'sale_id' => $return->sale_id,
            'invoice' => $return->sale->reference(),
            'created_at' => $return->created_at->toIso8601String(),
            'reason' => $return->reason,
            'damaged' => $return->damaged,
            'items' => $return->items->map(fn ($item) => ['name' => $item->saleItem->size->fullName(), 'qty' => $item->quantity])->all(),
            'issued' => $return->issued->map(fn (SaleItem $item) => ['name' => $item->size->fullName(), 'qty' => $item->quantity])->all(),
            'returned_value' => $return->returned_value,
            'issued_value' => $return->issued_value,
            'difference' => $return->difference(),
            'account' => $return->payment?->account,
            'user' => $return->user->name,
        ];
    }
}
