<?php

namespace App\Demo;

use Illuminate\Support\Carbon;

/**
 * Dummy money for the Dashboard. Cash Management itself is live, see App\Support\CashLedger.
 *
 * Every transaction comes from the dummy sales, returns, exchanges, purchases
 * and expenses.
 */
class DemoCash
{
    /** Balances on the day the system was set up. */
    private const OPENING = ['Cash' => 60000, 'Bank' => 240000, 'JazzCash' => 8000, 'Easypaisa' => 5000];

    /** @var list<array<string, mixed>>|null */
    private static ?array $cache = null;

    public static function start(): Carbon
    {
        return Carbon::today()->subDays(14);
    }

    /** @return list<array<string, mixed>> newest first, each with the account balance after it */
    public static function transactions(): array
    {
        if (self::$cache) {
            return self::$cache;
        }

        $start = self::start();
        $rows = [];
        $push = function (string $type, string $reference, string $description, string $account, int $amount, string $at) use (&$rows, $start) {
            if ($amount !== 0 && Carbon::parse($at)->greaterThanOrEqualTo($start)) {
                $rows[] = compact('type', 'reference', 'description', 'account', 'amount') + ['created_at' => $at];
            }
        };

        foreach (DemoSales::sales() as $sale) {
            $push('sale', $sale['invoice'], count($sale['items']) === 1 ? $sale['items'][0]['name'] : $sale['items'][0]['name'].' and '.(count($sale['items']) - 1).' more', $sale['payment'], $sale['total'], $sale['created_at']);
        }
        foreach (DemoSales::returns() as $return) {
            $push('return', $return['reference'], 'Refund for '.$return['invoice'], $return['method'], -$return['refund'], $return['created_at']);
        }
        foreach (DemoSales::exchanges() as $exchange) {
            $push('exchange', $exchange['reference'], 'Exchange on '.$exchange['invoice'], $exchange['method'], $exchange['difference'], $exchange['created_at']);
        }
        foreach (DemoPurchases::all() as $purchase) {
            $push('purchase', $purchase['reference'], $purchase['supplier'], $purchase['paid_from'], -$purchase['total'], $purchase['created_at']);
        }
        foreach (DemoExpenses::all() as $expense) {
            $push('expense', $expense['reference'], $expense['description'], $expense['paid_from'], -$expense['amount'], $expense['created_at']);
        }

        usort($rows, fn ($a, $b) => strcmp($a['created_at'], $b['created_at']));

        $balances = self::OPENING;
        foreach ($rows as $i => &$row) {
            $balances[$row['account']] += $row['amount'];
            $row['balance_after'] = $balances[$row['account']];
            $row['id'] = $i + 1;
        }
        unset($row);

        return self::$cache = array_reverse($rows);
    }

    /** @return array<string, int> */
    public static function balances(): array
    {
        $balances = self::OPENING;
        foreach (self::transactions() as $row) {
            $balances[$row['account']] += $row['amount'];
        }

        return $balances;
    }

    /** @return array<string, int> */
    public static function opening(): array
    {
        return self::OPENING;
    }
}
