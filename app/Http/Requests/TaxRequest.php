<?php

namespace App\Http\Requests;

use App\Models\Tax;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Dipakai form web & API pajak. */
class TaxRequest extends FormRequest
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
            'type' => ['required', Rule::in(Tax::TYPES)],
            'value' => ['required', 'integer', 'min:1', 'max:100000000'],
            'min_subtotal' => ['required', 'integer', 'min:0'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'active' => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nama pajak',
            'value' => 'nilai',
            'min_subtotal' => 'minimal belanja',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $v) {
                if ($this->input('type') === Tax::TYPE_PERCENT && $this->integer('value') > 100) {
                    $v->errors()->add('value', __('Untuk tipe persen, nilai harus 1–100.'));
                }
            },
        ];
    }

    protected function prepareForValidation(): void
    {
        $digits = fn ($v) => ($d = preg_replace('/\D/', '', (string) $v)) === '' ? null : $d;

        $this->merge([
            'value' => $digits($this->input('value')),
            'min_subtotal' => $digits($this->input('min_subtotal')) ?? 0,
            'active' => $this->boolean('active', true),
        ]);
    }
}
