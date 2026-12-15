<?php

namespace App\Http\Controllers;

use App\Demo\DemoProducts;
use App\Demo\DemoSales;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SalesController extends Controller
{
    public function __invoke(Request $request): View
    {
        return view('pages.sales.index', [
            'sales' => DemoSales::sales(),
            'returns' => DemoSales::returns(),
            'exchanges' => DemoSales::exchanges(),
            'products' => array_values(array_filter(DemoProducts::all(), fn ($p) => $p['is_active'])),
            'methods' => DemoSales::PAYMENT_METHODS,
            'tab' => in_array($request->query('tab'), ['returns', 'exchanges'], true) ? $request->query('tab') : 'sales',
        ]);
    }
}
