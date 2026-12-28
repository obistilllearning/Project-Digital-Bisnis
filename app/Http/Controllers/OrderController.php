<?php

namespace App\Http\Controllers;

use App\Actions\RefundOrder;
use App\Exports\OrdersExport;
use App\Models\Order;
use App\Models\User;
use App\Tenancy\CurrentTenant;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class OrderController extends Controller
{
    private const FILTERS = ['q', 'date_from', 'date_to', 'payment_method', 'kasir_id', 'status'];

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Order::class);

        $user = $request->user();
        $filters = $this->filters($request);

        // Kasir otomatis hanya melihat order miliknya (list), Policy menjaga detail.
        $query = Order::with('kasir:id,name')->visibleTo($user)->filter($filters);

        $totalRevenue = (int) (clone $query)->where('status', Order::STATUS_PAID)->sum('total_price');
        $orders = $query->latest('transaction_time')->latest('id')->paginate(20)->withQueryString();

        $kasirList = $user->isAdmin()
            ? User::withTrashed()->whereHas('orders')->orderBy('name')->get(['id', 'name'])
            : collect();
        $paymentMethods = config('pos.payment_methods');

        return view('pages.orders.index', compact('orders', 'totalRevenue', 'kasirList', 'paymentMethods'));
    }

    public function show(Order $order): View
    {
        $this->authorize('view', $order);

        $order->load(['kasir:id,name', 'promo:id,name,code', 'refundedBy:id,name']);
        $orderItems = $order->orderItems()->with('product:id,name,image')->get();

        return view('pages.orders.view', compact('order', 'orderItems'));
    }

    public function destroy(Order $order): RedirectResponse
    {
        $this->authorize('delete', $order);

        DB::transaction(function () use ($order) {
            // Kembalikan stok untuk order yang dihapus selama belum pernah di-refund.
            if ($order->status !== Order::STATUS_REFUNDED) {
                foreach ($order->orderItems as $item) {
                    $item->product?->increment('stock', $item->quantity);
                }
            }
            $order->delete(); // order_items ikut terhapus (cascade)
        });

        return redirect()->route('order.index')
            ->with('success', __('messages.deleted', ['resource' => 'Pesanan']));
    }

    public function refund(Request $request, Order $order, RefundOrder $refund): RedirectResponse
    {
        $this->authorize('refund', $order);

        $data = $request->validate([
            'reason' => ['required', 'string', 'max:64'],
            'note' => ['nullable', 'string', 'max:500'],
        ], [], ['reason' => 'alasan refund', 'note' => 'catatan']);

        $refund($order, $request->user(), $data['reason'], $data['note'] ?? null);

        return redirect()->route('order.show', $order)
            ->with('success', __('Pesanan :no berhasil di-refund. Stok dikembalikan.', ['no' => $order->order_number]));
    }

    public function receipt(Order $order): View
    {
        $this->authorize('view', $order);

        $orderItems = $order->orderItems()->with('product:id,name')->get();

        return view('pages.orders.receipt', compact('order', 'orderItems'));
    }

    public function invoicePdf(Order $order): Response
    {
        $this->authorize('view', $order);

        $order->load('kasir:id,name');
        $orderItems = $order->orderItems()->with('product:id,name')->get();

        return Pdf::loadView('pages.orders.invoice-pdf', compact('order', 'orderItems'))
            ->setPaper('A4')
            ->download('invoice-'.$order->order_number.'.pdf');
    }

    public function export(Request $request): BinaryFileResponse
    {
        $this->authorize('viewAny', Order::class);

        abort_unless(app(CurrentTenant::class)->get()->canExport(), 403, __('Export tidak tersedia di paket Anda. Upgrade paket untuk memakainya.'));

        // Filter yang sama dengan halaman index + batasan kasir.
        return Excel::download(
            new OrdersExport($this->filters($request), $request->user()),
            'pesanan-'.now()->format('Ymd-His').'.xlsx'
        );
    }

    /** @return array<string, mixed> */
    private function filters(Request $request): array
    {
        $filters = array_filter($request->only(self::FILTERS), fn ($v) => $v !== null && $v !== '');

        // Filter kasir hanya relevan untuk admin/owner.
        if (! $request->user()->isAdmin()) {
            unset($filters['kasir_id']);
        }

        return $filters;
    }
}
