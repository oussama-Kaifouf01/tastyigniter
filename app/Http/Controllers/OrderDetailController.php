<?php

namespace App\Http\Controllers;

use Igniter\Cart\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderDetailController extends Controller
{
    /**
     * Get order details for display in the list
     */
    public function getOrderDetail(Request $request, $orderId): JsonResponse
    {
        $order = Order::find($orderId);
        
        if (!$order) {
            return response()->json(['error' => 'Order not found'], 404);
        }
        
        // Return order data that can be used to build the list row
        return response()->json([
            'id' => $order->order_id,
            'number' => $order->order_id,
            'order_number' => $order->order_number ?? $order->order_id,
            'created_at' => $order->created_at->toIso8601String(),
            'status_updated_at' => $order->status_updated_at ? $order->status_updated_at->toIso8601String() : $order->created_at->toIso8601String(),
            'total' => $order->order_total ?? 0,
            'status' => $order->status ? $order->status->status_name : null,
            'status_id' => $order->status_id,
            'customer_name' => $order->customer ? $order->customer->full_name : null,
            'location_name' => $order->location ? $order->location->location_name : null,
            'order_type' => $order->order_type,
            'view_url' => admin_url('orders/' . $order->order_id),
        ]);
    }
}

