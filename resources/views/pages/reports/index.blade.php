@extends('layouts.app')

@section('title', __('Laporan'))

@php
    $cards = [
        'summary' => ['chart-pie', 'primary', 'Pendapatan, jumlah transaksi, rata-rata, performa kasir, dan metode bayar.'],
        'product-sales' => ['box-open', 'success', 'Produk terlaris berdasarkan jumlah & pendapatan.'],
        'close-cashier' => ['cash-register', 'warning', 'Setoran per kasir dipecah per metode pembayaran.'],
        'promo-usage' => ['percent', 'info', 'Promo yang paling sering dipakai & total diskon.'],
        'sales-analytics' => ['chart-line', 'primary', 'Jam ramai, hari terbaik, dan kategori terlaris.'],
        'inventory' => ['boxes', 'danger', 'Nilai stok, stok menipis/habis, dan kapan terakhir terjual.'],
    ];
@endphp

@section('main')
<section class="section">
    <x-page-header :title="__('Laporan')" :subtitle="__('Pilih laporan. Semua bisa difilter periode & diekspor ke Excel, CSV, PDF, atau dicetak.')"
        :breadcrumbs="[['label' => __('Dashboard'), 'url' => route('home')], ['label' => __('Laporan')]]" />

    <div class="row g-3">
        @foreach ($types as $key => $label)
            @php [$icon, $color, $desc] = $cards[$key]; @endphp
            <div class="col-sm-6 col-xl-4">
                <a href="{{ route('reports.'.$key) }}" class="card-clean stat-card d-block h-100 text-decoration-none">
                    <div class="d-flex align-items-start gap-3">
                        <div class="rounded-3 p-3 bg-{{ $color }}-100 text-{{ $color }}-600 flex-shrink-0">
                            <i class="fas fa-{{ $icon }} fa-lg fa-fw"></i>
                        </div>
                        <div>
                            <h2 class="h6 fw-bold mb-1 text-body">{{ __($label) }}</h2>
                            <p class="small text-muted mb-0">{{ __($desc) }}</p>
                        </div>
                    </div>
                </a>
            </div>
        @endforeach
    </div>
</section>
@endsection
