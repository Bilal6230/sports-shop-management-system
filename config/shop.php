<?php

/*
 | Shop details and sidebar navigation.
 | The shop details move to the settings table when Settings goes live.
 */
return [
    'name' => env('SHOP_NAME', 'Sports Shop'),
    'tagline' => 'Management System',
    'address' => 'Shop 14, Main Boulevard, Lahore',
    'phone' => '0300 1234567',
    'currency' => 'Rs.',
    'invoice_footer' => 'Thank you for shopping with us! Exchange within 7 days with this receipt.',

    // `permission` decides who sees the link; routes/web.php protects the page itself.
    'navigation' => [
        'Main' => [
            ['label' => 'POS / New Sale', 'route' => 'pos', 'permission' => 'pos.sell', 'icon' => 'scan-barcode', 'shortcut' => 'F1'],
            ['label' => 'Dashboard', 'route' => 'dashboard', 'permission' => 'reports.view', 'icon' => 'layout-dashboard'],
        ],
        'Stock Management' => [
            ['label' => 'Products', 'route' => 'products', 'permission' => 'products.manage', 'icon' => 'package'],
            ['label' => 'Inventory', 'route' => 'inventory', 'permission' => 'inventory.adjust', 'icon' => 'boxes'],
        ],
        'Shop Operations' => [
            ['label' => 'Purchases', 'route' => 'purchases', 'permission' => 'purchases.manage', 'icon' => 'truck'],
            ['label' => 'Sales History', 'route' => 'sales', 'permission' => null, 'icon' => 'receipt-text'],
        ],
        'Finance' => [
            ['label' => 'Expenses', 'route' => 'expenses', 'permission' => 'expenses.manage', 'icon' => 'wallet'],
            ['label' => 'Cash Management', 'route' => 'cash', 'permission' => 'cash.view', 'icon' => 'banknote'],
            ['label' => 'Reports', 'route' => 'reports', 'permission' => 'reports.view', 'icon' => 'chart-column'],
        ],
        'Administration' => [
            ['label' => 'Staff Management', 'route' => 'staff', 'permission' => 'staff.manage', 'icon' => 'users'],
            ['label' => 'Settings', 'route' => 'settings', 'permission' => 'settings.manage', 'icon' => 'settings'],
        ],
    ],
];
