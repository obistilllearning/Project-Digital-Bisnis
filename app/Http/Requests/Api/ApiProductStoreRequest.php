<?php

namespace App\Http\Requests\Api;

use App\Models\Product;
use App\Tenancy\TenantRule;
use Illuminate\Foundation\Http\FormRequest;

class ApiProductStoreRequest extends FormRequest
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
            'price' => ['required', 'integer', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
            'category_id' => ['required', 'integer', TenantRule::exists('categories')],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'is_best_seller' => ['boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('is_best_seller')) {
            $this->merge(['is_best_seller' => $this->boolean('is_best_seller')]);
        }
    }
}
