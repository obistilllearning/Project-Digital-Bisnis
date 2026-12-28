<?php

namespace App\Http\Controllers\Api;

use App\Actions\DeleteUserAccount;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\LoginRequest;
use App\Http\Resources\UserResource;
use App\Http\Responses\ApiResponse;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(LoginRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $user = User::where('email', $validated['email'])->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return ApiResponse::error(__('Email atau password salah.'), 401);
        }

        if (! $user->is_active) {
            return ApiResponse::error(__('Akun Anda dinonaktifkan. Hubungi admin.'), 403);
        }

        if ($user->is_super_admin) {
            return ApiResponse::error(__('Akun super admin hanya bisa masuk lewat web.'), 403);
        }
        if (! $user->tenant?->is_active) {
            return ApiResponse::error(__('Akun cafe Anda sedang ditangguhkan. Hubungi admin Kasivo.'), 403, code: 'TENANT_SUSPENDED');
        }

        $user->forceFill(['last_login_at' => now(), 'last_login_ip' => $request->ip()])->saveQuietly();

        $token = $user->createToken($validated['device_name'] ?? 'mobile')->plainTextToken;

        return ApiResponse::success([
            'user' => new UserResource($user),
            'token' => $token,
            'token_type' => 'Bearer',
        ], __('Login berhasil.'));
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return ApiResponse::success(null, __('Logout berhasil.'));
    }

    public function me(Request $request): JsonResponse
    {
        return ApiResponse::success(new UserResource($request->user()));
    }

    public function deleteAccount(Request $request, DeleteUserAccount $deleteAccount): JsonResponse
    {
        $request->validate([
            'confirmation' => ['required', 'in:HAPUS AKUN'],
            // Guard sanctum: request API tidak punya sesi web.
            'password' => ['required', 'current_password:sanctum'],
        ]);

        $deleteAccount($request->user());

        return ApiResponse::success(null, __('Akun dihapus.'));
    }
}
