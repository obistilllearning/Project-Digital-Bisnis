<?php

namespace App\Actions;

use App\Models\Subscription;
use App\Models\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Tandai pembayaran lunas lalu aktifkan paketnya.
 * Dipakai tombol konfirmasi super admin; nanti bisa dipanggil juga dari webhook Midtrans.
 */
class ConfirmSubscription
{
    public function __invoke(Subscription $subscription): Subscription
    {
        return DB::transaction(function () use ($subscription) {
            $subscription = Subscription::whereKey($subscription->id)->lockForUpdate()->firstOrFail();
            if ($subscription->status !== Subscription::STATUS_PENDING) {
                throw ValidationException::withMessages(['subscription' => __('Pengajuan ini sudah diproses.')]);
            }

            $tenant = Tenant::whereKey($subscription->tenant_id)->lockForUpdate()->firstOrFail();

            // Perpanjang paket yang sama: sambung dari sisa masa aktif. Ganti paket: mulai sekarang.
            $start = $tenant->plan_id === $subscription->plan_id && $tenant->subscription_ends_at?->isFuture()
                ? $tenant->subscription_ends_at
                : now();
            $end = $start->copy()->addMonthsNoOverflow($subscription->months);

            // Ganti paket: langganan lama berhenti sekarang supaya tidak terhitung dua kali di MRR.
            if ($tenant->plan_id !== $subscription->plan_id) {
                $tenant->subscriptions()->where('status', Subscription::STATUS_PAID)
                    ->where('ends_at', '>', now())->update(['ends_at' => now()]);
            }

            $subscription->update([
                'status' => Subscription::STATUS_PAID,
                'starts_at' => $start,
                'ends_at' => $end,
                'paid_at' => now(),
            ]);

            $tenant->forceFill([
                'plan_id' => $subscription->plan_id,
                'subscription_ends_at' => $end,
                'trial_ends_at' => null,
            ])->save();

            return $subscription;
        });
    }
}
