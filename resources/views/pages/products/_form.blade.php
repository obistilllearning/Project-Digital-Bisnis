@php
    $isEdit = $product->exists;
    $priceValue = old('price', $product->price !== null && $product->exists ? rupiah($product->price, false) : '');
@endphp
<form action="{{ $isEdit ? route('product.update', $product) : route('product.store') }}" method="POST" enctype="multipart/form-data">
    @csrf
    @if ($isEdit) @method('PUT') @endif

    <div class="row g-3">
        <div class="col-lg-8">
            <x-card :title="__('Informasi Produk')">
                <x-form-input name="name" :label="__('Nama Produk')" :value="$product->name" required maxlength="255"
                    :placeholder="__('Contoh: Es Kopi Susu Gula Aren')" />
                <x-form-textarea name="description" :label="__('Deskripsi')" :value="$product->description"
                    rows="4" maxlength="1000" counter :help="__('Opsional.')" />
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="price" class="form-label">{{ __('Harga') }} <span class="text-danger">*</span></label>
                            <div class="input-group has-validation">
                                <span class="input-group-text">Rp</span>
                                <input type="text" inputmode="numeric" id="price" name="price" value="{{ $priceValue }}"
                                       class="form-control @error('price') is-invalid @enderror" placeholder="0" required autocomplete="off">
                                @error('price')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <x-form-input name="stock" type="number" min="0" :label="__('Stok')" :value="$product->stock" required />
                    </div>
                </div>
                @if ($categories->isEmpty())
                    <div class="alert alert-warning small mb-0">
                        {{ __('Belum ada kategori aktif.') }}
                        @can('create', App\Models\Category::class)
                            <a href="{{ route('categories.create') }}">{{ __('Buat kategori dulu') }}</a>.
                        @endcan
                    </div>
                @else
                    <x-form-select name="category_id" :label="__('Kategori')" :options="$categories->pluck('name', 'id')"
                        :value="$product->category_id" :placeholder="__('Pilih kategori')" required />
                @endif
            </x-card>
        </div>

        <div class="col-lg-4">
            <x-card :title="__('Foto Produk')">
                <div class="product-preview mb-2">
                    <img id="preview" src="{{ $product->image_url }}" alt="" class="{{ $product->image ? '' : 'd-none' }}">
                    <div id="preview-empty" class="{{ $product->image ? 'd-none' : '' }}">
                        <i class="fas fa-image fa-2x mb-2"></i>
                        <div class="small">{{ __('Belum ada foto') }}</div>
                    </div>
                </div>
                <input type="file" name="image" id="imageInput" accept="image/jpeg,image/png,image/webp"
                       class="form-control @error('image') is-invalid @enderror">
                @error('image')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                <small class="form-text text-muted">{{ __('JPG, PNG, atau WEBP. Maks 2 MB.') }}</small>
                @if ($isEdit && $product->image)
                    <div class="form-check mt-2">
                        <input class="form-check-input" type="checkbox" name="remove_image" value="1" id="remove_image">
                        <label class="form-check-label small" for="remove_image">{{ __('Hapus foto saat ini') }}</label>
                    </div>
                @endif
            </x-card>

            <x-card :title="__('Status')">
                <x-form-toggle name="is_best_seller" :label="__('Best Seller')" :checked="$product->is_best_seller"
                    :help="__('Ditandai bintang & ditampilkan lebih dulu di aplikasi kasir.')" />
                <div class="d-grid gap-2 mt-2">
                    <x-button icon="save">{{ __('messages.save') }}</x-button>
                    @unless ($isEdit)
                        <x-button name="save_and_new" value="1" variant="outline-primary" icon="plus">{{ __('messages.save_and_new') }}</x-button>
                    @endunless
                    <x-button :href="route('product.index')" variant="light">{{ __('messages.cancel') }}</x-button>
                </div>
            </x-card>
        </div>
    </div>
</form>

@push('scripts')
<script>
(function () {
    // Pratinjau foto
    const input = document.getElementById('imageInput');
    const img = document.getElementById('preview');
    const empty = document.getElementById('preview-empty');
    input?.addEventListener('change', e => {
        const f = e.target.files[0];
        if (!f) return;
        img.src = URL.createObjectURL(f);
        img.classList.remove('d-none');
        empty.classList.add('d-none');
    });

    // Currency mask: 25000 → 25.000 (server membuang titik sebelum validasi)
    const price = document.getElementById('price');
    const mask = () => {
        const digits = price.value.replace(/\D/g, '');
        price.value = digits ? Number(digits).toLocaleString('id-ID') : '';
    };
    price?.addEventListener('input', mask);
})();
</script>
@endpush
