<?php

namespace App\Http\Controllers\Api;

use App\Actions\RefundOrder;
use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Http\Responses\ApiResponse;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RefundController extends Controller
{
    public function store(Request $request, Order $order, RefundOrder $refund): JsonResponse
    {
        // Policy refund: owner + status lunas.
        $this->authorize('refund', $order);

        $data = $request->validate([
            'reason' => ['required', 'string', 'max:64'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $order = $refund($order, $request->user(), $data['reason'], $data['note'] ?? null);

        return ApiResponse::success(new OrderResource($order->load('orderItems.product', 'kasir')), __('Order di-refund.'));
    }
}
