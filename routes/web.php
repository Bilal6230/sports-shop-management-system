<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\CashController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SalesController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\StaffController;
use Illuminate\Support\Facades\Route;

/*
 | Login, staff, My account, products and inventory are live. The other screens
 | still run on dummy data from app/Demo, but are already limited to the roles
 | that may open them.
 */

Route::redirect('/', '/login');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

// auth.session signs a device out once the account's password has changed elsewhere.
Route::middleware(['auth', 'auth.session', 'active'])->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/new-password', [AccountController::class, 'newPassword'])->name('password.new');
    Route::post('/new-password', [AccountController::class, 'storeNewPassword'])->name('password.store');

    Route::middleware('password.changed')->group(function () {
        Route::get('/pos', PosController::class)->middleware('can:pos.sell')->name('pos');
        Route::get('/dashboard', DashboardController::class)->middleware('can:reports.view')->name('dashboard');
        Route::get('/purchases', PurchaseController::class)->middleware('can:purchases.manage')->name('purchases');
        // Everyone can open Sales History; without sales.view it only has their own sales.
        Route::get('/sales', SalesController::class)->name('sales');
        Route::get('/expenses', ExpenseController::class)->middleware('can:expenses.manage')->name('expenses');
        Route::get('/cash', CashController::class)->middleware('can:cash.view')->name('cash');
        Route::get('/reports', ReportController::class)->middleware('can:reports.view')->name('reports');

        Route::middleware('can:products.manage')->group(function () {
            Route::get('/products', [ProductController::class, 'index'])->name('products');
            Route::post('/products', [ProductController::class, 'store'])->name('products.store');
            Route::put('/products/status', [ProductController::class, 'updateStatus'])->name('products.status');
            Route::put('/products/{product}', [ProductController::class, 'update'])->name('products.update');
            Route::apiResource('categories', CategoryController::class)->only(['store', 'update', 'destroy']);
            Route::apiResource('brands', BrandController::class)->only(['store', 'update', 'destroy']);
        });

        Route::middleware('can:inventory.adjust')->controller(InventoryController::class)->group(function () {
            Route::get('/inventory', 'index')->name('inventory');
            Route::post('/inventory/adjustments', 'adjust')->name('inventory.adjust');
            Route::get('/inventory/{size}/history', 'history')->name('inventory.history');
        });

        Route::middleware('can:staff.manage')->controller(StaffController::class)->group(function () {
            Route::get('/staff', 'index')->name('staff');
            Route::post('/staff', 'store')->name('staff.store');
            Route::put('/staff/roles', 'updateRoles')->name('staff.roles');
            Route::patch('/staff/{user}', 'update')->name('staff.update');
            Route::put('/staff/{user}/password', 'resetPassword')->name('staff.password');
            Route::put('/staff/{user}/status', 'updateStatus')->name('staff.status');
        });

        // Everyone can open My account here; the shop's settings need settings.manage.
        Route::get('/settings', SettingsController::class)->name('settings');
        Route::patch('/account', [AccountController::class, 'update'])->name('account.update');
        Route::put('/account/password', [AccountController::class, 'updatePassword'])->name('account.password');
        Route::delete('/account/sessions', [AccountController::class, 'signOutOthers'])->name('account.sessions');
    });
});

// Design review pages: every UI component, and the error pages.
if (! app()->isProduction()) {
    Route::view('/design-system', 'pages.design-system')->middleware('auth')->name('design-system');
    Route::get('/preview/{code}', fn (int $code) => abort($code))->whereIn('code', ['403', '404', '500'])->name('preview.error');
}
