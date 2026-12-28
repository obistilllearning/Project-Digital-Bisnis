<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\SubscriptionController as AdminSubscriptionController;
use App\Http\Controllers\Admin\TenantController as AdminTenantController;
use App\Http\Controllers\CashSessionController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PromoController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\TaxController;
use App\Http\Controllers\UserController;
use App\Models\Plan;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;

Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('home');
    }

    return view('pages.landing', ['plans' => Plan::orderBy('sort_order')->get()]);
});

$noCache = 'cache.headers:no_store;no_cache;must_revalidate;max_age=0';

// Data cafe: terisolasi per tenant; langganan habis = hanya bisa membaca
Route::middleware(['auth', 'tenant', 'subscribed', $noCache])->group(function () {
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
});

// Tetap bisa dibuka walau langganan habis
Route::middleware(['auth', 'tenant', $noCache])->group(function () {
    // Profil sendiri (self-service)
    Route::prefix('profile')->name('profile.')->controller(ProfileController::class)->group(function () {
        Route::get('/', 'show')->name('show');
        Route::put('/', 'update')->name('update');
        Route::put('password', 'updatePassword')->name('password');
        Route::delete('/', 'destroy')->name('destroy');
    });

    // Langganan & profil cafe — hanya owner
    Route::prefix('subscription')->name('subscription.')->middleware('can:manage-subscription')->controller(SubscriptionController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::put('store', 'updateStore')->name('update-store');
    });
});

// Panel pemilik SaaS
Route::prefix('admin')->name('admin.')->middleware(['auth', 'super-admin', $noCache])->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('tenants', [AdminTenantController::class, 'index'])->name('tenants.index');
    Route::get('tenants/{tenant}', [AdminTenantController::class, 'show'])->name('tenants.show');
    Route::post('tenants/{tenant}/toggle', [AdminTenantController::class, 'toggle'])->name('tenants.toggle');
    Route::post('tenants/{tenant}/extend', [AdminTenantController::class, 'extend'])->name('tenants.extend');
    Route::post('subscriptions/{subscription}/confirm', [AdminSubscriptionController::class, 'confirm'])->name('subscriptions.confirm');
    Route::post('subscriptions/{subscription}/reject', [AdminSubscriptionController::class, 'reject'])->name('subscriptions.reject');
});

// Step 05 — halaman demo semua komponen Blade (hanya untuk development).
Route::middleware(['auth', 'tenant'])->get('showcase', function () {
    // Contoh pesan error supaya tampilan validasi ikut terlihat.
    view()->share('errors', (new ViewErrorBag)->put('default', new MessageBag([
        'email_demo' => __('Format email tidak valid.'),
    ])));

    return view('pages._component-showcase');
})->name('showcase');
