@php
    $isEdit = $tax->exists;
    $types = ['percent' => __('Persen (%)'), 'rupiah' => __('Nominal Rupiah')];
@endphp
<form action="{{ $isEdit ? route('tax.update', $tax) : route('tax.store') }}" method="POST" id="tax-form">
    @csrf
    @if ($isEdit) @method('PUT') @endif

    <div class="row g-3">
        <div class="col-lg-8">
            <x-card :title="__('Informasi Pajak')">
                <x-form-input name="name" :label="__('Nama Pajak')" :value="$tax->name" required maxlength="100" :placeholder="__('Contoh: PPN 11%')" />

                <div class="row">
                    <div class="col-md-5">
                        <x-form-select name="type" :label="__('Tipe')" :options="$types" :value="$tax->type" required />
                    </div>
                    <div class="col-md-7">
                        <div class="mb-3">
                            <label for="value" class="form-label">{{ __('Nilai') }} <span class="text-danger">*</span></label>
                            <div class="input-group has-validation">
                                <span class="input-group-text d-none" id="value-prefix">Rp</span>
                                <input type="text" inputmode="numeric" name="value" id="value" value="{{ old('value', $tax->value) }}"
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
                                       value="{{ old('min_subtotal', $tax->min_subtotal ? rupiah($tax->min_subtotal, false) : '0') }}"
                                       class="form-control @error('min_subtotal') is-invalid @enderror" autocomplete="off">
                                @error('min_subtotal')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <small class="form-text text-muted">{{ __('0 = berlaku untuk semua transaksi.') }}</small>
                        </div>
                    </div>
                </div>
            </x-card>
        </div>

        <div class="col-lg-4">
            <x-card :title="__('Periode & Status')">
                <x-form-input name="starts_at" type="datetime-local" :label="__('Mulai')" :value="$tax->starts_at?->format('Y-m-d\TH:i')" :help="__('Kosong = mulai sekarang.')" />
                <x-form-input name="ends_at" type="datetime-local" :label="__('Berakhir')" :value="$tax->ends_at?->format('Y-m-d\TH:i')" :help="__('Kosong = tanpa batas.')" />
                <x-form-toggle name="active" :label="__('Aktif')" :checked="$tax->active ?? true" />

                @if ($isEdit)
                    <div class="mb-3 small">
                        {{ __('Status saat ini') }}: @include('pages.promos._status', ['status' => $tax->status()])
                    </div>
                @endif

                <div class="d-grid gap-2">
                    <x-button icon="save">{{ __('messages.save') }}</x-button>
                    <x-button :href="route('tax.index')" variant="light">{{ __('messages.cancel') }}</x-button>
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
    const prefix = document.getElementById('value-prefix');
    const suffix = document.getElementById('value-suffix');
    const help = document.getElementById('value-help');
    const money = el => { const d = el.value.replace(/\D/g, ''); el.value = d ? Number(d).toLocaleString('id-ID') : ''; };

    const sync = () => {
        const t = type.value;
        prefix.classList.toggle('d-none', t !== 'rupiah');
        suffix.classList.toggle('d-none', t !== 'percent');
        help.textContent = t === 'percent' ? 'Persentase dari subtotal setelah diskon, 1–100.' : 'Nominal tetap yang ditambahkan per transaksi.';
        if (t === 'rupiah') money(value); else value.value = value.value.replace(/\D/g, '');
    };

    type.addEventListener('change', sync);
    value.addEventListener('input', () => { if (type.value === 'rupiah') money(value); else value.value = value.value.replace(/\D/g, '').slice(0, 3); });
    document.querySelectorAll('[data-money]').forEach(el => el.addEventListener('input', () => money(el)));
    sync();
})();
</script>
@endpush
