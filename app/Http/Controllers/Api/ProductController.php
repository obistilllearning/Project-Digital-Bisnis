<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ApiProductStoreRequest;
use App\Http\Requests\Api\ApiProductUpdateRequest;
use App\Http\Resources\ProductResource;
use App\Http\Responses\ApiResponse;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Product::class);

        $products = Product::with('kategori:id,name,slug,icon,color')
            ->when($request->filled('q'), fn ($q) => $q->where('name', 'like', '%'.$request->q.'%'))
            ->when($request->filled('category_id'), fn ($q) => $q->where('category_id', $request->category_id))
            ->when($request->boolean('in_stock'), fn ($q) => $q->where('stock', '>', 0))
            ->orderByDesc('is_best_seller')->orderBy('name')
            ->paginate(min((int) $request->get('per_page', 50), 200));

        return ProductResource::collection($products);
    }

    public function show(Product $product): JsonResponse
    {
        $this->authorize('view', $product);

        return ApiResponse::success(new ProductResource($product->load('kategori')));
    }

    public function store(ApiProductStoreRequest $request): JsonResponse
    {
        $data = $request->validated();

        if ($request->hasFile('image')) {
            $data['image'] = basename($request->file('image')->store('products', 'public'));
        }
        $data['category'] = Category::find($data['category_id'])?->name ?? 'food';

        $product = Product::create($data);

        return ApiResponse::success(new ProductResource($product->load('kategori')), __('Produk dibuat.'), 201);
    }

    /** Juga dipakai route POST products/{id} (workaround multipart dari Flutter). */
    public function update(ApiProductUpdateRequest $request, Product $product): JsonResponse
    {
        $data = $request->validated();

        if ($request->hasFile('image')) {
            if ($product->image) {
                Storage::disk('public')->delete('products/'.$product->image);
            }
            $data['image'] = basename($request->file('image')->store('products', 'public'));
        } else {
            unset($data['image']);
        }
        if (isset($data['category_id'])) {
            $data['category'] = Category::find($data['category_id'])?->name ?? $product->category;
        }

        $product->update($data);

        return ApiResponse::success(new ProductResource($product->fresh()->load('kategori')), __('Produk diperbarui.'));
    }
}
