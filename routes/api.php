<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CashSessionController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\PromoController;
use App\Http\Controllers\Api\RefundController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\TaxController;
use App\Http\Controllers\Api\TenantController;
use Illuminate\Support\Facades\Route;

// Publik
Route::post('login', [AuthController::class, 'login'])->middleware('throttle:5,1');
Route::post('register', [TenantController::class, 'register'])->middleware('throttle:5,1'); // daftar cafe baru
Route::get('plans', [TenantController::class, 'plans']);
Route::get('privacy', fn () => response()->view('legal.privacy')->header('Content-Type', 'text/html; charset=UTF-8'));

Route::post('logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');

// Tetap bisa dipakai walau langganan habis
Route::middleware(['auth:sanctum', 'tenant'])->group(function () {
    Route::get('me', [AuthController::class, 'me']);
    Route::get('user', [AuthController::class, 'me']); // legacy compat
    Route::delete('account', [AuthController::class, 'deleteAccount']);
    Route::get('subscription', [TenantController::class, 'show']);
});

// Data cafe: terisolasi per tenant; langganan habis = hanya bisa membaca
Route::middleware(['auth:sanctum', 'tenant', 'subscribed'])->group(function () {
    // Produk
    Route::apiResource('products', ProductController::class)->only(['index', 'show', 'store', 'update']);
    Route::post('products/{product}', [ProductController::class, 'update'])->whereNumber('product'); // multipart workaround

    // Pesanan
    Route::get('orders/kasir/{kasirId}', [OrderController::class, 'getByKasirId'])->whereNumber('kasirId');
    Route::post('orders/{order}/refund', [RefundController::class, 'store'])->whereNumber('order');
    Route::apiResource('orders', OrderController::class)->only(['index', 'show', 'store']);

    // Kategori (read-only)
    Route::get('list-categories', [CategoryController::class, 'index']);
    Route::get('categories', [CategoryController::class, 'index']);

    // Laporan (admin/owner — dicek di controller)
    Route::prefix('reports')->controller(ReportController::class)->group(function () {
        Route::get('summary', 'summary');
        Route::get('product-sales', 'productSales');
        Route::get('close-cashier', 'closeCashier');
    });

    // Cash session
    Route::prefix('cash-sessions')->controller(CashSessionController::class)->group(function () {
        Route::get('/', 'index');
        Route::get('current', 'current');
        Route::post('open', 'open');
        Route::get('{id}', 'show')->whereNumber('id');
        Route::get('{id}/summary', 'summary')->whereNumber('id');
        Route::post('{id}/close', 'close')->whereNumber('id');
    });

    // Promo
    Route::prefix('promos')->controller(PromoController::class)->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::post('apply', 'apply');
        Route::get('{promo}', 'show');
        Route::put('{promo}', 'update');
        Route::post('{promo}/toggle', 'toggle');
        Route::delete('{promo}', 'destroy');
    });

    // Pajak
    Route::prefix('taxes')->controller(TaxController::class)->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::post('calculate', 'calculate');
        Route::get('{tax}', 'show');
        Route::put('{tax}', 'update');
        Route::post('{tax}/toggle', 'toggle');
        Route::delete('{tax}', 'destroy');
    });
});
