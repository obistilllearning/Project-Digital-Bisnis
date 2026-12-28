<?php

namespace App\Http\Requests;

use App\Models\Product;
use App\Tenancy\TenantRule;
use Illuminate\Foundation\Http\FormRequest;

class ProductStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Product::class);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:255', TenantRule::unique('products', 'name')],
            'description' => ['nullable', 'string', 'max:1000'],
            'price' => ['required', 'integer', 'min:0', 'max:999999999'],
            'stock' => ['required', 'integer', 'min:0'],
            'category_id' => ['required', TenantRule::exists('categories')],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'is_best_seller' => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'nama produk'];
    }

    protected function prepareForValidation(): void
    {
        // "25.000" / "Rp 25.000" → "25000" sebelum rule integer.
        $price = preg_replace('/\D/', '', (string) $this->input('price'));

        $this->merge([
            'price' => $price === '' ? null : $price,
            'is_best_seller' => $this->boolean('is_best_seller'),
        ]);
    }
}
