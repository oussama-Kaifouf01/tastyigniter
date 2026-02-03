<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderStreamController extends Controller
{
    /**
     * Stream new orders using Server-Sent Events (SSE)
     * This endpoint keeps the connection open and sends events when new orders are received
     */
    public function stream(Request $request): StreamedResponse
    {
        return response()->stream(function () use ($request) {
            // Set up SSE headers
            header('Content-Type: text/event-stream');
            header('Cache-Control: no-cache');
            header('Connection: keep-alive');
            header('X-Accel-Buffering: no'); // Disable buffering for nginx
            
            // Send initial connection message
            echo "data: " . json_encode(['type' => 'connected', 'message' => 'Connection established']) . "\n\n";
            
            if (ob_get_level() > 0) {
                ob_flush();
            }
            flush();
            
            // Keep connection alive with heartbeat
            $heartbeatInterval = 30; // Send heartbeat every 30 seconds
            $lastHeartbeat = time();
            
            // Listen for Redis pub/sub events (we'll use a simple polling approach with Redis)
            $lastChecked = time();
            $processedOrders = []; // Track already sent orders
            
            while (true) {
                // Check if client disconnected
                if (connection_aborted()) {
                    break;
                }
                
                // Send heartbeat to keep connection alive
                if (time() - $lastHeartbeat >= $heartbeatInterval) {
                    echo ": heartbeat\n\n";
                    if (ob_get_level() > 0) {
                        ob_flush();
                    }
                    flush();
                    $lastHeartbeat = time();
                }
                
                // Check for new orders every 1 second
                if (time() - $lastChecked >= 1) {
                    $newOrders = $this->checkNewOrders($lastChecked, $processedOrders);
                    
                    foreach ($newOrders as $order) {
                        $processedOrders[] = $order['id'];
                        echo "data: " . json_encode([
                            'type' => 'new_order',
                            'order' => $order
                        ]) . "\n\n";
                        
                        if (ob_get_level() > 0) {
                            ob_flush();
                        }
                        flush();
                    }
                    
                    $lastChecked = time();
                }
                
                // Small sleep to prevent CPU overload
                usleep(500000); // 0.5 seconds
            }
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache',
            'Connection' => 'keep-alive',
            'X-Accel-Buffering' => 'no',
        ]);
    }
    
    /**
     * Check for new orders since last check
     */
    private function checkNewOrders(int $sinceTimestamp, array $processedOrders): array
    {
        $sinceTime = \Carbon\Carbon::createFromTimestamp($sinceTimestamp - 5); // Subtract 5 seconds to catch orders that were just created
        
        $newOrders = \Igniter\Cart\Models\Order::where(function($query) use ($sinceTime) {
                $query->where('created_at', '>', $sinceTime)
                      ->orWhere('status_updated_at', '>', $sinceTime);
            })
            ->where('processed', 1)
            ->whereNotNull('status_id')
            ->whereNotIn('order_id', $processedOrders)
            ->orderBy('status_updated_at', 'desc')
            ->orderBy('created_at', 'desc')
            ->limit(10) // Limit to prevent sending too many at once
            ->get();
        
        return $newOrders->map(function ($order) {
            return [
                'id' => $order->order_id,
                'number' => $order->order_id,
                'created_at' => $order->created_at->toIso8601String(),
                'status_updated_at' => $order->status_updated_at ? $order->status_updated_at->toIso8601String() : $order->created_at->toIso8601String(),
                'total' => $order->order_total ?? 0,
            ];
        })->toArray();
    }
}

