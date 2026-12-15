<?php

namespace App\Demo;

use Illuminate\Support\Carbon;

/**
 * Dummy stock movements for the inventory prototype.
 *
 * Every change to a product's stock is one movement row, the same shape the
 * real `stock_movements` table will have. Movements are generated backwards
 * from each product's current stock, so the running balance always ends at
 * the stock shown on the Products page.
 */
class DemoInventory
{
    /** Movement types: label, direction (+1 in, -1 out, 0 either) and badge tone. */
    public const TYPES = [
        'sale' => ['label' => 'Sale', 'direction' => -1, 'tone' => 'zinc'],
        'purchase' => ['label' => 'Purchase', 'direction' => 1, 'tone' => 'brand'],
        'return' => ['label' => 'Customer return', 'direction' => 1, 'tone' => 'sky'],
        'damaged' => ['label' => 'Damaged', 'direction' => -1, 'tone' => 'red'],
        'lost' => ['label' => 'Lost', 'direction' => -1, 'tone' => 'red'],
        'found' => ['label' => 'Found', 'direction' => 1, 'tone' => 'sky'],
        'count' => ['label' => 'Stock count', 'direction' => 0, 'tone' => 'violet'],
        'opening' => ['label' => 'Opening stock', 'direction' => 1, 'tone' => 'amber'],
    ];

    private const NOTES = [
        'damaged' => ['Handle cracked on display', 'Stitching torn', 'Water damage in back store', 'Box crushed in delivery'],
        'lost' => ['Missing after shelf check', 'Not found during stock count'],
        'found' => ['Found in back store', 'Found behind counter shelf'],
        'count' => ['Monthly stock count', 'Recount after delivery'],
        'return' => ['Wrong size, unused', 'Customer changed mind'],
    ];

    /** @return list<array<string, mixed>> */
    public static function movements(): array
    {
        $seed = 20261215;
        $random = function (int $min, int $max) use (&$seed): int {
            $seed = ($seed * 1103515245 + 12345) % 2147483648;

            return $min + $seed % ($max - $min + 1);
        };

        $now = Carbon::now()->startOfHour();
        $rows = [];

        foreach (DemoProducts::all() as $product) {
            $balance = $product['stock'];
            $time = $now->copy()->subDays($random(0, 1))->setTime($random(10, max(10, min(21, $now->hour - 1))), $random(0, 59));
            $events = $random(5, 11);

            for ($i = 0; $i < $events; $i++) {
                $roll = $random(1, 100);
                $type = match (true) {
                    $roll <= 56 => 'sale',
                    $roll <= 74 => 'purchase',
                    $roll <= 81 => 'return',
                    $roll <= 87 => 'damaged',
                    $roll <= 90 => 'lost',
                    $roll <= 93 => 'found',
                    default => 'count',
                };

                $quantity = match ($type) {
                    'sale' => -$random(1, 3),
                    'purchase' => $random(6, 24),
                    'damaged' => -$random(1, 2),
                    'lost' => -1,
                    'count' => $random(0, 1) ? 1 : -$random(1, 2),
                    default => 1,
                };

                // The stock before an incoming movement can't be negative.
                if ($balance - $quantity < 0) {
                    $type = 'sale';
                    $quantity = -$random(1, 3);
                }

                $rows[] = self::row($product, $type, $quantity, $balance, $time, null, isset(self::NOTES[$type]) ? self::NOTES[$type][$random(0, count(self::NOTES[$type]) - 1)] : null,
                    in_array($type, ['sale', 'return'], true) ? ['Ali R.', 'Sana K.'][$random(0, 1)] : 'Owner');

                $balance -= $quantity;
                // Step back in time, staying inside shop hours (10 AM to 10 PM).
                $days = $time->hour > 10 ? $random(0, 4) : $random(1, 4);
                $time = $days === 0
                    ? $time->copy()->setTime($random(10, $time->hour - 1), $random(0, 59))
                    : $time->copy()->subDays($days)->setTime($random(10, 21), $random(0, 59));
            }

            if ($balance > 0) {
                $rows[] = self::row($product, 'opening', $balance, $balance, $now->copy()->subDays(75)->setTime(10, 0), 'Opening stock', 'Stock entered when the system was set up', 'Owner');
            }
        }

        usort($rows, fn ($a, $b) => strcmp($b['created_at'], $a['created_at']));

        // Number documents newest first, so references run in date order.
        $next = ['INV' => 1287, 'PUR' => 48, 'RET' => 31, 'ADJ' => 52];
        $prefix = ['sale' => 'INV', 'purchase' => 'PUR', 'return' => 'RET'];

        return array_map(function ($row, $index) use ($rows, &$next, $prefix) {
            if ($row['type'] !== 'opening') {
                $key = $prefix[$row['type']] ?? 'ADJ';
                $row['reference'] = $key.'-'.str_pad($next[$key]--, $key === 'INV' ? 5 : 4, '0', STR_PAD_LEFT);
            }

            return ['id' => count($rows) - $index, ...$row];
        }, $rows, array_keys($rows));
    }

    /** @return array<string, mixed> */
    private static function row(array $product, string $type, int $quantity, int $balanceAfter, Carbon $time, ?string $reference, ?string $note, string $user): array
    {
        return [
            'product_id' => $product['id'],
            'type' => $type,
            'quantity' => $quantity,
            'balance_after' => $balanceAfter,
            'reference' => $reference,
            'note' => $note,
            'user' => $user,
            'created_at' => $time->toIso8601String(),
        ];
    }
}
