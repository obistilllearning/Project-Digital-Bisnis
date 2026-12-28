<?php

namespace App\Http\Middleware;

use App\Http\Responses\ApiResponse;
use App\Tenancy\CurrentTenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menetapkan tenant dari user yang login (bukan dari input request, jadi tidak bisa dipalsukan).
 * Berjalan sebelum route model binding, sehingga /product/12 milik cafe lain berakhir 404.
 */
class SetCurrentTenant
{
    public function __construct(private CurrentTenant $current) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user->is_super_admin && ! $request->is('api/*')) {
            return redirect()->route('admin.dashboard');
        }

        $tenant = $user->tenant()->with('plan')->first();

        if (! $tenant) {
            return $this->deny($request, __('Akun Anda tidak terhubung ke cafe mana pun.'), 'NO_TENANT');
        }
        if (! $tenant->is_active) {
            return $this->deny($request, __('Akun cafe Anda sedang ditangguhkan. Hubungi admin Kasivo.'), 'TENANT_SUSPENDED');
        }

        // Struk, invoice, dan laporan otomatis memakai identitas cafe ini.
        config([
            'pos.store_name' => $tenant->name,
            'pos.store_address' => $tenant->address,
            'pos.store_phone' => $tenant->phone,
            'pos.receipt_footer' => $tenant->receipt_footer ?: 'Terima kasih atas kunjungan Anda',
        ]);

        return $this->current->run($tenant, fn () => $next($request));
    }

    private function deny(Request $request, string $message, string $code): Response
    {
        return $request->is('api/*')
            ? ApiResponse::error($message, 403, code: $code)
            : response()->view('errors.tenant-blocked', ['message' => $message], 403);
    }
}
