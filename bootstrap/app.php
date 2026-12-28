<?php

use App\Http\Middleware\EnsureSubscriptionActive;
use App\Http\Middleware\EnsureSuperAdmin;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\SetCurrentTenant;
use App\Http\Responses\ApiResponse;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
            'tenant' => SetCurrentTenant::class,
            'subscribed' => EnsureSubscriptionActive::class,
            'super-admin' => EnsureSuperAdmin::class,
        ]);

        // Tenant harus ditetapkan SEBELUM route model binding, supaya {product} dsb. ikut terfilter.
        foreach ([SetCurrentTenant::class, EnsureSuperAdmin::class] as $class) {
            $middleware->prependToPriorityList(before: SubstituteBindings::class, prepend: $class);
        }
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Semua error di /api/* dikembalikan dalam format ApiResponse {success, message, errors}.
        $api = fn (Request $request) => $request->is('api/*');

        $exceptions->render(function (ValidationException $e, Request $request) use ($api) {
            if ($api($request)) {
                return ApiResponse::error(collect($e->errors())->flatten()->first() ?? __('Validasi gagal.'), 422, $e->errors());
            }
        });
        $exceptions->render(function (AuthenticationException $e, Request $request) use ($api) {
            if ($api($request)) {
                return ApiResponse::error(__('Silakan login terlebih dahulu.'), 401);
            }
        });
        $exceptions->render(function (AccessDeniedHttpException|AuthorizationException $e, Request $request) use ($api) {
            if ($api($request)) {
                return ApiResponse::error(__('Anda tidak memiliki akses untuk melakukan aksi ini.'), 403);
            }
        });
        $exceptions->render(function (NotFoundHttpException|ModelNotFoundException $e, Request $request) use ($api) {
            if ($api($request)) {
                return ApiResponse::error(__('Data tidak ditemukan.'), 404);
            }
        });
        $exceptions->render(function (TooManyRequestsHttpException $e, Request $request) use ($api) {
            if ($api($request)) {
                return ApiResponse::error(__('Terlalu banyak percobaan. Coba lagi sebentar lagi.'), 429);
            }
        });
    })->create();
