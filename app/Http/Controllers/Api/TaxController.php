<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\TaxRequest;
use App\Http\Resources\TaxResource;
use App\Http\Responses\ApiResponse;
use App\Models\Tax;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TaxController extends Controller
{
    /** Pajak yang sedang berlaku (untuk ditampilkan di aplikasi kasir). */
    public function index(): JsonResponse
    {
        $this->authorize('viewAny', Tax::class);

        return ApiResponse::success(TaxResource::collection(Tax::live()->orderBy('id')->get()));
    }

    public function show(Tax $tax): JsonResponse
    {
        $this->authorize('view', $tax);

        return ApiResponse::success(new TaxResource($tax));
    }

    public function store(TaxRequest $request): JsonResponse
    {
        $this->authorize('create', Tax::class);

        return ApiResponse::success(new TaxResource(Tax::create($request->validated())), __('Pajak dibuat.'), 201);
    }

    public function update(TaxRequest $request, Tax $tax): JsonResponse
    {
        $this->authorize('update', $tax);

        $tax->update($request->validated());

        return ApiResponse::success(new TaxResource($tax->fresh()));
    }

    public function toggle(Tax $tax): JsonResponse
    {
        $this->authorize('update', $tax);

        $tax->update(['active' => ! $tax->active]);

        return ApiResponse::success(new TaxResource($tax));
    }

    public function destroy(Tax $tax): JsonResponse
    {
        $this->authorize('delete', $tax);

        if ($tax->orders()->exists()) {
            return ApiResponse::error(__('Pajak sudah dipakai di pesanan.'), 422);
        }

        $tax->delete();

        return ApiResponse::success(null, __('Pajak dihapus.'));
    }

    /**
     * Hitung pajak sebelum checkout, supaya total di aplikasi kasir sama dengan server.
     * Body: { subtotal, discount? }  → dasar pajak = subtotal - discount
     */
    public function calculate(Request $request): JsonResponse
    {
        $data = $request->validate([
            'subtotal' => ['required', 'integer', 'min:0'],
            'discount' => ['nullable', 'integer', 'min:0'],
        ]);

        $base = max(0, $data['subtotal'] - (int) ($data['discount'] ?? 0));
        $result = Tax::calculate($base);

        return ApiResponse::success([
            'base' => $base,
            'taxes' => collect($result['lines'])->map(fn ($l) => [
                'id' => $l['tax']->id,
                'name' => $l['tax']->name,
                'type' => $l['tax']->type,
                'value' => $l['tax']->value,
                'amount' => $l['amount'],
            ])->values(),
            'tax_total' => $result['total'],
            'total' => $base + $result['total'],
        ]);
    }
}
