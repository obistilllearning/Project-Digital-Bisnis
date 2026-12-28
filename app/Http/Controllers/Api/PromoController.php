<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PromoRequest;
use App\Http\Resources\PromoResource;
use App\Http\Responses\ApiResponse;
use App\Models\Product;
use App\Models\Promo;
use App\Tenancy\TenantRule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PromoController extends Controller
{
    /** Promo yang sedang berlaku (untuk ditampilkan di aplikasi kasir). */
    public function index(): JsonResponse
    {
        $this->authorize('viewAny', Promo::class);

        return ApiResponse::success(PromoResource::collection(Promo::live()->orderBy('name')->get()));
    }

    public function show(Promo $promo): JsonResponse
    {
        $this->authorize('view', $promo);

        return ApiResponse::success(new PromoResource($promo));
    }

    public function store(PromoRequest $request): JsonResponse
    {
        $this->authorize('create', Promo::class);

        $promo = Promo::create($request->validated());

        return ApiResponse::success(new PromoResource($promo), __('Promo dibuat.'), 201);
    }

    public function update(Request $request, Promo $promo): JsonResponse
    {
        $this->authorize('update', $promo);

        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:100'],
            'value' => ['sometimes', 'integer', 'min:0'],
            'min_subtotal' => ['sometimes', 'integer', 'min:0'],
            'starts_at' => ['sometimes', 'nullable', 'date'],
            'ends_at' => ['sometimes', 'nullable', 'date'],
            'active' => ['sometimes', 'boolean'],
        ]);

        if ($promo->type === Promo::TYPE_PERCENT && isset($data['value']) && ($data['value'] < 1 || $data['value'] > 100)) {
            return ApiResponse::error(__('Untuk tipe persen, nilai harus 1–100.'), 422, ['value' => [__('Untuk tipe persen, nilai harus 1–100.')]]);
        }

        $promo->update($data);

        return ApiResponse::success(new PromoResource($promo->fresh()));
    }

    public function destroy(Promo $promo): JsonResponse
    {
        $this->authorize('delete', $promo);

        if ($promo->orders()->exists()) {
            return ApiResponse::error(__('Promo sudah dipakai di pesanan.'), 422);
        }

        $promo->delete();

        return ApiResponse::success(null, __('Promo dihapus.'));
    }

    public function toggle(Promo $promo): JsonResponse
    {
        $this->authorize('update', $promo);

        $promo->update(['active' => ! $promo->active]);

        return ApiResponse::success(new PromoResource($promo));
    }

    /**
     * Validasi kode voucher & hitung diskon.
     * Body: { code, subtotal, items?: [{product_id, quantity}] }
     * Harga item diambil dari database (bukan dari client) agar tidak bisa dimanipulasi.
     */
    public function apply(Request $request): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:50'],
            'subtotal' => ['required', 'integer', 'min:0'],
            'items' => ['nullable', 'array'],
            'items.*.product_id' => ['required_with:items', 'integer', TenantRule::exists('products')],
            'items.*.quantity' => ['required_with:items', 'integer', 'min:1'],
        ]);

        $promo = Promo::byCode(trim($data['code']))->first();

        if (! $promo) {
            return ApiResponse::error(__('Kode promo tidak ditemukan.'), 404);
        }
        if (! $promo->isLive()) {
            return ApiResponse::error(__('Promo tidak aktif atau sudah berakhir.'), 422);
        }
        if ($data['subtotal'] < $promo->min_subtotal) {
            return ApiResponse::error(__('Minimum belanja :min.', ['min' => rupiah($promo->min_subtotal)]), 422);
        }
        if ($promo->type === Promo::TYPE_B1G1 && empty($data['items'])) {
            return ApiResponse::error(__('Promo Beli 1 Gratis 1 membutuhkan daftar item.'), 422);
        }

        $prices = Product::whereIn('id', collect($data['items'] ?? [])->pluck('product_id'))->pluck('price', 'id');
        $items = collect($data['items'] ?? [])->map(fn ($it) => [
            'product_id' => $it['product_id'],
            'quantity' => (int) $it['quantity'],
            'price' => (int) ($prices[$it['product_id']] ?? 0),
        ])->all();

        $discount = $promo->computeDiscount((int) $data['subtotal'], $items);

        return ApiResponse::success([
            'promo' => new PromoResource($promo),
            'discount' => $discount,
            'total_after_discount' => max(0, (int) $data['subtotal'] - $discount),
        ], __('Promo berhasil diterapkan.'));
    }
}
