@extends('layouts.app')

@section('title', __('Profil Saya'))

@php
    // Tab aktif: dari query ?tab=, atau tab yang field-nya error setelah validasi.
    $tab = request('tab', 'info');
    if ($errors->hasAny(['current_password', 'password', 'password_confirmation'])) $tab = 'password';
    if ($errors->hasAny(['confirmation', 'delete_password'])) $tab = 'delete';
    if ($errors->hasAny(['name', 'email', 'phone', 'avatar'])) $tab = 'info';
    $tabs = [
        'info' => ['user', __('Informasi')],
        'password' => ['key', __('Password')],
        'delete' => ['user-slash', __('Hapus Akun')],
    ];
@endphp

@section('main')
<section class="section">
    <x-page-header :title="__('Profil Saya')"
        :breadcrumbs="[['label' => __('Dashboard'), 'url' => route('home')], ['label' => __('Profil')]]" />

    {{-- Ringkasan akun --}}
    <div class="card-clean mb-4">
        <div class="d-flex flex-wrap align-items-center gap-3">
            <img src="{{ $user->avatar_url }}" alt="" class="user-avatar-lg" style="width:80px;height:80px">
            <div class="flex-grow-1">
                <h2 class="h5 fw-bold mb-0">{{ $user->name }}</h2>
                <div class="text-muted">{{ $user->email }}</div>
                <div class="mt-1"><x-role-badge :role="$user->roles" /></div>
            </div>
            <div class="small text-muted text-md-end">
                <div><i class="far fa-calendar me-1"></i>{{ __('Bergabung') }} {{ formatDate($user->created_at, 'd F Y') }}</div>
                @if ($user->last_login_at)
                    <div><i class="fas fa-sign-in-alt me-1"></i>{{ __('Login terakhir') }} {{ formatDate($user->last_login_at) }}</div>
                @endif
            </div>
        </div>
    </div>

    <ul class="nav nav-tabs profile-tabs mb-3" role="tablist">
        @foreach ($tabs as $key => [$icon, $label])
            <li class="nav-item" role="presentation">
                <button type="button" class="nav-link {{ $tab === $key ? 'active' : '' }} {{ $key === 'delete' ? 'text-danger' : '' }}"
                        data-bs-toggle="tab" data-bs-target="#tab-{{ $key }}" role="tab">
                    <i class="fas fa-{{ $icon }} me-1"></i>{{ $label }}
                </button>
            </li>
        @endforeach
    </ul>

    <div class="tab-content">
        {{-- INFORMASI --}}
        <div class="tab-pane fade {{ $tab === 'info' ? 'show active' : '' }}" id="tab-info" role="tabpanel">
            <div class="card-clean">
                <form action="{{ route('profile.update') }}" method="POST" enctype="multipart/form-data">
                    @csrf @method('PUT')
                    <div class="row g-4">
                        <div class="col-md-3 text-center">
                            <img id="prev" src="{{ $user->avatar_url }}" alt="" class="user-avatar-lg mb-3">
                            <input type="file" name="avatar" id="av" accept="image/jpeg,image/png,image/webp"
                                   class="form-control form-control-sm @error('avatar') is-invalid @enderror">
                            @error('avatar')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            <small class="form-text text-muted">{{ __('Maks 1 MB.') }}</small>
                        </div>
                        <div class="col-md-9">
                            <x-form-input name="name" :label="__('Nama Lengkap')" :value="$user->name" required maxlength="100" />
                            <div class="row">
                                <div class="col-md-6">
                                    <x-form-input name="email" type="email" :label="__('Email')" :value="$user->email" required icon="envelope" />
                                </div>
                                <div class="col-md-6">
                                    <x-form-input name="phone" type="tel" :label="__('No. HP')" :value="$user->phone" icon="phone" />
                                </div>
                            </div>
                            <x-button icon="save">{{ __('Simpan Perubahan') }}</x-button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        {{-- PASSWORD --}}
        <div class="tab-pane fade {{ $tab === 'password' ? 'show active' : '' }}" id="tab-password" role="tabpanel">
            <div class="card-clean" style="max-width:560px">
                <form action="{{ route('profile.password') }}" method="POST" autocomplete="off">
                    @csrf @method('PUT')
                    <x-form-input name="current_password" type="password" :label="__('Password Sekarang')" required autocomplete="current-password" />
                    <x-form-input name="password" type="password" :label="__('Password Baru')" required autocomplete="new-password" :help="__('Minimal 8 karakter.')" />
                    <x-form-input name="password_confirmation" type="password" :label="__('Konfirmasi Password Baru')" required autocomplete="new-password" />
                    <x-button icon="key">{{ __('Ubah Password') }}</x-button>
                </form>
            </div>
        </div>

        {{-- HAPUS AKUN --}}
        <div class="tab-pane fade {{ $tab === 'delete' ? 'show active' : '' }}" id="tab-delete" role="tabpanel">
            <div class="card-clean danger-zone" style="max-width:560px">
                <h2 class="h6 fw-bold text-danger"><i class="fas fa-exclamation-triangle me-2"></i>{{ __('Hapus Akun Permanen') }}</h2>
                <p class="text-muted small">{{ __('Nama, email, nomor HP, dan foto Anda akan dihapus (anonymize), lalu akun dinonaktifkan. Riwayat transaksi tetap tersimpan untuk laporan. Aksi ini tidak bisa dibatalkan.') }}</p>
                <ul class="small text-muted ps-3">
                    <li>{{ __('Shift kasir yang masih terbuka harus ditutup dulu.') }}</li>
                    <li>{{ __('Owner terakhir tidak bisa menghapus akunnya.') }}</li>
                </ul>
                <form action="{{ route('profile.destroy') }}" method="POST" id="delete-account-form" autocomplete="off">
                    @csrf @method('DELETE')
                    <x-form-input name="confirmation" :label="__('Ketik HAPUS AKUN untuk konfirmasi')" required placeholder="HAPUS AKUN" />
                    <x-form-input name="delete_password" type="password" :label="__('Password Anda')" required autocomplete="current-password" />
                    <x-button type="button" variant="danger" icon="trash" id="delete-account-btn">{{ __('Hapus Akun Saya') }}</x-button>
                </form>
            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
(function () {
    document.getElementById('av')?.addEventListener('change', e => {
        const f = e.target.files[0];
        if (f) document.getElementById('prev').src = URL.createObjectURL(f);
    });

    document.getElementById('delete-account-btn')?.addEventListener('click', () => {
        const form = document.getElementById('delete-account-form');
        if (!form.reportValidity()) return;
        Swal.fire({
            title: @json(__('Hapus akun Anda?')),
            text: @json(__('Anda akan langsung keluar dan tidak bisa login lagi dengan akun ini.')),
            icon: 'warning', showCancelButton: true,
            confirmButtonColor: '#EF4444',
            confirmButtonText: @json(__('Ya, hapus akun saya')),
            cancelButtonText: @json(__('Batal')),
        }).then(r => { if (r.isConfirmed) form.submit(); });
    });
})();
</script>
@endpush
