<?php

namespace App\Http\Requests\Api;

use App\Models\Order;
use App\Tenancy\TenantRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Field harga dari client (items.*.total_price, subtotal) BOLEH dikirim untuk
 * kompatibilitas aplikasi lama, tapi DIABAIKAN — server menghitung ulang dari database.
 */
class ApiOrderStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Order::class);
    }

    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.product_id' => ['required', 'integer', TenantRule::exists('products')],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:9999'],
            'items.*.total_price' => ['nullable', 'integer', 'min:0'],
            'subtotal' => ['nullable', 'integer', 'min:0'],
            'tax' => ['nullable', 'integer', 'min:0'],
            'amount_paid' => ['required', 'integer', 'min:0'],
            'payment_method' => ['required', Rule::in(array_keys(config('pos.payment_methods')))],
            'transaction_time' => ['nullable', 'date', 'before_or_equal:'.now()->addMinutes(5)->toDateTimeString()],
            'promo_id' => ['nullable', 'integer', TenantRule::exists('promos')],
            'promo_code' => ['nullable', 'string', 'max:50'],
            'customer_name' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}
