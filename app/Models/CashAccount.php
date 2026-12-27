<?php

namespace App\Models;

use App\Support\CashLedger;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Where the shop keeps its money. Only the starting balance is stored; what's
 * in it now comes from CashLedger.
 */
#[Fillable(['opening_balance', 'opening_set_at'])]
class CashAccount extends Model
{
    /** `name` => how it's shown. Payments and expenses store the name. */
    public const ALL = [
        'Cash' => ['label' => 'Shop cash', 'icon' => 'banknote'],
        'Bank' => ['label' => 'Bank', 'icon' => 'landmark'],
        'JazzCash' => ['label' => 'JazzCash', 'icon' => 'smartphone'],
        'Easypaisa' => ['label' => 'Easypaisa', 'icon' => 'smartphone'],
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['opening_set_at' => 'datetime'];
    }

    /** @return list<string> */
    public static function names(): array
    {
        return array_keys(self::ALL);
    }

    /** @return array<string, int> */
    public static function openings(): array
    {
        $openings = self::pluck('opening_balance', 'name');

        return array_map(fn (string $name) => (int) ($openings[$name] ?? 0), array_combine(self::names(), self::names()));
    }

    /** @return array<string, int> What should be in each account now. */
    public static function balances(): array
    {
        $moved = CashLedger::query()->groupBy('account')->selectRaw('account, SUM(amount) as total')->pluck('total', 'account');

        return collect(self::openings())->map(fn (int $opening, string $name) => $opening + (int) ($moved[$name] ?? 0))->all();
    }
}
