<?php

namespace App\Http\Controllers;

use App\Demo\DemoProducts;
use Illuminate\View\View;

class PosController extends Controller
{
    public function __invoke(): View
    {
        return view('pages.pos', [
            'products' => DemoProducts::all(),
            'categories' => DemoProducts::categories(),
            'nextInvoice' => 'INV-01288',
        ]);
    }
}
