@extends('layouts.app')

@section('title', __('Cash Session'))

@php $isAdmin = auth()->user()->isAdmin(); @endphp

@section('main')
<section class="section">
    <x-page-header :title="__('Cash Session')" :subtitle="__('Buka & tutup shift kasir, serta cek selisih kas.')"
        :breadcrumbs="[['label' => __('Dashboard'), 'url' => route('home')], ['label' => __('Cash Session')]]">
        <x-slot:actions>
            @if ($mySession)
                <x-button :href="route('cash-session.show', $mySession)" variant="success" icon="clock">
                    {{ __('Shift Aktif Anda (:label)', ['label' => $mySession->shift_label]) }}
                </x-button>
            @else
                <x-button type="button" icon="key" data-bs-toggle="modal" data-bs-target="#openShiftModal">{{ __('Buka Shift') }}</x-button>
            @endif
        </x-slot:actions>
    </x-page-header>

    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3"><x-stat-card :label="__('Sedang Buka')" :value="$stats['open_now']" icon="door-open" color="primary" /></div>
        <div class="col-sm-6 col-xl-3"><x-stat-card :label="__('Ditutup Hari Ini')" :value="$stats['closed_today']" icon="check" color="success" /></div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card :label="__('Selisih Hari Ini')" :value="($stats['variance_today'] > 0 ? '+' : '').rupiah($stats['variance_today'])"
                icon="balance-scale" :color="$stats['variance_today'] === 0 ? 'success' : ($stats['variance_today'] < 0 ? 'danger' : 'warning')" />
        </div>
        <div class="col-sm-6 col-xl-3"><x-stat-card :label="__('Penjualan Tunai Hari Ini')" :value="rupiah($stats['cash_revenue_today'])" icon="money-bill-wave" color="info" /></div>
    </div>

    <form method="GET" class="card-clean mb-3">
        <div class="row g-2">
            <div class="col-md-3">
                <select name="status" class="form-select">
                    <option value="">{{ __('Semua status') }}</option>
                    <option value="open" @selected(request('status') === 'open')>{{ __('Sedang buka') }}</option>
                    <option value="closed" @selected(request('status') === 'closed')>{{ __('Sudah tutup') }}</option>
                </select>
            </div>
            <div class="col-6 col-md-3"><input type="date" name="date_from" value="{{ request('date_from') }}" class="form-control" title="{{ __('Dibuka dari') }}"></div>
            <div class="col-6 col-md-3"><input type="date" name="date_to" value="{{ request('date_to') }}" class="form-control" title="{{ __('Dibuka sampai') }}"></div>
            <div class="col-6 col-md-2"><button class="btn btn-primary w-100"><i class="fas fa-filter me-1"></i>{{ __('messages.filter') }}</button></div>
            <div class="col-6 col-md-1"><a href="{{ route('cash-session.index') }}" class="btn btn-light w-100" title="{{ __('messages.reset') }}"><i class="fas fa-undo"></i></a></div>
        </div>
    </form>

    <div class="card-clean p-0">
        @if ($sessions->isEmpty())
            <x-empty-state icon="cash-register" :title="__('Belum ada shift')" :description="__('Buka shift sebelum mulai melayani pelanggan.')" />
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="text-uppercase small text-muted">
                        <tr>
                            <th class="ps-3">{{ __('Kasir') }}</th>
                            <th>{{ __('Shift') }}</th>
                            <th>{{ __('Dibuka') }}</th>
                            <th>{{ __('Ditutup') }}</th>
                            <th class="text-end">{{ __('Modal') }}</th>
                            <th class="text-end">{{ __('Selisih') }}</th>
                            <th class="text-center">{{ __('Pesanan') }}</th>
                            <th class="pe-3"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($sessions as $s)
                            <tr>
                                <td class="ps-3 fw-semibold">{{ $s->user->name ?? '—' }}</td>
                                <td><span class="badge rounded-pill bg-primary-100 text-primary-600">{{ $s->shift_label }}</span></td>
                                <td class="text-nowrap">{{ formatDate($s->opened_at) }}</td>
                                <td class="text-nowrap">
                                    @if ($s->closed_at)
                                        {{ formatDate($s->closed_at) }}
                                    @else
                                        <span class="badge rounded-pill bg-warning-100 text-warning-600"><i class="fas fa-circle small me-1"></i>{{ __('Buka') }}</span>
                                    @endif
                                </td>
                                <td class="text-end text-nowrap">{{ rupiah($s->opening_float) }}</td>
                                <td class="text-end text-nowrap">
                                    @if ($s->is_open) <span class="text-muted">—</span>
                                    @else @include('pages.cash-sessions._variance', ['variance' => $s->variance])
                                    @endif
                                </td>
                                <td class="text-center">{{ $s->orders_count }}</td>
                                <td class="pe-3 text-end text-nowrap">
                                    <a href="{{ route('cash-session.show', $s) }}" class="btn btn-sm btn-light" title="{{ __('messages.detail') }}"><i class="fas fa-eye"></i></a>
                                    @if ((int) $s->user_id !== (int) auth()->id())
                                        @can('forceClose', $s)
                                            <form action="{{ route('cash-session.force-close', $s) }}" method="POST" class="d-inline"
                                                  data-confirm="{{ __('Tutup paksa shift :name?', ['name' => $s->user->name ?? '']) }}"
                                                  data-confirm-text="{{ __('Uang fisik tidak dihitung; shift dicatat sebagai ditutup paksa.') }}"
                                                  data-confirm-button="{{ __('Ya, tutup paksa') }}">
                                                @csrf
                                                <button class="btn btn-sm btn-light text-danger" title="{{ __('Tutup Paksa') }}"><i class="fas fa-power-off"></i></button>
                                            </form>
                                        @endcan
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="p-3 border-top">{{ $sessions->links() }}</div>
        @endif
    </div>
</section>

@unless ($mySession)
    <x-modal id="openShiftModal" :title="__('Buka Shift')">
        <form action="{{ route('cash-session.open') }}" method="POST" id="open-shift-form">
            @csrf
            <x-form-select name="shift_label" :label="__('Shift')" :options="array_combine(App\Models\CashSession::SHIFTS, App\Models\CashSession::SHIFTS)"
                :value="now()->hour < 11 ? 'Pagi' : (now()->hour < 17 ? 'Siang' : 'Malam')" required />
            <x-form-input name="opening_float" type="number" min="0" step="1000" :label="__('Modal Awal (Rp)')" required
                :help="__('Jumlah uang tunai di laci saat shift dimulai.')" />
            <x-form-textarea name="opening_note" :label="__('Catatan')" rows="2" maxlength="500" />
        </form>
        <x-slot:footer>
            <x-button type="button" variant="light" data-bs-dismiss="modal">{{ __('messages.cancel') }}</x-button>
            <x-button form="open-shift-form" icon="key">{{ __('Buka Shift') }}</x-button>
        </x-slot:footer>
    </x-modal>
@endunless
@endsection

@push('scripts')
    @if ($errors->hasAny(['shift_label', 'opening_float', 'opening_note']))
        <script>document.addEventListener('DOMContentLoaded', () => bootstrap.Modal.getOrCreateInstance('#openShiftModal').show());</script>
    @endif
@endpush
