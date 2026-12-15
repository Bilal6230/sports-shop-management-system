<?php

namespace App\Http\Controllers;

use App\Demo\DemoProducts;
use App\Demo\DemoPurchases;
use Illuminate\View\View;

class PurchaseController extends Controller
{
    public function __invoke(): View
    {
        return view('pages.purchases.index', [
            'purchases' => DemoPurchases::all(),
            'products' => array_values(array_filter(DemoProducts::all(), fn ($p) => $p['is_active'])),
            'suppliers' => DemoPurchases::SUPPLIERS,
            // Opening balances shown on the payment choice (Cash Management arrives in A6).
            'balances' => ['Cash' => 86450, 'Bank' => 291700],
        ]);
    }
}
