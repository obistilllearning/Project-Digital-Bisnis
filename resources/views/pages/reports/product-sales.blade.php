@extends('layouts.app')

@section('title', __($title))

@section('main')
<section class="section">
    @include('pages.reports._layout', ['filterOpts' => ['kasir' => true, 'category' => true, 'payment' => true]])

    <div class="row g-3 mb-4">
        <div class="col-sm-4"><x-stat-card :label="__('Pendapatan Produk')" :value="rupiah($totalRevenue)" icon="money-bill-wave" color="success" /></div>
        <div class="col-sm-4"><x-stat-card :label="__('Qty Terjual')" :value="number_format($totalQty, 0, ',', '.')" icon="cubes" color="primary" /></div>
        <div class="col-sm-4"><x-stat-card :label="__('Produk Terjual')" :value="$rows->count()" icon="box-open" color="info" /></div>
    </div>

    @if ($rows->isEmpty())
        <div class="card-clean"><x-empty-state icon="box-open" :title="__('Tidak ada penjualan di periode ini')" /></div>
    @else
        <x-card :title="__('Top 10 Produk (Pendapatan)')">
            <div style="height:{{ max(180, min(10, $rows->count()) * 34) }}px"><canvas id="topChart"></canvas></div>
        </x-card>

        <x-card :title="__('Semua Produk')" noPadding>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="small text-uppercase text-muted">
                        <tr>
                            <th class="ps-3">#</th><th>{{ __('Produk') }}</th><th>{{ __('Kategori') }}</th>
                            <th class="text-end">{{ __('Qty') }}</th><th class="text-end">{{ __('Pesanan') }}</th>
                            <th class="text-end">{{ __('Pendapatan') }}</th><th class="text-end pe-3">{{ __('Kontribusi') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $i => $r)
                            <tr>
                                <td class="ps-3"><span class="rank-badge">{{ $i + 1 }}</span></td>
                                <td class="fw-semibold">{{ $r->product_name }}</td>
                                <td class="text-muted">{{ $r->category_name }}</td>
                                <td class="text-end">{{ number_format($r->qty_sold, 0, ',', '.') }}</td>
                                <td class="text-end">{{ $r->order_count }}</td>
                                <td class="text-end fw-medium text-nowrap">{{ rupiah($r->revenue) }}</td>
                                <td class="text-end pe-3 text-muted">{{ $r->share }}%</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-card>
    @endif
</section>
@include('pages.reports._chart')
@endsection

@push('scripts')
@if ($rows->isNotEmpty())
<script>
(function () {
    const rows = @json($rows->take(10)->values());
    new Chart(document.getElementById('topChart'), {
        type: 'bar',
        data: { labels: rows.map(r => r.product_name), datasets: [{ data: rows.map(r => Number(r.revenue)), backgroundColor: '#10B981', borderRadius: 6 }] },
        options: {
            indexAxis: 'y',
            plugins: { legend: { display: false }, tooltip: { callbacks: { label: c => ReportChart.rupiah(c.parsed.x) + ' · ' + rows[c.dataIndex].qty_sold + ' pcs' } } },
            scales: { x: { beginAtZero: true, ticks: { callback: ReportChart.short } }, y: { grid: { display: false } } },
        },
    });
})();
</script>
@endif
@endpush
