<?php

use App\Http\Controllers\CashSessionController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PromoController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\TaxController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('home');
    }

    return view('pages.auth.login');
});

Route::middleware(['auth', 'cache.headers:no_store;no_cache;must_revalidate;max_age=0'])->group(function () {
    Route::get('home', [DashboardController::class, 'index'])->name('home');

    // Master data
    Route::resource('categories', CategoryController::class);
    Route::delete('product/bulk', [ProductController::class, 'bulkDestroy'])->name('product.bulk-destroy');
    Route::resource('product', ProductController::class);
    Route::resource('user', UserController::class);
    Route::post('promo/{promo}/toggle', [PromoController::class, 'toggle'])->name('promo.toggle');
    Route::resource('promo', PromoController::class)->except(['show']);
    Route::post('tax/{tax}/toggle', [TaxController::class, 'toggle'])->name('tax.toggle');
    Route::resource('tax', TaxController::class)->except(['show']);

    // Transaksi
    Route::get('order/export', [OrderController::class, 'export'])->name('order.export');
    Route::get('order/{order}/receipt', [OrderController::class, 'receipt'])->name('order.receipt');
    Route::get('order/{order}/invoice-pdf', [OrderController::class, 'invoicePdf'])->name('order.invoice-pdf');
    Route::post('order/{order}/refund', [OrderController::class, 'refund'])->name('order.refund');
    Route::resource('order', OrderController::class)->only(['index', 'show', 'destroy']);

    Route::prefix('cash-sessions')->name('cash-session.')->controller(CashSessionController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('open', 'open')->name('open');
        Route::get('{cashSession}', 'show')->name('show');
        Route::post('{cashSession}/close', 'close')->name('close');
        Route::post('{cashSession}/force-close', 'forceClose')->name('force-close');
    });

    // Laporan — hanya admin/owner (gate view-reports)
    Route::prefix('reports')->name('reports.')->middleware('can:view-reports')->controller(ReportController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('summary', 'summary')->name('summary');
        Route::get('product-sales', 'productSales')->name('product-sales');
        Route::get('close-cashier', 'closeCashier')->name('close-cashier');
        Route::get('promo-usage', 'promoUsage')->name('promo-usage');
        Route::get('sales-analytics', 'salesAnalytics')->name('sales-analytics');
        Route::get('inventory', 'inventory')->name('inventory');
        Route::get('export/{type}', 'export')->name('export');
    });

    // Profil sendiri (self-service)
    Route::prefix('profile')->name('profile.')->controller(ProfileController::class)->group(function () {
        Route::get('/', 'show')->name('show');
        Route::put('/', 'update')->name('update');
        Route::put('password', 'updatePassword')->name('password');
        Route::delete('/', 'destroy')->name('destroy');
    });
});

// Step 05 — halaman demo semua komponen Blade (hanya untuk development).
Route::middleware('auth')->get('showcase', function () {
    // Contoh pesan error supaya tampilan validasi ikut terlihat.
    view()->share('errors', (new \Illuminate\Support\ViewErrorBag)->put('default', new \Illuminate\Support\MessageBag([
        'email_demo' => __('Format email tidak valid.'),
    ])));

    return view('pages._component-showcase');
})->name('showcase');

