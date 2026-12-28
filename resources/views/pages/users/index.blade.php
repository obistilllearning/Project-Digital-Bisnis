@extends('layouts.app')

@section('title', __('Pengguna'))

@section('main')
<section class="section">
    <x-page-header :title="__('Pengguna')" :subtitle="__(':total pengguna', ['total' => $users->total()])"
        :breadcrumbs="[['label' => __('Dashboard'), 'url' => route('home')], ['label' => __('Pengguna')]]">
        <x-slot:actions>
            @can('create', App\Models\User::class)
                <x-button :href="route('user.create')" icon="user-plus">{{ __('Tambah Pengguna') }}</x-button>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <form method="GET" class="card-clean mb-3">
        <div class="row g-2">
            <div class="col-md-5">
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-search"></i></span>
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="{{ __('Cari nama, email, atau HP...') }}" class="form-control">
                </div>
            </div>
            <div class="col-md-2">
                <select name="role" class="form-select">
                    <option value="">{{ __('Semua peran') }}</option>
                    @foreach (\App\Enums\UserRole::options() as $v => $l)
                        <option value="{{ $v }}" @selected(request('role') === $v)>{{ $l }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select">
                    <option value="">{{ __('Semua status') }}</option>
                    <option value="active" @selected(request('status') === 'active')>{{ __('Aktif') }}</option>
                    <option value="inactive" @selected(request('status') === 'inactive')>{{ __('Nonaktif') }}</option>
                </select>
            </div>
            <div class="col-6 col-md-2"><button class="btn btn-primary w-100"><i class="fas fa-filter me-1"></i>{{ __('messages.filter') }}</button></div>
            <div class="col-6 col-md-1"><a href="{{ route('user.index') }}" class="btn btn-light w-100" title="{{ __('messages.reset') }}"><i class="fas fa-undo"></i></a></div>
        </div>
    </form>

    <div class="card-clean p-0">
        @if ($users->isEmpty())
            <x-empty-state icon="users" :title="__('Pengguna tidak ditemukan')" :description="__('Coba kata kunci atau filter lain.')" />
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="text-uppercase small text-muted">
                        <tr>
                            <th class="ps-3">{{ __('Pengguna') }}</th>
                            <th>{{ __('Kontak') }}</th>
                            <th>{{ __('Peran') }}</th>
                            <th>{{ __('Status') }}</th>
                            <th>{{ __('Login Terakhir') }}</th>
                            <th class="pe-3"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($users as $u)
                            <tr>
                                <td class="ps-3">
                                    <div class="d-flex align-items-center">
                                        <img src="{{ $u->avatar_url }}" alt="" class="user-avatar-md me-2">
                                        <div>
                                            <div class="fw-semibold">
                                                {{ $u->name }}
                                                @if ($u->is(auth()->user()))<span class="badge rounded-pill bg-primary-100 text-primary-600 ms-1">{{ __('Anda') }}</span>@endif
                                            </div>
                                            <div class="small text-muted">{{ __('Bergabung') }} {{ formatDate($u->created_at, 'd M Y') }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    {{ $u->email }}
                                    <div class="small text-muted">{{ $u->phone ?: '—' }}</div>
                                </td>
                                <td><x-role-badge :role="$u->roles" /></td>
                                <td>
                                    @if ($u->is_active)
                                        <span class="badge rounded-pill bg-success-100 text-success-600">{{ __('Aktif') }}</span>
                                    @else
                                        <span class="badge rounded-pill bg-secondary-100 text-secondary-600">{{ __('Nonaktif') }}</span>
                                    @endif
                                </td>
                                <td class="small text-muted" title="{{ $u->last_login_at ? formatDate($u->last_login_at).' · '.$u->last_login_ip : '' }}">
                                    {{ $u->last_login_at ? $u->last_login_at->diffForHumans() : __('Belum pernah') }}
                                </td>
                                <td class="text-end pe-3 text-nowrap">
                                    @can('update', $u)
                                        <a href="{{ route('user.edit', $u) }}" class="btn btn-sm btn-light" title="{{ __('messages.edit') }}"><i class="fas fa-pencil-alt"></i></a>
                                    @endcan
                                    @can('delete', $u)
                                        <button type="button" class="btn btn-sm btn-light text-danger confirm-delete" title="{{ __('messages.delete') }}"
                                                data-action="{{ route('user.destroy', $u) }}"
                                                data-title="{{ __('Hapus pengguna :name?', ['name' => $u->name]) }}"
                                                data-text="{{ __('Akun dinonaktifkan dari sistem. Riwayat transaksinya tetap tersimpan.') }}"><i class="fas fa-trash"></i></button>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="p-3 d-flex flex-wrap gap-2 justify-content-between align-items-center border-top">
                <small class="text-muted">{{ __('messages.showing', ['from' => $users->firstItem(), 'to' => $users->lastItem(), 'total' => $users->total()]) }}</small>
                {{ $users->links() }}
            </div>
        @endif
    </div>
</section>
@endsection
