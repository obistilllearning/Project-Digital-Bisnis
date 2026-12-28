<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Models\Product;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\CurrentTenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Halaman langganan & profil cafe (khusus owner). */
class SubscriptionController extends Controller
{
    public const MONTHS = [1, 3, 6, 12];

    public function index(): View
    {
        $tenant = $this->tenant();

        return view('pages.subscription.index', [
            'tenant' => $tenant,
            'plans' => Plan::orderBy('sort_order')->get(),
            'months' => self::MONTHS,
            'usage' => ['products' => Product::count(), 'users' => User::count()],
            'pending' => $tenant->subscriptions()->with('plan')->where('status', Subscription::STATUS_PENDING)->latest('id')->first(),
            'history' => $tenant->subscriptions()->with('plan')->latest('id')->limit(10)->get(),
        ]);
    }

    /** Ajukan perpanjangan/upgrade. Paket baru aktif setelah pembayaran dikonfirmasi super admin. */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'plan_id' => ['required', Rule::exists('plans', 'id')->where(fn ($q) => $q->where('price', '>', 0))],
            'months' => ['required', 'integer', Rule::in(self::MONTHS)],
        ], [], ['plan_id' => 'paket', 'months' => 'durasi']);

        $tenant = $this->tenant();
        $plan = Plan::findOrFail($data['plan_id']);

        // Satu pengajuan aktif saja: pengajuan baru menggantikan yang belum dibayar.
        $tenant->subscriptions()->where('status', Subscription::STATUS_PENDING)->delete();
        $tenant->subscriptions()->create([
            'plan_id' => $plan->id,
            'months' => $data['months'],
            'amount' => $plan->price * $data['months'], // dihitung server
            'status' => Subscription::STATUS_PENDING,
        ]);

        return back()->with('success', __('Pengajuan paket :plan terkirim. Paket aktif setelah pembayaran dikonfirmasi.', ['plan' => $plan->name]));
    }

    public function updateStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]+$/'],
            'address' => ['nullable', 'string', 'max:255'],
            'receipt_footer' => ['nullable', 'string', 'max:255'],
        ], [], ['name' => 'nama cafe', 'phone' => 'nomor telepon', 'address' => 'alamat', 'receipt_footer' => 'catatan struk']);

        $this->tenant()->update($data);

        return back()->with('success', __('Profil cafe berhasil diperbarui.'));
    }

    private function tenant(): Tenant
    {
        return app(CurrentTenant::class)->get();
    }
}
