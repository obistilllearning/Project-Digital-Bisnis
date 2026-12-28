{{-- Pengingat masa coba / langganan habis, tampil di semua halaman cafe. --}}
@php $bannerTenant = app(App\Tenancy\CurrentTenant::class)->get(); @endphp
@if ($bannerTenant && in_array($bannerTenant->status(), ['trial', 'expired'], true))
    @php $expired = $bannerTenant->status() === 'expired'; @endphp
    <div class="alert alert-{{ $expired ? 'danger' : 'info' }} d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <span>
            <i class="fas fa-{{ $expired ? 'exclamation-triangle' : 'clock' }} me-1"></i>
            @if ($expired)
                {{ __('Masa langganan sudah berakhir. Data tetap bisa dilihat, tetapi transaksi dan perubahan data dikunci.') }}
            @else
                {{ __('Masa coba paket :plan berakhir :date.', ['plan' => $bannerTenant->plan->name, 'date' => formatDate($bannerTenant->trial_ends_at, 'd M Y')]) }}
            @endif
        </span>
        @can('manage-subscription')
            <a href="{{ route('subscription.index') }}" class="btn btn-sm btn-{{ $expired ? 'danger' : 'primary' }}">{{ __('Pilih paket') }}</a>
        @endcan
    </div>
@endif
