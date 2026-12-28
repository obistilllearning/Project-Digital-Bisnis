<?php

namespace App\Http\Controllers;

use App\Models\CashSession;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CashSessionController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', CashSession::class);

        $user = $request->user();

        $sessions = CashSession::with('user:id,name')
            ->withCount('orders')
            ->when(! $user->isAdmin(), fn ($q) => $q->forUser($user->id))
            ->when($request->status === 'open', fn ($q) => $q->whereNull('closed_at'))
            ->when($request->status === 'closed', fn ($q) => $q->whereNotNull('closed_at'))
            ->when($request->filled('date_from'), fn ($q) => $q->whereDate('opened_at', '>=', $request->date_from))
            ->when($request->filled('date_to'), fn ($q) => $q->whereDate('opened_at', '<=', $request->date_to))
            ->latest('opened_at')
            ->paginate(20)
            ->withQueryString();

        $mySession = CashSession::currentFor($user->id);

        // Statistik: admin melihat semua kasir, kasir hanya miliknya.
        $scope = fn ($q) => $user->isAdmin() ? $q : $q->where('user_id', $user->id);
        $stats = [
            'open_now' => $scope(CashSession::open())->count(),
            'closed_today' => $scope(CashSession::whereDate('closed_at', today()))->count(),
            'variance_today' => (int) $scope(CashSession::whereDate('closed_at', today()))->sum('variance'),
            // Uang tunai masuk = total order lunas (bukan amount_paid yang termasuk kembalian).
            'cash_revenue_today' => (int) Order::visibleTo($user)
                ->whereDate('transaction_time', today())
                ->where('payment_method', 'cash')
                ->where('status', Order::STATUS_PAID)
                ->sum('total_price'),
        ];

        return view('pages.cash-sessions.index', compact('sessions', 'mySession', 'stats'));
    }

    public function open(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'shift_label' => ['required', Rule::in(CashSession::SHIFTS)],
            'opening_float' => ['required', 'integer', 'min:0'],
            'opening_note' => ['nullable', 'string', 'max:500'],
        ], [], [
            'shift_label' => 'shift',
            'opening_float' => 'modal awal',
            'opening_note' => 'catatan',
        ]);

        if (CashSession::open()->forUser($request->user()->id)->exists()) {
            return back()->with('error', __('Anda sudah punya shift aktif.'));
        }

        $session = CashSession::create($data + [
            'user_id' => $request->user()->id,
            'opened_at' => now(),
        ]);

        return redirect()->route('cash-session.show', $session)->with('success', __('Shift dibuka.'));
    }

    public function show(CashSession $cashSession): View
    {
        $this->authorize('view', $cashSession);

        $cashSession->load('user:id,name');
        $orders = $cashSession->orders()->latest('transaction_time')->get();
        $revenueByMethod = $cashSession->revenueByMethod();
        $cashRevenue = $cashSession->cashRevenue();

        // Shift tertutup: pakai angka yang tersimpan saat penutupan.
        $expectedCash = $cashSession->is_open
            ? $cashSession->computeExpected()
            : (int) $cashSession->expected_cash;

        return view('pages.cash-sessions.show', compact('cashSession', 'orders', 'revenueByMethod', 'cashRevenue', 'expectedCash'));
    }

    public function close(Request $request, CashSession $cashSession): RedirectResponse
    {
        // Pemilik shift atau admin/owner (Policy view).
        $this->authorize('view', $cashSession);

        if (! $cashSession->is_open) {
            return back()->with('error', __('Shift sudah ditutup.'));
        }

        $data = $request->validate([
            'physical_count' => ['required', 'integer', 'min:0'],
            'cash_in' => ['nullable', 'integer', 'min:0'],
            'cash_out' => ['nullable', 'integer', 'min:0'],
            'closing_note' => ['nullable', 'string', 'max:500'],
        ], [], [
            'physical_count' => 'hitung fisik',
            'cash_in' => 'cash in',
            'cash_out' => 'cash out',
        ]);

        $cashSession->closeWith([
            'physical_count' => (int) $data['physical_count'],
            'cash_in' => (int) ($data['cash_in'] ?? 0),
            'cash_out' => (int) ($data['cash_out'] ?? 0),
            'closing_note' => $data['closing_note'] ?? null,
        ]);
        $variance = $cashSession->variance;

        return redirect()->route('cash-session.show', $cashSession)->with(
            $variance === 0 ? 'success' : 'error',
            $variance === 0
                ? __('Shift ditutup. Kas seimbang.')
                : __('Shift ditutup dengan selisih :v.', ['v' => rupiah($variance)])
        );
    }

    public function forceClose(Request $request, CashSession $cashSession): RedirectResponse
    {
        $this->authorize('forceClose', $cashSession);

        $expected = $cashSession->computeExpected();

        // Uang fisik tidak dihitung → physical_count & variance dibiarkan kosong
        // (bukan diasumsikan seimbang) supaya jelas di laporan audit.
        $cashSession->update([
            'expected_cash' => $expected,
            'physical_count' => null,
            'variance' => null,
            'closing_note' => trim(($cashSession->closing_note ? $cashSession->closing_note.' ' : '')
                .__('[Ditutup paksa oleh :name pada :time]', ['name' => $request->user()->name, 'time' => formatDate(now())])),
            'closed_at' => now(),
        ]);

        return back()->with('success', __('Shift :kasir ditutup paksa.', ['kasir' => $cashSession->user->name ?? '']));
    }
}
