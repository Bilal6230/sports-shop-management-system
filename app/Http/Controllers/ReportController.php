<?php

namespace App\Http\Controllers;

use App\Demo\DemoExpenses;
use App\Demo\DemoInventory;
use App\Demo\DemoProducts;
use App\Demo\DemoPurchases;
use App\Demo\DemoSales;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    /** Report types, grouped as they appear in the report picker. */
    public const REPORTS = [
        'Sales' => [
            'sales' => ['Sales', 'chart-column', 'Sales, discounts, returns and profit by day, week or month.'],
            'profit' => ['Profit & loss', 'circle-dollar-sign', 'Net sales less cost of goods and expenses.'],
        ],
        'Stock' => [
            'stock' => ['Stock', 'boxes', 'Units in and out, damaged and lost, and current stock per product.'],
            'valuation' => ['Stock valuation', 'coins', 'What your stock is worth at cost and at retail, by category.'],
        ],
        'Spending' => [
            'purchases' => ['Purchases', 'truck', 'What you bought, from whom, and how you paid.'],
            'expenses' => ['Expenses', 'wallet', 'Spending by category with every expense listed.'],
        ],
        'Products' => [
            'best' => ['Best sellers', 'trending-up', 'Products that sold the most, by units, revenue or profit.'],
            'slow' => ['Slow sellers', 'trending-down', 'Products that sold little or nothing, and the cash tied up in them.'],
        ],
    ];

    public function __invoke(Request $request): View
    {
        $types = collect(self::REPORTS)->flatMap(fn ($group) => $group)->keys();

        return view('pages.reports.index', [
            'reports' => self::REPORTS,
            'report' => $types->contains($request->query('report')) ? $request->query('report') : 'sales',
            'data' => [
                'sales' => DemoSales::sales(),
                'returns' => DemoSales::returns(),
                'exchanges' => DemoSales::exchanges(),
                'products' => DemoProducts::all(),
                'categories' => DemoProducts::categories(),
                'purchases' => DemoPurchases::all(),
                'expenses' => DemoExpenses::all(),
                'expenseCategories' => DemoExpenses::categories(),
                'movements' => DemoInventory::movements(),
            ],
        ]);
    }
}
