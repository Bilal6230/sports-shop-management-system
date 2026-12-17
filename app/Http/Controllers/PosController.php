<?php

namespace App\Http\Controllers;

use App\Demo\DemoProducts;
use App\Demo\DemoStaff;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PosController extends Controller
{
    /** Cashier discount limit, from Settings → Sales rules. */
    private const MAX_DISCOUNT_PERCENT = 10;

    public function __invoke(Request $request): View
    {
        $user = DemoStaff::user($request->session()->get('demo_user'));

        return view('pages.pos', [
            // Deactivated products can't be sold.
            'products' => array_values(array_filter(DemoProducts::all(), fn ($p) => $p['is_active'])),
            'categories' => DemoProducts::categories(),
            'nextInvoice' => 'INV-01288',
            // Stage B: cost prices are only sent to staff who may see them.
            'seller' => [
                'name' => $user['name'],
                'role' => $user['role_name'],
                'canSeeMargin' => in_array('pos.margin', $user['permissions'], true),
                'canGoToCost' => in_array('pos.discount', $user['permissions'], true),
                'maxDiscountPercent' => self::MAX_DISCOUNT_PERCENT,
            ],
        ]);
    }
}
