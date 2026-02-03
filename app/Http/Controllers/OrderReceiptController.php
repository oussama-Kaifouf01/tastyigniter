<?php

namespace App\Http\Controllers;

use Igniter\Cart\Models\Order;
use Illuminate\Http\Request;

class OrderReceiptController extends Controller
{
    /**
     * Display printable receipt for an order
     */
    public function printReceipt(Request $request, $orderId)
    {
        $order = Order::with(['customer', 'location', 'status', 'order_menus.menu', 'address'])
            ->find($orderId);
        
        if (!$order) {
            abort(404, 'Order not found');
        }
        
        return view('orders.receipt', [
            'order' => $order,
        ]);
    }
}

