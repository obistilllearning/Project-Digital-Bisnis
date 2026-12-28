<?php

namespace App\Http\Controllers\Api;

use App\Actions\Fortify\CreateNewUser;
use App\Http\Controllers\Controller;
use App\Http\Resources\TenantResource;
use App\Http\Resources\UserResource;
use App\Http\Responses\ApiResponse;
use App\Models\Plan;
use App\Tenancy\CurrentTenant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TenantController extends Controller
{
    /** Daftar paket untuk layar pendaftaran (publik). */
    public function plans(): JsonResponse
    {
        return ApiResponse::success(Plan::orderBy('sort_order')
            ->get(['id', 'name', 'slug', 'description', 'price', 'max_products', 'max_users', 'can_export']));
    }

    /** Daftarkan cafe dari aplikasi; aturannya sama dengan form web. */
    public function register(Request $request, CreateNewUser $createNewUser): JsonResponse
    {
        $user = $createNewUser->create($request->all())->fresh();

        return ApiResponse::success([
            'user' => new UserResource($user),
            'token' => $user->createToken('mobile')->plainTextToken,
            'token_type' => 'Bearer',
        ], __('Pendaftaran cafe berhasil.'), 201);
    }

    /** Status langganan cafe yang sedang login. */
    public function show(CurrentTenant $current): JsonResponse
    {
        return ApiResponse::success(new TenantResource($current->get()));
    }
}
