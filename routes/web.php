<?php

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

//Route::get('/', function () {
//    return view('welcome');
//});

// Order alarm endpoint - accessible from admin pages (no auth required for read-only check)
// Using different path to avoid TastyIgniter API authentication middleware
Route::get('/orders/check-new-orders', [App\Http\Controllers\OrderAlarmController::class, 'checkNewOrders'])->middleware('web');

// Server-Sent Events stream for real-time order notifications
Route::get('/orders/stream', [App\Http\Controllers\OrderStreamController::class, 'stream'])->middleware('web');

// Get order details for dynamic list insertion
Route::get('/orders/{orderId}/detail', [App\Http\Controllers\OrderDetailController::class, 'getOrderDetail'])->middleware('web');

// Print order receipt
Route::get('/orders/{orderId}/receipt', [App\Http\Controllers\OrderReceiptController::class, 'printReceipt'])->middleware('web')->name('orders.receipt');
