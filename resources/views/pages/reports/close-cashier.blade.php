@extends('layouts.app')

@section('title', __($title))

@php $labels = config('pos.payment_methods'); @endphp

@section('main')
<section class="section">
    @include('pages.reports._layout', ['filterOpts' => ['kasir' => true]])

    <div class="row g-3 mb-4">
        @foreach ($methods as $i => $m)
            <div class="col-sm-6 col-xl-3">
                <x-stat-card :label="__($labels[$m] ?? strtoupper($m))" :value="rupiah($totals[$m])"
                    :icon="['cash' => 'money-bill-wave', 'qris' => 'qrcode', 'transfer' => 'university'][$m] ?? 'wallet'"
                    :color="['success', 'primary', 'info', 'warning'][$i % 4]" />
            </div>
        @endforeach
        <div class="col-sm-6 col-xl-3"><x-stat-card :label="__('Total Setoran')" :value="rupiah($totals['total'])" icon="coins" color="warning" /></div>
    </div>

    <x-card :title="__('Setoran per Kasir')" :subtitle="__('Hanya pesanan lunas. Kas fisik per shift ada di menu Cash Session.')" noPadding>
        @if ($rows->isEmpty())
            <x-empty-state icon="cash-register" :title="__('Tidak ada transaksi di periode ini')" />
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="small text-uppercase text-muted">
                        <tr>
                            <th class="ps-3">{{ __('Kasir') }}</th>
                            <th class="text-end">{{ __('Transaksi') }}</th>
                            @foreach ($methods as $m)<th class="text-end">{{ __($labels[$m] ?? strtoupper($m)) }}</th>@endforeach
                            <th class="text-end pe-3">{{ __('Total') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $r)
                            <tr>
                                <td class="ps-3 fw-semibold">{{ $r['kasir_name'] }}</td>
                                <td class="text-end">{{ $r['orders'] }}</td>
                                @foreach ($methods as $m)<td class="text-end text-nowrap {{ $r[$m] ? '' : 'text-muted' }}">{{ rupiah($r[$m]) }}</td>@endforeach
                                <td class="text-end pe-3 fw-bold text-nowrap">{{ rupiah($r['total']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="fw-bold border-top">
                        <tr>
                            <td class="ps-3">{{ __('TOTAL') }}</td>
                            <td class="text-end">{{ $totals['orders'] }}</td>
                            @foreach ($methods as $m)<td class="text-end text-nowrap">{{ rupiah($totals[$m]) }}</td>@endforeach
                            <td class="text-end pe-3 text-nowrap">{{ rupiah($totals['total']) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </x-card>
</section>
@endsection
