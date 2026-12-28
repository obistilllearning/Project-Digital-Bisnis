@extends('layouts.app')

@section('title', __('Daftar Cafe'))

@section('main')
<section class="section">
    <x-page-header :title="__('Daftar Cafe')" :subtitle="__(':total cafe', ['total' => $tenants->total()])" />

    <form method="GET" class="card-clean mb-3 d-flex gap-2">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('Cari nama cafe') }}" aria-label="{{ __('Cari nama cafe') }}" class="form-control">
        <button class="btn btn-primary">{{ __('Cari') }}</button>
    </form>

    <div class="card-clean p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="small text-muted"><tr>
                    <th class="ps-3">{{ __('Cafe') }}</th><th>{{ __('Paket') }}</th><th>{{ __('Status') }}</th><th>{{ __('Aktif sampai') }}</th>
                    <th class="text-end">{{ __('Pengguna') }}</th><th class="text-end">{{ __('Produk') }}</th><th class="text-end pe-3">{{ __('Pesanan') }}</th>
                </tr></thead>
                <tbody>
                @forelse ($tenants as $t)
                    <tr>
                        <td class="ps-3"><a href="{{ route('admin.tenants.show', $t) }}" class="fw-semibold">{{ $t->name }}</a><div class="small text-muted">{{ __('Daftar') }} {{ formatDate($t->created_at, 'd M Y') }}</div></td>
                        <td>{{ $t->plan->name }}</td>
                        <td><span class="badge bg-{{ $t->statusBadgeClass() }}">{{ __($t->statusLabel()) }}</span></td>
                        <td class="text-nowrap">{{ formatDate($t->activeUntil(), 'd M Y') }}</td>
                        <td class="text-end">{{ $t->users_count }}</td><td class="text-end">{{ $t->products_count }}</td><td class="text-end pe-3">{{ $t->orders_count }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">{{ __('Cafe tidak ditemukan.') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($tenants->hasPages())<div class="p-3 border-top">{{ $tenants->links() }}</div>@endif
    </div>
</section>
@endsection
