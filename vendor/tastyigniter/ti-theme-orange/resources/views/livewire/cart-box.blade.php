<div>
    <div id="cart-box" class="module-box bg-white border shadow-sm rounded-3 p-3">
        <div id="cart-items">
            @if ($cart->count())
                <h5 class="mb-4">@lang('igniter.cart::default.text_basket')</h5>
                @include('igniter-orange::includes.cartbox.items')
            @else
                <div class="p-3 text-center">
                    <i class="fa fa-basket-shopping fa-3x opacity-25 mb-3"></i>
                    <p class="text-center mb-0">@lang('igniter.cart::default.text_no_cart_items')</p>
                </div>
            @endif
        </div>

        @includeWhen($cart->count(), 'igniter-orange::includes.cartbox.coupon-form')

        @includeWhen($cart->count(), 'igniter-orange::includes.cartbox.totals')

        <div id="cart-buttons" class="mt-3">
            @if($minOrderTotal = $location->minimumOrderTotal())
                <p class="text-muted text-center mb-3">
                    @lang('igniter.local::default.text_min_total'): {{ currency_format($minOrderTotal) }}
                </p>
            @endif
            @include('igniter-orange::includes.cartbox.buttons')
            @teleport('body')
            @include('igniter-orange::includes.cartbox.buttons-mobile')
            @endteleport
        </div>
    </div>
    <style>
        #cart-box {
            background-color: #fff;
            border: 1px solid #e0e0e0;
            border-radius: 1rem;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.05);
            transition: all 0.2s ease;
        }

        #cart-box h5 {
            font-size: 1.3rem;
            font-weight: 700;
            color: #111;
            margin-bottom: 1.5rem;
            border-bottom: 1px solid #f2f2f2;
            padding-bottom: 0.5rem;
        }

        #cart-items .text-center {
            color: #999;
            font-size: 0.95rem;
        }

        #cart-items i.fa-basket-shopping {
            font-size: 2.8rem;
            color: #ccc;
            margin-bottom: 0.5rem;
        }

        #cart-buttons {
            border-top: 1px solid #f4f4f4;
            padding-top: 1.25rem;
            margin-top: 1.5rem;
        }

        #cart-buttons p {
            font-size: 0.9rem;
            color: #666;
        }

        /* Smooth spacing for inner includes */
        .module-box .coupon-form,
        .module-box .totals-section,
        .module-box .cart-buttons {
            margin-top: 1.25rem;
        }

        @media (max-width: 768px) {
            #cart-box {
                padding: 1.25rem !important;
                border-radius: 0.75rem;
            }
        }
    </style>

</div>