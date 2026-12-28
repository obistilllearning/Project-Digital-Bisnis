@php
    $isEdit = $category->exists;
    $icons = ['tag', 'utensils', 'bowl-food', 'burger', 'pizza-slice', 'drumstick-bite', 'mug-hot', 'coffee',
              'glass-water', 'wine-bottle', 'cookie-bite', 'ice-cream', 'cake-candles', 'cube', 'gift', 'star', 'bolt', 'fire'];
    $colors = ['#3B82F6', '#10B981', '#F59E0B', '#EF4444', '#8B5CF6', '#EC4899', '#14B8A6', '#64748B'];
    $currentIcon = old('icon', $category->icon ?: 'tag');
    $currentColor = old('color', $category->color ?: '#3B82F6');
@endphp
<form action="{{ $isEdit ? route('categories.update', $category) : route('categories.store') }}" method="POST">
    @csrf
    @if ($isEdit) @method('PUT') @endif

    <div class="row g-3">
        <div class="col-lg-8">
            <x-card :title="__('Informasi Kategori')">
                <x-form-input name="name" :label="__('Nama Kategori')" :value="$category->name" required
                    :placeholder="__('Contoh: Minuman')" maxlength="100" />
                <x-form-textarea name="description" :label="__('Deskripsi')" :value="$category->description"
                    rows="3" maxlength="500" counter :help="__('Opsional.')" />
                <x-form-input name="sort_order" type="number" min="0" :label="__('Urutan Tampil')"
                    :value="$category->sort_order" :help="__('Angka kecil tampil lebih dulu.')" />
                @if ($isEdit)
                    <p class="small text-muted mb-0"><i class="fas fa-link me-1"></i>{{ __('Slug') }}: <code>{{ $category->slug }}</code></p>
                @endif
            </x-card>
        </div>

        <div class="col-lg-4">
            <x-card :title="__('Tampilan')">
                {{-- Pratinjau --}}
                <div class="d-flex align-items-center gap-3 mb-4 p-3 rounded-3 bg-light preview-box">
                    <span class="category-icon" id="cat-preview" style="--cat-color: {{ $currentColor }}">
                        <i class="fas fa-{{ $currentIcon }} fa-lg" id="cat-preview-icon"></i>
                    </span>
                    <div>
                        <div class="fw-semibold" id="cat-preview-name">{{ old('name', $category->name) ?: __('Nama kategori') }}</div>
                        <div class="small text-muted">{{ __('Pratinjau') }}</div>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">{{ __('Ikon') }}</label>
                    <div class="d-flex flex-wrap gap-2">
                        @foreach ($icons as $ic)
                            <button type="button" class="btn btn-sm btn-outline-secondary icon-pick {{ $currentIcon === $ic ? 'active' : '' }}"
                                    data-icon="{{ $ic }}" title="{{ $ic }}"><i class="fas fa-{{ $ic }} fa-fw"></i></button>
                        @endforeach
                    </div>
                    <input type="hidden" name="icon" id="icon-input" value="{{ $currentIcon }}">
                    @error('icon')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>

                <div class="mb-3">
                    <label class="form-label">{{ __('Warna') }}</label>
                    <div class="d-flex flex-wrap gap-2 align-items-center">
                        @foreach ($colors as $col)
                            <button type="button" class="color-pick {{ strcasecmp($currentColor, $col) === 0 ? 'active' : '' }}"
                                    data-color="{{ $col }}" style="background: {{ $col }}" title="{{ $col }}"></button>
                        @endforeach
                        <input type="color" class="form-control form-control-color" id="color-custom" value="{{ $currentColor }}" title="{{ __('Warna lain') }}">
                    </div>
                    <input type="hidden" name="color" id="color-input" value="{{ $currentColor }}">
                    @error('color')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>

                <x-form-toggle name="is_active" :label="__('Aktif')" :checked="$category->is_active ?? true"
                    :help="__('Kategori nonaktif tidak muncul di pilihan produk.')" />

                <div class="d-grid gap-2 mt-2">
                    <x-button icon="save">{{ __('messages.save') }}</x-button>
                    <x-button :href="route('categories.index')" variant="light">{{ __('messages.cancel') }}</x-button>
                </div>
            </x-card>
        </div>
    </div>
</form>

@push('scripts')
<script>
(function () {
    const iconInput = document.getElementById('icon-input');
    const colorInput = document.getElementById('color-input');
    const preview = document.getElementById('cat-preview');
    const previewIcon = document.getElementById('cat-preview-icon');

    const setColor = (c) => {
        colorInput.value = c;
        preview.style.setProperty('--cat-color', c);
        document.getElementById('color-custom').value = c;
        document.querySelectorAll('.color-pick').forEach(b => b.classList.toggle('active', b.dataset.color.toLowerCase() === c.toLowerCase()));
    };

    document.querySelectorAll('.icon-pick').forEach(b => b.addEventListener('click', () => {
        iconInput.value = b.dataset.icon;
        previewIcon.className = 'fas fa-' + b.dataset.icon + ' fa-lg';
        document.querySelectorAll('.icon-pick').forEach(x => x.classList.toggle('active', x === b));
    }));
    document.querySelectorAll('.color-pick').forEach(b => b.addEventListener('click', () => setColor(b.dataset.color)));
    document.getElementById('color-custom').addEventListener('input', e => setColor(e.target.value.toUpperCase()));
    document.getElementById('name').addEventListener('input', e => {
        document.getElementById('cat-preview-name').textContent = e.target.value || @json(__('Nama kategori'));
    });
})();
</script>
@endpush
