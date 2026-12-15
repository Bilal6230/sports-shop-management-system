<?php

namespace App\Http\Controllers;

use App\Demo\DemoInventory;
use App\Demo\DemoProducts;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function __invoke(Request $request): View
    {
        return view('pages.inventory.index', [
            'products' => DemoProducts::all(),
            'categories' => DemoProducts::categories(),
            'movements' => DemoInventory::movements(),
            'types' => DemoInventory::TYPES,
            'tab' => $request->query('tab') === 'movements' ? 'movements' : 'stock',
            'stockFilter' => in_array($request->query('stock'), ['low', 'out'], true) ? $request->query('stock') : '',
        ]);
    }
}
