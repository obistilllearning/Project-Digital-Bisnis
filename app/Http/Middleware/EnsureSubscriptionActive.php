<?php

namespace App\Http\Middleware;

use App\Http\Responses\ApiResponse;
use App\Tenancy\CurrentTenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Langganan habis → mode baca saja: data & laporan tetap bisa dilihat,
 * tetapi transaksi dan perubahan data ditolak sampai diperpanjang.
 */
class EnsureSubscriptionActive
{
    public function __construct(private CurrentTenant $current) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethodSafe() || $this->current->get()->subscriptionActive()) {
            return $next($request);
        }

        $message = __('Masa langganan cafe Anda sudah berakhir. Perpanjang paket untuk melanjutkan.');

        return $request->is('api/*')
            ? ApiResponse::error($message, 403, code: 'SUBSCRIPTION_EXPIRED')
            : redirect()->route('subscription.index')->with('error', $message);
    }
}
