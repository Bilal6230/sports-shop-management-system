<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;

/*
 | Stage A (frontend prototype): every screen runs on dummy data from app/Demo.
 | Login is for show only; any input signs in. Real auth arrives in Stage B (B1).
 */

Route::redirect('/', '/login');

Route::get('/login', [LoginController::class, 'show'])->name('login');
Route::post('/login', [LoginController::class, 'store'])->name('login.store');
Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

Route::get('/pos', PosController::class)->name('pos');
Route::get('/dashboard', DashboardController::class)->name('dashboard');
Route::get('/products', ProductController::class)->name('products');

// Screens planned for later Stage A phases. Each shows a "coming next" state.
$upcoming = [
    'inventory' => ['Inventory', 'A4', 'boxes', 'Live stock table with low and out-of-stock filters, damaged and lost stock, movement history.'],
    'purchases' => ['Purchases', 'A5', 'truck', 'Multi-item purchase entry, purchase invoices and history.'],
    'sales' => ['Sales History', 'A5', 'receipt-text', 'All sales, returns and exchanges against the original invoice.'],
    'expenses' => ['Expenses', 'A6', 'wallet', 'Expense entry with categories and searchable history.'],
    'cash' => ['Cash Management', 'A6', 'banknote', 'Balances per payment account and full transaction history.'],
    'reports' => ['Reports', 'A7', 'chart-column', 'Sales, profit & loss, stock, purchase, expense and product performance reports.'],
    'staff' => ['Staff Management', 'A8', 'users', 'Staff accounts, roles and permissions, and activity logs.'],
    'settings' => ['Settings', 'A8', 'settings', 'Shop profile, invoice and receipt options, payment accounts and password.'],
];

foreach ($upcoming as $route => [$title, $phase, $icon, $summary]) {
    Route::view("/{$route}", 'pages.upcoming', compact('title', 'phase', 'icon', 'summary'))->name($route);
}

// Internal design review page: every UI component in one place.
Route::view('/design-system', 'pages.design-system')->name('design-system');

// Preview the error pages during design review.
Route::get('/preview/{code}', fn (int $code) => abort($code))->whereIn('code', ['403', '404', '500'])->name('preview.error');
