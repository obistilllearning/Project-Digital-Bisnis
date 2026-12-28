<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Http\Responses\ApiResponse;
use App\Models\Category;
use Illuminate\Http\JsonResponse;

class CategoryController extends Controller
{
    /** Kategori aktif (read-only di API). */
    public function index(): JsonResponse
    {
        $categories = Category::withCount('products')
            ->where('is_active', true)
            ->orderBy('sort_order')->orderBy('name')
            ->get();

        return ApiResponse::success(CategoryResource::collection($categories));
    }
}
