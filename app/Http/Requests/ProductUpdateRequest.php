<?php

namespace App\Http\Requests;

use App\Tenancy\TenantRule;

class ProductUpdateRequest extends ProductStoreRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('product'));
    }

    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'name' => ['required', 'string', 'min:2', 'max:255', TenantRule::unique('products', 'name')->ignore($this->route('product'))],
            'remove_image' => ['boolean'],
        ]);
    }
}
