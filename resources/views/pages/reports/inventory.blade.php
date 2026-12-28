@extends('layouts.app')

@section('title', __($title))

@section('main')
<section class="section">
    @include('pages.reports._layout', ['filterOpts' => ['dates' => false]])

    {{-- Stok tidak terikat periode → filter sendiri --}}
    <form method="GET" class="card-clean mb-4">
        <div class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small">{{ __('Kategori') }}</label>
                <select name="category_id" class="form-select">
                    <option value="">{{ __('Semua') }}</option>
                    @foreach ($categories as $id => $name)
                        <option value="{{ $id }}" @selected((string) request('category_id') === (string) $id)>{{ $name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small">{{ __('Stok') }}</label>
                <select name="stock_filter" class="form-select">
                    <option value="">{{ __('Semua') }}</option>
                    <option value="low" @selected(request('stock_filter') === 'low')>{{ __('Menipis (1–4)') }}</option>
                    <option value="out" @selected(request('stock_filter') === 'out')>{{ __('Habis') }}</option>
                </select>
            </div>
            <div class="col-6 col-md-2"><button class="btn btn-primary w-100"><i class="fas fa-filter me-1"></i>{{ __('Terapkan') }}</button></div>
            <div class="col-6 col-md-3 d-flex gap-2 justify-content-md-end flex-wrap">
                @can('export-reports')
                @foreach (['xlsx' => ['file-excel', 'Excel'], 'csv' => ['file-csv', 'CSV'], 'pdf' => ['file-pdf', 'PDF'], 'print' => ['print', 'Cetak']] as $fmt => [$ic, $lb])
                    <a href="{{ route('reports.inventory', array_merge(request()->except('export'), ['export' => $fmt])) }}" class="btn btn-sm btn-outline-secondary"
                       @if ($fmt === 'print') target="_blank" @endif title="{{ $lb }}"><i class="fas fa-{{ $ic }}"></i></a>
                @endforeach
                @else
                    <span class="small text-muted"><i class="fas fa-lock me-1"></i>{{ __('Export tersedia di paket Basic dan Pro.') }}</span>
                @endcan
            </div>
        </div>
    </form>

    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3"><x-stat-card :label="__('Nilai Stok')" :value="rupiah($totalValue)" icon="warehouse" color="primary" /></div>
        <div class="col-sm-6 col-xl-3"><x-stat-card :label="__('Total Unit')" :value="number_format($totalStock, 0, ',', '.')" icon="cubes" color="info" /></div>
        <div class="col-sm-6 col-xl-3"><x-stat-card :label="__('Stok Menipis')" :value="$lowCount" icon="exclamation-triangle" color="warning" /></div>
        <div class="col-sm-6 col-xl-3"><x-stat-card :label="__('Stok Habis')" :value="$outCount" icon="times-circle" color="danger" /></div>
    </div>

    <x-card :title="__('Daftar Stok')" :subtitle="__('Diurutkan dari stok paling sedikit. Terjual = total sepanjang waktu.')" noPadding>
        @if ($rows->isEmpty())
            <x-empty-state icon="boxes" :title="__('Tidak ada produk')" />
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="small text-uppercase text-muted">
                        <tr>
                            <th class="ps-3">{{ __('Produk') }}</th><th>{{ __('Kategori') }}</th><th class="text-end">{{ __('Harga') }}</th>
                            <th class="text-center">{{ __('Stok') }}</th><th class="text-end">{{ __('Nilai Stok') }}</th>
                            <th class="text-end">{{ __('Terjual') }}</th><th class="pe-3">{{ __('Terakhir Terjual') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $r)
                            <tr>
                                <td class="ps-3 fw-semibold">{{ $r->name }}</td>
                                <td class="text-muted">{{ $r->category_name }}</td>
                                <td class="text-end text-nowrap">{{ rupiah($r->price) }}</td>
                                <td class="text-center">
                                    @if ($r->stock == 0)
                                        <span class="badge rounded-pill bg-danger-100 text-danger-600">{{ __('Habis') }}</span>
                                    @elseif ($r->stock < 5)
                                        <span class="badge rounded-pill bg-warning-100 text-warning-600">{{ $r->stock }}</span>
                                    @else
                                        {{ $r->stock }}
                                    @endif
                                </td>
                                <td class="text-end text-nowrap fw-medium">{{ rupiah($r->stock * $r->price) }}</td>
                                <td class="text-end">{{ number_format($r->sold, 0, ',', '.') }}</td>
                                <td class="pe-3 small text-muted text-nowrap">{{ $r->last_sold ? \Illuminate\Support\Carbon::parse($r->last_sold)->diffForHumans() : __('Belum pernah') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-card>
</section>
@endsection
