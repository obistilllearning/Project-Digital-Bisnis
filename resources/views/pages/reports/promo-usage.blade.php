@extends('layouts.app')

@section('title', __($title))

@section('main')
<section class="section">
    @include('pages.reports._layout')

    <div class="row g-3 mb-4">
        <div class="col-sm-6"><x-stat-card :label="__('Total Pemakaian Promo')" :value="number_format($totalUsage, 0, ',', '.').'×'" icon="ticket-alt" color="primary" /></div>
        <div class="col-sm-6"><x-stat-card :label="__('Total Diskon Diberikan')" :value="rupiah($totalDiscount)" icon="tags" color="danger" /></div>
    </div>

    <x-card :title="__('Promo')" noPadding>
        @if ($rows->isEmpty())
            <x-empty-state icon="percent" :title="__('Belum ada promo')" />
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="small text-uppercase text-muted">
                        <tr>
                            <th class="ps-3">{{ __('Promo') }}</th><th>{{ __('Kode') }}</th><th>{{ __('Tipe') }}</th><th>{{ __('Status') }}</th>
                            <th class="text-end">{{ __('Dipakai') }}</th><th class="text-end">{{ __('Total Diskon') }}</th><th class="text-end pe-3">{{ __('Pendapatan Order') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $p)
                            <tr class="{{ $p->usage_count ? '' : 'text-muted' }}">
                                <td class="ps-3 fw-semibold">{{ $p->name }}</td>
                                <td>@if ($p->code)<code class="promo-code">{{ $p->code }}</code>@else — @endif</td>
                                <td>{{ __($p->typeLabel()) }}</td>
                                <td>@include('pages.promos._status', ['status' => $p->status()])</td>
                                <td class="text-end">{{ $p->usage_count }}×</td>
                                <td class="text-end text-nowrap text-danger">{{ $p->total_discount ? '-'.rupiah($p->total_discount) : '—' }}</td>
                                <td class="text-end pe-3 text-nowrap fw-medium">{{ $p->revenue ? rupiah($p->revenue) : '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($totalUsage === 0)
                <p class="small text-muted p-3 mb-0 border-top"><i class="fas fa-info-circle me-1"></i>{{ __('Belum ada pesanan yang memakai promo di periode ini. Promo dipakai lewat aplikasi kasir (Step 19).') }}</p>
            @endif
        @endif
    </x-card>
</section>
@endsection
