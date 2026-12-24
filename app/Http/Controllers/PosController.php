<?php

namespace App\Http\Controllers;

use App\Demo\DemoProducts;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PosController extends Controller
{
    /** Limit for staff who can't bargain down to cost, from Settings → Sales rules. */
    private const MAX_DISCOUNT_PERCENT = 10;

    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $seller = [
            'name' => $user->name,
            'role' => $user->role->name,
            'canSeeMargin' => $user->hasPermission('pos.margin'),
            'canGoToCost' => $user->hasPermission('pos.discount'),
            'canSellWholesale' => $user->hasPermission('pos.wholesale'),
            'maxDiscountPercent' => self::MAX_DISCOUNT_PERCENT,
        ];

        return view('pages.pos', [
            // Deactivated products can't be sold.
            'products' => collect(DemoProducts::all())
                ->where('is_active', true)
                ->map(fn ($product) => $this->forSeller($product, $seller))
                ->values()
                ->all(),
            'categories' => DemoProducts::categories(),
            'nextInvoice' => 'INV-01288',
            'seller' => $seller,
        ]);
    }

    /**
     * Add the lowest price this seller may agree to, and leave out the cost
     * and wholesale prices they aren't allowed to see.
     *
     * @param  array<string, mixed>  $product
     * @param  array<string, mixed>  $seller
     * @return array<string, mixed>
     */
    private function forSeller(array $product, array $seller): array
    {
        $cost = $product['purchase_price'];
        $floor = fn (int $price) => $seller['canGoToCost']
            ? $cost
            : max($cost, (int) ceil($price * (100 - $seller['maxDiscountPercent']) / 100));

        $product['floor'] = ['retail' => $floor($product['retail_price'])];

        if ($seller['canSellWholesale']) {
            $product['floor']['wholesale'] = $floor($product['wholesale_price']);
        } else {
            unset($product['wholesale_price']);
        }

        if (! $seller['canSeeMargin']) {
            unset($product['purchase_price']);
        }

        return $product;
    }
}
