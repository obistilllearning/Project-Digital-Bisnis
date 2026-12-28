@extends('layouts.app')

@section('title', __('Produk'))

@php
    $canBulkDelete = auth()->user()->isAdmin();
    $hasFilter = request()->hasAny(['q', 'category_id', 'stock_filter', 'best_seller']);
@endphp

@section('main')
<section class="section">
    <x-page-header :title="__('Produk')" :subtitle="__(':total produk', ['total' => $products->total()])"
        :breadcrumbs="[['label' => __('Dashboard'), 'url' => route('home')], ['label' => __('Produk')]]">
        <x-slot:actions>
            @can('create', App\Models\Product::class)
                <x-button :href="route('product.create')" icon="plus">{{ __('Tambah Produk') }}</x-button>
            @endcan
        </x-slot:actions>
    </x-page-header>

    {{-- Filter --}}
    <form method="GET" class="card-clean mb-3">
        <input type="hidden" name="sort" value="{{ request('sort') }}">
        <input type="hidden" name="direction" value="{{ request('direction') }}">
        <div class="row g-2">
            <div class="col-md-4">
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-search"></i></span>
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="{{ __('Cari nama produk...') }}" class="form-control">
                </div>
            </div>
            <div class="col-md-3">
                <select name="category_id" class="form-select">
                    <option value="">{{ __('Semua kategori') }}</option>
                    @foreach ($categories as $c)
                        <option value="{{ $c->id }}" @selected((string) request('category_id') === (string) $c->id)>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select name="stock_filter" class="form-select">
                    <option value="">{{ __('Semua stok') }}</option>
                    <option value="low" @selected(request('stock_filter') === 'low')>{{ __('Menipis (< 5)') }}</option>
                    <option value="out" @selected(request('stock_filter') === 'out')>{{ __('Habis') }}</option>
                </select>
            </div>
            <div class="col-md-1 d-flex align-items-center">
                <div class="form-check mb-0" title="{{ __('Hanya best seller') }}">
                    <input class="form-check-input" type="checkbox" name="best_seller" value="1" id="f-best" @checked(request()->boolean('best_seller'))>
                    <label class="form-check-label" for="f-best"><i class="fas fa-star text-warning"></i></label>
                </div>
            </div>
            <div class="col-6 col-md-1"><button class="btn btn-primary w-100" title="{{ __('messages.filter') }}"><i class="fas fa-filter"></i></button></div>
            <div class="col-6 col-md-1"><a href="{{ route('product.index') }}" class="btn btn-light w-100" title="{{ __('messages.reset') }}"><i class="fas fa-undo"></i></a></div>
        </div>
    </form>

    {{-- Form bulk delete (checkbox di tabel merujuk ke form ini via atribut form="") --}}
    @if ($canBulkDelete)
        <form id="bulk-form" method="POST" action="{{ route('product.bulk-destroy') }}">
            @csrf
            @method('DELETE')
        </form>
        <div id="bulk-toolbar" class="card-clean mb-3 d-none bulk-toolbar">
            <div class="d-flex align-items-center justify-content-between">
                <span><strong id="selected-count">0</strong> {{ __('produk terpilih') }}</span>
                <x-button type="button" variant="danger" size="sm" icon="trash" id="bulk-delete-btn">{{ __('Hapus Terpilih') }}</x-button>
            </div>
        </div>
    @endif

    <div class="card-clean p-0">
        @if ($products->isEmpty())
            @if ($hasFilter)
                <x-empty-state icon="search" :title="__('Produk tidak ditemukan')" :description="__('Coba kata kunci atau filter lain.')" />
            @else
                <x-empty-state icon="box-open" :title="__('Belum ada produk')"
                    :description="__('Tambahkan produk pertama untuk mulai berjualan.')"
                    :actionLabel="__('Tambah Produk')" :actionUrl="route('product.create')" />
            @endif
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="text-uppercase small text-muted">
                        <tr>
                            @if ($canBulkDelete)
                                <th class="ps-3" style="width:40px"><input type="checkbox" class="form-check-input" id="select-all" aria-label="{{ __('Pilih semua') }}"></th>
                            @endif
                            <th class="{{ $canBulkDelete ? '' : 'ps-3' }}"><x-sort-link column="name">{{ __('Produk') }}</x-sort-link></th>
                            <th>{{ __('Kategori') }}</th>
                            <th class="text-end"><x-sort-link column="price">{{ __('Harga') }}</x-sort-link></th>
                            <th class="text-center"><x-sort-link column="stock">{{ __('Stok') }}</x-sort-link></th>
                            <th class="text-center">{{ __('Best Seller') }}</th>
                            <th class="text-end pe-3">{{ __('Aksi') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($products as $p)
                            <tr>
                                @if ($canBulkDelete)
                                    <td class="ps-3"><input type="checkbox" name="ids[]" form="bulk-form" value="{{ $p->id }}" class="form-check-input row-select" aria-label="{{ __('Pilih :name', ['name' => $p->name]) }}"></td>
                                @endif
                                <td class="{{ $canBulkDelete ? '' : 'ps-3' }}">
                                    <div class="d-flex align-items-center">
                                        @if ($p->image)
                                            <img src="{{ $p->image_url }}" alt="" class="product-thumb me-2">
                                        @else
                                            <div class="product-thumb product-thumb-empty me-2"><i class="fas fa-image"></i></div>
                                        @endif
                                        <div class="min-w-0">
                                            <div class="fw-semibold text-truncate">{{ $p->name }}</div>
                                            <div class="small text-muted">#{{ $p->id }} · {{ $p->order_items_count }}× {{ __('terjual') }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    @if ($p->kategori)
                                        <span class="badge rounded-pill" style="background: color-mix(in srgb, {{ $p->kategori->color }} 15%, transparent); color: {{ $p->kategori->color }}">{{ $p->kategori->name }}</span>
                                    @else
                                        <span class="text-muted small">—</span>
                                    @endif
                                </td>
                                <td class="text-end fw-medium text-nowrap">{{ rupiah($p->price) }}</td>
                                <td class="text-center">
                                    @if ($p->stock == 0)
                                        <span class="badge rounded-pill bg-danger-100 text-danger-600">{{ __('Habis') }}</span>
                                    @elseif ($p->stock < 5)
                                        <span class="badge rounded-pill bg-warning-100 text-warning-600">{{ $p->stock }}</span>
                                    @else
                                        <span class="badge rounded-pill bg-success-100 text-success-600">{{ $p->stock }}</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    @if ($p->is_best_seller)<i class="fas fa-star text-warning" title="{{ __('Best Seller') }}"></i>@endif
                                </td>
                                <td class="text-end pe-3 text-nowrap">
                                    @can('update', $p)
                                        <a href="{{ route('product.edit', $p) }}" class="btn btn-sm btn-light" title="{{ __('messages.edit') }}"><i class="fas fa-pencil-alt"></i></a>
                                    @endcan
                                    @can('delete', $p)
                                        <button type="button" class="btn btn-sm btn-light text-danger confirm-delete" title="{{ __('messages.delete') }}"
                                                data-action="{{ route('product.destroy', $p) }}"
                                                data-title="{{ __('Hapus produk :name?', ['name' => $p->name]) }}"><i class="fas fa-trash"></i></button>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="p-3 d-flex flex-wrap gap-2 justify-content-between align-items-center border-top">
                <small class="text-muted">{{ __('messages.showing', ['from' => $products->firstItem(), 'to' => $products->lastItem(), 'total' => $products->total()]) }}</small>
                {{ $products->links() }}
            </div>
        @endif
    </div>
</section>
@endsection

@push('scripts')
@if ($canBulkDelete)
<script>
(function () {
    const selectAll = document.getElementById('select-all');
    const toolbar = document.getElementById('bulk-toolbar');
    const counter = document.getElementById('selected-count');
    const rows = () => document.querySelectorAll('.row-select');

    const update = () => {
        const n = document.querySelectorAll('.row-select:checked').length;
        toolbar.classList.toggle('d-none', n === 0);
        counter.textContent = n;
        if (selectAll) {
            selectAll.checked = n > 0 && n === rows().length;
            selectAll.indeterminate = n > 0 && n < rows().length;
        }
    };

    selectAll?.addEventListener('change', () => { rows().forEach(c => c.checked = selectAll.checked); update(); });
    rows().forEach(c => c.addEventListener('change', update));

    document.getElementById('bulk-delete-btn')?.addEventListener('click', () => {
        const n = document.querySelectorAll('.row-select:checked').length;
        Swal.fire({
            title: @json(__('Hapus produk terpilih?')),
            text: n + ' ' + @json(__('produk akan dihapus. Produk yang sudah pernah terjual akan dilewati.')),
            icon: 'warning', showCancelButton: true,
            confirmButtonColor: '#EF4444', confirmButtonText: @json(__('Ya, hapus')), cancelButtonText: @json(__('Batal')),
        }).then(r => { if (r.isConfirmed) document.getElementById('bulk-form').submit(); });
    });
})();
</script>
@endif
@endpush
