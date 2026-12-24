<?php

namespace App\Http\Controllers;

use App\Demo\DemoProducts;
use App\Demo\DemoSales;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class SalesController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $sales = $this->visibleSales($user);
        $products = collect(DemoProducts::all())->where('is_active', true)->values();

        if (! $user->hasPermission('pos.margin')) {
            $sales = $sales->map(fn ($sale) => [
                ...Arr::except($sale, 'cost'),
                'items' => array_map(fn ($item) => Arr::except($item, 'cost'), $sale['items']),
            ]);
            $products = $products->map(fn ($product) => Arr::except($product, 'purchase_price'));
        }

        $saleIds = $sales->pluck('id');

        return view('pages.sales.index', [
            'sales' => $sales->all(),
            'returns' => collect(DemoSales::returns())->whereIn('sale_id', $saleIds)->values()->all(),
            'exchanges' => collect(DemoSales::exchanges())->whereIn('sale_id', $saleIds)->values()->all(),
            'products' => $products->all(),
            'methods' => DemoSales::PAYMENT_METHODS,
            'tab' => in_array($request->query('tab'), ['returns', 'exchanges'], true) ? $request->query('tab') : 'sales',
        ]);
    }

    /**
     * Demo sales carry a cashier's name; the real ones will have a user id.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function visibleSales(User $user): Collection
    {
        $sales = collect(DemoSales::sales());

        return $user->hasPermission('sales.view') ? $sales : $sales->where('cashier', $user->name)->values();
    }
}
