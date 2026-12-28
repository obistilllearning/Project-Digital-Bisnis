@extends('layouts.app')

@section('title', __('Promo'))

@section('main')
<section class="section">
    <x-page-header :title="__('Promo')" :subtitle="__(':total promo', ['total' => $promos->total()])"
        :breadcrumbs="[['label' => __('Dashboard'), 'url' => route('home')], ['label' => __('Promo')]]">
        <x-slot:actions>
            @can('create', App\Models\Promo::class)
                <x-button :href="route('promo.create')" icon="plus">{{ __('Tambah Promo') }}</x-button>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <form method="GET" class="card-clean mb-3">
        <div class="row g-2">
            <div class="col-md-4">
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-search"></i></span>
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="{{ __('Cari nama / kode...') }}" class="form-control">
                </div>
            </div>
            <div class="col-md-3">
                <select name="status" class="form-select">
                    <option value="">{{ __('Semua status') }}</option>
                    @foreach (['live' => 'Berlaku', 'scheduled' => 'Terjadwal', 'expired' => 'Kedaluwarsa', 'inactive' => 'Nonaktif'] as $k => $l)
                        <option value="{{ $k }}" @selected(request('status') === $k)>{{ __($l) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select name="type" class="form-select">
                    <option value="">{{ __('Semua tipe') }}</option>
                    @foreach (['percent' => 'Persen', 'rupiah' => 'Rupiah', 'b1g1' => 'Beli 1 Gratis 1'] as $k => $l)
                        <option value="{{ $k }}" @selected(request('type') === $k)>{{ __($l) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2"><button class="btn btn-primary w-100"><i class="fas fa-filter me-1"></i>{{ __('messages.filter') }}</button></div>
            <div class="col-6 col-md-1"><a href="{{ route('promo.index') }}" class="btn btn-light w-100" title="{{ __('messages.reset') }}"><i class="fas fa-undo"></i></a></div>
        </div>
    </form>

    <div class="card-clean p-0">
        @if ($promos->isEmpty())
            @if (request()->hasAny(['q', 'status', 'type']))
                <x-empty-state icon="search" :title="__('Promo tidak ditemukan')" />
            @else
                <x-empty-state icon="percent" :title="__('Belum ada promo')" :description="__('Buat promo diskon persen, potongan rupiah, atau beli 1 gratis 1.')"
                    :actionLabel="auth()->user()->can('create', App\Models\Promo::class) ? __('Tambah Promo') : null" :actionUrl="route('promo.create')" />
            @endif
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="text-uppercase small text-muted">
                        <tr>
                            <th class="ps-3">{{ __('Nama') }}</th>
                            <th>{{ __('Kode') }}</th>
                            <th>{{ __('Potongan') }}</th>
                            <th>{{ __('Min. Belanja') }}</th>
                            <th>{{ __('Periode') }}</th>
                            <th class="text-center">{{ __('Status') }}</th>
                            <th class="text-center">{{ __('Dipakai') }}</th>
                            <th class="pe-3"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($promos as $p)
                            <tr>
                                <td class="ps-3 fw-semibold">{{ $p->name }}</td>
                                <td>@if ($p->code)<code class="promo-code">{{ $p->code }}</code>@else<span class="text-muted small">{{ __('Otomatis') }}</span>@endif</td>
                                <td class="text-nowrap">
                                    @if ($p->type === 'percent') <strong>{{ $p->value }}%</strong>
                                    @elseif ($p->type === 'rupiah') <strong>{{ rupiah($p->value) }}</strong>
                                    @else <strong>{{ __('Beli 1 Gratis 1') }}</strong>
                                    @endif
                                    <div class="small text-muted">{{ __($p->typeLabel()) }}</div>
                                </td>
                                <td class="text-nowrap">{{ $p->min_subtotal > 0 ? rupiah($p->min_subtotal) : '—' }}</td>
                                <td class="small text-muted text-nowrap">
                                    {{ $p->starts_at ? formatDate($p->starts_at, 'd M Y H:i') : __('Sekarang') }}
                                    <i class="fas fa-arrow-right mx-1"></i>
                                    {{ $p->ends_at ? formatDate($p->ends_at, 'd M Y H:i') : __('Tanpa batas') }}
                                </td>
                                <td class="text-center">@include('pages.promos._status', ['status' => $p->status()])</td>
                                <td class="text-center">{{ $p->orders_count }}×</td>
                                <td class="pe-3 text-end text-nowrap">
                                    @can('update', $p)
                                        <form action="{{ route('promo.toggle', $p) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button class="btn btn-sm btn-light {{ $p->active ? 'text-success' : 'text-muted' }}"
                                                    title="{{ $p->active ? __('Nonaktifkan') : __('Aktifkan') }}"><i class="fas fa-power-off"></i></button>
                                        </form>
                                        <a href="{{ route('promo.edit', $p) }}" class="btn btn-sm btn-light" title="{{ __('messages.edit') }}"><i class="fas fa-pencil-alt"></i></a>
                                    @endcan
                                    @can('delete', $p)
                                        <button type="button" class="btn btn-sm btn-light text-danger confirm-delete" title="{{ __('messages.delete') }}"
                                                data-action="{{ route('promo.destroy', $p) }}"
                                                data-title="{{ __('Hapus promo :name?', ['name' => $p->name]) }}"><i class="fas fa-trash"></i></button>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="p-3 border-top">{{ $promos->links() }}</div>
        @endif
    </div>
</section>
@endsection
