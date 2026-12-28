{{-- Menu memakai <x-sidebar-link>: hanya tampil kalau route-nya sudah ada, jadi otomatis muncul di step berikutnya. --}}
@php
    $hasMaster = Route::has('categories.index') || Route::has('product.index') || Route::has('promo.index') || Route::has('tax.index') || Route::has('user.index');
    $hasTransaksi = Route::has('order.index') || Route::has('cash-session.index');
@endphp
<div class="main-sidebar sidebar-style-2">
    <aside id="sidebar-wrapper">
        <div class="sidebar-brand">
            <a href="{{ route('home') }}">
                <img src="{{ asset('img/logo.svg') }}" class="header-logo" alt="">
                <span class="logo-name">{{ config('app.name') }}</span>
            </a>
        </div>
        <ul class="sidebar-menu">
            @if (auth()->user()->is_super_admin)
            <li class="menu-header">{{ __('Super Admin') }}</li>
            <x-sidebar-link route="admin.dashboard" icon="chart-line" active="admin.dashboard">{{ __('Ringkasan') }}</x-sidebar-link>
            <x-sidebar-link route="admin.tenants.index" icon="store">{{ __('Daftar Cafe') }}</x-sidebar-link>
            @else
            <li class="menu-header">{{ __('Overview') }}</li>
            <x-sidebar-link route="home" icon="chart-line">{{ __('Dashboard') }}</x-sidebar-link>

            @if ($hasMaster)
                <li class="menu-header">{{ __('Master Data') }}</li>
            @endif
            <x-sidebar-link route="categories.index" icon="tags">{{ __('Kategori') }}</x-sidebar-link>
            <x-sidebar-link route="product.index" icon="box-open">{{ __('Produk') }}</x-sidebar-link>
            <x-sidebar-link route="promo.index" icon="percent">{{ __('Promo') }}</x-sidebar-link>
            <x-sidebar-link route="tax.index" icon="file-invoice-dollar">{{ __('Pajak') }}</x-sidebar-link>
            <x-sidebar-link route="user.index" icon="users" :show="auth()->user()->can('viewAny', App\Models\User::class)">{{ __('Pengguna') }}</x-sidebar-link>

            @if ($hasTransaksi)
                <li class="menu-header">{{ __('Transaksi') }}</li>
            @endif
            <x-sidebar-link route="order.index" icon="receipt">{{ __('Pesanan') }}</x-sidebar-link>
            <x-sidebar-link route="cash-session.index" icon="cash-register">{{ __('Cash Session') }}</x-sidebar-link>

            @if (Route::has('reports.index') && Gate::has('view-reports') && auth()->user()->can('view-reports'))
                <li class="menu-header">{{ __('Laporan') }}</li>
                <x-sidebar-link route="reports.index" icon="chart-bar">{{ __('Semua Laporan') }}</x-sidebar-link>
            @endif
            @can('manage-subscription')
                <li class="menu-header">{{ __('Cafe') }}</li>
                <x-sidebar-link route="subscription.index" icon="crown">{{ __('Langganan & Cafe') }}</x-sidebar-link>
            @endcan
            @endif
        </ul>
    </aside>
</div>
