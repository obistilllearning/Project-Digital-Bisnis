<?php

namespace App\Http\Controllers\Api;

use App\Actions\CreateOrder;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ApiOrderStoreRequest;
use App\Http\Resources\OrderResource;
use App\Http\Responses\ApiResponse;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class OrderController extends Controller
{
    /** Kasir hanya melihat order miliknya; admin/owner semua (+ filter). */
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Order::class);

        $user = $request->user();
        $filters = $request->only(['q', 'date_from', 'date_to', 'payment_method', 'status']);
        if ($user->isAdmin() && $request->filled('kasir_id')) {
            $filters['kasir_id'] = $request->kasir_id;
        }

        $orders = Order::with('kasir:id,name,email,phone,roles,avatar')
            ->visibleTo($user)
            ->filter(array_filter($filters))
            ->latest('transaction_time')
            ->paginate(min((int) $request->get('per_page', 20), 100));

        return OrderResource::collection($orders);
    }

    public function show(Order $order): JsonResponse
    {
        $this->authorize('view', $order);

        return ApiResponse::success(new OrderResource($order->load('kasir', 'orderItems.product')));
    }

    public function store(ApiOrderStoreRequest $request, CreateOrder $createOrder): JsonResponse
    {
        $order = $createOrder($request->user(), $request->validated());

        return ApiResponse::success(
            new OrderResource($order->load('orderItems.product', 'kasir')),
            __('Order dibuat.'),
            201
        );
    }

    /** Kompatibilitas aplikasi lama. Kasir hanya boleh mengambil ordernya sendiri. */
    public function getByKasirId(Request $request, int $kasirId): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->isAdmin() || $user->id === $kasirId, 403);

        $orders = Order::with('kasir')
            ->where('kasir_id', $kasirId)
            ->latest('transaction_time')
            ->limit(50)
            ->get();

        return ApiResponse::success(OrderResource::collection($orders));
    }
}
