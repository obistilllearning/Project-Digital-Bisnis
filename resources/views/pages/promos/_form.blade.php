@php
    $isEdit = $promo->exists;
    $types = ['percent' => __('Persen (%)'), 'rupiah' => __('Potongan Rupiah'), 'b1g1' => __('Beli 1 Gratis 1')];
@endphp
<form action="{{ $isEdit ? route('promo.update', $promo) : route('promo.store') }}" method="POST" id="promo-form">
    @csrf
    @if ($isEdit) @method('PUT') @endif

    <div class="row g-3">
        <div class="col-lg-8">
            <x-card :title="__('Informasi Promo')">
                <x-form-input name="name" :label="__('Nama Promo')" :value="$promo->name" required maxlength="100" :placeholder="__('Contoh: Diskon Weekend')" />

                <div class="row">
                    <div class="col-md-5">
                        <x-form-select name="type" :label="__('Tipe')" :options="$types" :value="$promo->type" required />
                    </div>
                    <div class="col-md-7" id="value-group">
                        <div class="mb-3">
                            <label for="value" class="form-label">{{ __('Nilai') }} <span class="text-danger">*</span></label>
                            <div class="input-group has-validation">
                                <span class="input-group-text d-none" id="value-prefix">Rp</span>
                                <input type="text" inputmode="numeric" name="value" id="value" value="{{ old('value', $promo->value) }}"
                                       class="form-control @error('value') is-invalid @enderror" autocomplete="off">
                                <span class="input-group-text" id="value-suffix">%</span>
                                @error('value')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <small class="form-text text-muted" id="value-help"></small>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="min_subtotal" class="form-label">{{ __('Minimal Belanja') }}</label>
                            <div class="input-group has-validation">
                                <span class="input-group-text">Rp</span>
                                <input type="text" inputmode="numeric" name="min_subtotal" id="min_subtotal" data-money
                                       value="{{ old('min_subtotal', $promo->min_subtotal ? rupiah($promo->min_subtotal, false) : '0') }}"
                                       class="form-control @error('min_subtotal') is-invalid @enderror" autocomplete="off">
                                @error('min_subtotal')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <small class="form-text text-muted">{{ __('0 = tanpa minimal.') }}</small>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <x-form-input name="code" :label="__('Kode Voucher')" :value="$promo->code" maxlength="50" icon="ticket-alt"
                            :placeholder="__('Contoh: WEEKEND15')" style="text-transform:uppercase"
                            :help="__('Opsional. Kosongkan bila promo tidak memakai kode.')" />
                    </div>
                </div>
            </x-card>
        </div>

        <div class="col-lg-4">
            <x-card :title="__('Periode & Status')">
                <x-form-input name="starts_at" type="datetime-local" :label="__('Mulai')" :value="$promo->starts_at?->format('Y-m-d\TH:i')" :help="__('Kosong = mulai sekarang.')" />
                <x-form-input name="ends_at" type="datetime-local" :label="__('Berakhir')" :value="$promo->ends_at?->format('Y-m-d\TH:i')" :help="__('Kosong = tanpa batas.')" />
                <x-form-toggle name="active" :label="__('Aktif')" :checked="$promo->active ?? true" />

                @if ($isEdit)
                    <div class="mb-3 small">
                        {{ __('Status saat ini') }}: @include('pages.promos._status', ['status' => $promo->status()])
                    </div>
                @endif

                <div class="d-grid gap-2">
                    <x-button icon="save">{{ __('messages.save') }}</x-button>
                    <x-button :href="route('promo.index')" variant="light">{{ __('messages.cancel') }}</x-button>
                </div>
            </x-card>
        </div>
    </div>
</form>

@push('scripts')
<script>
(function () {
    const type = document.getElementById('type');
    const value = document.getElementById('value');
    const group = document.getElementById('value-group');
    const prefix = document.getElementById('value-prefix');
    const suffix = document.getElementById('value-suffix');
    const help = document.getElementById('value-help');
    const money = el => { const d = el.value.replace(/\D/g, ''); el.value = d ? Number(d).toLocaleString('id-ID') : ''; };

    const sync = () => {
        const t = type.value;
        group.classList.toggle('d-none', t === 'b1g1');
        prefix.classList.toggle('d-none', t !== 'rupiah');
        suffix.classList.toggle('d-none', t !== 'percent');
        help.textContent = t === 'percent' ? 'Persentase diskon, 1–100.' : 'Nominal potongan per transaksi.';
        if (t === 'rupiah') money(value); else value.value = value.value.replace(/\D/g, '');
    };

    type.addEventListener('change', sync);
    value.addEventListener('input', () => { if (type.value === 'rupiah') money(value); else value.value = value.value.replace(/\D/g, '').slice(0, 3); });
    document.querySelectorAll('[data-money]').forEach(el => el.addEventListener('input', () => money(el)));
    document.getElementById('code').addEventListener('input', e => e.target.value = e.target.value.toUpperCase().replace(/\s/g, ''));
    sync();
})();
</script>
@endpush
