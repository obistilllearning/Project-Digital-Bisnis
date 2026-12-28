<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TenantController extends Controller
{
    public function index(Request $request): View
    {
        $tenants = Tenant::with('plan')
            ->withCount(['users', 'products', 'orders'])
            ->when($request->filled('q'), fn ($q) => $q->where('name', 'like', '%'.$request->q.'%'))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('pages.admin.tenants.index', compact('tenants'));
    }

    public function show(Tenant $tenant): View
    {
        $tenant->load(['plan', 'users' => fn ($q) => $q->orderBy('id')])->loadCount(['products', 'orders']);
        $subscriptions = $tenant->subscriptions()->with('plan')->latest('id')->get();

        return view('pages.admin.tenants.show', compact('tenant', 'subscriptions'));
    }

    /** Tangguhkan / aktifkan kembali. */
    public function toggle(Tenant $tenant): RedirectResponse
    {
        $tenant->forceFill(['is_active' => ! $tenant->is_active])->save();

        return back()->with('success', $tenant->is_active
            ? __(':name diaktifkan kembali.', ['name' => $tenant->name])
            : __(':name ditangguhkan.', ['name' => $tenant->name]));
    }

    /** Perpanjang manual tanpa pembayaran (mis. kompensasi); tidak dihitung sebagai pendapatan. */
    public function extend(Request $request, Tenant $tenant): RedirectResponse
    {
        $days = $request->validate(['days' => ['required', 'integer', 'min:1', 'max:365']], [], ['days' => 'jumlah hari'])['days'];

        if ($tenant->plan->isFree()) {
            return back()->with('error', __('Paket Gratis tidak memiliki masa aktif.'));
        }

        $until = $tenant->activeUntil();
        $start = $until?->isFuture() ? $until : now();
        $tenant->forceFill(['subscription_ends_at' => $start->copy()->addDays((int) $days)])->save();

        return back()->with('success', __('Masa aktif diperpanjang :days hari.', ['days' => $days]));
    }
}
