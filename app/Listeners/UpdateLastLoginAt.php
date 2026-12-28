<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Login;

/**
 * Catat waktu & IP login terakhir.
 * Laravel 11+ menemukan listener ini otomatis (event discovery) dari type-hint
 * Login di handle(), jadi tidak perlu EventServiceProvider.
 */
class UpdateLastLoginAt
{
    public function handle(Login $event): void
    {
        $event->user->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => request()->ip(),
        ])->saveQuietly();
    }
}
