<?php

namespace App\Support;

use App\Models\Activity;
use App\Models\CashAccount;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * What the owner set on the Settings page. Read a value with setting('shop.name').
 * Anything never saved comes from `defaults` in config/shop.php.
 */
final class ShopSettings
{
    /** What the activity log calls each setting. */
    private const LABELS = [
        'shop.name' => 'Shop name',
        'shop.tagline' => 'Tagline',
        'shop.address' => 'Address',
        'shop.phone' => 'Phone',
        'shop.email' => 'Email',
        'shop.ntn' => 'NTN',
        'shop.logo' => 'Logo',
        'receipt.paper' => 'Paper size',
        'receipt.prefix' => 'Invoice prefix',
        'receipt.show_logo' => 'Print logo',
        'receipt.show_address' => 'Print address and phone',
        'receipt.show_cashier' => 'Print cashier name',
        'receipt.auto_print' => 'Print automatically',
        'receipt.footer' => 'Footer message',
        'sales.max_discount' => 'Cashier discount limit',
        'sales.allow_wholesale' => 'Wholesale prices',
        'sales.return_days' => 'Return window',
        'sales.allow_negative_stock' => 'Sell when out of stock',
        'sales.low_stock_default' => 'Default low-stock level',
    ];

    private const LOGO_FOLDER = 'logo';

    /** @var ?array<string, array<string, mixed>> */
    private ?array $values = null;

    public function get(string $key): mixed
    {
        return Arr::get($this->all(), $key);
    }

    /** @return array<string, array<string, mixed>> */
    public function all(): array
    {
        if ($this->values !== null) {
            return $this->values;
        }

        $defaults = config('shop.defaults');

        try {
            $saved = DB::table('settings')->whereIn('key', array_keys($defaults))->pluck('value', 'key');
        } catch (QueryException) {
            // The error pages need the shop's name too, also when the database is the problem.
            // No sale can go through on these values: it needs this same table for its number.
            return $defaults;
        }

        return $this->values = array_replace_recursive($defaults, $saved->map(fn (string $json) => json_decode($json, true))->all());
    }

    /**
     * Save the sections that changed, all together or not at all.
     *
     * @param  array<string, array<string, mixed>>  $changes
     * @param  ?int  $nextInvoice  Left out when it wasn't changed.
     */
    public function save(User $user, array $changes, ?int $nextInvoice = null): void
    {
        DB::transaction(function () use ($user, $changes, $nextInvoice) {
            $log = $nextInvoice === null ? [] : $this->moveInvoiceNumber($nextInvoice);
            $before = $this->all();
            $after = array_replace_recursive($before, $changes);

            foreach (array_keys($changes) as $section) {
                DB::table('settings')->upsert(
                    ['key' => $section, 'value' => json_encode($after[$section]), 'created_at' => now(), 'updated_at' => now()],
                    ['key'], ['value', 'updated_at'],
                );
            }

            $old = Arr::dot($before);
            foreach (Arr::dot($after) as $key => $value) {
                if ($value !== $old[$key]) {
                    $log[] = self::describe($key, $old[$key], $value);
                }
            }

            if ($log) {
                Activity::record($user, 'settings', 'Changed shop settings', mb_strimwidth(implode(', ', $log), 0, 250, '…'));
            }
        });

        $this->values = null;
    }

    // ---- Invoice numbers ------------------------------------------------

    public function nextInvoice(): int
    {
        return (int) DB::table('settings')->where('key', 'next_invoice')->value('value');
    }

    /**
     * Take the next number for a bill. Call it while saving the bill, because
     * other counters wait for that to finish.
     */
    public function takeInvoiceNumber(): int
    {
        $row = DB::table('settings')->where('key', 'next_invoice');
        $number = (int) $row->clone()->lockForUpdate()->value('value');
        $row->update(['value' => (string) ($number + 1), 'updated_at' => now()]);

        return $number;
    }

    /** @return list<string> */
    private function moveInvoiceNumber(int $next): array
    {
        $row = DB::table('settings')->where('key', 'next_invoice');
        $current = (int) $row->clone()->lockForUpdate()->value('value');

        if ($next < $current) {
            throw ValidationException::withMessages(['receipt.next_number' => "The next number must be {$current} or higher, so invoice numbers never repeat."]);
        }
        $row->update(['value' => (string) $next, 'updated_at' => now()]);

        return $next === $current ? [] : ["Next invoice number {$current} to {$next}"];
    }

    // ---- Payment accounts -----------------------------------------------

    /** @return list<string> The accounts customers can pay into now. Cash is always one. */
    public function openAccounts(): array
    {
        return array_values(array_filter(CashAccount::names(), fn (string $name) => $name === 'Cash' || $this->get("payments.{$name}.enabled")));
    }

    /** @return array<string, string> Where customers can send money, for the receipt. */
    public function accountDetails(): array
    {
        return array_filter(array_map(fn (string $name) => $this->get("payments.{$name}.details"), array_combine($this->openAccounts(), $this->openAccounts())));
    }

    // ---- Logo -----------------------------------------------------------

    public function logoUrl(): string
    {
        return $this->get('shop.logo') ? route('shop.logo', $this->get('shop.logo')) : asset(config('shop.logo'));
    }

    /** For the sidebar. The original logo's curved name is unreadable that small, so its badge has a file of its own. */
    public function smallLogoUrl(): string
    {
        return $this->get('shop.logo') ? $this->logoUrl() : asset('images/icon-192.png');
    }

    /** The original logo has its own black and white version for thermal printers. */
    public function receiptLogoUrl(): string
    {
        return $this->get('shop.logo') ? $this->logoUrl() : asset(config('shop.logo_receipt'));
    }

    /** Keep an uploaded picture, and return the name to save as shop.logo. */
    public function storeLogo(string $contents, string $extension): string
    {
        $name = Str::lower(Str::random(40)).'.'.$extension;
        Storage::disk('local')->put(self::LOGO_FOLDER.'/'.$name, $contents) ?: throw new \RuntimeException('The logo could not be written to storage/app/private.');

        return $name;
    }

    public function deleteLogo(?string $name): void
    {
        if ($name) {
            Storage::disk('local')->delete(self::LOGO_FOLDER.'/'.$name);
        }
    }

    public static function logoPath(string $name): string
    {
        return self::LOGO_FOLDER.'/'.$name;
    }

    // ---- Activity log ---------------------------------------------------

    private static function describe(string $key, mixed $old, mixed $new): string
    {
        [$section, $name] = explode('.', $key);
        $label = self::LABELS[$key] ?? ($section === 'payments' ? $name.(str_ends_with($key, '.details') ? ' details' : '') : $key);

        return match (true) {
            is_bool($new) => $label.($new ? ' on' : ' off'),
            is_int($new), in_array($key, ['receipt.paper', 'receipt.prefix'], true) => "{$label} {$old} to {$new}",
            default => $label,
        };
    }
}
