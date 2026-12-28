<?php

namespace App\Http\Controllers;

use App\Support\Period;
use App\Support\Reports;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReportController extends Controller
{
    /** Report types, grouped as they appear in the report picker. */
    public const REPORTS = [
        'Sales' => [
            'sales' => ['Sales', 'chart-column', 'Sales, discounts, returns and profit by day, week or month.'],
            'profit' => ['Profit & loss', 'circle-dollar-sign', 'Net sales less cost of goods, damaged stock and expenses.'],
        ],
        'Stock' => [
            'stock' => ['Stock', 'boxes', 'Units in and out, damaged and lost, and current stock per product.'],
            'valuation' => ['Stock valuation', 'coins', 'What your stock is worth at cost and at retail, by category.'],
        ],
        'Spending' => [
            'purchases' => ['Purchases', 'truck', 'What you bought and from whom, with the bilti and what was paid.'],
            'expenses' => ['Expenses', 'wallet', 'Spending by category with every expense listed.'],
        ],
        'Products' => [
            'best' => ['Best sellers', 'trending-up', 'Products that sold the most, by units, revenue or profit.'],
            'slow' => ['Slow sellers', 'trending-down', 'Products in stock that sold little or nothing, and the cash tied up in them.'],
        ],
    ];

    public function index(Request $request): View
    {
        return view('pages.reports.index', [
            'reports' => self::REPORTS,
            'report' => in_array($request->query('report'), $this->types(), true) ? $request->query('report') : 'sales',
            'periods' => Period::LABELS,
        ]);
    }

    /** One report, worked out from the records of this moment. */
    public function show(Request $request): JsonResponse
    {
        $data = $request->validate([
            'report' => ['required', Rule::in($this->types())],
            'period' => ['required', Rule::in(array_keys(Period::LABELS))],
            'from' => ['nullable', 'required_if:period,custom', 'date_format:Y-m-d', 'after_or_equal:2000-01-01'],
            'to' => ['nullable', 'required_if:period,custom', 'date_format:Y-m-d', 'after_or_equal:2000-01-01'],
            'group' => ['nullable', Rule::in(['day', 'week', 'month'])],
            'rank' => ['nullable', Rule::in(['units', 'revenue', 'profit'])],
        ], ['required_if' => 'Choose both dates.', 'after_or_equal' => 'Choose a date after 2000.']);

        $period = Period::named($data['period'], $data['from'] ?? null, $data['to'] ?? null);
        $reports = new Reports($period, $data['group'] ?? 'day', $data['rank'] ?? 'units');

        return response()->json([
            ...$reports->{$data['report']}(),
            'range' => $period->label(),
            'dates' => $period->dates(),
        ]);
    }

    /** @return list<string> */
    private function types(): array
    {
        return array_keys(array_merge(...array_values(self::REPORTS)));
    }
}
