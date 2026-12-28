@extends('layouts.app')

@section('title', __($title))

@section('main')
<section class="section">
    @include('pages.reports._layout', ['filterOpts' => ['kasir' => true, 'payment' => true]])

    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3"><x-stat-card :label="__('Total Pendapatan')" :value="rupiah($stats['total_revenue'])" icon="money-bill-wave" color="success" /></div>
        <div class="col-sm-6 col-xl-3"><x-stat-card :label="__('Total Transaksi')" :value="number_format($stats['total_orders'], 0, ',', '.')" icon="receipt" color="primary" /></div>
        <div class="col-sm-6 col-xl-3"><x-stat-card :label="__('Item Terjual')" :value="number_format($stats['total_items'], 0, ',', '.')" icon="cube" color="warning" /></div>
        <div class="col-sm-6 col-xl-3"><x-stat-card :label="__('Rata-rata / Transaksi')" :value="rupiah($stats['avg_per_order'])" icon="chart-bar" color="info" /></div>
    </div>

    <x-card :title="__('Pendapatan Harian')">
        @if ($stats['total_orders'] === 0)
            <x-empty-state icon="chart-line" :title="__('Tidak ada transaksi di periode ini')" />
        @else
            <div style="height:280px"><canvas id="dailyChart"></canvas></div>
        @endif
    </x-card>

    <div class="row g-3">
        <div class="col-lg-7">
            <x-card :title="__('Performa Kasir')" noPadding>
                @if ($perKasir->isEmpty())
                    <x-empty-state icon="users" :title="__('Belum ada data')" />
                @else
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="small text-uppercase text-muted">
                                <tr><th class="ps-3">{{ __('Kasir') }}</th><th class="text-end">{{ __('Transaksi') }}</th><th class="text-end">{{ __('Pendapatan') }}</th><th class="text-end pe-3">{{ __('Porsi') }}</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($perKasir as $k)
                                    @php $pct = $stats['total_revenue'] ? round($k->revenue / $stats['total_revenue'] * 100, 1) : 0; @endphp
                                    <tr>
                                        <td class="ps-3 fw-semibold">{{ $k->kasir_name }}</td>
                                        <td class="text-end">{{ $k->order_count }}</td>
                                        <td class="text-end fw-medium text-nowrap">{{ rupiah($k->revenue) }}</td>
                                        <td class="text-end pe-3" style="min-width:120px">
                                            <div class="d-flex align-items-center gap-2 justify-content-end">
                                                <div class="progress flex-grow-1" style="height:6px"><div class="progress-bar" style="width: {{ $pct }}%"></div></div>
                                                <span class="small text-muted">{{ $pct }}%</span>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-card>
        </div>
        <div class="col-lg-5">
            <x-card :title="__('Metode Pembayaran')">
                @if ($paymentBreakdown->isEmpty())
                    <x-empty-state icon="credit-card" :title="__('Belum ada data')" />
                @else
                    <div style="height:220px"><canvas id="paymentChart"></canvas></div>
                    <table class="table table-sm mt-3 mb-0">
                        @foreach ($paymentBreakdown as $p)
                            <tr>
                                <td>{{ __(config('pos.payment_methods.'.$p->payment_method, strtoupper($p->payment_method))) }}</td>
                                <td class="text-end text-muted">{{ $p->count }}×</td>
                                <td class="text-end fw-medium">{{ rupiah($p->total) }}</td>
                            </tr>
                        @endforeach
                    </table>
                @endif
            </x-card>
        </div>
    </div>
</section>
@include('pages.reports._chart')
@endsection

@push('scripts')
<script>
(function () {
    const daily = @json($daily->values());
    const pb = @json($paymentBreakdown);
    const labels = @json(config('pos.payment_methods'));
    const el = id => document.getElementById(id);

    if (el('dailyChart')) new Chart(el('dailyChart'), {
        type: 'bar',
        data: {
            labels: daily.map(r => new Date(r.date).toLocaleDateString('id-ID', {day: 'numeric', month: 'short'})),
            datasets: [{ label: 'Pendapatan', data: daily.map(r => r.revenue), backgroundColor: '#3B82F6', borderRadius: 6 }],
        },
        options: {
            plugins: { legend: { display: false }, tooltip: { callbacks: { label: c => ReportChart.rupiah(c.parsed.y) + ' · ' + daily[c.dataIndex].orders + ' trx' } } },
            scales: { y: { beginAtZero: true, ticks: { callback: ReportChart.short } }, x: { grid: { display: false } } },
        },
    });

    if (el('paymentChart')) new Chart(el('paymentChart'), {
        type: 'doughnut',
        data: { labels: pb.map(r => labels[r.payment_method] ?? r.payment_method), datasets: [{ data: pb.map(r => Number(r.total)), backgroundColor: ReportChart.palette, borderWidth: 0 }] },
        options: { cutout: '65%', plugins: { legend: { position: 'bottom' }, tooltip: { callbacks: { label: c => c.label + ': ' + ReportChart.rupiah(c.parsed) } } } },
    });
})();
</script>
@endpush
