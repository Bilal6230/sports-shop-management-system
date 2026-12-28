<?php

/*
 | The logo that comes with the app, sidebar navigation, and what every
 | setting is until the owner saves the Settings page.
 */
return [
    // Files in public/. The receipt version is pure black and white for thermal printers.
    'logo' => 'images/logo.webp',
    'logo_receipt' => 'images/logo-receipt.png',
    'currency' => 'Rs.',

    // Don't read these directly. setting('shop.name') gives what the owner saved, or this.
    'defaults' => [
        'shop' => [
            'name' => env('SHOP_NAME', 'Shahzaib Sports'),
            'tagline' => '',
            'address' => '6C, Hameed Center, Anarkali Bazar, Arifwala',
            'phone' => '0300 1234567',
            'email' => '',
            'ntn' => '',
            'logo' => null, // The name of an uploaded logo. Without one, the logo above is used.
        ],
        'receipt' => [
            'paper' => '80mm',
            'prefix' => 'INV-',
            'show_logo' => true,
            'show_address' => true,
            'show_cashier' => true,
            'auto_print' => false,
            'footer' => 'Thank you for shopping with us! Exchange within 7 days with this receipt.',
        ],
        'sales' => [
            'max_discount' => 10,
            'allow_wholesale' => true,
            'return_days' => 7,
            'allow_negative_stock' => false,
            'low_stock_default' => 5,
        ],
        // Cash is always on.
        'payments' => [
            'Bank' => ['enabled' => true, 'details' => ''],
            'JazzCash' => ['enabled' => true, 'details' => ''],
            'Easypaisa' => ['enabled' => true, 'details' => ''],
        ],
    ],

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
