<?php

namespace App\Http\Controllers;

use App\Demo\DemoStaff;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StaffController extends Controller
{
    private const TABS = ['accounts', 'roles', 'activity'];

    public function __invoke(Request $request): View
    {
        return view('pages.staff.index', [
            'staff' => DemoStaff::all(),
            'roles' => DemoStaff::roles(),
            'permissions' => DemoStaff::PERMISSIONS,
            'activity' => DemoStaff::activity(),
            'tab' => in_array($request->query('tab'), self::TABS, true) ? $request->query('tab') : 'accounts',
        ]);
    }
}
