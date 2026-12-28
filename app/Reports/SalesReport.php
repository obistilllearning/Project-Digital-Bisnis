<?php

namespace App\Reports;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Promo;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Semua query laporan di satu tempat, dipakai halaman web DAN export
 * (xlsx/csv/pdf/print) supaya angkanya selalu sama.
 */
class SalesReport
{
    public const TYPES = [
        'summary' => 'Ringkasan Penjualan',
        'product-sales' => 'Penjualan Produk',
        'close-cashier' => 'Tutup Kasir',
        'promo-usage' => 'Pemakaian Promo',
        'sales-analytics' => 'Analitik Penjualan',
        'inventory' => 'Stok Barang',
    ];

    public const DAYS = [1 => 'Minggu', 2 => 'Senin', 3 => 'Selasa', 4 => 'Rabu', 5 => 'Kamis', 6 => 'Jumat', 7 => 'Sabtu'];

    /**
     * @param  array<string, mixed>  $filters  kasir_id, payment_method, category_id, stock_filter
     */
    public function __construct(
        public readonly Carbon $from,
        public readonly Carbon $to,
        public readonly array $filters = [],
    ) {}

    /** Order lunas dalam periode + filter kasir/pembayaran. */
    public function orders(): Builder
    {
        return Order::query()
            ->where('orders.status', Order::STATUS_PAID)
            ->whereBetween('orders.transaction_time', [$this->from, $this->to])
            ->when($this->filters['kasir_id'] ?? null, fn ($q, $v) => $q->where('orders.kasir_id', $v))
            ->when($this->filters['payment_method'] ?? null, fn ($q, $v) => $q->where('orders.payment_method', $v));
    }

    /** Item dari order lunas dalam periode (+ filter kategori). */
    private function items(): Builder
    {
        return OrderItem::query()
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->join('products', 'order_items.product_id', '=', 'products.id')
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->where('orders.status', Order::STATUS_PAID)
            ->whereBetween('orders.transaction_time', [$this->from, $this->to])
            ->when($this->filters['kasir_id'] ?? null, fn ($q, $v) => $q->where('orders.kasir_id', $v))
            ->when($this->filters['payment_method'] ?? null, fn ($q, $v) => $q->where('orders.payment_method', $v))
            ->when($this->filters['category_id'] ?? null, fn ($q, $v) => $q->where('products.category_id', $v));
    }

    // ---------------------------------------------------------------- 1. Ringkasan

    public function summary(): array
    {
        $base = $this->orders();

        $stats = [
            'total_revenue' => (int) (clone $base)->sum('total_price'),
            'total_orders' => (clone $base)->count(),
            'total_items' => (int) (clone $base)->sum('total_item'),
            'total_discount' => (int) (clone $base)->sum('discount'),
        ];
        $stats['avg_per_order'] = $stats['total_orders'] ? (int) round($stats['total_revenue'] / $stats['total_orders']) : 0;

        // Harian, termasuk hari tanpa transaksi (nilai 0) supaya grafik tidak bolong.
        $raw = (clone $base)
            ->selectRaw('DATE(transaction_time) as date, COUNT(*) as orders, SUM(total_price) as revenue')
            ->groupBy('date')->get()->keyBy('date');
        $daily = collect(CarbonPeriod::create($this->from->copy()->startOfDay(), $this->to->copy()->startOfDay()))
            ->map(fn ($d) => [
                'date' => $d->toDateString(),
                'orders' => (int) ($raw[$d->toDateString()]->orders ?? 0),
                'revenue' => (int) ($raw[$d->toDateString()]->revenue ?? 0),
            ]);

        $perKasir = (clone $base)
            ->join('users', 'orders.kasir_id', '=', 'users.id')
            ->selectRaw('users.id, users.name as kasir_name, COUNT(*) as order_count, SUM(orders.total_price) as revenue')
            ->groupBy('users.id', 'users.name')->orderByDesc('revenue')->get();

        $paymentBreakdown = (clone $base)
            ->selectRaw('payment_method, COUNT(*) as count, SUM(total_price) as total')
            ->groupBy('payment_method')->orderByDesc('total')->get();

        return compact('stats', 'daily', 'perKasir', 'paymentBreakdown');
    }

    // ---------------------------------------------------------------- 2. Penjualan Produk

    public function productSales(): array
    {
        $rows = $this->items()
            ->selectRaw("products.id, products.name as product_name, COALESCE(categories.name, '-') as category_name,
                         SUM(order_items.quantity) as qty_sold, SUM(order_items.total_price) as revenue,
                         COUNT(DISTINCT orders.id) as order_count")
            ->groupBy('products.id', 'products.name', 'categories.name')
            ->orderByDesc('revenue')->get();

        $totalRevenue = (int) $rows->sum('revenue');
        $rows->each(fn ($r) => $r->share = $totalRevenue ? round($r->revenue / $totalRevenue * 100, 1) : 0);

        return ['rows' => $rows, 'totalRevenue' => $totalRevenue, 'totalQty' => (int) $rows->sum('qty_sold')];
    }

    // ---------------------------------------------------------------- 3. Tutup Kasir

    public function closeCashier(): array
    {
        $methods = array_keys(config('pos.payment_methods'));

        $raw = $this->orders()
            ->join('users', 'orders.kasir_id', '=', 'users.id')
            ->selectRaw('users.id as kasir_id, users.name as kasir_name, orders.payment_method,
                         COUNT(*) as order_count, SUM(orders.total_price) as revenue')
            ->groupBy('users.id', 'users.name', 'orders.payment_method')
            ->get();

        // Pivot: satu baris per kasir, kolom per metode pembayaran.
        $rows = $raw->groupBy('kasir_id')->map(function (Collection $g) use ($methods) {
            $row = ['kasir_name' => $g->first()->kasir_name, 'orders' => (int) $g->sum('order_count')];
            foreach ($methods as $m) {
                $row[$m] = (int) ($g->firstWhere('payment_method', $m)->revenue ?? 0);
            }
            $row['total'] = (int) $g->sum('revenue');

            return $row;
        })->sortByDesc('total')->values();

        $totals = ['orders' => (int) $rows->sum('orders'), 'total' => (int) $rows->sum('total')];
        foreach ($methods as $m) {
            $totals[$m] = (int) $rows->sum($m);
        }

        return compact('rows', 'totals', 'methods');
    }

    // ---------------------------------------------------------------- 4. Pemakaian Promo

    public function promoUsage(): array
    {
        $scope = fn ($q) => $q->where('status', Order::STATUS_PAID)
            ->whereBetween('transaction_time', [$this->from, $this->to]);

        $rows = Promo::query()
            ->withCount(['orders as usage_count' => $scope])
            ->withSum(['orders as total_discount' => $scope], 'discount')
            ->withSum(['orders as revenue' => $scope], 'total_price')
            ->orderByDesc('usage_count')->orderBy('name')
            ->get();

        return [
            'rows' => $rows,
            'totalUsage' => (int) $rows->sum('usage_count'),
            'totalDiscount' => (int) $rows->sum('total_discount'),
        ];
    }

    // ---------------------------------------------------------------- 5. Analitik

    public function salesAnalytics(): array
    {
        $base = $this->orders();

        $hourRaw = (clone $base)->selectRaw('HOUR(transaction_time) as hour, COUNT(*) as count, SUM(total_price) as revenue')
            ->groupBy('hour')->get()->keyBy('hour');
        $hourly = collect(range(0, 23))->map(fn ($h) => [
            'hour' => $h,
            'count' => (int) ($hourRaw[$h]->count ?? 0),
            'revenue' => (int) ($hourRaw[$h]->revenue ?? 0),
        ]);

        $dowRaw = (clone $base)->selectRaw('DAYOFWEEK(transaction_time) as dow, COUNT(*) as count, SUM(total_price) as revenue')
            ->groupBy('dow')->get()->keyBy('dow');
        // Urutan Senin → Minggu.
        $dayOfWeek = collect([2, 3, 4, 5, 6, 7, 1])->map(fn ($d) => [
            'dow' => $d,
            'day' => self::DAYS[$d],
            'count' => (int) ($dowRaw[$d]->count ?? 0),
            'revenue' => (int) ($dowRaw[$d]->revenue ?? 0),
        ]);

        $peak = $hourly->sortByDesc('revenue')->first();
        $best = $dayOfWeek->sortByDesc('revenue')->first();

        $topCategories = $this->items()
            ->selectRaw("COALESCE(categories.name, 'Tanpa kategori') as category, SUM(order_items.quantity) as qty, SUM(order_items.total_price) as revenue")
            ->groupBy('categories.name')->orderByDesc('revenue')->limit(5)->get();

        return [
            'hourly' => $hourly,
            'dayOfWeek' => $dayOfWeek,
            'peakHour' => ($peak['revenue'] ?? 0) > 0 ? $peak : null,
            'bestDay' => ($best['revenue'] ?? 0) > 0 ? $best : null,
            'topCategories' => $topCategories,
        ];
    }

    // ---------------------------------------------------------------- 6. Stok

    /** Stok saat ini (tidak terikat periode); terjual = sepanjang waktu dari order lunas. */
    public function inventory(): array
    {
        $paidItems = fn ($q) => $q->from('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->whereColumn('order_items.product_id', 'products.id')
            ->where('orders.status', Order::STATUS_PAID);

        $rows = Product::query()
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->select('products.id', 'products.name', 'products.price', 'products.stock')
            ->selectRaw("COALESCE(categories.name, '-') as category_name")
            ->selectSub(fn ($q) => $paidItems($q)->selectRaw('COALESCE(SUM(order_items.quantity), 0)'), 'sold')
            ->selectSub(fn ($q) => $paidItems($q)->selectRaw('MAX(orders.transaction_time)'), 'last_sold')
            ->when(($this->filters['stock_filter'] ?? null) === 'out', fn ($q) => $q->where('products.stock', 0))
            ->when(($this->filters['stock_filter'] ?? null) === 'low', fn ($q) => $q->whereBetween('products.stock', [1, 4]))
            ->when($this->filters['category_id'] ?? null, fn ($q, $v) => $q->where('products.category_id', $v))
            ->orderBy('products.stock')->orderBy('products.name')
            ->get();

        return [
            'rows' => $rows,
            'totalValue' => (int) $rows->sum(fn ($r) => $r->stock * $r->price),
            'totalStock' => (int) $rows->sum('stock'),
            'outCount' => $rows->where('stock', 0)->count(),
            'lowCount' => $rows->whereBetween('stock', [1, 4])->count(),
        ];
    }

    // ---------------------------------------------------------------- Export

    /**
     * Data tabel datar untuk export.
     *
     * @return array{title: string, headings: list<string>, rows: list<list<mixed>>, money: list<int>}
     *               money = index kolom bernilai rupiah (untuk format PDF/cetak)
     */
    public function table(string $type): array
    {
        $title = self::TYPES[$type] ?? $type;
        $labels = config('pos.payment_methods');

        return match ($type) {
            'summary' => (function () use ($title, $labels) {
                $d = $this->summary();
                $rows = $d['daily']->map(fn ($r) => [formatDate($r['date'], 'd M Y'), $r['orders'], $r['revenue']])->values()->all();
                $rows[] = ['TOTAL', $d['stats']['total_orders'], $d['stats']['total_revenue']];

                return ['title' => $title, 'headings' => ['Tanggal', 'Jumlah Transaksi', 'Pendapatan'], 'rows' => $rows, 'money' => [2]];
            })(),
            'product-sales' => (function () use ($title) {
                $d = $this->productSales();

                return [
                    'title' => $title,
                    'headings' => ['#', 'Produk', 'Kategori', 'Qty Terjual', 'Jumlah Pesanan', 'Pendapatan', 'Kontribusi (%)'],
                    'rows' => $d['rows']->values()->map(fn ($r, $i) => [$i + 1, $r->product_name, $r->category_name, (int) $r->qty_sold, (int) $r->order_count, (int) $r->revenue, $r->share])->all(),
                    'money' => [5],
                ];
            })(),
            'close-cashier' => (function () use ($title, $labels) {
                $d = $this->closeCashier();
                $headings = array_merge(['Kasir', 'Transaksi'], array_map(fn ($m) => $labels[$m] ?? $m, $d['methods']), ['Total']);
                $map = fn ($r) => array_merge([$r['kasir_name'], $r['orders']], array_map(fn ($m) => $r[$m], $d['methods']), [$r['total']]);
                $rows = $d['rows']->map($map)->all();
                $rows[] = $map(['kasir_name' => 'TOTAL'] + $d['totals']);

                return ['title' => $title, 'headings' => $headings, 'rows' => $rows, 'money' => range(2, count($headings) - 1)];
            })(),
            'promo-usage' => (function () use ($title) {
                $d = $this->promoUsage();

                return [
                    'title' => $title,
                    'headings' => ['Promo', 'Kode', 'Tipe', 'Dipakai', 'Total Diskon', 'Pendapatan Order'],
                    'rows' => $d['rows']->map(fn ($p) => [$p->name, $p->code ?? '-', $p->typeLabel(), (int) $p->usage_count, (int) $p->total_discount, (int) $p->revenue])->all(),
                    'money' => [4, 5],
                ];
            })(),
            'sales-analytics' => (function () use ($title) {
                $d = $this->salesAnalytics();
                $rows = $d['hourly']->filter(fn ($h) => $h['count'] > 0)
                    ->map(fn ($h) => ['Jam '.str_pad($h['hour'], 2, '0', STR_PAD_LEFT).':00', $h['count'], $h['revenue']])->values()->all();
                foreach ($d['dayOfWeek'] as $day) {
                    $rows[] = ['Hari '.$day['day'], $day['count'], $day['revenue']];
                }

                return ['title' => $title, 'headings' => ['Waktu', 'Transaksi', 'Pendapatan'], 'rows' => $rows, 'money' => [2]];
            })(),
            'inventory' => (function () use ($title) {
                $d = $this->inventory();

                return [
                    'title' => $title,
                    'headings' => ['Produk', 'Kategori', 'Harga', 'Stok', 'Nilai Stok', 'Terjual', 'Terakhir Terjual'],
                    'rows' => $d['rows']->map(fn ($r) => [
                        $r->name, $r->category_name, (int) $r->price, (int) $r->stock, (int) ($r->stock * $r->price),
                        (int) $r->sold, $r->last_sold ? formatDate($r->last_sold, 'd M Y H:i') : '-',
                    ])->all(),
                    'money' => [2, 4],
                ];
            })(),
            default => abort(404),
        };
    }

    /** Kategori untuk dropdown filter. */
    public static function categoryOptions(): array
    {
        return Category::orderBy('name')->pluck('name', 'id')->all();
    }
}
