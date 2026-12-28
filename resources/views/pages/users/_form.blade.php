@php
    $isEdit = $user->exists;
    $isSelf = $isEdit && $user->is(auth()->user());
    $canManageAccess = auth()->user()->isOwner();
@endphp
<form action="{{ $isEdit ? route('user.update', $user) : route('user.store') }}" method="POST" enctype="multipart/form-data" autocomplete="off">
    @csrf
    @if ($isEdit) @method('PUT') @endif

    <div class="row g-3">
        <div class="col-lg-8">
            <x-card :title="__('Informasi Akun')">
                <x-form-input name="name" :label="__('Nama Lengkap')" :value="$user->name" required maxlength="100" />
                <div class="row">
                    <div class="col-md-6">
                        <x-form-input name="email" type="email" :label="__('Email')" :value="$user->email" required icon="envelope" />
                    </div>
                    <div class="col-md-6">
                        <x-form-input name="phone" type="tel" :label="__('No. HP')" :value="$user->phone" icon="phone" :placeholder="__('08xxxxxxxxxx')" />
                    </div>
                </div>
            </x-card>

            <x-card :title="__('Password')" :subtitle="$isEdit ? __('Kosongkan jika tidak ingin mengubah password.') : __('Minimal 8 karakter.')">
                <div class="row">
                    <div class="col-md-6">
                        <x-form-input name="password" type="password" :label="__('Password')" :required="! $isEdit" autocomplete="new-password" />
                    </div>
                    <div class="col-md-6">
                        <x-form-input name="password_confirmation" type="password" :label="__('Konfirmasi Password')" :required="! $isEdit" autocomplete="new-password" />
                    </div>
                </div>
            </x-card>
        </div>

        <div class="col-lg-4">
            <x-card :title="__('Foto Profil')">
                <div class="text-center">
                    <img id="avPrev" src="{{ $user->exists ? $user->avatar_url : 'https://ui-avatars.com/api/?name=%3F&background=E5E7EB&color=9CA3AF' }}" alt="" class="user-avatar-lg mb-3">
                </div>
                <input type="file" name="avatar" id="avInput" accept="image/jpeg,image/png,image/webp" class="form-control @error('avatar') is-invalid @enderror">
                @error('avatar')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                <small class="form-text text-muted">{{ __('JPG, PNG, atau WEBP. Maks 1 MB.') }}</small>
                @if ($isEdit && $user->avatar)
                    <div class="form-check mt-2">
                        <input class="form-check-input" type="checkbox" name="remove_avatar" value="1" id="remove_avatar">
                        <label class="form-check-label small" for="remove_avatar">{{ __('Hapus foto saat ini') }}</label>
                    </div>
                @endif
            </x-card>

            <x-card :title="__('Peran & Status')">
                @if ($canManageAccess && ! $isSelf)
                    <x-form-select name="roles" :label="__('Peran')" :options="\App\Enums\UserRole::options()" :value="$user->roles" required />
                    <x-form-toggle name="is_active" :label="__('Akun Aktif')" :checked="$user->is_active ?? true"
                        :help="__('Akun nonaktif tidak bisa login.')" />
                @else
                    {{-- Owner yang mengedit dirinya sendiri: kirim nilai tetap (divalidasi ulang di server). --}}
                    @if ($canManageAccess)
                        <input type="hidden" name="roles" value="{{ $user->roles }}">
                        <input type="hidden" name="is_active" value="1">
                    @endif
                    <div class="mb-3">
                        <div class="small text-muted mb-1">{{ __('Peran') }}</div>
                        <x-role-badge :role="$user->roles" />
                    </div>
                    <p class="small text-muted mb-3">
                        <i class="fas fa-info-circle me-1"></i>
                        {{ $isSelf ? __('Peran & status akun sendiri tidak bisa diubah.') : __('Hanya pemilik yang bisa mengubah peran & status.') }}
                    </p>
                @endif

                <div class="d-grid gap-2 mt-2">
                    <x-button icon="save">{{ __('messages.save') }}</x-button>
                    <x-button :href="auth()->user()->can('viewAny', App\Models\User::class) ? route('user.index') : route('home')" variant="light">{{ __('messages.cancel') }}</x-button>
                </div>
            </x-card>
        </div>
    </div>
</form>

@push('scripts')
<script>
document.getElementById('avInput')?.addEventListener('change', e => {
    const f = e.target.files[0];
    if (f) document.getElementById('avPrev').src = URL.createObjectURL(f);
});
</script>
@endpush
