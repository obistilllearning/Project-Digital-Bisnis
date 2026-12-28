@extends('layouts.app')

@section('title', __('Shift #:id', ['id' => $cashSession->id]))

@php
    $canClose = $cashSession->is_open && auth()->user()->can('view', $cashSession);
    $methodLabels = config('pos.payment_methods');
@endphp

@section('main')
<section class="section">
    <x-page-header
        :title="__('Shift :label — :kasir', ['label' => $cashSession->shift_label, 'kasir' => $cashSession->user->name ?? '—'])"
        :subtitle="__('Dibuka :time', ['time' => formatDate($cashSession->opened_at, 'l, d F Y · H:i')])
            .($cashSession->closed_at ? ' · '.__('ditutup :time', ['time' => formatDate($cashSession->closed_at, 'H:i')]) : '')"
        :breadcrumbs="[['label' => __('Cash Session'), 'url' => route('cash-session.index')], ['label' => '#'.$cashSession->id]]">
        <x-slot:actions>
            @if ($cashSession->is_open)
                <span class="badge rounded-pill bg-warning-100 text-warning-600 fs-6 align-self-center"><i class="fas fa-circle small me-1"></i>{{ __('Sedang buka') }}</span>
            @else
                <span class="badge rounded-pill bg-secondary-100 text-secondary-600 fs-6 align-self-center"><i class="fas fa-lock small me-1"></i>{{ __('Ditutup') }}</span>
            @endif
        </x-slot:actions>
    </x-page-header>

    @if ($cashSession->opening_note)
        <div class="alert alert-info small"><i class="fas fa-sticky-note me-1"></i>{{ __('Catatan buka') }}: {{ $cashSession->opening_note }}</div>
    @endif

    <div class="row g-3">
        <div class="col-lg-7">
            <x-card :title="__('Penjualan per Metode')">
                @if (empty($revenueByMethod))
                    <p class="text-muted mb-0">{{ __('Belum ada penjualan di shift ini.') }}</p>
                @else
                    <table class="table mb-0">
                        @foreach ($revenueByMethod as $method => $total)
                            <tr>
                                <td>{{ __($methodLabels[$method] ?? strtoupper($method)) }}</td>
                                <td class="text-end fw-medium">{{ rupiah($total) }}</td>
                            </tr>
                        @endforeach
                        <tr class="fw-bold"><td>{{ __('Total') }}</td><td class="text-end">{{ rupiah(array_sum($revenueByMethod)) }}</td></tr>
                    </table>
                @endif
            </x-card>

            <x-card :title="__(':n Pesanan di Shift Ini', ['n' => $orders->count()])" noPadding>
                @if ($orders->isEmpty())
                    <x-empty-state icon="receipt" :title="__('Belum ada pesanan')" :description="__('Pesanan kasir ini selama shift terbuka akan tercatat otomatis.')" />
                @else
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <tbody>
                                @foreach ($orders as $o)
                                    <tr>
                                        <td class="ps-3"><a href="{{ route('order.show', $o) }}" class="fw-semibold">{{ $o->order_number }}</a></td>
                                        <td class="text-muted">{{ formatDate($o->transaction_time, 'H:i') }}</td>
                                        <td><span class="badge rounded-pill bg-secondary-100 text-secondary-600">{{ __($o->paymentLabel()) }}</span></td>
                                        <td><x-order-status-badge :status="$o->status" /></td>
                                        <td class="text-end pe-3 fw-medium">{{ rupiah($o->total_price) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-card>
        </div>

        <div class="col-lg-5">
            <x-card :title="$cashSession->is_open ? __('Tutup Shift') : __('Ringkasan Kas')">
                <dl class="row mb-0 summary-list">
                    <dt class="col-7">{{ __('Modal awal') }}</dt><dd class="col-5 text-end">{{ rupiah($cashSession->opening_float) }}</dd>
                    <dt class="col-7">{{ __('+ Penjualan tunai') }}</dt><dd class="col-5 text-end">{{ rupiah($cashRevenue) }}</dd>
                    @unless ($cashSession->is_open)
                        <dt class="col-7">{{ __('+ Cash in') }}</dt><dd class="col-5 text-end">{{ rupiah($cashSession->cash_in) }}</dd>
                        <dt class="col-7">{{ __('− Cash out') }}</dt><dd class="col-5 text-end">-{{ rupiah($cashSession->cash_out) }}</dd>
                    @endunless
                    <dt class="col-7 fw-bold border-top pt-2 text-body">{{ __('Seharusnya di laci') }}</dt>
                    <dd class="col-5 text-end fw-bold border-top pt-2" id="expected-display">{{ rupiah($expectedCash) }}</dd>
                </dl>

                @if ($canClose)
                    <hr>
                    <form action="{{ route('cash-session.close', $cashSession) }}" method="POST" id="close-form"
                          data-confirm="{{ __('Tutup shift sekarang?') }}" data-confirm-text="{{ __('Shift yang sudah ditutup tidak bisa dibuka lagi.') }}"
                          data-confirm-button="{{ __('Ya, tutup shift') }}">
                        @csrf
                        <div class="row g-2">
                            <div class="col-6">
                                <x-form-input name="cash_in" type="number" min="0" step="1000" :label="__('Cash in')" value="0" :help="__('Tambahan modal')" />
                            </div>
                            <div class="col-6">
                                <x-form-input name="cash_out" type="number" min="0" step="1000" :label="__('Cash out')" value="0" :help="__('Pengeluaran/setoran')" />
                            </div>
                        </div>
                        <x-form-input name="physical_count" type="number" min="0" step="500" :label="__('Hitung fisik (Rp)')" required
                            :help="__('Jumlah uang tunai yang benar-benar ada di laci.')" />
                        <div class="alert small py-2 mb-3 d-none" id="variance-preview"></div>
                        <x-form-textarea name="closing_note" :label="__('Catatan')" rows="2" maxlength="500" />
                        <x-button variant="danger" icon="lock" class="w-100">{{ __('Tutup Shift') }}</x-button>
                    </form>
                @elseif (! $cashSession->is_open)
                    <dl class="row mt-3 mb-0 summary-list">
                        <dt class="col-7">{{ __('Hitung fisik') }}</dt>
                        <dd class="col-5 text-end">{{ is_null($cashSession->physical_count) ? '—' : rupiah($cashSession->physical_count) }}</dd>
                        <dt class="col-7 fw-bold text-body">{{ __('Selisih') }}</dt>
                        <dd class="col-5 text-end">@include('pages.cash-sessions._variance', ['variance' => $cashSession->variance])</dd>
                    </dl>
                    @if ($cashSession->closing_note)
                        <p class="small text-muted mt-3 mb-0"><i class="fas fa-sticky-note me-1"></i>{{ $cashSession->closing_note }}</p>
                    @endif
                @else
                    <p class="small text-muted mt-3 mb-0">{{ __('Shift ini hanya bisa ditutup oleh kasirnya atau admin.') }}</p>
                @endif
            </x-card>
        </div>
    </div>
</section>
@endsection

@push('scripts')
@if ($canClose)
<script>
(function () {
    // Pratinjau selisih sebelum submit (perhitungan final tetap di server).
    const base = {{ (int) $cashSession->opening_float + (int) $cashRevenue }};
    const f = document.getElementById('close-form');
    const out = document.getElementById('variance-preview');
    const fmt = v => 'Rp ' + Math.abs(v).toLocaleString('id-ID');
    const val = n => parseInt(f.elements[n].value || '0', 10) || 0;
    const update = () => {
        const expected = base + val('cash_in') - val('cash_out');
        document.getElementById('expected-display').textContent = fmt(expected);
        if (f.elements['physical_count'].value === '') { out.classList.add('d-none'); return; }
        const diff = val('physical_count') - expected;
        out.className = 'alert small py-2 mb-3 ' + (diff === 0 ? 'alert-success' : (diff < 0 ? 'alert-danger' : 'alert-warning'));
        out.textContent = diff === 0 ? 'Kas seimbang.' : (diff < 0 ? 'Kurang ' + fmt(diff) : 'Lebih ' + fmt(diff));
    };
    ['cash_in', 'cash_out', 'physical_count'].forEach(n => f.elements[n].addEventListener('input', update));
})();
</script>
@endif
@endpush
