<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ConfirmSubscription;
use App\Http\Controllers\Controller;
use App\Models\Subscription;
use Illuminate\Http\RedirectResponse;

class SubscriptionController extends Controller
{
    public function confirm(Subscription $subscription, ConfirmSubscription $confirm): RedirectResponse
    {
        $subscription = $confirm($subscription);

        return back()->with('success', __('Pembayaran dikonfirmasi. Aktif sampai :date.', ['date' => formatDate($subscription->ends_at, 'd M Y')]));
    }

    public function reject(Subscription $subscription): RedirectResponse
    {
        $updated = Subscription::whereKey($subscription->id)->where('status', Subscription::STATUS_PENDING)
            ->update(['status' => Subscription::STATUS_REJECTED]);

        return back()->with($updated ? 'success' : 'error', $updated ? __('Pengajuan ditolak.') : __('Pengajuan ini sudah diproses.'));
    }
}
