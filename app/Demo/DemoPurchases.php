<?php

namespace App\Demo;

use Illuminate\Support\Carbon;

/**
 * Dummy purchase invoices for the Purchases prototype.
 *
 * Field names follow the planned `purchases` and `purchase_items` tables.
 * Purchases are cash purchases (credit purchases are out of scope in the SRS),
 * paid from one of the shop's payment accounts.
 */
class DemoPurchases
{
    public const SUPPLIERS = [
        'Sialkot Sports Traders',
        'CA Sports Distributor',
        'Forward Sports (Pvt) Ltd',
        'Yonex Lahore Agency',
        'Fitness World Wholesale',
        'Hall Road Sportswear',
    ];

    public const ACCOUNTS = ['Cash', 'Bank'];

    /** @return list<array<string, mixed>> */
    public static function all(): array
    {
        $seed = 48;
        $random = function (int $min, int $max) use (&$seed): int {
            $seed = ($seed * 1103515245 + 12345) % 2147483648;

            return $min + intdiv($seed, 7) % ($max - $min + 1);
        };

        $products = DemoProducts::all();
        // The latest purchase is from midday today, or yesterday when it isn't midday yet.
        $time = Carbon::today()->setTime(12, 20);
        if ($time->greaterThan(Carbon::now()->subMinutes(30))) {
            $time->subDay();
        }
        $purchases = [];

        for ($i = 0; $i < 22; $i++) {
            $count = $random(2, 4);
            $lines = [];
            while (count($lines) < $count) {
                $product = $products[$random(0, count($products) - 1)];
                $lines[$product['id']] ??= [
                    'product_id' => $product['id'],
                    'name' => $product['name'],
                    'code' => $product['code'],
                    'qty' => $product['purchase_price'] > 3000 ? $random(1, 4) : $random(4, 15),
                    'cost' => $product['purchase_price'],
                ];
            }
            $lines = array_values($lines);
            $total = array_sum(array_map(fn ($l) => $l['qty'] * $l['cost'], $lines));

            $purchases[] = [
                'id' => 22 - $i,
                'reference' => sprintf('PUR-%04d', 48 - $i),
                'supplier' => self::SUPPLIERS[$random(0, count(self::SUPPLIERS) - 1)],
                'supplier_invoice' => $random(1, 100) <= 70 ? 'B-'.$random(1000, 9999) : null,
                'created_at' => $time->toIso8601String(),
                'items' => $lines,
                'total' => $total,
                'paid_from' => $total > 40000 ? 'Bank' : 'Cash',
                'user' => 'Owner',
                'note' => $random(1, 100) <= 25 ? 'Delivered by supplier van' : null,
            ];

            $time = $time->copy()->subDays($random(1, 6))->setTime($random(10, 19), $random(0, 5) * 10);
        }

        return $purchases;
    }
}
