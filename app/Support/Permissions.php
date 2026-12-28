<?php

namespace App\Support;

/**
 * Everything a role can be allowed to do. The Roles screen lists these in
 * this order, and each key is also a Gate ability (`can:reports.view`).
 */
final class Permissions
{
    /** Group => [key => [label, description]] */
    public const GROUPS = [
        'Sales' => [
            'pos.sell' => ['Make sales at the POS', 'Search products, take payment and print receipts.'],
            'pos.margin' => ['See cost price and margin', 'Shows the cost and how much room there is to bargain on each item.'],
            'pos.discount' => ['Bargain down to cost price', 'Without this, staff can only go down to the cashier discount limit.'],
            'pos.wholesale' => ['Sell at wholesale price', 'Switch a sale to wholesale prices.'],
            'sales.return' => ['Process returns and exchanges', 'Refund money and put items back in stock.'],
            'sales.view' => ['See all sales history', 'Without this, staff only see their own sales.'],
            'sales.cancel' => ['Cancel anyone’s sale', 'Without this, staff can only cancel their own sales.'],
        ],
        'Stock' => [
            'products.manage' => ['Add and edit products', 'Including prices, codes and categories.'],
            'inventory.adjust' => ['Adjust stock', 'Record damaged, lost, found and stock counts.'],
            'purchases.manage' => ['Record purchases', 'Add stock, pay parties and see their khata.'],
        ],
        'Money' => [
            'expenses.manage' => ['Record expenses', 'Pay rent, bills and other costs.'],
            'cash.view' => ['See cash balances', 'Shop cash, bank and wallet balances.'],
            'cash.manage' => ['Move money between accounts', 'Record cash put in the bank, and set the starting balances.'],
            'reports.view' => ['See reports and profit', 'Dashboard, sales, profit & loss, stock value and more.'],
        ],
        'Admin' => [
            'staff.manage' => ['Manage staff accounts', 'Add staff, change roles, reset passwords.'],
            'settings.manage' => ['Change shop settings', 'Shop details, receipts and payment accounts.'],
        ],
    ];

    /** @return list<string> */
    public static function keys(): array
    {
        return array_merge(...array_values(array_map(array_keys(...), self::GROUPS)));
    }
}
