<?php

namespace App\Http\Controllers;

use App\Demo\DemoCash;
use App\Demo\DemoExpenses;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    public function __invoke(Request $request): View
    {
        return view('pages.expenses.index', [
            'expenses' => DemoExpenses::all(),
            'categories' => DemoExpenses::categories(),
            'balances' => DemoCash::balances(),
            'tab' => $request->query('tab') === 'categories' ? 'categories' : 'expenses',
        ]);
    }
}
