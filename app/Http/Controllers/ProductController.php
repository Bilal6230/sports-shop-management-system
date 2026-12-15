<?php

namespace App\Http\Controllers;

use App\Demo\DemoProducts;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __invoke(Request $request): View
    {
        $tab = in_array($request->query('tab'), ['categories', 'brands'], true) ? $request->query('tab') : 'products';

        return view('pages.products.index', [
            'products' => DemoProducts::all(),
            'categories' => DemoProducts::categories(),
            'brands' => DemoProducts::brands(),
            'tab' => $tab,
        ]);
    }
}
