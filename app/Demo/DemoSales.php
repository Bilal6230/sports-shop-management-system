<?php

namespace App\Demo;

use Illuminate\Support\Carbon;

/**
 * Dummy sales, returns and exchanges for the Sales History prototype.
 *
 * Field names follow the planned `sales`, `sale_items`, `sale_returns` and
 * `exchanges` tables. Data is generated from a fixed seed, so every page load
 * shows the same history relative to today.
 */
class DemoSales
{
    public const PAYMENT_METHODS = ['Cash', 'Bank', 'JazzCash', 'Easypaisa'];

    private const COUNT = 120;

    private const CASHIERS = ['Ali R.', 'Sana K.', 'Owner'];

    private const RETURN_REASONS = ['Wrong size', 'Faulty item', 'Customer changed mind', 'Bought by mistake'];

    /** @var array{sales: list<array>, returns: list<array>, exchanges: list<array>}|null */
    private static ?array $cache = null;

    /** @return list<array<string, mixed>> */
    public static function sales(): array
    {
        return self::build()['sales'];
    }

    /** @return list<array<string, mixed>> */
    public static function returns(): array
    {
        return self::build()['returns'];
    }

    /** @return list<array<string, mixed>> */
    public static function exchanges(): array
    {
        return self::build()['exchanges'];
    }

    /** Forget the generated data (tests travel in time). */
    public static function flush(): void
    {
        self::$cache = null;
    }

    private static function build(): array
    {
        if (self::$cache) {
            return self::$cache;
        }

        $seed = 1287;
        $random = function (int $min, int $max) use (&$seed): int {
            $seed = ($seed * 1103515245 + 12345) % 2147483648;

            return $min + intdiv($seed, 7) % ($max - $min + 1);
        };
        $pick = fn (array $list) => $list[$random(0, count($list) - 1)];

        $products = array_values(array_filter(DemoProducts::all(), fn ($p) => $p['is_active']));
        $now = Carbon::now();
        $time = $now->copy()->subMinutes($random(4, 25))->setSecond(0);
        if ($time->hour < 10) {
            $time = $time->subDay()->setTime(21, 40);
        }

        $sales = [];
        for ($i = 0; $i < self::COUNT; $i++) {
            $lines = [];
            $count = $pick([1, 1, 1, 2, 2, 2, 3, 4]);
            while (count($lines) < $count) {
                $product = $pick($products);
                if (isset($lines[$product['id']])) {
                    continue;
                }
                $wholesale = $random(1, 100) <= 12;
                $lines[$product['id']] = [
                    'product_id' => $product['id'],
                    'name' => $product['name'],
                    'code' => $product['code'],
                    'qty' => $product['retail_price'] < 1000 ? $random(1, 3) : ($random(1, 100) <= 80 ? 1 : 2),
                    'price' => $wholesale ? $product['wholesale_price'] : $product['retail_price'],
                    'price_type' => $wholesale ? 'wholesale' : 'retail',
                    'cost' => $product['purchase_price'],
                    'returned' => 0,
                ];
            }
            $lines = array_values($lines);
            $subtotal = array_sum(array_map(fn ($l) => $l['qty'] * $l['price'], $lines));
            $discount = $random(1, 100) <= 15 ? (int) (round($subtotal * 0.05 / 50) * 50) : 0;
            $roll = $random(1, 100);

            $sales[] = [
                'id' => self::COUNT - $i,
                'invoice' => sprintf('INV-%05d', 1287 - $i),
                'created_at' => $time->toIso8601String(),
                'items' => $lines,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'total' => $subtotal - $discount,
                'cost' => array_sum(array_map(fn ($l) => $l['qty'] * $l['cost'], $lines)),
                'payment' => match (true) {
                    $roll <= 55 => 'Cash',
                    $roll <= 70 => 'Bank',
                    $roll <= 88 => 'JazzCash',
                    default => 'Easypaisa',
                },
                'cashier' => $pick(self::CASHIERS),
                'status' => 'completed',
            ];

            // Step back 10 minutes to 2.5 hours, inside shop hours (10 AM to 10 PM).
            $time = $time->copy()->subMinutes($random(10, 150));
            if ($time->hour < 10) {
                $time = $time->subDay()->setTime($random(19, 21), $random(0, 59));
            }
        }

        // Some sales were later returned in full, in part, or exchanged.
        $returns = [];
        $exchanges = [];
        $ret = 31;
        $exc = 9;
        $plan = [3 => 'returned', 8 => 'exchanged', 14 => 'partial', 21 => 'returned', 27 => 'exchanged', 33 => 'partial', 41 => 'returned', 48 => 'exchanged', 55 => 'partial', 67 => 'partial', 78 => 'returned', 90 => 'exchanged', 104 => 'partial'];

        foreach ($plan as $index => $kind) {
            $sale = &$sales[$index];
            if ($kind === 'partial' && count($sale['items']) === 1 && $sale['items'][0]['qty'] === 1) {
                $kind = 'returned';
            }

            // Customers come back 2 to 30 hours later, during shop hours.
            $when = Carbon::parse($sale['created_at'])->addHours($random(2, 30));
            if ($when->hour >= 22 || $when->hour < 10) {
                $when = ($when->hour >= 22 ? $when->addDay() : $when)->setTime($random(10, 12), $random(0, 59));
            }
            $when = $when->greaterThan($now) ? $now->copy()->subMinutes($random(5, 40)) : $when;
            $ratio = $sale['subtotal'] ? $sale['total'] / $sale['subtotal'] : 1;

            if ($kind === 'exchanged') {
                $line = &$sale['items'][0];
                $line['returned'] = 1;
                $product = $pick(array_values(array_filter($products, fn ($p) => $p['category_id'] === DemoProducts::all()[$line['product_id'] - 1]['category_id'] && $p['id'] !== $line['product_id'])) ?: $products);
                $returnedValue = (int) round($line['price'] * $ratio / 10) * 10;
                $issuedValue = $product['retail_price'];
                $exchanges[] = [
                    'reference' => sprintf('EXC-%04d', $exc--),
                    'invoice' => $sale['invoice'],
                    'sale_id' => $sale['id'],
                    'created_at' => $when->toIso8601String(),
                    'returned' => [['product_id' => $line['product_id'], 'name' => $line['name'], 'qty' => 1, 'price' => $returnedValue]],
                    'issued' => [['product_id' => $product['id'], 'name' => $product['name'], 'qty' => 1, 'price' => $issuedValue]],
                    'returned_value' => $returnedValue,
                    'issued_value' => $issuedValue,
                    'difference' => $issuedValue - $returnedValue,
                    'method' => $sale['payment'],
                    'user' => $pick(self::CASHIERS),
                ];
                unset($line);
            } else {
                $items = [];
                foreach ($sale['items'] as $key => &$line) {
                    $qty = $kind === 'returned' ? $line['qty'] : ($key === 0 ? max(1, intdiv($line['qty'], 2)) : 0);
                    if ($kind === 'partial' && count($sale['items']) > 1 && $key === 0) {
                        $qty = $line['qty'];
                    }
                    if ($qty > 0) {
                        $line['returned'] = $qty;
                        $items[] = ['product_id' => $line['product_id'], 'name' => $line['name'], 'qty' => $qty, 'price' => $line['price']];
                    }
                }
                unset($line);
                $returns[] = [
                    'reference' => sprintf('RET-%04d', $ret--),
                    'invoice' => $sale['invoice'],
                    'sale_id' => $sale['id'],
                    'created_at' => $when->toIso8601String(),
                    'items' => $items,
                    'refund' => (int) round(array_sum(array_map(fn ($l) => $l['qty'] * $l['price'], $items)) * $ratio),
                    'method' => $sale['payment'],
                    'reason' => $pick(self::RETURN_REASONS),
                    'user' => $pick(self::CASHIERS),
                ];
            }

            $sale['status'] = $kind;
            unset($sale);
        }

        $byDate = fn ($a, $b) => strcmp($b['created_at'], $a['created_at']);
        usort($returns, $byDate);
        usort($exchanges, $byDate);

        return self::$cache = [
            'sales' => $sales,
            'returns' => array_map(fn ($r, $i) => ['id' => count($returns) - $i, ...$r], $returns, array_keys($returns)),
            'exchanges' => array_map(fn ($e, $i) => ['id' => count($exchanges) - $i, ...$e], $exchanges, array_keys($exchanges)),
        ];
    }
}
