@extends('layouts.app')

@section('title', __($title))

@section('main')
<section class="section">
    @include('pages.reports._layout', ['filterOpts' => ['kasir' => true, 'payment' => true]])

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <x-stat-card :label="__('Jam Paling Ramai')" icon="clock" color="primary"
                :value="$peakHour ? sprintf('%02d:00 – %02d:00', $peakHour['hour'], ($peakHour['hour'] + 1) % 24) : '—'" />
        </div>
        <div class="col-md-4">
            <x-stat-card :label="__('Hari Terbaik')" icon="calendar-day" color="success" :value="$bestDay ? __($bestDay['day']) : '—'" />
        </div>
        <div class="col-md-4">
            <x-stat-card :label="__('Kategori Terlaris')" icon="tags" color="warning" :value="$topCategories->first()->category ?? '—'" />
        </div>
    </div>

    @if (! $peakHour)
        <div class="card-clean"><x-empty-state icon="chart-line" :title="__('Tidak ada transaksi di periode ini')" /></div>
    @else
        <x-card :title="__('Distribusi per Jam')">
            <div style="height:260px"><canvas id="hourChart"></canvas></div>
        </x-card>
        <div class="row g-3">
            <div class="col-lg-7">
                <x-card :title="__('Per Hari dalam Seminggu')">
                    <div style="height:240px"><canvas id="dowChart"></canvas></div>
                </x-card>
            </div>
            <div class="col-lg-5">
                <x-card :title="__('Top 5 Kategori')">
                    <div style="height:240px"><canvas id="catChart"></canvas></div>
                </x-card>
            </div>
        </div>
    @endif
</section>
@include('pages.reports._chart')
@endsection

@push('scripts')
@if ($peakHour)
<script>
(function () {
    const hourly = @json($hourly->values());
    const dow = @json($dayOfWeek->values());
    const cats = @json($topCategories);
    const money = { callbacks: { label: c => ReportChart.rupiah(c.parsed.y ?? c.parsed) } };
    const yAxis = { y: { beginAtZero: true, ticks: { callback: ReportChart.short } }, x: { grid: { display: false } } };

    new Chart(document.getElementById('hourChart'), {
        type: 'bar',
        data: { labels: hourly.map(h => String(h.hour).padStart(2, '0')), datasets: [{ data: hourly.map(h => h.revenue), backgroundColor: '#3B82F6', borderRadius: 4 }] },
        options: { plugins: { legend: { display: false }, tooltip: { callbacks: { title: i => 'Jam ' + i[0].label + ':00', label: c => ReportChart.rupiah(c.parsed.y) + ' · ' + hourly[c.dataIndex].count + ' trx' } } }, scales: yAxis },
    });
    new Chart(document.getElementById('dowChart'), {
        type: 'bar',
        data: { labels: dow.map(d => d.day), datasets: [{ data: dow.map(d => d.revenue), backgroundColor: '#10B981', borderRadius: 6 }] },
        options: { plugins: { legend: { display: false }, tooltip: money }, scales: yAxis },
    });
    new Chart(document.getElementById('catChart'), {
        type: 'doughnut',
        data: { labels: cats.map(c => c.category), datasets: [{ data: cats.map(c => Number(c.revenue)), backgroundColor: ReportChart.palette, borderWidth: 0 }] },
        options: { cutout: '60%', plugins: { legend: { position: 'bottom' }, tooltip: money } },
    });
})();
</script>
@endif
@endpush
