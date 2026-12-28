<?php

namespace App\Http\Requests\Api;

use App\Tenancy\TenantRule;
use Illuminate\Foundation\Http\FormRequest;

/** Update parsial: hanya field yang dikirim yang divalidasi & diubah. */
class ApiProductUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('product'));
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'min:2', 'max:255', TenantRule::unique('products', 'name')->ignore($this->route('product'))],
            'description' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'price' => ['sometimes', 'required', 'integer', 'min:0'],
            'stock' => ['sometimes', 'required', 'integer', 'min:0'],
            'category_id' => ['sometimes', 'required', 'integer', TenantRule::exists('categories')],
            'image' => ['sometimes', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'is_best_seller' => ['sometimes', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('is_best_seller')) {
            $this->merge(['is_best_seller' => $this->boolean('is_best_seller')]);
        }
    }
}
