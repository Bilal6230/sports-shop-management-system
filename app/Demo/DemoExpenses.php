<?php

namespace App\Demo;

use Illuminate\Support\Carbon;

/**
 * Dummy shop expenses for Reports and the Dashboard. The Expenses page is live.
 *
 * Field names follow the planned `expenses` and `expense_categories` tables.
 * Each expense is paid from one of the shop's payment accounts.
 */
class DemoExpenses
{
    /** @return list<array{id:int, name:string, icon:string, tone:string}> */
    public static function categories(): array
    {
        return [
            ['id' => 1, 'name' => 'Rent', 'icon' => 'store', 'tone' => 'violet'],
            ['id' => 2, 'name' => 'Salaries', 'icon' => 'users', 'tone' => 'sky'],
            ['id' => 3, 'name' => 'Electricity', 'icon' => 'zap', 'tone' => 'amber'],
            ['id' => 4, 'name' => 'Transport', 'icon' => 'truck', 'tone' => 'emerald'],
            ['id' => 5, 'name' => 'Internet & phone', 'icon' => 'smartphone', 'tone' => 'zinc'],
            ['id' => 6, 'name' => 'Repairs', 'icon' => 'construction', 'tone' => 'rose'],
            ['id' => 7, 'name' => 'Tea & refreshments', 'icon' => 'coins', 'tone' => 'zinc'],
        ];
    }

    /** @return list<array<string, mixed>> */
    public static function all(): array
    {
        $seed = 7;
        $random = function (int $min, int $max) use (&$seed): int {
            $seed = ($seed * 1103515245 + 12345) % 2147483648;

            return $min + intdiv($seed, 7) % ($max - $min + 1);
        };

        $today = Carbon::today();
        $rows = [];
        $add = function (Carbon $day, int $category, string $description, int $amount, string $from, ?string $note = null) use (&$rows, $today, $random) {
            if ($day->greaterThan($today)) {
                return;
            }
            $rows[] = [
                'category_id' => $category,
                'description' => $description,
                'amount' => $amount,
                'paid_from' => $from,
                // Today's expenses happened earlier today, never later than now.
                'created_at' => $day->copy()->setTime($day->isToday() ? $random(10, max(10, now()->hour - 1)) : $random(10, 20), $random(0, 5) * 10)->toIso8601String(),
                'user' => 'Owner',
                'note' => $note,
            ];
        };

        // Monthly bills for this month and the two before it.
        for ($m = 0; $m < 3; $m++) {
            $month = $today->copy()->startOfMonth()->subMonthsNoOverflow($m);
            $label = $month->format('F');
            $add($month->copy()->addDays(1), 1, "Shop rent, {$label}", 45000, 'Bank');
            $add($month->copy()->addDays(2), 2, "Salary, Ali R. ({$label})", 28000, 'Cash');
            $add($month->copy()->addDays(2), 2, "Salary, Sana K. ({$label})", 26000, 'Cash');
            $add($month->copy()->addDays(9), 3, "Electricity bill, {$label}", [14800, 16350, 13900][$m], 'Bank', 'LESCO bill');
            $add($month->copy()->addDays(11), 5, "Internet and phone, {$label}", 3200, 'JazzCash');
        }

        // Everyday costs.
        $day = $today->copy();
        for ($i = 0; $i < 30; $i++) {
            $roll = $random(1, 100);
            match (true) {
                $roll <= 45 => $add($day, 7, 'Tea and water for staff', $random(3, 8) * 100, 'Cash'),
                $roll <= 80 => $add($day, 4, ['Delivery from supplier', 'Rickshaw to Hall Road', 'Courier to customer'][$random(0, 2)], $random(6, 25) * 100, 'Cash'),
                default => $add($day, 6, ['Display light replaced', 'Shutter lock repaired', 'AC service', 'Glass shelf fixed'][$random(0, 3)], $random(15, 60) * 100, $random(0, 1) ? 'Cash' : 'Easypaisa'),
            };
            $day = $day->copy()->subDays($random(1, 4));
        }

        usort($rows, fn ($a, $b) => strcmp($b['created_at'], $a['created_at']));

        return array_map(fn ($row, $i) => [
            'id' => count($rows) - $i,
            'reference' => sprintf('EXP-%04d', count($rows) - $i + 100),
            ...$row,
        ], $rows, array_keys($rows));
    }
}
