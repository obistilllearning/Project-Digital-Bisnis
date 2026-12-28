<?php

namespace App\Http\Controllers;

use App\Exports\ReportExport;
use App\Models\User;
use App\Reports\SalesReport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response;

/**
 * Akses dibatasi gate `view-reports` lewat middleware route (`can:view-reports`).
 * Catatan: $this->middleware() di constructor tidak tersedia di Laravel 11+.
 *
 * Export: tambahkan ?export=xlsx|csv|pdf|print ke URL laporan mana pun
 * (tombol export di <x-reports-filter-bar> melakukannya otomatis).
 */
class ReportController extends Controller
{
    public function index(): View
    {
        return view('pages.reports.index', ['types' => SalesReport::TYPES]);
    }

    public function summary(Request $request): View|Response
    {
        return $this->render($request, 'summary', fn (SalesReport $r) => $r->summary());
    }

    public function productSales(Request $request): View|Response
    {
        return $this->render($request, 'product-sales', fn (SalesReport $r) => $r->productSales());
    }

    public function closeCashier(Request $request): View|Response
    {
        return $this->render($request, 'close-cashier', fn (SalesReport $r) => $r->closeCashier());
    }

    public function promoUsage(Request $request): View|Response
    {
        return $this->render($request, 'promo-usage', fn (SalesReport $r) => $r->promoUsage());
    }

    public function salesAnalytics(Request $request): View|Response
    {
        return $this->render($request, 'sales-analytics', fn (SalesReport $r) => $r->salesAnalytics());
    }

    public function inventory(Request $request): View|Response
    {
        return $this->render($request, 'inventory', fn (SalesReport $r) => $r->inventory());
    }

    /** Kompatibel dengan URL materi: /reports/export/{type}?format=xlsx */
    public function export(Request $request, string $type): Response
    {
        abort_unless(array_key_exists($type, SalesReport::TYPES), 404);

        return $this->exportResponse($this->report($request), $type, $request->get('format', 'xlsx'));
    }

    // ------------------------------------------------------------------

    private function render(Request $request, string $type, callable $data): View|Response
    {
        $report = $this->report($request);

        if ($request->filled('export')) {
            return $this->exportResponse($report, $type, $request->get('export'));
        }

        return view('pages.reports.'.$type, $data($report) + [
            'report' => $report,
            'type' => $type,
            'title' => SalesReport::TYPES[$type],
            'from' => $report->from,
            'to' => $report->to,
            'kasirList' => User::withTrashed()->whereHas('orders')->orderBy('name')->get(['id', 'name']),
            'categories' => SalesReport::categoryOptions(),
        ]);
    }

    private function report(Request $request): SalesReport
    {
        [$from, $to] = $this->resolveRange($request);

        return new SalesReport($from, $to, array_filter(
            $request->only(['kasir_id', 'payment_method', 'category_id', 'stock_filter']),
            fn ($v) => $v !== null && $v !== ''
        ));
    }

    private function exportResponse(SalesReport $report, string $type, string $format): Response
    {
        abort_unless(auth()->user()->can('export-reports'), 403, __('Export laporan tidak tersedia di paket Anda. Upgrade paket untuk memakainya.'));

        $table = $report->table($type);
        $name = 'laporan-'.$type.'-'.$report->from->format('Ymd').'-'.$report->to->format('Ymd');
        $viewData = $table + ['from' => $report->from, 'to' => $report->to, 'type' => $type];

        return match ($format) {
            'csv' => Excel::download(new ReportExport($table), $name.'.csv', ExcelFormat::CSV),
            'pdf' => Pdf::loadView('pages.reports.pdf', $viewData + ['autoPrint' => false])
                ->setPaper('A4', 'landscape')->download($name.'.pdf'),
            'print' => response()->view('pages.reports.pdf', $viewData + ['autoPrint' => true]),
            default => Excel::download(new ReportExport($table), $name.'.xlsx'),
        };
    }

    /**
     * Periode: ?from=&to= (tanggal) atau ?preset=today|week|month|year.
     * Default bulan ini.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    private function resolveRange(Request $request): array
    {
        try {
            $from = $request->filled('from') ? Carbon::parse($request->get('from'))->startOfDay() : null;
            $to = $request->filled('to') ? Carbon::parse($request->get('to'))->endOfDay() : null;
        } catch (\Throwable) {
            $from = $to = null;
        }

        if (! $from || ! $to) {
            [$from, $to] = match ($request->get('preset', 'month')) {
                'today' => [today(), today()->endOfDay()],
                'week' => [now()->startOfWeek(), today()->endOfDay()],
                'year' => [now()->startOfYear(), today()->endOfDay()],
                default => [now()->startOfMonth(), today()->endOfDay()],
            };
        }

        // Tukar bila terbalik; batasi maksimal 1 tahun supaya query tetap ringan.
        if ($from->gt($to)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }
        if ($from->diffInDays($to) > 366) {
            $from = $to->copy()->subYear()->startOfDay();
        }

        return [$from, $to];
    }
}
