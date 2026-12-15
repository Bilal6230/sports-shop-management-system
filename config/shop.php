<?php

/*
 | Shop details and navigation for the frontend prototype.
 | In Stage B the shop details move to the settings table.
 */
return [
    'name' => env('SHOP_NAME', 'Sports Shop'),
    'tagline' => 'Management System',
    'address' => 'Shop 14, Main Boulevard, Lahore',
    'phone' => '0300 1234567',
    'currency' => 'Rs.',
    'invoice_footer' => 'Thank you for shopping with us! Exchange within 7 days with this receipt.',

    'navigation' => [
        'Main' => [
            ['label' => 'POS / New Sale', 'route' => 'pos', 'icon' => 'scan-barcode', 'shortcut' => 'F1'],
            ['label' => 'Dashboard', 'route' => 'dashboard', 'icon' => 'layout-dashboard'],
        ],
        'Stock Management' => [
            ['label' => 'Products', 'route' => 'products', 'icon' => 'package'],
            ['label' => 'Inventory', 'route' => 'inventory', 'icon' => 'boxes'],
        ],
        'Shop Operations' => [
            ['label' => 'Purchases', 'route' => 'purchases', 'icon' => 'truck'],
            ['label' => 'Sales History', 'route' => 'sales', 'icon' => 'receipt-text'],
        ],
        'Finance' => [
            ['label' => 'Expenses', 'route' => 'expenses', 'icon' => 'wallet'],
            ['label' => 'Cash Management', 'route' => 'cash', 'icon' => 'banknote'],
            ['label' => 'Reports', 'route' => 'reports', 'icon' => 'chart-column'],
        ],
        'Administration' => [
            ['label' => 'Staff Management', 'route' => 'staff', 'icon' => 'users'],
            ['label' => 'Settings', 'route' => 'settings', 'icon' => 'settings'],
        ],
    ],
];
