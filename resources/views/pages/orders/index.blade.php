@extends('layouts.app')

@section('title', __('Pesanan'))

@php $isAdmin = auth()->user()->isAdmin(); @endphp

@section('main')
<section class="section">
    <x-page-header :title="__('Pesanan')"
        :subtitle="__(':total transaksi · pendapatan :revenue', ['total' => number_format($orders->total(), 0, ',', '.'), 'revenue' => rupiah($totalRevenue)])"
        :breadcrumbs="[['label' => __('Dashboard'), 'url' => route('home')], ['label' => __('Pesanan')]]">
        <x-slot:actions>
            @if (app(App\Tenancy\CurrentTenant::class)->get()->canExport())
            <x-button :href="route('order.export', request()->query())" variant="outline-success" icon="file-excel">{{ __('Export Excel') }}</x-button>
            @endif
        </x-slot:actions>
    </x-page-header>

    @unless ($isAdmin)
        <div class="alert alert-info small py-2"><i class="fas fa-info-circle me-1"></i>{{ __('Menampilkan pesanan yang Anda layani.') }}</div>
    @endunless

    <form method="GET" class="card-clean mb-3">
        <div class="row g-2">
            <div class="col-md-3">
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-search"></i></span>
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="{{ __('No. pesanan / pelanggan...') }}" class="form-control">
                </div>
            </div>
            <div class="col-6 col-md-2">
                <input type="date" name="date_from" value="{{ request('date_from') }}" class="form-control" title="{{ __('Dari tanggal') }}">
            </div>
            <div class="col-6 col-md-2">
                <input type="date" name="date_to" value="{{ request('date_to') }}" class="form-control" title="{{ __('Sampai tanggal') }}">
            </div>
            <div class="col-md-{{ $isAdmin ? 1 : 2 }}">
                <select name="payment_method" class="form-select" title="{{ __('Pembayaran') }}">
                    <option value="">{{ __('Bayar') }}</option>
                    @foreach ($paymentMethods as $key => $label)
                        <option value="{{ $key }}" @selected(request('payment_method') === $key)>{{ __($label) }}</option>
                    @endforeach
                </select>
            </div>
            @if ($isAdmin)
                <div class="col-md-2">
                    <select name="kasir_id" class="form-select">
                        <option value="">{{ __('Semua kasir') }}</option>
                        @foreach ($kasirList as $k)
                            <option value="{{ $k->id }}" @selected((string) request('kasir_id') === (string) $k->id)>{{ $k->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div class="col-md-1">
                <select name="status" class="form-select" title="{{ __('Status') }}">
                    <option value="">{{ __('Status') }}</option>
                    @foreach (['paid' => 'Lunas', 'pending' => 'Menunggu', 'cancelled' => 'Dibatalkan', 'refunded' => 'Refund'] as $s => $label)
                        <option value="{{ $s }}" @selected(request('status') === $s)>{{ __($label) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-auto"><button class="btn btn-primary w-100"><i class="fas fa-filter"></i></button></div>
            <div class="col-6 col-md-auto"><a href="{{ route('order.index') }}" class="btn btn-light w-100" title="{{ __('messages.reset') }}"><i class="fas fa-undo"></i></a></div>
        </div>
    </form>

    <div class="card-clean p-0">
        @if ($orders->isEmpty())
            @if (request()->hasAny(['q', 'date_from', 'date_to', 'payment_method', 'kasir_id', 'status']))
                <x-empty-state icon="search" :title="__('Pesanan tidak ditemukan')" :description="__('Coba ubah filter.')" />
            @else
                <x-empty-state icon="receipt" :title="__('Belum ada pesanan')" :description="__('Pesanan dari aplikasi kasir akan muncul di sini.')" />
            @endif
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="text-uppercase small text-muted">
                        <tr>
                            <th class="ps-3">{{ __('No. Pesanan') }}</th>
                            <th>{{ __('Tanggal') }}</th>
                            @if ($isAdmin)<th>{{ __('Kasir') }}</th>@endif
                            <th>{{ __('Pelanggan') }}</th>
                            <th class="text-center">{{ __('Item') }}</th>
                            <th class="text-end">{{ __('Total') }}</th>
                            <th class="text-center">{{ __('Pembayaran') }}</th>
                            <th class="text-center">{{ __('Status') }}</th>
                            <th class="pe-3"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($orders as $o)
                            <tr>
                                <td class="ps-3"><a href="{{ route('order.show', $o) }}" class="fw-semibold">{{ $o->order_number }}</a></td>
                                <td class="text-nowrap">{{ formatDate($o->transaction_time) }}</td>
                                @if ($isAdmin)<td>{{ $o->kasir->name ?? '—' }}</td>@endif
                                <td>{{ $o->customer_name ?: '—' }}</td>
                                <td class="text-center">{{ $o->total_item }}</td>
                                <td class="text-end fw-medium text-nowrap">{{ rupiah($o->total_price) }}</td>
                                <td class="text-center"><span class="badge rounded-pill bg-secondary-100 text-secondary-600">{{ __($o->paymentLabel()) }}</span></td>
                                <td class="text-center"><x-order-status-badge :status="$o->status" /></td>
                                <td class="pe-3 text-end text-nowrap">
                                    <a href="{{ route('order.show', $o) }}" class="btn btn-sm btn-light" title="{{ __('messages.detail') }}"><i class="fas fa-eye"></i></a>
                                    <a href="{{ route('order.receipt', $o) }}" target="_blank" class="btn btn-sm btn-light" title="{{ __('Cetak Struk') }}"><i class="fas fa-print"></i></a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="p-3 d-flex flex-wrap gap-2 justify-content-between align-items-center border-top">
                <small class="text-muted">{{ __('messages.showing', ['from' => $orders->firstItem(), 'to' => $orders->lastItem(), 'total' => $orders->total()]) }}</small>
                {{ $orders->links() }}
            </div>
        @endif
    </div>
</section>
@endsection
