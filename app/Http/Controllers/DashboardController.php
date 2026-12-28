<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $today = today();
        $paid = fn () => Order::where('status', Order::STATUS_PAID);

        // Pendapatan & jumlah pesanan hari ini
        $revenueToday = (int) $paid()->whereDate('transaction_time', $today)->sum('total_price');
        $ordersToday = $paid()->whereDate('transaction_time', $today)->count();

        // Pendapatan kemarin untuk delta (%)
        $revenueYesterday = (int) $paid()->whereDate('transaction_time', $today->copy()->subDay())->sum('total_price');
        $revenueDelta = $revenueYesterday > 0
            ? round((($revenueToday - $revenueYesterday) / $revenueYesterday) * 100, 1)
            : null;

        // Quick stats
        $quickStats = [
            'revenue_week' => (int) $paid()->whereBetween('transaction_time', [$today->copy()->startOfWeek(), now()])->sum('total_price'),
            'revenue_month' => (int) $paid()->whereBetween('transaction_time', [$today->copy()->startOfMonth(), now()])->sum('total_price'),
            'avg_per_order' => (int) ($paid()->whereDate('transaction_time', $today)->avg('total_price') ?? 0),
            'items_sold_today' => (int) $paid()->whereDate('transaction_time', $today)->sum('total_item'),
        ];

        $stats = [
            'revenue_today' => $revenueToday,
            'orders_today' => $ordersToday,
            'total_products' => Product::count(),
            'active_users' => User::where('roles', 'kasir')->where('is_active', true)->count(),
            'revenue_delta' => $revenueDelta,
        ];

        // Top 5 produk terlaris (hanya dari order lunas)
        $topProducts = OrderItem::query()
            ->select('product_id', DB::raw('SUM(quantity) as total_sold'))
            ->whereHas('order', fn ($q) => $q->where('status', Order::STATUS_PAID))
            ->with('product:id,name,price,image')
            ->groupBy('product_id')
            ->orderByDesc('total_sold')
            ->limit(5)
            ->get();

        // 8 pesanan terbaru
        $recentOrders = Order::with('kasir:id,name')
            ->latest('transaction_time')
            ->limit(8)
            ->get();

        // Stok menipis (< 5)
        $lowStock = Product::where('stock', '<', 5)->orderBy('stock')->limit(10)->get();

        // Breakdown metode pembayaran hari ini
        $paymentBreakdown = $paid()->whereDate('transaction_time', $today)
            ->select('payment_method', DB::raw('SUM(total_price) as total'))
            ->groupBy('payment_method')
            ->get();

        return view('pages.dashboard', compact(
            'stats', 'quickStats', 'topProducts', 'recentOrders', 'lowStock', 'paymentBreakdown'
        ));
    }
}
