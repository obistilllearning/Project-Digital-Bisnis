@extends('layouts.app')

@section('title', __('Showcase Komponen'))

@section('main')
<section class="section">
    <x-page-header :title="__('Showcase Komponen')" :subtitle="__('Demo semua komponen Blade untuk visual test.')"
        :breadcrumbs="[['label' => __('Dashboard'), 'url' => route('home')], ['label' => __('Showcase')]]">
        <x-slot:actions>
            <x-button icon="plus" size="sm">{{ __('Aksi Utama') }}</x-button>
        </x-slot:actions>
    </x-page-header>

    {{-- Stat card --}}
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3"><x-stat-card :label="__('Penjualan')" value="Rp 1.250.000" icon="wallet" color="primary" :delta="12.5" href="#" /></div>
        <div class="col-sm-6 col-xl-3"><x-stat-card :label="__('Transaksi')" value="48" icon="receipt" color="success" :delta="4" /></div>
        <div class="col-sm-6 col-xl-3"><x-stat-card :label="__('Stok Menipis')" value="5" icon="box" color="warning" :delta="-2" /></div>
        <div class="col-sm-6 col-xl-3"><x-stat-card :label="__('Refund')" value="1" icon="undo" color="danger" :delta="-50" :deltaLabel="__('vs minggu lalu')" /></div>
    </div>

    <div class="row">
        <div class="col-lg-6">
            <x-card :title="__('Tombol')" :subtitle="__('6 variant, 3 ukuran, ikon, link, loading')">
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <x-button variant="primary" icon="save">Primary</x-button>
                    <x-button variant="secondary">Secondary</x-button>
                    <x-button variant="success" icon="check">Success</x-button>
                    <x-button variant="warning">Warning</x-button>
                    <x-button variant="danger" icon="trash">Danger</x-button>
                    <x-button variant="ghost" icon="arrow-left">Ghost</x-button>
                </div>
                <div class="d-flex flex-wrap gap-2 align-items-center">
                    <x-button size="sm">{{ __('Kecil') }}</x-button>
                    <x-button>{{ __('Sedang') }}</x-button>
                    <x-button size="lg">{{ __('Besar') }}</x-button>
                    <x-button :href="route('home')" variant="secondary" icon="link">{{ __('Sebagai link') }}</x-button>
                    <x-button loading>{{ __('Menyimpan...') }}</x-button>
                </div>
            </x-card>

            <x-card :title="__('Badge')">
                <p class="mb-2 small text-muted">{{ __('Status pesanan') }}</p>
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <x-order-status-badge status="paid" />
                    <x-order-status-badge status="pending" />
                    <x-order-status-badge status="cancelled" />
                    <x-order-status-badge status="refunded" />
                </div>
                <p class="mb-2 small text-muted">{{ __('Peran pengguna') }}</p>
                <div class="d-flex flex-wrap gap-2">
                    <x-role-badge role="owner" />
                    <x-role-badge role="admin" />
                    <x-role-badge role="kasir" />
                </div>
            </x-card>

            <x-card :title="__('Modal, ikon, sort link')">
                <div class="d-flex flex-wrap gap-2 align-items-center mb-3">
                    <x-button type="button" icon="window-maximize" data-bs-toggle="modal" data-bs-target="#demoModal">{{ __('Buka Modal') }}</x-button>
                    <x-button type="button" variant="danger" icon="trash" onclick="Swal.fire({title:'Yakin hapus?',text:'Aksi tidak bisa dibatalkan.',icon:'warning',showCancelButton:true,confirmButtonColor:'#EF4444',confirmButtonText:'Ya, hapus',cancelButtonText:'Batal'})">{{ __('Tes Konfirmasi Hapus') }}</x-button>
                    <x-button type="button" variant="success" icon="bell" onclick="AppToast('success', 'Data berhasil disimpan.')">{{ __('Tes Toast') }}</x-button>
                </div>
                <p class="mb-2">
                    <x-icon name="box" class="text-primary" /> <x-icon name="receipt" class="text-success" />
                    <x-icon name="cash-register" class="text-warning" /> <x-icon name="github" set="fab" />
                </p>
                <table class="table table-sm mb-0">
                    <thead>
                        <tr>
                            <th><x-sort-link column="name">{{ __('Nama') }}</x-sort-link></th>
                            <th><x-sort-link column="price">{{ __('Harga') }}</x-sort-link></th>
                        </tr>
                    </thead>
                    <tbody><tr><td>{{ __('Kopi Susu') }}</td><td>Rp 18.000</td></tr></tbody>
                </table>
            </x-card>
        </div>

        <div class="col-lg-6">
            <x-card :title="__('Form')">
                <x-slot:actions>
                    <x-button size="sm" variant="ghost" icon="sync">{{ __('Reset') }}</x-button>
                </x-slot:actions>
                <x-form-input name="name_demo" :label="__('Nama produk')" :placeholder="__('Contoh: Kopi Susu')" required icon="box" />
                <x-form-input name="email_demo" type="email" :label="__('Email (contoh error)')" value="bukan-email" />
                <x-form-input name="password_demo" type="password" :label="__('Password')" :help="__('Minimal 8 karakter.')" />
                <x-form-select name="category_demo" :label="__('Kategori')" :placeholder="__('Pilih kategori')"
                    :options="['1' => 'Minuman', '2' => 'Makanan', '3' => 'Snack']" value="2" />
                <x-form-textarea name="desc_demo" :label="__('Deskripsi')" maxlength="200" counter :help="__('Opsional.')" />
                <x-form-toggle name="active_demo" :label="__('Produk aktif')" checked />
                <x-form-checkbox name="best_demo" :label="__('Tandai best seller')" />
            </x-card>

            <x-card :title="__('Empty state')" noPadding>
                <x-empty-state icon="box-open" :title="__('Belum ada produk')"
                    :description="__('Tambahkan produk pertama Anda agar bisa mulai berjualan.')"
                    :actionLabel="__('Tambah Produk')" actionUrl="#" />
            </x-card>

            <x-card :title="__('Loading skeleton')">
                <x-loading-skeleton rows="4" height="14" />
            </x-card>

            <x-card :title="__('Auth header')">
                <x-auth-header :subtitle="__('Masuk untuk melanjutkan ke panel admin')" class="mb-0" />
            </x-card>
        </div>
    </div>

    <h2 class="h6 fw-bold text-muted text-uppercase mt-2 mb-3">{{ __('Filter laporan') }}</h2>
    <x-reports-filter :action="route('showcase')" :kasirList="[['id' => 1, 'name' => 'Kasir Kasivo'], ['id' => 2, 'name' => 'Siti']]" showKasir />
    <x-reports-filter-bar :action="route('showcase')"
        :kasirList="[['id' => 1, 'name' => 'Kasir Kasivo']]" :categories="['1' => 'Minuman', '2' => 'Makanan']"
        showKasir showCategory showPayment showStatus />
</section>

<x-modal id="demoModal" :title="__('Contoh Modal')">
    <p class="mb-0">{{ __('Ini isi modal. Klik Tutup atau di luar modal untuk menutup.') }}</p>
    <x-slot:footer>
        <x-button type="button" variant="secondary" data-bs-dismiss="modal">{{ __('Tutup') }}</x-button>
        <x-button type="button" icon="check">{{ __('Simpan') }}</x-button>
    </x-slot:footer>
</x-modal>
@endsection
