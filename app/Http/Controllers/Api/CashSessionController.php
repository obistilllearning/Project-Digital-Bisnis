<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\CashSessionCloseRequest;
use App\Http\Requests\Api\CashSessionOpenRequest;
use App\Http\Resources\CashSessionResource;
use App\Http\Responses\ApiResponse;
use App\Models\CashSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CashSessionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $sessions = CashSession::with('user')
            ->withCount('orders')
            ->when(! $user->isAdmin(), fn ($q) => $q->forUser($user->id))
            ->when($request->status === 'open', fn ($q) => $q->whereNull('closed_at'))
            ->when($request->status === 'closed', fn ($q) => $q->whereNotNull('closed_at'))
            ->latest('opened_at')
            ->limit(min((int) $request->get('limit', 30), 100))
            ->get();

        return ApiResponse::success(CashSessionResource::collection($sessions));
    }

    /** Shift aktif milik user (null bila belum buka shift). */
    public function current(Request $request): JsonResponse
    {
        $session = CashSession::currentFor($request->user()->id);

        return ApiResponse::success($session ? $this->withSummary($session->load('user')) : null);
    }

    public function open(CashSessionOpenRequest $request): JsonResponse
    {
        $user = $request->user();

        if (CashSession::open()->forUser($user->id)->exists()) {
            return ApiResponse::error(__('Anda sudah punya shift aktif.'), 422);
        }

        $session = CashSession::create($request->validated() + [
            'user_id' => $user->id,
            'opened_at' => now(),
        ]);

        return ApiResponse::success(new CashSessionResource($session->load('user')), __('Shift dibuka.'), 201);
    }

    public function show(int $id): JsonResponse
    {
        $session = CashSession::with('user')->withCount('orders')->findOrFail($id);
        $this->authorize('view', $session);

        return ApiResponse::success(new CashSessionResource($session));
    }

    /** Ringkasan berjalan untuk layar tutup shift di aplikasi. */
    public function summary(int $id): JsonResponse
    {
        $session = CashSession::with('user')->findOrFail($id);
        $this->authorize('view', $session);

        return ApiResponse::success($this->withSummary($session));
    }

    public function close(CashSessionCloseRequest $request, int $id): JsonResponse
    {
        $session = CashSession::findOrFail($id);
        $this->authorize('view', $session);

        if (! $session->is_open) {
            return ApiResponse::error(__('Shift sudah ditutup.'), 422);
        }

        $session->closeWith($request->validated());

        return ApiResponse::success(
            $this->withSummary($session->fresh()->load('user')),
            $session->variance === 0 ? __('Shift ditutup. Kas seimbang.') : __('Shift ditutup dengan selisih :v.', ['v' => rupiah($session->variance)])
        );
    }

    private function withSummary(CashSession $session): array
    {
        return [
            'session' => new CashSessionResource($session),
            'summary' => [
                'orders_count' => $session->orders()->count(),
                'cash_revenue' => $session->cashRevenue(),
                'revenue_by_method' => array_map('intval', $session->revenueByMethod()),
                'expected_cash' => $session->is_open ? $session->computeExpected() : (int) $session->expected_cash,
            ],
        ];
    }
}
