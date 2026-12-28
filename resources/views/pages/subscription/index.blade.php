@extends('layouts.app')

@section('title', __('Langganan & Cafe'))

@section('main')
<section class="section">
    <x-page-header :title="__('Langganan & Cafe')"
        :breadcrumbs="[['label' => __('Dashboard'), 'url' => route('home')], ['label' => __('Langganan & Cafe')]]" />

    <div class="row g-4">
        <div class="col-lg-5">
            <x-card :title="__('Paket saat ini')">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="h4 fw-bold mb-0">{{ $tenant->plan->name }}</span>
                    <span class="badge bg-{{ $tenant->statusBadgeClass() }}">{{ __($tenant->statusLabel()) }}</span>
                </div>
                @if ($tenant->activeUntil())
                    <p class="text-muted">{{ $tenant->subscriptionActive() ? __('Aktif sampai') : __('Berakhir pada') }} {{ formatDate($tenant->activeUntil(), 'd F Y') }}</p>
                @endif
                @foreach (['products' => [__('Produk'), $tenant->plan->max_products], 'users' => [__('Pengguna'), $tenant->plan->max_users]] as $key => [$label, $max])
                    <div class="d-flex justify-content-between border-top py-2">
                        <span>{{ $label }}</span><strong>{{ $usage[$key] }} / {{ $max ?? __('tanpa batas') }}</strong>
                    </div>
                @endforeach
            </x-card>

            <x-card :title="__('Profil cafe')" :subtitle="__('Dipakai di struk, invoice, dan laporan.')">
                <form method="POST" action="{{ route('subscription.update-store') }}">
                    @csrf @method('PUT')
                    <x-form-input name="name" :label="__('Nama cafe')" :value="$tenant->name" required maxlength="100" />
                    <x-form-input name="phone" type="tel" :label="__('Nomor telepon')" :value="$tenant->phone" maxlength="30" />
                    <x-form-input name="address" :label="__('Alamat')" :value="$tenant->address" maxlength="255" />
                    <x-form-input name="receipt_footer" :label="__('Catatan bawah struk')" :value="$tenant->receipt_footer" maxlength="255" />
                    <x-button icon="save">{{ __('Simpan') }}</x-button>
                </form>
            </x-card>
        </div>

        <div class="col-lg-7">
            <x-card :title="__('Perpanjang atau ganti paket')">
                @if ($pending)
                    <div class="alert alert-warning">
                        {{ __('Menunggu konfirmasi: paket :plan :months bulan, :amount. Mengajukan paket lain akan menggantikan pengajuan ini.', ['plan' => $pending->plan->name, 'months' => $pending->months, 'amount' => rupiah($pending->amount)]) }}
                    </div>
                @endif
                <form method="POST" action="{{ route('subscription.store') }}" id="subscribe-form">
                    @csrf
                    <div class="row g-3 mb-3">
                        @foreach ($plans->reject->isFree() as $plan)
                            <div class="col-md-6">
                                <input type="radio" class="btn-check" name="plan_id" id="plan-{{ $plan->id }}" value="{{ $plan->id }}" data-price="{{ $plan->price }}"
                                       @checked((int) old('plan_id', $tenant->plan->isFree() ? $plans->last()->id : $tenant->plan_id) === $plan->id) required>
                                <label class="plan-option" for="plan-{{ $plan->id }}">
                                    <span class="fw-bold d-block">{{ $plan->name }}</span>
                                    <span class="d-block mb-2">{{ rupiah($plan->price) }}/{{ __('bulan') }}</span>
                                    <x-plan-features :plan="$plan" />
                                </label>
                            </div>
                        @endforeach
                    </div>
                    <x-form-select name="months" :label="__('Durasi')" :options="collect($months)->mapWithKeys(fn ($m) => [$m => $m.' '.__('bulan')])" :value="1" required />
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <span>{{ __('Total') }}: <strong class="h5" id="subscribe-total"></strong></span>
                        <x-button icon="paper-plane">{{ __('Ajukan') }}</x-button>
                    </div>
                    @error('plan_id')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
                </form>
            </x-card>

            <x-card :title="__('Riwayat')" noPadding>
                <x-subscription-history :subscriptions="$history" />
            </x-card>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
(function () {
    const form = document.getElementById('subscribe-form');
    const update = () => {
        const plan = form.querySelector('[name=plan_id]:checked');
        const total = plan ? plan.dataset.price * form.months.value : 0;
        document.getElementById('subscribe-total').textContent = 'Rp ' + total.toLocaleString('id-ID');
    };
    form.addEventListener('change', update);
    update();
})();
</script>
@endpush
