@extends('layouts.app')

@section('title', __('Ringkasan'))

@section('main')
<section class="section">
    <x-page-header :title="__('Ringkasan SaaS')" />

    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3"><x-stat-card :label="__('Cafe terdaftar')" :value="$stats['total']" icon="store" :href="route('admin.tenants.index')" /></div>
        <div class="col-sm-6 col-xl-3"><x-stat-card :label="__('Baru bulan ini')" :value="$stats['new']" icon="user-plus" color="info" /></div>
        <div class="col-sm-6 col-xl-3"><x-stat-card :label="__('Pendapatan bulanan (MRR)')" :value="rupiah($stats['mrr'])" icon="wallet" color="success" /></div>
        <div class="col-sm-6 col-xl-3"><x-stat-card :label="__('Langganan habis')" :value="$stats['expired']" icon="clock" color="warning" /></div>
    </div>

    <x-card :title="__('Pembayaran menunggu konfirmasi')" noPadding>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <tbody>
                @forelse ($pending as $s)
                    <tr>
                        <td class="ps-3"><a href="{{ route('admin.tenants.show', $s->tenant) }}" class="fw-semibold">{{ $s->tenant->name }}</a><div class="small text-muted">{{ formatDate($s->created_at) }}</div></td>
                        <td>{{ $s->plan->name }}, {{ $s->months }} {{ __('bulan') }}</td>
                        <td class="text-end text-nowrap fw-semibold">{{ rupiah($s->amount) }}</td>
                        <td class="pe-3 text-end text-nowrap">
                            <form method="POST" action="{{ route('admin.subscriptions.confirm', $s) }}" class="d-inline" data-confirm="{{ __('Pembayaran :amount sudah diterima?', ['amount' => rupiah($s->amount)]) }}" data-confirm-color="#2563EB" data-confirm-button="{{ __('Ya, aktifkan') }}">@csrf<button class="btn btn-sm btn-primary">{{ __('Konfirmasi') }}</button></form>
                            <form method="POST" action="{{ route('admin.subscriptions.reject', $s) }}" class="d-inline" data-confirm="{{ __('Tolak pengajuan ini?') }}">@csrf<button class="btn btn-sm btn-light text-danger">{{ __('Tolak') }}</button></form>
                        </td>
                    </tr>
                @empty
                    <tr><td class="text-center text-muted py-4">{{ __('Tidak ada pembayaran yang menunggu.') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </x-card>

    <div class="row g-4">
        <div class="col-md-6">
            <x-card :title="__('Status cafe')">
                @forelse ($byStatus as $label => $count)
                    <div class="d-flex justify-content-between border-top py-2"><span>{{ __($label) }}</span><strong>{{ $count }}</strong></div>
                @empty
                    <p class="text-muted mb-0">{{ __('Belum ada cafe yang mendaftar.') }}</p>
                @endforelse
            </x-card>
        </div>
        <div class="col-md-6">
            <x-card :title="__('Antrean sistem')">
                <div class="d-flex justify-content-between border-top py-2"><span>{{ __('Menunggu') }}</span><strong>{{ $queue['waiting'] }}</strong></div>
                <div class="d-flex justify-content-between border-top py-2"><span>{{ __('Gagal') }}</span><strong class="{{ $queue['failed'] ? 'text-danger' : '' }}">{{ $queue['failed'] }}</strong></div>
            </x-card>
        </div>
    </div>
</section>
@endsection
