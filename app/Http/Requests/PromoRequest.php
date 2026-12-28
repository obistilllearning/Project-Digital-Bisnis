<?php

namespace App\Http\Requests;

use App\Models\Promo;
use App\Tenancy\TenantRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Dipakai form web & API promo. */
class PromoRequest extends FormRequest
{
    // Otorisasi ditangani Policy di controller.
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', Rule::in(Promo::TYPES)],
            'value' => ['required', 'integer', 'min:0', 'max:100000000'],
            'code' => ['nullable', 'string', 'max:50', 'regex:/^[A-Z0-9_-]+$/', TenantRule::unique('promos', 'code')->ignore($this->route('promo'))],
            'min_subtotal' => ['required', 'integer', 'min:0'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'active' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.regex' => __('Kode hanya boleh huruf, angka, strip, atau garis bawah (tanpa spasi).'),
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nama promo',
            'value' => 'nilai',
            'code' => 'kode voucher',
            'min_subtotal' => 'minimal belanja',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $v) {
                if ($this->input('type') === Promo::TYPE_PERCENT && ($this->integer('value') < 1 || $this->integer('value') > 100)) {
                    $v->errors()->add('value', __('Untuk tipe persen, nilai harus 1–100.'));
                }
                if ($this->input('type') === Promo::TYPE_RUPIAH && $this->integer('value') < 1) {
                    $v->errors()->add('value', __('Untuk tipe rupiah, nilai potongan wajib diisi.'));
                }
            },
        ];
    }

    protected function prepareForValidation(): void
    {
        $digits = fn ($v) => ($d = preg_replace('/\D/', '', (string) $v)) === '' ? null : $d;

        $this->merge([
            'code' => $this->filled('code') ? strtoupper(trim($this->input('code'))) : null,
            // B1G1 tidak memakai nilai.
            'value' => $this->input('type') === Promo::TYPE_B1G1 ? 0 : $digits($this->input('value')),
            'min_subtotal' => $digits($this->input('min_subtotal')) ?? 0,
            'active' => $this->boolean('active', true),
        ]);
    }
}
