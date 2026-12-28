@extends('layouts.app')

@section('title', __('Dashboard'))

@php
    // Link hanya dipasang kalau halamannya sudah ada (dibuat di step-step berikutnya).
    $link = fn (string $name, ...$params) => Route::has($name) ? route($name, $params) : null;
    $paymentLabels = ['cash' => __('Tunai'), 'qris' => 'QRIS', 'transfer' => __('Transfer')];
@endphp

@section('main')
<section class="section">
    {{-- Sapaan --}}
    <div class="section-header flex-wrap gap-2">
        <h1>{{ __('Selamat datang, :name', ['name' => auth()->user()->name]) }}</h1>
        <span class="text-muted small"><i class="far fa-calendar me-1"></i>{{ formatDate(now(), 'l, d F Y') }}</span>
    </div>

    {{-- Stat cards --}}
    <div class="row g-3 mb-3">
        <div class="col-sm-6 col-xl-3">
            <x-stat-card :label="__('Pendapatan Hari Ini')" :value="rupiah($stats['revenue_today'])"
                icon="money-bill-wave" color="success"
                :delta="$stats['revenue_delta']" :deltaLabel="__('vs kemarin')" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card :label="__('Pesanan Hari Ini')" :value="$stats['orders_today']"
                icon="receipt" color="primary" :href="$link('order.index')" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card :label="__('Total Produk')" :value="$stats['total_products']"
                icon="box-open" color="warning" :href="$link('product.index')" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card :label="__('Kasir Aktif')" :value="$stats['active_users']"
                icon="users" color="info"
                :href="auth()->user()->can('viewAny', App\Models\User::class) ? $link('user.index') : null" />
        </div>
    </div>

    {{-- Quick stats --}}
    <div class="row g-3 mb-4">
        @foreach ([
            [__('Pendapatan Minggu Ini'), rupiah($quickStats['revenue_week'])],
            [__('Pendapatan Bulan Ini'), rupiah($quickStats['revenue_month'])],
            [__('Rata-rata / Pesanan'), rupiah($quickStats['avg_per_order'])],
            [__('Item Terjual Hari Ini'), number_format($quickStats['items_sold_today'], 0, ',', '.')],
        ] as [$label, $value])
            <div class="col-sm-6 col-xl-3">
                <div class="card-clean h-100">
                    <div class="text-muted small">{{ $label }}</div>
                    <div class="h5 fw-bold mb-0">{{ $value }}</div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Top produk + chart pembayaran --}}
    <div class="row g-3 mb-4">
        <div class="col-lg-7">
            <div class="card-clean h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h6 fw-bold mb-0">{{ __('Top 5 Produk Terlaris') }}</h2>
                    @if ($url = $link('product.index'))
                        <a href="{{ $url }}" class="small">{{ __('Lihat semua') }} &rarr;</a>
                    @endif
                </div>
                @forelse ($topProducts as $i => $item)
                    <div class="d-flex align-items-center py-2 {{ $loop->last ? '' : 'border-bottom' }}">
                        <span class="me-3 rank-badge">{{ $i + 1 }}</span>
                        <div class="flex-grow-1 min-w-0">
                            <div class="fw-semibold text-truncate">{{ $item->product->name ?? __('Produk dihapus') }}</div>
                            <div class="small text-muted">{{ $item->total_sold }} {{ __('terjual') }}</div>
                        </div>
                        <div class="fw-medium">{{ rupiah($item->product->price ?? 0) }}</div>
                    </div>
                @empty
                    <x-empty-state icon="chart-bar" :title="__('Belum ada penjualan')" />
                @endforelse
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card-clean h-100">
                <h2 class="h6 fw-bold mb-3">{{ __('Pembayaran Hari Ini') }}</h2>
                @if ($paymentBreakdown->isEmpty())
                    <x-empty-state icon="credit-card" :title="__('Belum ada transaksi hari ini')" />
                @else
                    <div style="position:relative;height:240px"><canvas id="paymentChart"></canvas></div>
                @endif
            </div>
        </div>
    </div>

    {{-- Pesanan terbaru --}}
    <div class="card-clean mb-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="h6 fw-bold mb-0">{{ __('Pesanan Terbaru') }}</h2>
            @if ($url = $link('order.index'))
                <a href="{{ $url }}" class="small">{{ __('Lihat semua') }} &rarr;</a>
            @endif
        </div>
        @if ($recentOrders->isEmpty())
            <x-empty-state icon="receipt" :title="__('Belum ada pesanan')" />
        @else
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="text-uppercase small text-muted">
                        <tr>
                            <th>{{ __('Waktu') }}</th>
                            <th>{{ __('No. Pesanan') }}</th>
                            <th>{{ __('Kasir') }}</th>
                            <th>{{ __('Pembayaran') }}</th>
                            <th class="text-end">{{ __('Total') }}</th>
                            <th class="text-center">{{ __('Status') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recentOrders as $o)
                            <tr>
                                <td class="text-nowrap">{{ formatDate($o->transaction_time) }}</td>
                                <td>
                                    @if (Route::has('order.show'))
                                        <a href="{{ route('order.show', $o) }}" class="fw-semibold">{{ $o->order_number ?? '#'.$o->id }}</a>
                                    @else
                                        <span class="fw-semibold">{{ $o->order_number ?? '#'.$o->id }}</span>
                                    @endif
                                </td>
                                <td>{{ $o->kasir->name ?? '—' }}</td>
                                <td>{{ $paymentLabels[$o->payment_method] ?? ucfirst($o->payment_method) }}</td>
                                <td class="text-end fw-medium">{{ rupiah($o->total_price) }}</td>
                                <td class="text-center"><x-order-status-badge :status="$o->status" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- Stok menipis --}}
    <div class="card-clean">
        <h2 class="h6 fw-bold mb-3"><i class="fas fa-exclamation-triangle text-warning me-2"></i>{{ __('Stok Menipis') }}</h2>
        @if ($lowStock->isEmpty())
            <p class="text-muted mb-0"><i class="fas fa-check-circle text-success me-1"></i>{{ __('Semua stok aman.') }}</p>
        @else
            <div class="row g-2">
                @foreach ($lowStock as $p)
                    <div class="col-md-6 d-flex justify-content-between align-items-center py-1">
                        <span class="text-truncate me-2">{{ $p->name }}</span>
                        <span class="badge rounded-pill {{ $p->stock == 0 ? 'bg-danger-100 text-danger-600' : 'bg-warning-100 text-warning-600' }}">
                            {{ $p->stock == 0 ? __('Habis') : $p->stock.' '.__('tersisa') }}
                        </span>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>
@endsection

@push('scripts')
    @if ($paymentBreakdown->isNotEmpty())
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
        <script>
            (function () {
                const labels = @json($paymentLabels);
                const rows = @json($paymentBreakdown);
                const rupiah = v => 'Rp ' + Number(v).toLocaleString('id-ID');
                const dark = document.body.dataset.theme === 'dark';
                new Chart(document.getElementById('paymentChart'), {
                    type: 'doughnut',
                    data: {
                        labels: rows.map(r => labels[r.payment_method] ?? r.payment_method),
                        datasets: [{
                            data: rows.map(r => Number(r.total)),
                            backgroundColor: ['#3B82F6', '#10B981', '#F59E0B', '#EC4899', '#8B5CF6'],
                            borderWidth: 0,
                        }],
                    },
                    options: {
                        maintainAspectRatio: false,
                        cutout: '65%',
                        plugins: {
                            legend: { position: 'bottom', labels: { color: dark ? '#CBD5E1' : '#4B5563' } },
                            tooltip: { callbacks: { label: c => c.label + ': ' + rupiah(c.parsed) } },
                        },
                    },
                });
            })();
        </script>
    @endif
@endpush
