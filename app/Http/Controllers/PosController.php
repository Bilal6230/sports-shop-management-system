<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductSize;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SalePayment;
use App\Models\User;
use App\Support\ShopSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PosController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('pages.pos', [
            ...$this->state($user),
            'categories' => Category::orderBy('id')->get(['id', 'name', 'icon', 'tone'])->toArray(),
            'paper' => setting('receipt.paper'),
            'autoPrint' => setting('receipt.auto_print'),
        ]);
    }

    /** The current prices, stock and sales rules, for a POS that has been open for a while. */
    public function products(Request $request): JsonResponse
    {
        return response()->json($this->state($request->user()));
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'token' => ['required', 'string', 'size:32', 'alpha_num:ascii'],
            'price_list' => ['required', Rule::in(Sale::PRICE_LISTS)],
            'items' => ['required', 'array', 'list', 'min:1', 'max:200'],
            'items.*.size_id' => ['required', 'integer:strict', 'distinct', Rule::exists('product_sizes', 'id')],
            'items.*.quantity' => ['required', 'integer:strict', 'min:1', 'max:100000'],
            'items.*.list_price' => ['required', 'integer:strict', 'min:0'],
            'items.*.price' => ['required', 'integer:strict', 'min:0'],
            'discount' => ['required', 'integer:strict', 'min:0'],
            'account' => ['required', Rule::in(SalePayment::ACCOUNTS)],
            'received' => ['nullable', 'required_if:account,Cash', 'integer:strict', 'min:0', 'max:999999999'],
        ], ['received.required_if' => 'Enter the cash received.']);

        abort_if($data['price_list'] === 'wholesale' && ! $user->hasPermission('pos.wholesale'), 403);

        $sale = Sale::record($user, $data);

        return response()->json(['sale' => $this->receipt($sale), ...$this->state($user)]);
    }

    /**
     * Everything on the POS that can change while it's open.
     *
     * @return array<string, mixed>
     */
    private function state(User $user): array
    {
        return [
            'products' => $this->catalogue($user),
            'accounts' => app(ShopSettings::class)->openAccounts(),
            'seller' => [
                'canSeeMargin' => $user->hasPermission('pos.margin'),
                'canGoToCost' => $user->hasPermission('pos.discount'),
                'canSellWholesale' => $user->hasPermission('pos.wholesale') && setting('sales.allow_wholesale'),
                'canOversell' => setting('sales.allow_negative_stock'),
                'maxDiscountPercent' => setting('sales.max_discount'),
            ],
        ];
    }

    /**
     * What the receipt shows.
     *
     * @return array<string, mixed>
     */
    private function receipt(Sale $sale): array
    {
        $sale->load(['user', 'payments', 'items.size.product']);
        $payment = $sale->payments->first();

        return [
            'invoice' => $sale->reference(),
            'date' => $sale->created_at->toIso8601String(),
            'cashier' => $sale->user->name,
            'lines' => $sale->items->map(fn (SaleItem $item) => [
                'id' => $item->id,
                'name' => $item->size->fullName(),
                'qty' => $item->quantity,
                'price' => $item->price,
                'listPrice' => $item->list_price,
                'total' => $item->quantity * $item->price,
            ])->all(),
            'subtotal' => $sale->subtotal,
            'discount' => $sale->discount,
            'total' => $sale->total,
            'account' => $payment->account,
            'received' => $payment->received,
            'change' => $payment->received - $payment->amount,
        ];
    }

    /**
     * Everything on sale, with the lowest prices this seller may agree to.
     * Costs and wholesale prices they aren't allowed to see are left out.
     *
     * @return list<array<string, mixed>>
     */
    private function catalogue(User $seller): array
    {
        return Product::with(['category', 'brand', 'sizes'])
            ->where('is_active', true)
            ->whereHas('sizes')
            ->orderBy('id')
            ->get()
            ->map(fn (Product $product) => [
                'id' => $product->id,
                'code' => $product->code,
                'name' => $product->name,
                'category_id' => $product->category_id,
                'icon' => $product->category->icon,
                'tone' => $product->category->tone,
                'brand' => $product->brand->name ?? '',
                'min_stock' => $product->min_stock,
                'retail_price' => $product->retail_price,
                'floor' => ['retail' => $product->floorPrice($seller, $product->retail_price)],
                ...($seller->hasPermission('pos.wholesale') ? [
                    'wholesale_price' => $product->wholesale_price,
                    'floor' => [
                        'retail' => $product->floorPrice($seller, $product->retail_price),
                        'wholesale' => $product->floorPrice($seller, $product->wholesale_price),
                    ],
                ] : []),
                ...($seller->hasPermission('pos.margin') ? ['purchase_price' => $product->average_cost] : []),
                'sizes' => $product->sizes->map(fn (ProductSize $size) => $size->only(['id', 'name', 'barcode', 'stock']))->all(),
            ])->all();
    }
}
