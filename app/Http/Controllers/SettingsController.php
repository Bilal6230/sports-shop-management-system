<?php

namespace App\Http\Controllers;

use App\Models\CashAccount;
use App\Support\Device;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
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
        $user = $request->user();
        $account = ['account' => ['name' => $user->name, 'username' => $user->username]];

        // Everyone has My account; the shop's settings need permission.
        $settings = $user->hasPermission('settings.manage') ? [...$this->shopSettings(), ...$account] : $account;
        $sections = array_intersect_key(self::SECTIONS, $settings);

        return view('pages.settings.index', [
            'settings' => $settings,
            'sections' => $sections,
            'section' => array_key_exists($request->query('section', ''), $sections) ? $request->query('section') : array_key_first($sections),
            'devices' => $this->devices($request),
        ]);
    }

    /**
     * Where this person is signed in, this device first. Only the database
     * session driver can list the others.
     *
     * @return list<array{name: string, current: bool, last_active_at: string}>
     */
    private function devices(Request $request): array
    {
        $current = ['name' => Device::describe($request->userAgent()), 'current' => true, 'last_active_at' => now()->toIso8601String()];

        if (config('session.driver') !== 'database') {
            return [$current];
        }

        $others = DB::table(config('session.table'))
            ->where('user_id', $request->user()->id)
            ->where('id', '!=', $request->session()->getId())
            ->where('last_activity', '>=', now()->subMinutes((int) config('session.lifetime'))->timestamp)
            ->orderByDesc('last_activity')
            ->get(['user_agent', 'last_activity'])
            ->map(fn ($session) => [
                'name' => Device::describe($session->user_agent),
                'current' => false,
                'last_active_at' => Carbon::createFromTimestamp($session->last_activity)->toIso8601String(),
            ]);

        return [$current, ...$others];
    }

    /**
     * Demo values until the settings table exists, except the starting balances.
     *
     * @return array<string, array<string, mixed>>
     */
    private function shopSettings(): array
    {
        $openings = CashAccount::openings();

        return [
            'shop' => [
                'name' => config('shop.name'),
                'tagline' => 'Cricket, football & fitness gear',
                'address' => config('shop.address'),
                'phone' => config('shop.phone'),
                'email' => '',
                'ntn' => '',
                'logo' => asset(config('shop.logo')),
                'logo_receipt' => asset(config('shop.logo_receipt')),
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
            'payments' => collect(CashAccount::ALL)->map(fn ($meta, $key) => [
                'label' => $meta['label'],
                'icon' => $meta['icon'],
                'enabled' => true,
                'opening' => $openings[$key],
                'details' => match ($key) {
                    'Bank' => 'Meezan Bank · 0123 4567 8901',
                    'JazzCash' => '0300 1234567',
                    'Easypaisa' => '0300 1234567',
                    default => '',
                },
                'locked' => $key === 'Cash',
            ])->all(),
        ];
    }
}
