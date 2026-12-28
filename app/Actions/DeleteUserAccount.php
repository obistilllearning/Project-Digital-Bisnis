<?php

namespace App\Actions;

use App\Enums\UserRole;
use App\Models\CashSession;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Hapus akun milik sendiri (self-service), dipakai web & API.
 * Data di-anonymize lalu soft delete supaya riwayat order (FK kasir_id) tetap utuh
 * dan email bisa dipakai mendaftar ulang.
 */
class DeleteUserAccount
{
    /**
     * @throws ValidationException bila salah satu safeguard gagal
     */
    public function __invoke(User $user, string $errorField = 'confirmation'): void
    {
        // Safeguard 1: owner terakhir tidak boleh hilang.
        if ($user->isOwner() && ! User::where('roles', UserRole::Owner->value)->whereKeyNot($user->id)->exists()) {
            throw ValidationException::withMessages([$errorField => __('Tidak bisa menghapus owner terakhir.')]);
        }

        // Safeguard 2: shift kasir yang masih terbuka harus ditutup dulu.
        if (CashSession::open()->forUser($user->id)->exists()) {
            throw ValidationException::withMessages([$errorField => __('Tutup shift Anda terlebih dahulu sebelum menghapus akun.')]);
        }

        DB::transaction(function () use ($user) {
            $user->forceFill([
                'name' => '[akun dihapus]',
                'email' => 'deleted-'.$user->id.'-'.now()->timestamp.'@deleted.local',
                'phone' => null,
                'avatar' => null,
                'is_active' => false,
                'two_factor_secret' => null,
                'two_factor_recovery_codes' => null,
                'two_factor_confirmed_at' => null,
            ])->saveQuietly();

            $user->tokens()->delete();
            $user->delete(); // soft delete
        });
    }
}
