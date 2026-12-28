<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Subscription;
use App\Models\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $tenants = Tenant::with('plan')->get();

        return view('pages.admin.dashboard', [
            'stats' => [
                'total' => $tenants->count(),
                'new' => $tenants->where('created_at', '>=', now()->startOfMonth())->count(),
                'expired' => $tenants->filter(fn (Tenant $t) => $t->status() === 'expired')->count(),
                'mrr' => Subscription::monthlyRecurringRevenue(),
            ],
            'byStatus' => $tenants->countBy(fn (Tenant $t) => $t->statusLabel()),
            'pending' => Subscription::with(['tenant', 'plan'])->where('status', Subscription::STATUS_PENDING)->oldest('id')->get(),
            'queue' => ['waiting' => DB::table('jobs')->count(), 'failed' => DB::table('failed_jobs')->count()],
        ]);
    }
}
