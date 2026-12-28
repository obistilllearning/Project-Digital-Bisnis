@extends('layouts.app')

@section('title', $tenant->name)

@section('main')
<section class="section">
    <x-page-header :title="$tenant->name" :breadcrumbs="[['label' => __('Daftar Cafe'), 'url' => route('admin.tenants.index')], ['label' => $tenant->name]]">
        <x-slot:actions>
            <form method="POST" action="{{ route('admin.tenants.toggle', $tenant) }}"
                  @if ($tenant->is_active) data-confirm="{{ __('Tangguhkan :name?', ['name' => $tenant->name]) }}" data-confirm-text="{{ __('Semua pengguna cafe ini tidak bisa mengakses datanya sampai diaktifkan kembali.') }}" @endif>
                @csrf
                <button class="btn {{ $tenant->is_active ? 'btn-light text-danger' : 'btn-primary' }}">{{ $tenant->is_active ? __('Tangguhkan') : __('Aktifkan kembali') }}</button>
            </form>
        </x-slot:actions>
    </x-page-header>

    <div class="row g-4">
        <div class="col-lg-5">
            <x-card :title="__('Langganan')">
                @foreach ([
                    __('Paket') => $tenant->plan->name,
                    __('Status') => __($tenant->statusLabel()),
                    __('Aktif sampai') => formatDate($tenant->activeUntil(), 'd M Y'),
                    __('Telepon') => $tenant->phone ?: '—',
                    __('Alamat') => $tenant->address ?: '—',
                    __('Produk') => $tenant->products_count,
                    __('Pesanan') => $tenant->orders_count,
                ] as $label => $value)
                    <div class="d-flex justify-content-between gap-3 border-top py-2"><span class="text-muted">{{ $label }}</span><span class="text-end">{{ $value }}</span></div>
                @endforeach
            </x-card>
            @unless ($tenant->plan->isFree())
                <x-card :title="__('Perpanjang manual')" :subtitle="__('Tanpa pembayaran, tidak dihitung sebagai pendapatan.')">
                    <form method="POST" action="{{ route('admin.tenants.extend', $tenant) }}">
                        @csrf
                        <x-form-input name="days" type="number" :label="__('Jumlah hari')" :value="7" min="1" max="365" required />
                        <x-button>{{ __('Perpanjang') }}</x-button>
                    </form>
                </x-card>
            @endunless
        </div>
        <div class="col-lg-7">
            <x-card :title="__('Pengguna')">
                @foreach ($tenant->users as $u)
                    <div class="d-flex justify-content-between gap-3 border-top py-2"><span>{{ $u->name }}<span class="d-block small text-muted">{{ $u->email }}</span></span><span><x-role-badge :role="$u->roles" /></span></div>
                @endforeach
            </x-card>
            <x-card :title="__('Riwayat langganan')" noPadding><x-subscription-history :subscriptions="$subscriptions" /></x-card>
        </div>
    </div>
</section>
@endsection
