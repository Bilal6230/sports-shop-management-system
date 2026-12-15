<?php

namespace App\Http\Controllers;

use App\Demo\DemoCash;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public const SECTIONS = [
        'shop' => ['Shop profile', 'store', 'Name, address and logo.'],
        'receipt' => ['Invoice & receipt', 'receipt-text', 'Paper, numbering, footer.'],
        'sales' => ['Sales rules', 'badge-percent', 'Discounts and returns.'],
        'payments' => ['Payment accounts', 'wallet', 'Cash, bank and wallets.'],
        'account' => ['My account', 'user', 'Name and password.'],
    ];

    public function __invoke(Request $request): View
    {
        $settings = [
            'shop' => [
                'name' => config('shop.name'),
                'tagline' => 'Cricket, football & fitness gear',
                'address' => config('shop.address'),
                'phone' => config('shop.phone'),
                'email' => '',
                'ntn' => '',
                'logo' => null,
            ],
            'receipt' => [
                'paper' => '80mm',
                'prefix' => 'INV-',
                'next_number' => 1288,
                'show_logo' => true,
                'show_cashier' => true,
                'show_address' => true,
                'footer' => config('shop.invoice_footer'),
                'auto_print' => true,
            ],
            'sales' => [
                'max_discount' => 10,
                'allow_wholesale' => true,
                'return_days' => 7,
                'allow_negative_stock' => false,
                'low_stock_default' => 5,
            ],
            'payments' => collect(DemoCash::ACCOUNTS)->map(fn ($meta, $key) => [
                'label' => $meta['label'],
                'icon' => $meta['icon'],
                'enabled' => true,
                'opening' => DemoCash::opening()[$key],
                'details' => match ($key) {
                    'Bank' => 'Meezan Bank · 0123 4567 8901',
                    'JazzCash' => '0300 1234567',
                    'Easypaisa' => '0300 1234567',
                    default => '',
                },
                'locked' => $key === 'Cash',
            ])->all(),
            'account' => ['name' => 'Shop Owner', 'username' => 'owner'],
        ];

        return view('pages.settings.index', [
            'settings' => $settings,
            'sections' => self::SECTIONS,
            'section' => array_key_exists($request->query('section', ''), self::SECTIONS) ? $request->query('section') : 'shop',
        ]);
    }
}
