<?php

namespace App\Http\Controllers;

use App\Demo\DemoProducts;
use Illuminate\View\View;

class PosController extends Controller
{
    public function __invoke(): View
    {
        return view('pages.pos', [
            // Deactivated products can't be sold.
            'products' => array_values(array_filter(DemoProducts::all(), fn ($p) => $p['is_active'])),
            'categories' => DemoProducts::categories(),
            'nextInvoice' => 'INV-01288',
        ]);
    }
}
