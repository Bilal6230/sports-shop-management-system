<?php

namespace App\Http\Controllers;

use App\Models\FormToken;
use App\Models\ProductSize;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Models\SupplierReturn;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PurchaseController extends Controller
{
    public function index(Request $request): View
    {
        return view('pages.purchases.index', [
            ...self::data(),
            'tab' => $request->query('tab') === 'parties' ? 'parties' : 'purchases',
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'supplier' => ['required', 'string', 'max:100'],
            'supplier_invoice' => ['nullable', 'string', 'max:50'],
            'received_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'items' => ['required', 'array', 'list', 'min:1', 'max:200'],
            'items.*.size_id' => ['required', 'integer', 'distinct', Rule::exists('product_sizes', 'id')->where('is_active', true)],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'items.*.unit_cost' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:9999999'],
            'bilti' => ['nullable', 'integer', 'min:0', 'max:9999999'],
            'bilti_number' => ['nullable', 'string', 'max:50'],
            'bilti_paid_from' => [Rule::requiredIf($request->integer('bilti') > 0), 'nullable', Rule::in([...SupplierPayment::ACCOUNTS, Purchase::PARTY])],
            'paid' => ['required', 'integer', 'min:0'],
            'paid_from' => [Rule::requiredIf($request->integer('paid') > 0), 'nullable', Rule::in(SupplierPayment::ACCOUNTS)],
            'note' => ['nullable', 'string', 'max:255'],
        ], [
            'supplier.required' => 'Enter the party’s name.',
            'items.*.size_id.exists' => 'One of these products was changed by someone else. Reload the page and try again.',
            'received_on.before_or_equal' => 'The date can’t be in the future.',
        ]);

        $id = FormToken::once($request, function () use ($request, $data) {
            $this->refuseSameBill($data['supplier'], $data['supplier_invoice'] ?? null);

            return Purchase::record($request->user(), $data)->id;
        });

        return self::changed(['saved_id' => $id]);
    }

    public function cancel(Request $request, Purchase $purchase): JsonResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']], ['reason.required' => 'Write why you are cancelling it.']);
        $purchase->cancel($request->user(), $data['reason']);

        return self::changed();
    }

    /** Send goods from a purchase back to the party. */
    public function storeReturn(Request $request, Purchase $purchase): JsonResponse
    {
        $data = $request->validate([
            'returned_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today', 'after_or_equal:'.$purchase->received_on->toDateString()],
            'refund_to' => ['present', 'nullable', Rule::in(SupplierPayment::ACCOUNTS)],
            'note' => ['nullable', 'string', 'max:255'],
            'items' => ['required', 'array', 'list', 'min:1'],
            'items.*.id' => ['required', 'integer', 'distinct'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ], [
            'returned_on.before_or_equal' => 'The date can’t be in the future.',
            'returned_on.after_or_equal' => 'The date is before the goods arrived.',
        ]);

        FormToken::once($request, fn () => SupplierReturn::record($request->user(), $purchase, $data)->id);

        return self::changed();
    }

    public function cancelReturn(Request $request, SupplierReturn $return): JsonResponse
    {
        $return->cancel($request->user());

        return self::changed();
    }

    /**
     * After a change the page swaps in the fresh lists.
     *
     * @param  array<string, mixed>  $extra
     */
    public static function changed(array $extra = []): JsonResponse
    {
        return response()->json([...self::data(), ...$extra]);
    }

    /** The same bill typed in twice would double the stock and the khata. */
    private function refuseSameBill(string $supplier, ?string $invoice): void
    {
        if (blank($invoice)) {
            return;
        }

        $same = Purchase::whereNull('cancelled_at')
            ->whereRaw('LOWER(supplier_invoice) = ?', [mb_strtolower($invoice)])
            ->whereHas('supplier', fn ($query) => $query->whereRaw('LOWER(name) = ?', [mb_strtolower(trim($supplier))]))
            ->first();

        if ($same) {
            throw ValidationException::withMessages(['supplier_invoice' => "This bill is already saved as {$same->reference()}."]);
        }
    }

    /** @return array{purchases: array<mixed>, products: array<mixed>, suppliers: array<mixed>} */
    private static function data(): array
    {
        // The party's last price for each product, to start a new line with.
        $lastCosts = PurchaseItem::whereIn('id', PurchaseItem::live()->selectRaw('MAX(id)')->groupBy('product_id'))->pluck('unit_cost', 'product_id');

        return [
            'purchases' => Purchase::with([
                'supplier', 'user', 'payments', 'returns.refund', 'returns.items.purchaseItem.size.product',
                'items' => fn ($query) => $query->withReturned()->with('size.product')->orderBy('id'),
            ])->latest('received_on')->latest('id')->get()->map(self::purchaseRow(...))->all(),
            'products' => ProductSize::with('product')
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
                    'last_cost' => (float) ($lastCosts[$size->product_id] ?? $size->product->average_cost),
                    'retail_price' => $size->product->retail_price,
                ])->all(),
            'suppliers' => Supplier::withTotals()->withExists(['purchases', 'payments'])->withMax(['purchases' => fn ($query) => $query->whereNull('cancelled_at')], 'received_on')->orderBy('name')->get()->map(fn (Supplier $supplier) => [
                ...$supplier->only(['id', 'name', 'phone', 'address', 'opening_balance']),
                'billed' => (int) $supplier->billed,
                'balance' => $supplier->balance(),
                'last_purchase' => $supplier->purchases_max_received_on ? substr($supplier->purchases_max_received_on, 0, 10).'T00:00:00' : null,
                'is_used' => $supplier->purchases_exists || $supplier->payments_exists,
            ])->all(),
        ];
    }

    /** @return array<string, mixed> */
    private static function purchaseRow(Purchase $purchase): array
    {
        $payment = $purchase->payments->firstWhere('cancelled_at', null);

        return [
            'id' => $purchase->id,
            'reference' => $purchase->reference(),
            'supplier_id' => $purchase->supplier_id,
            'supplier' => $purchase->supplier->name,
            'supplier_invoice' => $purchase->supplier_invoice,
            'date' => $purchase->received_on->format('Y-m-d\T00:00:00'),
            'goods_total' => $purchase->goods_total,
            'bilti' => $purchase->bilti,
            'bilti_number' => $purchase->bilti_number,
            'bilti_paid_from' => $purchase->bilti_paid_from,
            'total' => $purchase->goods_total + $purchase->bilti,
            'bill_total' => $purchase->bill_total,
            'paid' => $payment->amount ?? 0,
            'paid_from' => $payment?->account,
            'user' => $purchase->user->name,
            'note' => $purchase->note,
            'cancelled' => $purchase->cancelled_at !== null,
            'cancel_reason' => $purchase->cancel_reason,
            'items' => $purchase->items->map(fn (PurchaseItem $item) => [
                'id' => $item->id,
                'name' => $item->size->fullName(),
                'code' => $item->size->product->code,
                'quantity' => $item->quantity,
                'returned' => (int) $item->returned,
                'stock' => $item->size->stock,
                'unit_cost' => $item->unit_cost,
                'landed_cost' => $item->landedCost(),
            ])->all(),
            'returns' => $purchase->returns->whereNull('cancelled_at')->values()->map(fn (SupplierReturn $return) => [
                'id' => $return->id,
                'reference' => $return->reference(),
                'date' => $return->returned_on->format('Y-m-d\T00:00:00'),
                'total' => $return->total,
                'refund_to' => $return->refund?->account,
                'note' => $return->note,
                'items' => $return->items->map(fn ($item) => $item->quantity.' × '.$item->purchaseItem->size->fullName())->all(),
            ])->all(),
        ];
    }
}
