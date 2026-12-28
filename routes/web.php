<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\CashController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpenseCategoryController;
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
use App\Http\Controllers\SupplierController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');
Route::get('/shop-logo/{file}', [SettingsController::class, 'logo'])->where('file', '[a-z0-9]{40}\.(png|jpg|webp)')->name('shop.logo');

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
        Route::middleware('can:pos.sell')->controller(PosController::class)->group(function () {
            Route::get('/pos', 'index')->name('pos');
            Route::get('/pos/products', 'products')->name('pos.products');
            Route::post('/pos/sales', 'store')->name('pos.sales.store');
        });
        Route::get('/dashboard', DashboardController::class)->middleware('can:reports.view')->name('dashboard');
        // Everyone can open Sales History; without sales.view it only has their own sales.
        Route::controller(SalesController::class)->group(function () {
            Route::get('/sales', 'index')->name('sales');
            Route::get('/sales/list', 'list')->name('sales.list');
            Route::get('/sales/export', 'export')->name('sales.export');
            Route::get('/sales/{sale}', 'show')->whereNumber('sale')->name('sales.show');
            // Staff can cancel their own sales; anyone else's needs sales.cancel.
            Route::put('/sales/{sale}/cancel', 'cancel')->whereNumber('sale')->name('sales.cancel');

            Route::middleware('can:sales.return')->group(function () {
                Route::get('/sales/products', 'products')->name('sales.products');
                Route::post('/sales/{sale}/returns', 'storeReturn')->whereNumber('sale')->name('sales.returns.store');
            });
        });
        Route::middleware('can:expenses.manage')->group(function () {
            Route::controller(ExpenseController::class)->group(function () {
                Route::get('/expenses', 'index')->name('expenses');
                Route::get('/expenses/list', 'list')->name('expenses.list');
                Route::get('/expenses/export', 'export')->name('expenses.export');
                Route::post('/expenses', 'store')->name('expenses.store');
                Route::put('/expenses/{expense}', 'update')->name('expenses.update');
                Route::delete('/expenses/{expense}', 'destroy')->name('expenses.destroy');
            });
            Route::apiResource('expense-categories', ExpenseCategoryController::class)->only(['store', 'update', 'destroy'])->parameters(['expense-categories' => 'category']);
        });

        Route::middleware('can:cash.view')->controller(CashController::class)->group(function () {
            Route::get('/cash', 'index')->name('cash');
            Route::get('/cash/list', 'list')->name('cash.list');
            Route::get('/cash/export', 'export')->name('cash.export');

            Route::middleware('can:cash.manage')->group(function () {
                Route::post('/cash/transfers', 'transfer')->name('cash.transfer');
                Route::put('/cash/transfers/{transfer}/cancel', 'cancelTransfer')->name('cash.transfer.cancel');
                Route::put('/cash/opening', 'updateOpening')->name('cash.opening');
            });
        });

        Route::middleware('can:reports.view')->controller(ReportController::class)->group(function () {
            Route::get('/reports', 'index')->name('reports');
            Route::get('/reports/show', 'show')->name('reports.show');
        });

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

        Route::middleware('can:purchases.manage')->group(function () {
            Route::controller(PurchaseController::class)->group(function () {
                Route::get('/purchases', 'index')->name('purchases');
                Route::post('/purchases', 'store')->name('purchases.store');
                Route::put('/purchases/{purchase}/cancel', 'cancel')->name('purchases.cancel');
                Route::post('/purchases/{purchase}/returns', 'storeReturn')->name('purchases.returns.store');
                Route::put('/supplier-returns/{return}/cancel', 'cancelReturn')->name('purchases.returns.cancel');
            });

            // The parties and their khata, on the Purchases page.
            Route::apiResource('suppliers', SupplierController::class)->only(['store', 'update', 'destroy']);
            Route::controller(SupplierController::class)->group(function () {
                Route::get('/suppliers/{supplier}/khata', 'khata')->name('suppliers.khata');
                Route::post('/suppliers/{supplier}/payments', 'pay')->name('suppliers.pay');
                Route::put('/supplier-payments/{payment}/cancel', 'cancelPayment')->name('suppliers.payments.cancel');
            });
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
        Route::put('/settings', [SettingsController::class, 'update'])->middleware('can:settings.manage')->name('settings.update');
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
