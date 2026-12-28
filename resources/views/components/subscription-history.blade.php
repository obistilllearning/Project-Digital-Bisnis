{{-- <x-subscription-history :subscriptions="$history" /> --}}
@props(['subscriptions'])
<div class="table-responsive">
    <table class="table align-middle mb-0">
        <thead class="small text-muted"><tr>
            <th class="ps-3">{{ __('Diajukan') }}</th><th>{{ __('Paket') }}</th><th>{{ __('Durasi') }}</th><th class="text-end">{{ __('Jumlah') }}</th><th>{{ __('Periode') }}</th><th class="pe-3">{{ __('Status') }}</th>
        </tr></thead>
        <tbody>
        @forelse ($subscriptions as $s)
            <tr>
                <td class="ps-3 text-nowrap">{{ formatDate($s->created_at, 'd M Y') }}</td>
                <td>{{ $s->plan->name }}</td>
                <td class="text-nowrap">{{ $s->months }} {{ __('bulan') }}</td>
                <td class="text-end text-nowrap">{{ rupiah($s->amount) }}</td>
                <td class="text-nowrap small">{{ $s->starts_at ? formatDate($s->starts_at, 'd M Y').' – '.formatDate($s->ends_at, 'd M Y') : '—' }}</td>
                <td class="pe-3"><span class="badge bg-{{ $s->statusBadgeClass() }}">{{ __($s->statusLabel()) }}</span></td>
            </tr>
        @empty
            <tr><td colspan="6" class="text-center text-muted py-4">{{ __('Belum ada pembayaran.') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
