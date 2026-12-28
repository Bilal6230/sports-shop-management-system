<?php

namespace App\Support;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * What the shop sold and earned, for the dashboard and the reports, so both
 * always show the same numbers.
 *
 * A sale counts on the day of the bill, and what a customer brings back on the
 * day they bring it back. Goods given in an exchange are a sale on that day.
 * Cancelled sales don't count at all.
 */
final class SalesFigures
{
    /**
     * `gross` is at list prices. `discount` is everything taken off them: the
     * bargaining and the discount on the bill. `profit` is before expenses.
     */
    private const EMPTY = ['invoices' => 0, 'billed' => 0, 'units' => 0, 'gross' => 0, 'discount' => 0, 'returns' => 0, 'net' => 0, 'cost' => 0.0, 'profit' => 0.0];

    /** @return array<string, int|float> The figures of the whole period. */
    public static function total(Period $period): array
    {
        return self::add(self::daily($period));
    }

    /** @return Collection<string, array<string, int|float>> Day => figures, only for days with any. */
    public static function daily(Period $period): Collection
    {
        $sales = DB::table('sales')
            ->where('status', '!=', 'cancelled')
            ->whereBetween('created_at', $period->times())
            ->groupByRaw('DATE(created_at)')
            ->selectRaw('DATE(created_at) as day, COUNT(*) as invoices, SUM(total) as billed')
            ->get()->keyBy('day');

        $returns = DB::table('sale_returns')
            ->whereBetween('created_at', $period->times())
            ->groupByRaw('DATE(created_at)')
            ->selectRaw('DATE(created_at) as day, SUM(returned_value) as returned, SUM(issued_value) as issued')
            ->get()->keyBy('day');

        $goods = self::goods($period)
            ->groupBy('day')
            ->selectRaw('day, SUM(units) as units, SUM(listed) as listed, SUM(cost) as cost')
            ->get()->keyBy('day');

        return $goods->keys()->merge($sales->keys())->merge($returns->keys())->unique()->sort()->values()->mapWithKeys(function (string $day) use ($sales, $returns, $goods) {
            $billed = (int) ($sales[$day]->billed ?? 0);
            $sold = $billed + (int) ($returns[$day]->issued ?? 0);
            $returned = (int) ($returns[$day]->returned ?? 0);
            $gross = (int) ($goods[$day]->listed ?? 0);
            $cost = round((float) ($goods[$day]->cost ?? 0), 2);

            return [$day => [
                'invoices' => (int) ($sales[$day]->invoices ?? 0),
                'billed' => $billed,
                'units' => (int) ($goods[$day]->units ?? 0),
                'gross' => $gross,
                'discount' => $gross - $sold,
                'returns' => $returned,
                'net' => $sold - $returned,
                'cost' => $cost,
                'profit' => round($sold - $returned - $cost, 2),
            ]];
        });
    }

    /**
     * @param  iterable<array<string, int|float>>  $figures
     * @return array<string, int|float>
     */
    public static function add(iterable $figures): array
    {
        $total = self::EMPTY;

        foreach ($figures as $row) {
            foreach ($total as $key => $value) {
                $total[$key] = $value + $row[$key];
            }
        }

        return $total;
    }

    /**
     * Units, revenue and profit of each product, after returns. The discount on
     * a bill is shared over its lines by value, like in a refund.
     *
     * @return Collection<int, object{product_id: int, units: int, revenue: float, profit: float}>
     */
    public static function byProduct(Period $period): Collection
    {
        return self::goods($period)
            ->groupBy('product_id')
            ->selectRaw('product_id, SUM(units) as units, SUM(value) as revenue, SUM(cost) as cost')
            ->get()
            ->map(fn (object $row) => (object) [
                'product_id' => (int) $row->product_id,
                'units' => (int) $row->units,
                'revenue' => round((float) $row->revenue, 2),
                'profit' => round($row->revenue - $row->cost, 2),
            ])
            ->keyBy('product_id');
    }

    /**
     * Stock that was damaged or lost, at what it had cost. Also what customers
     * brought back damaged.
     *
     * @return array{damaged: array{units: int, cost: float}, lost: array{units: int, cost: float}, cost: float}
     */
    public static function losses(Period $period): array
    {
        $rows = DB::table('stock_movements')
            ->whereIn('type', ['damaged', 'lost'])
            ->whereBetween('created_at', $period->times())
            ->groupBy('type')
            ->selectRaw('type, -SUM(quantity) as units, -SUM(quantity * unit_cost) as cost')
            ->get()->keyBy('type');
        $of = fn (string $type) => ['units' => (int) ($rows[$type]->units ?? 0), 'cost' => round((float) ($rows[$type]->cost ?? 0), 2)];

        return ['damaged' => $of('damaged'), 'lost' => $of('lost'), 'cost' => round($of('damaged')['cost'] + $of('lost')['cost'], 2)];
    }

    /**
     * Every line of goods that left the shop, and below zero what came back.
     * `listed` is at list prices and leaves out what came back.
     */
    private static function goods(Period $period): Builder
    {
        // Multiplied before it's divided, because MySQL keeps only four decimals of a division.
        $paid = fn (string $quantity) => "CASE WHEN i.sale_return_id IS NOT NULL THEN 1.0 * {$quantity} * i.price WHEN s.subtotal = 0 THEN 0 ELSE 1.0 * {$quantity} * i.price * s.total / s.subtotal END";
        $out = fn (string $moment) => "DATE({$moment}) as day, i.product_id, CAST(i.quantity AS SIGNED) as units, i.quantity * i.list_price as listed, {$paid('i.quantity')} as value, i.quantity * i.unit_cost as cost";

        $lines = DB::table('sale_items as i')
            ->join('sales as s', 's.id', '=', 'i.sale_id')
            ->whereNull('i.sale_return_id')
            ->where('s.status', '!=', 'cancelled')
            ->whereBetween('s.created_at', $period->times())
            ->selectRaw($out('s.created_at'));

        $lines->unionAll(DB::table('sale_items as i')
            ->join('sales as s', 's.id', '=', 'i.sale_id')
            ->join('sale_returns as r', 'r.id', '=', 'i.sale_return_id')
            ->whereBetween('r.created_at', $period->times())
            ->selectRaw($out('r.created_at')));

        $lines->unionAll(DB::table('sale_return_items as b')
            ->join('sale_returns as r', 'r.id', '=', 'b.sale_return_id')
            ->join('sale_items as i', 'i.id', '=', 'b.sale_item_id')
            ->join('sales as s', 's.id', '=', 'i.sale_id')
            ->whereBetween('r.created_at', $period->times())
            ->selectRaw("DATE(r.created_at), i.product_id, -CAST(b.quantity AS SIGNED), 0, -({$paid('b.quantity')}), -(b.quantity * i.unit_cost)"));

        return DB::query()->fromSub($lines, 'goods');
    }
}
