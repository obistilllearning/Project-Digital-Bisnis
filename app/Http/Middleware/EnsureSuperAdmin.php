<?php

namespace App\Http\Middleware;

use App\Tenancy\CurrentTenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Panel pemilik SaaS: satu-satunya tempat yang boleh membaca lintas cafe. */
class EnsureSuperAdmin
{
    public function __construct(private CurrentTenant $current) {}

    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()->is_super_admin && $request->user()->is_active, 403);

        return $this->current->runForAll(fn () => $next($request));
    }
}
