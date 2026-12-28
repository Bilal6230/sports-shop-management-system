<?php

namespace App\Http\Controllers;

use App\Http\Requests\SettingsRequest;
use App\Models\CashAccount;
use App\Models\Role;
use App\Support\Device;
use App\Support\ShopSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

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
            'limitedRoles' => Role::where('is_locked', false)->get()->filter(fn (Role $role) => $role->allows('pos.sell') && ! $role->allows('pos.discount'))->pluck('name')->all(),
            'originalLogo' => ['logo' => asset(config('shop.logo')), 'logo_receipt' => asset(config('shop.logo_receipt'))],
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

    /** Save the sections that changed. */
    public function update(SettingsRequest $request, ShopSettings $settings): JsonResponse
    {
        $changes = $request->changes();
        $oldLogo = $newLogo = $settings->get('shop.logo');

        if ($request->has('logo')) {
            $newLogo = $request->filled('logo') ? $settings->storeLogo(...$request->logo()) : null;
            $changes['shop']['logo'] = $newLogo;
        }

        try {
            $settings->save($request->user(), $changes, $request->nextInvoice());
        } catch (Throwable $e) {
            $settings->deleteLogo($newLogo === $oldLogo ? null : $newLogo);
            throw $e;
        }
        $settings->deleteLogo($newLogo === $oldLogo ? null : $oldLogo);

        return response()->json(['settings' => $this->shopSettings()]);
    }

    /** The uploaded logo. The sign-in screen shows it too, so it's open to everyone. */
    public function logo(string $file): StreamedResponse
    {
        $path = ShopSettings::logoPath($file);
        abort_unless(Storage::disk('local')->exists($path), 404);

        // A new logo gets a new name, so browsers can keep this one.
        return Storage::disk('local')->response($path, headers: ['Cache-Control' => 'public, max-age=31536000, immutable', 'X-Content-Type-Options' => 'nosniff']);
    }

    /** @return array<string, array<string, mixed>> */
    private function shopSettings(): array
    {
        $settings = app(ShopSettings::class);
        $values = $settings->all();
        $openings = CashAccount::openings();

        return [
            'shop' => [
                ...$values['shop'],
                'logo' => $settings->logoUrl(),
                'logo_receipt' => $settings->receiptLogoUrl(),
                'logo_small' => $settings->smallLogoUrl(),
                'logo_uploaded' => $values['shop']['logo'] !== null,
            ],
            'receipt' => [...$values['receipt'], 'next_number' => $settings->nextInvoice()],
            'sales' => $values['sales'],
            'payments' => collect(CashAccount::ALL)->map(fn ($meta, $key) => [
                'label' => $meta['label'],
                'icon' => $meta['icon'],
                'enabled' => true,
                'details' => '',
                ...$values['payments'][$key] ?? [],
                'opening' => $openings[$key],
                'locked' => $key === 'Cash',
            ])->all(),
        ];
    }
}
