<div id="cart-coupon" class="py-3 border-top border-bottom">
    <x-igniter-orange::forms.form id="coupon-form" wire:submit="onApplyCoupon">
        <div class="cart-coupon">
            <div class="input-group">
                <input wire:model="couponCode" type="text" class="form-control rounded"
                    placeholder="@lang('igniter.cart::default.text_apply_coupon')" />

                <button type="submit" class="btn btn btn-secondary rounded ms-2"
                    data-replace-loading="fa fa-spinner fa-spin"><i class="fa fa-check"></i></button>
            </div>
        </div>
    </x-igniter-orange::forms.form>

    <style>
        #cart-coupon .form-control {
            font-size: 0.95rem;
            background-color: #fff;
            transition: border-color 0.2s ease;
        }

        #cart-coupon .form-control:focus {
            border-color: #aaa;
            outline: none;
            box-shadow: none;
        }

        #cart-coupon .btn-dark {
            background-color: #111;
            border: none;
            transition: background-color 0.2s ease;
        }

        #cart-coupon .btn-dark:hover {
            background-color: #222;
        }
    </style>
</div>