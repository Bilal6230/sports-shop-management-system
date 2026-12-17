<?php

namespace App\Demo;

use Illuminate\Support\Carbon;

/**
 * Dummy staff accounts, roles and activity for the Staff Management prototype.
 *
 * Field names follow the planned `users`, `roles`, `permissions` and
 * `activity_log` tables. The owner role always has every permission.
 */
class DemoStaff
{
    /** Permissions, grouped as they appear on the Roles screen. */
    public const PERMISSIONS = [
        'Sales' => [
            'pos.sell' => ['Make sales at the POS', 'Search products, take payment and print receipts.'],
            'pos.margin' => ['See cost price and margin', 'Shows the cost and how much room there is to bargain on each item.'],
            'pos.discount' => ['Bargain down to cost price', 'Without this, staff can only go down to the cashier discount limit.'],
            'pos.wholesale' => ['Sell at wholesale price', 'Switch a cart line to the wholesale price.'],
            'sales.return' => ['Process returns and exchanges', 'Refund money and put items back in stock.'],
            'sales.view' => ['See all sales history', 'Without this, staff only see their own sales.'],
        ],
        'Stock' => [
            'products.manage' => ['Add and edit products', 'Including prices, codes and categories.'],
            'inventory.adjust' => ['Adjust stock', 'Record damaged, lost, found and stock counts.'],
            'purchases.manage' => ['Record purchases', 'Add stock and pay suppliers.'],
        ],
        'Money' => [
            'expenses.manage' => ['Record expenses', 'Pay rent, bills and other costs.'],
            'cash.view' => ['See cash balances', 'Shop cash, bank and wallet balances.'],
            'reports.view' => ['See reports and profit', 'Sales, profit & loss, stock value and more.'],
        ],
        'Admin' => [
            'staff.manage' => ['Manage staff accounts', 'Add staff, change roles, reset passwords.'],
            'settings.manage' => ['Change shop settings', 'Shop details, receipts and payment accounts.'],
        ],
    ];

    /** @return list<array<string, mixed>> */
    public static function roles(): array
    {
        $all = collect(self::PERMISSIONS)->flatMap(fn ($group) => array_keys($group))->all();

        return [
            ['key' => 'owner', 'name' => 'Owner', 'description' => 'Full access to everything, including staff and settings.', 'locked' => true, 'permissions' => $all],
            ['key' => 'manager', 'name' => 'Manager', 'description' => 'Runs the shop day to day: stock, purchases, returns and reports.', 'locked' => false,
                'permissions' => ['pos.sell', 'pos.margin', 'pos.discount', 'pos.wholesale', 'sales.return', 'sales.view', 'products.manage', 'inventory.adjust', 'purchases.manage', 'expenses.manage', 'cash.view', 'reports.view']],
            ['key' => 'cashier', 'name' => 'Cashier', 'description' => 'Makes sales at the counter and sees their own sales.', 'locked' => false,
                'permissions' => ['pos.sell']],
        ];
    }

    /**
     * The demo user for a username, falling back to the owner, with their
     * role's permissions. Stage B reads this from the signed-in user.
     *
     * @return array<string, mixed>
     */
    public static function user(?string $username): array
    {
        $staff = collect(self::all());
        $user = $staff->firstWhere('username', strtolower((string) $username)) ?? $staff->first();
        $role = collect(self::roles())->firstWhere('key', $user['role']);

        return [...$user, 'role_name' => $role['name'], 'permissions' => $role['permissions']];
    }

    /** @return list<array<string, mixed>> */
    public static function all(): array
    {
        $now = Carbon::now();

        return [
            ['id' => 1, 'name' => 'Shop Owner', 'username' => 'owner', 'phone' => '0300 1234567', 'role' => 'owner', 'is_active' => true, 'last_active_at' => $now->copy()->subMinutes(2)->toIso8601String(), 'created_at' => $now->copy()->subDays(75)->toIso8601String()],
            ['id' => 2, 'name' => 'Imran Sheikh', 'username' => 'imran', 'phone' => '0321 4455667', 'role' => 'manager', 'is_active' => true, 'last_active_at' => $now->copy()->subHours(3)->toIso8601String(), 'created_at' => $now->copy()->subDays(74)->toIso8601String()],
            ['id' => 3, 'name' => 'Ali R.', 'username' => 'ali', 'phone' => '0333 9876543', 'role' => 'cashier', 'is_active' => true, 'last_active_at' => $now->copy()->subMinutes(14)->toIso8601String(), 'created_at' => $now->copy()->subDays(70)->toIso8601String()],
            ['id' => 4, 'name' => 'Sana K.', 'username' => 'sana', 'phone' => '0345 1122334', 'role' => 'cashier', 'is_active' => true, 'last_active_at' => $now->copy()->subMinutes(48)->toIso8601String(), 'created_at' => $now->copy()->subDays(52)->toIso8601String()],
            ['id' => 5, 'name' => 'Usman Tariq', 'username' => 'usman', 'phone' => '0301 7788990', 'role' => 'cashier', 'is_active' => false, 'last_active_at' => $now->copy()->subDays(23)->toIso8601String(), 'created_at' => $now->copy()->subDays(68)->toIso8601String()],
        ];
    }

    /**
     * Recent activity, built from the other demo records so it matches them.
     *
     * @return list<array<string, mixed>>
     */
    public static function activity(): array
    {
        $ids = ['Owner' => 1, 'Ali R.' => 3, 'Sana K.' => 4];
        $rows = [];

        foreach (array_slice(DemoSales::sales(), 0, 14) as $sale) {
            if ($sale['discount']) {
                $rows[] = ['type' => 'discount', 'user_id' => $ids[$sale['cashier']], 'action' => 'Gave a discount', 'details' => rs($sale['discount']).' off '.$sale['invoice'], 'created_at' => $sale['created_at']];
            }
            $rows[] = ['type' => 'sale', 'user_id' => $ids[$sale['cashier']], 'action' => 'Made a sale', 'details' => $sale['invoice'].' · '.rs($sale['total']).' by '.$sale['payment'], 'created_at' => $sale['created_at']];
        }
        foreach (DemoSales::returns() as $return) {
            $rows[] = ['type' => 'return', 'user_id' => $ids[$return['user']], 'action' => 'Processed a return', 'details' => $return['reference'].' on '.$return['invoice'].' · '.rs($return['refund']).' refunded', 'created_at' => $return['created_at']];
        }
        foreach (array_filter(DemoInventory::movements(), fn ($m) => in_array($m['type'], ['damaged', 'lost', 'found', 'count'], true)) as $move) {
            $rows[] = ['type' => 'stock', 'user_id' => 2, 'action' => 'Adjusted stock', 'details' => DemoProducts::all()[$move['product_id'] - 1]['name'].' '.($move['quantity'] > 0 ? '+' : '−').abs($move['quantity']).' ('.DemoInventory::TYPES[$move['type']]['label'].')', 'created_at' => $move['created_at']];
        }
        foreach (array_slice(DemoPurchases::all(), 0, 4) as $purchase) {
            $rows[] = ['type' => 'purchase', 'user_id' => 1, 'action' => 'Recorded a purchase', 'details' => $purchase['reference'].' from '.$purchase['supplier'].' · '.rs($purchase['total']), 'created_at' => $purchase['created_at']];
        }
        foreach (array_slice(DemoExpenses::all(), 0, 6) as $expense) {
            $rows[] = ['type' => 'expense', 'user_id' => 1, 'action' => 'Recorded an expense', 'details' => $expense['description'].' · '.rs($expense['amount']), 'created_at' => $expense['created_at']];
        }

        $now = Carbon::now();
        foreach ([[3, 0, 9, 52], [4, 0, 10, 4], [2, 0, 11, 15], [1, 0, 9, 40], [3, 1, 9, 55], [4, 1, 10, 2], [2, 1, 12, 30]] as [$user, $days, $h, $m]) {
            $at = $now->copy()->subDays($days)->setTime($h, $m);
            if ($at->lessThan($now)) {
                $rows[] = ['type' => 'login', 'user_id' => $user, 'action' => 'Signed in', 'details' => 'Counter PC', 'created_at' => $at->toIso8601String()];
            }
        }
        $rows[] = ['type' => 'security', 'user_id' => 5, 'action' => 'Sign-in blocked', 'details' => 'Account is deactivated', 'created_at' => $now->copy()->subDays(2)->setTime(18, 12)->toIso8601String()];
        $rows[] = ['type' => 'staff', 'user_id' => 1, 'action' => 'Deactivated a staff account', 'details' => 'Usman Tariq', 'created_at' => $now->copy()->subDays(23)->setTime(20, 5)->toIso8601String()];
        $rows[] = ['type' => 'settings', 'user_id' => 1, 'action' => 'Changed receipt settings', 'details' => 'Footer message updated', 'created_at' => $now->copy()->subDays(9)->setTime(21, 10)->toIso8601String()];

        $rows = array_values(array_filter($rows, fn ($r) => $r['created_at'] >= $now->copy()->subDays(14)->toIso8601String()));
        usort($rows, fn ($a, $b) => strcmp($b['created_at'], $a['created_at']));

        return array_map(fn ($r, $i) => ['id' => count($rows) - $i, ...$r], $rows, array_keys($rows));
    }
}
