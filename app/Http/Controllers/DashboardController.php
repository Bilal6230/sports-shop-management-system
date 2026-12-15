<?php

namespace App\Http\Controllers;

use App\Demo\DemoDashboard;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('pages.dashboard', DemoDashboard::data());
    }
}
