<?php

namespace App\Demo;

/**
 * Dummy catalogue for the frontend prototype.
 *
 * Each record uses the same field names the real `products` table will have,
 * so Stage B only swaps this class for an Eloquent query.
 */
class DemoProducts
{
    /** @return list<array{id:int, name:string}> */
    public static function categories(): array
    {
        return [
            ['id' => 1, 'name' => 'Cricket', 'icon' => 'trophy', 'tone' => 'emerald'],
            ['id' => 2, 'name' => 'Football', 'icon' => 'volleyball', 'tone' => 'sky'],
            ['id' => 3, 'name' => 'Badminton', 'icon' => 'zap', 'tone' => 'violet'],
            ['id' => 4, 'name' => 'Fitness', 'icon' => 'dumbbell', 'tone' => 'rose'],
            ['id' => 5, 'name' => 'Sportswear', 'icon' => 'shirt', 'tone' => 'amber'],
            ['id' => 6, 'name' => 'Accessories', 'icon' => 'tag', 'tone' => 'zinc'],
        ];
    }

    /** @return list<array{id:int, name:string, country:string}> */
    public static function brands(): array
    {
        $countries = [
            'CA Sports' => 'Pakistan', 'MB Malik' => 'Pakistan', 'Ihsan' => 'Pakistan', 'Forward Sports' => 'Pakistan',
            'Gray-Nicolls' => 'England', 'Adidas' => 'Germany', 'Puma' => 'Germany', 'Nike' => 'USA', 'Reebok' => 'USA',
            'Yonex' => 'Japan', 'Li-Ning' => 'China', 'Decathlon' => 'France',
        ];

        return collect($countries)
            ->map(fn ($country, $name) => ['name' => $name, 'country' => $country])
            ->values()
            ->map(fn ($brand, $index) => ['id' => $index + 1, ...$brand])
            ->all();
    }

    /** @return list<array<string, mixed>> */
    public static function all(): array
    {
        $rows = [
            // code, barcode, name, category_id, brand, purchase, retail, wholesale, stock, min
            ['BAT-001', '8964000100011', 'English Willow Cricket Bat', 1, 'CA Sports', 9800, 14500, 13200, 12, 4],
            ['BAT-002', '8964000100028', 'Kashmir Willow Cricket Bat', 1, 'MB Malik', 2600, 3500, 3150, 25, 6],
            ['BAL-003', '8964000100035', 'Hard Ball (Leather, 156 g)', 1, 'CA Sports', 650, 950, 850, 60, 20],
            ['BAL-004', '8964000100042', 'Tape Ball (Pack of 6)', 1, 'Ihsan', 300, 480, 420, 3, 10],
            ['GLV-005', '8964000100059', 'Batting Gloves Pro', 1, 'Gray-Nicolls', 2900, 4200, 3800, 9, 5],
            ['PAD-006', '8964000100066', 'Batting Pads (Youth)', 1, 'CA Sports', 3400, 4900, 4450, 0, 3],
            ['FT-007', '8964000100073', 'Match Football Size 5', 2, 'Forward Sports', 2100, 3200, 2850, 18, 6],
            ['FT-008', '8964000100080', 'Training Football Size 4', 2, 'Adidas', 1450, 2200, 1950, 2, 6],
            ['FT-009', '8964000100097', 'Goalkeeper Gloves', 2, 'Puma', 1900, 2900, 2600, 7, 4],
            ['FT-010', '8964000100103', 'Shin Guards', 2, 'Nike', 850, 1300, 1150, 22, 8],
            ['BD-011', '8964000100110', 'Graphite Badminton Racket', 3, 'Yonex', 4200, 6200, 5600, 8, 4],
            ['BD-012', '8964000100127', 'Feather Shuttlecocks (12)', 3, 'Yonex', 1650, 2400, 2150, 30, 10],
            ['BD-013', '8964000100134', 'Badminton Net', 3, 'Li-Ning', 1100, 1700, 1500, 4, 3],
            ['FIT-014', '8964000100141', 'Adjustable Dumbbell 10 kg', 4, 'Reebok', 5200, 7500, 6900, 6, 3],
            ['FIT-015', '8964000100158', 'Yoga Mat 6 mm', 4, 'Decathlon', 1300, 2100, 1850, 1, 5],
            ['FIT-016', '8964000100165', 'Skipping Rope (Speed)', 4, 'Adidas', 420, 750, 650, 40, 10],
            ['FIT-017', '8964000100172', 'Resistance Bands Set', 4, 'Reebok', 1500, 2400, 2150, 14, 5],
            ['SW-018', '8964000100189', 'Dri-Fit Training Shirt', 5, 'Nike', 1700, 2800, 2450, 35, 10],
            ['SW-019', '8964000100196', 'Track Trousers', 5, 'Adidas', 2200, 3500, 3100, 16, 6],
            ['SW-020', '8964000100202', 'Sports Socks (3 pairs)', 5, 'Puma', 450, 800, 700, 0, 12],
            ['AC-021', '8964000100219', 'Sports Water Bottle 1 L', 6, 'Decathlon', 550, 950, 820, 28, 8],
            ['AC-022', '8964000100226', 'Kit Bag (Large)', 6, 'CA Sports', 3100, 4600, 4150, 5, 3],
            ['AC-023', '8964000100233', 'Grip Tape (Pack of 3)', 6, 'Yonex', 380, 650, 560, 45, 15],
            ['AC-024', '8964000100240', 'Wristbands (Pair)', 6, 'Nike', 350, 600, 520, 2, 8],
        ];

        $categories = collect(self::categories())->keyBy('id');

        return array_map(function (array $row, int $index) use ($categories) {
            [$code, $barcode, $name, $categoryId, $brand, $purchase, $retail, $wholesale, $stock, $min] = $row;
            $category = $categories[$categoryId];

            return [
                'id' => $index + 1,
                'code' => $code,
                'barcode' => $barcode,
                'name' => $name,
                'category_id' => $categoryId,
                'category' => $category['name'],
                'icon' => $category['icon'],
                'tone' => $category['tone'],
                'brand' => $brand,
                'purchase_price' => $purchase,
                'retail_price' => $retail,
                'wholesale_price' => $wholesale,
                'stock' => $stock,
                'min_stock' => $min,
                'status' => match (true) {
                    $stock === 0 => 'out',
                    $stock <= $min => 'low',
                    default => 'available',
                },
                // Two discontinued items show how inactive products look.
                'is_active' => ! in_array($code, ['BD-013', 'AC-024'], true),
                'updated_at' => now()->subDays(($index * 7) % 40)->subHours($index)->toIso8601String(),
            ];
        }, $rows, array_keys($rows));
    }
}
