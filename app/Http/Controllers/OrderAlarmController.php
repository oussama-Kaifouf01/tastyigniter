<?php

namespace App\Http\Controllers;

use Igniter\Cart\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderAlarmController extends Controller
{
    /**
     * Check for new orders created after a given timestamp
     * This endpoint is accessible without authentication as it only returns order counts
     */
    public function checkNewOrders(Request $request): JsonResponse
    {
        // Allow access without authentication - this is a read-only endpoint
        $lastChecked = $request->input('last_checked');
        
        if ($lastChecked) {
            try {
                $lastCheckedTime = \Carbon\Carbon::parse($lastChecked);
            } catch (\Exception $e) {
                // Invalid date, use current time
                $lastCheckedTime = now();
            }
        } else {
            // If no last checked time provided, don't check old orders
            // Return current time so client can set it as baseline
            return response()->json([
                'has_new_orders' => false,
                'count' => 0,
                'orders' => [],
                'current_time' => now()->toIso8601String(),
            ]);
        }
        
        // Find orders that are "received" (processed with status_id) 
        // and were updated/created after the last checked time
        // We check both created_at and status_updated_at to catch orders that were just confirmed
        $newOrders = Order::where(function($query) use ($lastCheckedTime) {
                $query->where('created_at', '>', $lastCheckedTime)
                      ->orWhere('status_updated_at', '>', $lastCheckedTime);
            })
            ->where('processed', 1) // Order must be processed (payment confirmed)
            ->whereNotNull('status_id') // Order must have a status (not incomplete)
            ->orderBy('status_updated_at', 'desc') // Order by status update time (when it became "received")
            ->orderBy('created_at', 'desc') // Fallback to created_at
            ->get();
        
        $hasNewOrders = $newOrders->count() > 0;
        
        return response()->json([
            'has_new_orders' => $hasNewOrders,
            'count' => $newOrders->count(),
            'orders' => $newOrders->map(function ($order) {
                return [
                    'id' => $order->order_id,
                    'number' => $order->order_id, // Use order_id as number (order_number is an accessor)
                    'created_at' => $order->created_at->toIso8601String(),
                    'status_updated_at' => $order->status_updated_at ? $order->status_updated_at->toIso8601String() : $order->created_at->toIso8601String(),
                    'total' => $order->order_total ?? 0, // order_total is the actual database column
                ];
            }),
            'current_time' => now()->toIso8601String(),
        ]);
    }
}

