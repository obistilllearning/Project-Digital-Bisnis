<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Reports\SalesReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Laporan untuk aplikasi (admin/owner). Query sama dengan laporan web. */
class ReportController extends Controller
{
    public function summary(Request $request): JsonResponse
    {
        $d = $this->report($request)->summary();

        return ApiResponse::success([
            'stats' => $d['stats'],
            'daily' => $d['daily']->values(),
            'per_kasir' => $d['perKasir'],
            'payment_breakdown' => $d['paymentBreakdown'],
        ], meta: $this->meta($request));
    }

    public function productSales(Request $request): JsonResponse
    {
        $d = $this->report($request)->productSales();

        return ApiResponse::success([
            'rows' => $d['rows'],
            'total_revenue' => $d['totalRevenue'],
            'total_qty' => $d['totalQty'],
        ], meta: $this->meta($request));
    }

    public function closeCashier(Request $request): JsonResponse
    {
        $d = $this->report($request)->closeCashier();

        return ApiResponse::success(['rows' => $d['rows'], 'totals' => $d['totals']], meta: $this->meta($request));
    }

    private function report(Request $request): SalesReport
    {
        $this->authorize('view-reports');

        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $from = $request->filled('from') ? Carbon::parse($request->from)->startOfDay() : today();
        $to = $request->filled('to') ? Carbon::parse($request->to)->endOfDay() : today()->endOfDay();

        return new SalesReport($from, $to, array_filter($request->only(['kasir_id', 'payment_method', 'category_id'])));
    }

    private function meta(Request $request): array
    {
        return [
            'from' => $request->get('from', today()->toDateString()),
            'to' => $request->get('to', today()->toDateString()),
        ];
    }
}
