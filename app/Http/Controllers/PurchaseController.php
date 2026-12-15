<?php

namespace App\Http\Controllers;

use App\Demo\DemoCash;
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
            'balances' => array_intersect_key(DemoCash::balances(), array_flip(DemoPurchases::ACCOUNTS)),
        ]);
    }
}
