<?php

namespace App\Http\Controllers;

use App\Demo\DemoCash;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CashController extends Controller
{
    public function __invoke(Request $request): View
    {
        $accounts = DemoCash::ACCOUNTS;

        return view('pages.cash.index', [
            'transactions' => DemoCash::transactions(),
            'balances' => DemoCash::balances(),
            'opening' => DemoCash::opening(),
            'accounts' => $accounts,
            'since' => DemoCash::start()->toIso8601String(),
            'account' => array_key_exists($request->query('account', ''), $accounts) ? $request->query('account') : '',
        ]);
    }
}
