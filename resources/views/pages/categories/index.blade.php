@extends('layouts.app')

@section('title', __('Kategori'))

@section('main')
<section class="section">
    <x-page-header :title="__('Kategori')" :subtitle="__(':total kategori', ['total' => $categories->total()])"
        :breadcrumbs="[['label' => __('Dashboard'), 'url' => route('home')], ['label' => __('Kategori')]]">
        <x-slot:actions>
            <div class="btn-group" role="group" aria-label="{{ __('Tampilan') }}">
                <a href="{{ request()->fullUrlWithQuery(['view' => 'grid', 'page' => null]) }}"
                   class="btn btn-sm {{ $view === 'grid' ? 'btn-primary' : 'btn-outline-secondary' }}" title="{{ __('Grid') }}"><i class="fas fa-th-large"></i></a>
                <a href="{{ request()->fullUrlWithQuery(['view' => 'list', 'page' => null]) }}"
                   class="btn btn-sm {{ $view === 'list' ? 'btn-primary' : 'btn-outline-secondary' }}" title="{{ __('Daftar') }}"><i class="fas fa-list"></i></a>
            </div>
            @can('create', App\Models\Category::class)
                <x-button :href="route('categories.create')" icon="plus">{{ __('Tambah Kategori') }}</x-button>
            @endcan
        </x-slot:actions>
    </x-page-header>

    {{-- Filter --}}
    <form method="GET" class="card-clean mb-4">
        <input type="hidden" name="view" value="{{ $view }}">
        <div class="row g-2">
            <div class="col-md-6">
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-search"></i></span>
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="{{ __('Cari nama kategori...') }}" class="form-control">
                </div>
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select">
                    <option value="">{{ __('Semua status') }}</option>
                    <option value="active" @selected(request('status') === 'active')>{{ __('Aktif') }}</option>
                    <option value="inactive" @selected(request('status') === 'inactive')>{{ __('Nonaktif') }}</option>
                </select>
            </div>
            <div class="col-6 col-md-2"><button class="btn btn-primary w-100"><i class="fas fa-filter me-1"></i>{{ __('messages.filter') }}</button></div>
            <div class="col-6 col-md-2"><a href="{{ route('categories.index', ['view' => $view]) }}" class="btn btn-light w-100">{{ __('messages.reset') }}</a></div>
        </div>
    </form>

    @if ($categories->isEmpty())
        <div class="card-clean">
            @if (request()->hasAny(['q', 'status']))
                <x-empty-state icon="search" :title="__('Kategori tidak ditemukan')" :description="__('Coba kata kunci atau filter lain.')" />
            @else
                <x-empty-state icon="tags" :title="__('Belum ada kategori')"
                    :description="__('Tambahkan kategori untuk mengelompokkan produk.')"
                    :actionLabel="auth()->user()->can('create', App\Models\Category::class) ? __('Tambah Kategori') : null"
                    :actionUrl="route('categories.create')" />
            @endif
        </div>
    @elseif ($view === 'grid')
        <div class="row g-3">
            @foreach ($categories as $cat)
                <div class="col-sm-6 col-lg-4 col-xl-3">
                    <div class="card-clean h-100 position-relative category-card {{ $cat->is_active ? '' : 'opacity-75' }}">
                        <div class="category-icon mb-3" style="--cat-color: {{ $cat->color }}">
                            <i class="fas fa-{{ $cat->icon }} fa-lg"></i>
                        </div>
                        <h3 class="h6 fw-bold mb-1">{{ $cat->name }}</h3>
                        @if ($cat->description)
                            <p class="small text-muted mb-2 text-truncate" title="{{ $cat->description }}">{{ $cat->description }}</p>
                        @endif
                        <div class="d-flex align-items-center gap-2">
                            <span class="small text-muted"><i class="fas fa-box me-1"></i>{{ $cat->products_count }} {{ __('produk') }}</span>
                            @unless ($cat->is_active)
                                <span class="badge rounded-pill bg-secondary-100 text-secondary-600">{{ __('Nonaktif') }}</span>
                            @endunless
                        </div>
                        <div class="position-absolute top-0 end-0 p-2 d-flex gap-1">
                            @can('update', $cat)
                                <a href="{{ route('categories.edit', $cat) }}" class="btn btn-sm btn-light" title="{{ __('messages.edit') }}"><i class="fas fa-pencil-alt"></i></a>
                            @endcan
                            @can('delete', $cat)
                                <button type="button" class="btn btn-sm btn-light text-danger confirm-delete" title="{{ __('messages.delete') }}"
                                        data-action="{{ route('categories.destroy', $cat) }}"
                                        data-title="{{ __('Hapus kategori :name?', ['name' => $cat->name]) }}"><i class="fas fa-trash"></i></button>
                            @endcan
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <div class="card-clean p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="small text-uppercase text-muted">
                        <tr>
                            <th class="ps-3" style="width:60px"></th>
                            <th><x-sort-link column="name">{{ __('Nama') }}</x-sort-link></th>
                            <th class="text-center">{{ __('Produk') }}</th>
                            <th class="text-center">{{ __('Urutan') }}</th>
                            <th>{{ __('Status') }}</th>
                            <th class="pe-3"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($categories as $cat)
                            <tr>
                                <td class="ps-3">
                                    <span class="category-icon category-icon-sm" style="--cat-color: {{ $cat->color }}"><i class="fas fa-{{ $cat->icon }}"></i></span>
                                </td>
                                <td>
                                    <div class="fw-semibold">{{ $cat->name }}</div>
                                    <div class="small text-muted">{{ $cat->slug }}</div>
                                </td>
                                <td class="text-center">{{ $cat->products_count }}</td>
                                <td class="text-center">{{ $cat->sort_order }}</td>
                                <td>
                                    @if ($cat->is_active)
                                        <span class="badge rounded-pill bg-success-100 text-success-600">{{ __('Aktif') }}</span>
                                    @else
                                        <span class="badge rounded-pill bg-secondary-100 text-secondary-600">{{ __('Nonaktif') }}</span>
                                    @endif
                                </td>
                                <td class="text-end pe-3 text-nowrap">
                                    @can('update', $cat)
                                        <a href="{{ route('categories.edit', $cat) }}" class="btn btn-sm btn-light" title="{{ __('messages.edit') }}"><i class="fas fa-pencil-alt"></i></a>
                                    @endcan
                                    @can('delete', $cat)
                                        <button type="button" class="btn btn-sm btn-light text-danger confirm-delete" title="{{ __('messages.delete') }}"
                                                data-action="{{ route('categories.destroy', $cat) }}"
                                                data-title="{{ __('Hapus kategori :name?', ['name' => $cat->name]) }}"><i class="fas fa-trash"></i></button>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <div class="mt-3">{{ $categories->links() }}</div>
</section>
@endsection
