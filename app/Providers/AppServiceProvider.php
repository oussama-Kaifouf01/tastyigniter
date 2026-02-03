<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Facades\Event;
use Igniter\Cart\Models\Order;
use App\Events\NewOrderReceived;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        // Listen for order save event and broadcast when order is received (processed with status)
        Event::listen('igniter.checkout.afterSaveOrder', function ($order) {
            if ($order instanceof Order && $order->processed == 1 && $order->status_id !== null) {
                // Order is "received" - broadcast the event
                broadcast(new NewOrderReceived($order))->toOthers();
            }
        });
    }
}
