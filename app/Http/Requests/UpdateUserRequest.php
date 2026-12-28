<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('user'));
    }

    /** Hanya owner yang boleh mengubah peran & status akun. */
    private function canManageAccess(): bool
    {
        return $this->user()->isOwner();
    }

    public function rules(): array
    {
        $target = $this->route('user');

        $rules = [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($target)],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]+$/'],
            'password' => ['nullable', 'string', 'confirmed', Password::min(8)],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:1024'],
            'remove_avatar' => ['boolean'],
        ];

        // Field peran & status sengaja tidak divalidasi (= dibuang dari validated())
        // untuk non-owner, supaya kasir tidak bisa menaikkan perannya sendiri.
        if ($this->canManageAccess()) {
            $rules['roles'] = ['required', Rule::enum(UserRole::class)];
            $rules['is_active'] = ['boolean'];
        }

        return $rules;
    }

    public function attributes(): array
    {
        return ['name' => 'nama lengkap'];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_active' => $this->boolean('is_active', true),
            'remove_avatar' => $this->boolean('remove_avatar'),
        ]);
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $target = $this->route('user');

                // Owner tidak boleh mengunci dirinya sendiri.
                if ($this->canManageAccess() && $target->is($this->user())) {
                    if ($this->input('roles') !== UserRole::Owner->value) {
                        $validator->errors()->add('roles', __('Anda tidak bisa mengubah peran akun sendiri.'));
                    }
                    if (! $this->boolean('is_active')) {
                        $validator->errors()->add('is_active', __('Anda tidak bisa menonaktifkan akun sendiri.'));
                    }
                }
            },
        ];
    }
}
