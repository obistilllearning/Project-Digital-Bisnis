@extends('layouts.app')

@section('title', __('Pajak'))

@section('main')
<section class="section">
    <x-page-header :title="__('Pajak')" :subtitle="__(':total pajak', ['total' => $taxes->total()])"
        :breadcrumbs="[['label' => __('Dashboard'), 'url' => route('home')], ['label' => __('Pajak')]]">
        <x-slot:actions>
            @can('create', App\Models\Tax::class)
                <x-button :href="route('tax.create')" icon="plus">{{ __('Tambah Pajak') }}</x-button>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="alert alert-light border small mb-3">
        <i class="fas fa-info-circle me-1"></i>
        {{ __('Semua pajak berstatus "Berlaku" otomatis ditambahkan ke setiap pesanan, dihitung dari subtotal setelah diskon promo.') }}
    </div>

    <form method="GET" class="card-clean mb-3">
        <div class="row g-2">
            <div class="col-md-4">
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-search"></i></span>
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="{{ __('Cari nama pajak...') }}" class="form-control">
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
                    @foreach (['percent' => 'Persen', 'rupiah' => 'Rupiah'] as $k => $l)
                        <option value="{{ $k }}" @selected(request('type') === $k)>{{ __($l) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2"><button class="btn btn-primary w-100"><i class="fas fa-filter me-1"></i>{{ __('messages.filter') }}</button></div>
            <div class="col-6 col-md-1"><a href="{{ route('tax.index') }}" class="btn btn-light w-100" title="{{ __('messages.reset') }}"><i class="fas fa-undo"></i></a></div>
        </div>
    </form>

    <div class="card-clean p-0">
        @if ($taxes->isEmpty())
            @if (request()->hasAny(['q', 'status', 'type']))
                <x-empty-state icon="search" :title="__('Pajak tidak ditemukan')" />
            @else
                <x-empty-state icon="file-invoice-dollar" :title="__('Belum ada pajak')" :description="__('Tambahkan pajak persen (mis. PPN 11%) atau biaya tetap per transaksi.')"
                    :actionLabel="auth()->user()->can('create', App\Models\Tax::class) ? __('Tambah Pajak') : null" :actionUrl="route('tax.create')" />
            @endif
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="text-uppercase small text-muted">
                        <tr>
                            <th class="ps-3">{{ __('Nama') }}</th>
                            <th>{{ __('Nilai') }}</th>
                            <th>{{ __('Min. Belanja') }}</th>
                            <th>{{ __('Periode') }}</th>
                            <th class="text-center">{{ __('Status') }}</th>
                            <th class="text-center">{{ __('Dipakai') }}</th>
                            <th class="pe-3"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($taxes as $t)
                            <tr>
                                <td class="ps-3 fw-semibold">{{ $t->name }}</td>
                                <td class="text-nowrap">
                                    <strong>{{ $t->type === 'percent' ? $t->value.'%' : rupiah($t->value) }}</strong>
                                    <div class="small text-muted">{{ __($t->typeLabel()) }}</div>
                                </td>
                                <td class="text-nowrap">{{ $t->min_subtotal > 0 ? rupiah($t->min_subtotal) : '—' }}</td>
                                <td class="small text-muted text-nowrap">
                                    {{ $t->starts_at ? formatDate($t->starts_at, 'd M Y H:i') : __('Sekarang') }}
                                    <i class="fas fa-arrow-right mx-1"></i>
                                    {{ $t->ends_at ? formatDate($t->ends_at, 'd M Y H:i') : __('Tanpa batas') }}
                                </td>
                                <td class="text-center">@include('pages.promos._status', ['status' => $t->status()])</td>
                                <td class="text-center">{{ $t->orders_count }}×</td>
                                <td class="pe-3 text-end text-nowrap">
                                    @can('update', $t)
                                        <form action="{{ route('tax.toggle', $t) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button class="btn btn-sm btn-light {{ $t->active ? 'text-success' : 'text-muted' }}"
                                                    title="{{ $t->active ? __('Nonaktifkan') : __('Aktifkan') }}"><i class="fas fa-power-off"></i></button>
                                        </form>
                                        <a href="{{ route('tax.edit', $t) }}" class="btn btn-sm btn-light" title="{{ __('messages.edit') }}"><i class="fas fa-pencil-alt"></i></a>
                                    @endcan
                                    @can('delete', $t)
                                        <button type="button" class="btn btn-sm btn-light text-danger confirm-delete" title="{{ __('messages.delete') }}"
                                                data-action="{{ route('tax.destroy', $t) }}"
                                                data-title="{{ __('Hapus pajak :name?', ['name' => $t->name]) }}"><i class="fas fa-trash"></i></button>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="p-3 border-top">{{ $taxes->links() }}</div>
        @endif
    </div>
</section>
@endsection
