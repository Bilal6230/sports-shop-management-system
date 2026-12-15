<?php

namespace App\Demo;

use Illuminate\Support\Carbon;

/**
 * Dummy dashboard figures for the frontend prototype.
 * Amounts are whole rupees.
 */
class DemoDashboard
{
    /** @return array<string, mixed> */
    public static function data(): array
    {
        $products = collect(DemoProducts::all());

        $trend = collect([
            [41200, 9100], [38500, 8200], [52300, 11900], [47800, 10400], [36100, 7600], [61900, 14300], [72400, 16800],
            [44300, 9800], [39900, 8700], [55100, 12500], [49600, 11100], [42800, 9300], [66200, 15200], [58700, 13400],
        ])->values()->map(fn ($pair, $i) => [
            'date' => Carbon::today()->subDays(13 - $i)->format('Y-m-d'),
            'label' => Carbon::today()->subDays(13 - $i)->format('D j'),
            'sales' => $pair[0],
            'profit' => $pair[1],
        ]);

        $today = $trend->last();

        return [
            'today' => [
                'sales' => $today['sales'],
                'sales_change' => 11.2,
                'profit' => $today['profit'],
                'profit_change' => 8.4,
                'expenses' => 3400,
                'expenses_change' => -22.5,
                'invoices' => 27,
            ],
            'stock' => [
                'products' => $products->count(),
                'units' => $products->sum('stock'),
                'value' => $products->sum(fn ($p) => $p['stock'] * $p['purchase_price']),
                'low' => $products->where('status', 'low')->count(),
                'out' => $products->where('status', 'out')->count(),
            ],
            'cash' => [
                'total' => 412650,
                'accounts' => [
                    ['name' => 'Shop cash', 'icon' => 'banknote', 'amount' => 86450],
                    ['name' => 'Bank', 'icon' => 'landmark', 'amount' => 291700],
                    ['name' => 'JazzCash', 'icon' => 'smartphone', 'amount' => 21300],
                    ['name' => 'Easypaisa', 'icon' => 'smartphone', 'amount' => 13200],
                ],
            ],
            'trend' => $trend->all(),
            'low_stock' => $products->whereIn('status', ['low', 'out'])->sortBy('stock')->take(6)->values()->all(),
            'best_sellers' => [
                ['name' => 'Hard Ball (Leather, 156 g)', 'category' => 'Cricket', 'units' => 84, 'revenue' => 79800],
                ['name' => 'Dri-Fit Training Shirt', 'category' => 'Sportswear', 'units' => 41, 'revenue' => 114800],
                ['name' => 'Feather Shuttlecocks (12)', 'category' => 'Badminton', 'units' => 38, 'revenue' => 91200],
                ['name' => 'Kashmir Willow Cricket Bat', 'category' => 'Cricket', 'units' => 22, 'revenue' => 77000],
                ['name' => 'Match Football Size 5', 'category' => 'Football', 'units' => 19, 'revenue' => 60800],
            ],
            'recent_sales' => [
                ['invoice' => 'INV-01287', 'time' => '4:52 PM', 'items' => 3, 'payment' => 'Cash', 'cashier' => 'Ali R.', 'total' => 6150, 'status' => 'completed'],
                ['invoice' => 'INV-01286', 'time' => '4:31 PM', 'items' => 1, 'payment' => 'JazzCash', 'cashier' => 'Ali R.', 'total' => 14500, 'status' => 'completed'],
                ['invoice' => 'INV-01285', 'time' => '4:05 PM', 'items' => 5, 'payment' => 'Bank', 'cashier' => 'Sana K.', 'total' => 9870, 'status' => 'completed'],
                ['invoice' => 'INV-01284', 'time' => '3:48 PM', 'items' => 2, 'payment' => 'Cash', 'cashier' => 'Ali R.', 'total' => 3700, 'status' => 'returned'],
                ['invoice' => 'INV-01283', 'time' => '3:12 PM', 'items' => 4, 'payment' => 'Easypaisa', 'cashier' => 'Sana K.', 'total' => 7250, 'status' => 'exchanged'],
                ['invoice' => 'INV-01282', 'time' => '2:40 PM', 'items' => 1, 'payment' => 'Cash', 'cashier' => 'Ali R.', 'total' => 950, 'status' => 'completed'],
            ],
        ];
    }
}
