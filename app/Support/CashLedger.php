<?php

namespace App\Support;

use App\Models\CashAccount;
use App\Models\Purchase;
use App\Models\Sale;
use Generator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Every rupee that came into or left an account, read straight from the sales,
 * returns, purchases, party payments, expenses and transfers themselves. There
 * is no second copy that could go wrong, and anything cancelled drops out.
 */
final class CashLedger
{
    /** `type` => what its reference starts with. */
    public const REFERENCES = [
        'sale' => '', // Bills have a number of their own, in `invoice`.
        'return' => 'RET-%05d',
        'exchange' => 'EXC-%05d',
        'purchase' => 'PUR-%04d',
        'bilti' => 'PUR-%04d',
        'party' => 'PAY-%04d',
        'expense' => 'EXP-%04d',
        'transfer' => 'TRF-%04d',
    ];

    public const LABELS = [
        'sale' => 'Sale',
        'return' => 'Refund',
        'exchange' => 'Exchange',
        'purchase' => 'Purchase',
        'bilti' => 'Bilti',
        'party' => 'Party payment',
        'expense' => 'Expense',
        'transfer' => 'Transfer',
    ];

    /** Newest first. Together these are different for every row. */
    private const ORDER = ['day', 'at', 'type', 'id', 'account'];

    /**
     * The rows, to filter and add up. `day` is the day the money moved, `at` is
     * when it was typed in, and `amount` is below zero for money going out.
     *
     * @param  ?string  $since  Only from this day on. Looked up in each table, so recent days stay quick.
     */
    public static function query(?string $since = null): Builder
    {
        $from = fn (string $column) => fn (Builder $query) => $query->where($column, '>=', $since);

        $rows = DB::table('sale_payments as p')
            ->join('sales as s', 's.id', '=', 'p.sale_id')
            ->leftJoin('sale_returns as r', 'r.id', '=', 'p.sale_return_id')
            ->where('s.status', '!=', 'cancelled')
            ->where('p.amount', '!=', 0)
            ->when($since, $from('p.created_at'))
            ->selectRaw("COALESCE(r.type, 'sale') as type, p.id as id, COALESCE(r.id, s.number) as reference_id, s.id as sale_id, s.number as sale_number, s.invoice as invoice, NULL as description, p.account as account, p.amount as amount, DATE(p.created_at) as day, p.created_at as at");

        $rows->unionAll(DB::table('supplier_payments as p')
            ->join('suppliers as s', 's.id', '=', 'p.supplier_id')
            ->whereNull('p.cancelled_at')
            ->when($since, $from('p.paid_on'))
            ->selectRaw("CASE WHEN p.purchase_id IS NULL THEN 'party' ELSE 'purchase' END, p.id, COALESCE(p.purchase_id, p.id), NULL, NULL, NULL, s.name, p.account, -p.amount, DATE(p.paid_on), p.created_at"));

        // Bilti paid to a transporter. When the party paid it, it's part of their khata.
        $rows->unionAll(DB::table('purchases as p')
            ->join('suppliers as s', 's.id', '=', 'p.supplier_id')
            ->whereNull('p.cancelled_at')
            ->where('p.bilti', '>', 0)
            ->where('p.bilti_paid_from', '!=', Purchase::PARTY)
            ->when($since, $from('p.received_on'))
            ->selectRaw("'bilti', p.id, p.id, NULL, NULL, NULL, s.name, p.bilti_paid_from, -CAST(p.bilti AS SIGNED), DATE(p.received_on), p.created_at"));

        $rows->unionAll(DB::table('expenses')
            ->whereNull('cancelled_at')
            ->when($since, $from('spent_on'))
            ->selectRaw("'expense', id, id, NULL, NULL, NULL, description, account, -CAST(amount AS SIGNED), DATE(spent_on), created_at"));

        foreach (['from_account' => '-', 'to_account' => ''] as $account => $sign) {
            $rows->unionAll(DB::table('cash_transfers')
                ->whereNull('cancelled_at')
                ->when($since, $from('moved_on'))
                ->selectRaw("'transfer', id, id, NULL, NULL, NULL, note, {$account}, {$sign}CAST(amount AS SIGNED), DATE(moved_on), created_at"));
        }

        return DB::query()->fromSub($rows, 'ledger');
    }

    public static function newestFirst(Builder $query): Builder
    {
        foreach (self::ORDER as $column) {
            $query->orderByDesc($column);
        }

        return $query;
    }

    /**
     * Adds to each row what was in its account right after it. Counts back from
     * today's balances, so the newest pages are the quickest.
     *
     * @param  iterable<object>  $rows  From query(), newest first.
     * @param  array<string, int>  $balances  What's in each account now.
     * @param  ?string  $since  The day of the oldest row, if known.
     * @return Generator<int, object>
     */
    public static function withBalances(iterable $rows, array $balances, ?string $since = null): Generator
    {
        $all = self::newestFirst(self::query($since))->cursor()->getIterator();

        foreach ($rows as $row) {
            while (! self::isSame($all->current(), $row)) {
                $balances[$all->current()->account] -= $all->current()->amount;
                $all->next();
            }

            $row->balance_after = $balances[$row->account];
            yield $row;
        }
    }

    /**
     * Adds the reference and a line about each row that a person can read.
     *
     * @param  Collection<int, object>  $rows
     */
    public static function describe(Collection $rows): void
    {
        $sales = Sale::with('items.product')->findMany($rows->where('type', 'sale')->pluck('sale_id'))->keyBy('id');
        $transfers = DB::table('cash_transfers')->whereIn('id', $rows->where('type', 'transfer')->pluck('id'))->get()->keyBy('id');

        foreach ($rows as $row) {
            // The time only means something when it was typed in on the day itself.
            $row->time = str_starts_with($row->at, $row->day) ? Carbon::parse($row->at)->toIso8601String() : null;
            $row->reference = $row->type === 'sale' ? $row->invoice : sprintf(self::REFERENCES[$row->type], $row->reference_id);
            $row->description = match ($row->type) {
                'sale' => self::itemsOf($sales[$row->sale_id]),
                'return' => "Refund for {$row->invoice}",
                'exchange' => "Exchange on {$row->invoice}",
                'party' => $row->amount > 0 ? "Received from {$row->description}" : "Paid to {$row->description}",
                'bilti' => "Bilti for goods from {$row->description}",
                'transfer' => CashAccount::ALL[$transfers[$row->id]->from_account]['label'].' to '.CashAccount::ALL[$transfers[$row->id]->to_account]['label'].($row->description ? " · {$row->description}" : ''),
                default => $row->description,
            };
        }
    }

    private static function itemsOf(Sale $sale): string
    {
        $names = $sale->items->pluck('product.name')->unique()->values();

        return $names->first().($names->count() > 1 ? ' and '.($names->count() - 1).' more' : '');
    }

    private static function isSame(object $a, object $b): bool
    {
        return $a->type === $b->type && $a->id === $b->id && $a->account === $b->account;
    }
}
