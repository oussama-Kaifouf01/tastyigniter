<div x-data="OrangeCartItem()" class="modal-dialog" data-control="cart-item"
     data-min-quantity="{{ $minQuantity }}"
     data-price-amount="{{ $price }}">

    <form method="POST" wire:submit="onSave">
        <div class="modal-content border-0 position-relative">

            {{-- Image --}}
            @if ($showThumb)
                <div class="modal-top">
                    <img
                        class="img-fluid"
                        src="{!! $menuItemData->getThumb([
                            'width' => $thumbWidth,
                            'height' => $thumbHeight,
                        ]) !!}"
                        alt="{{ $menuItemData->name }}"
                    />
                </div>
            @endif

            {{-- Close X Button --}}
            <button type="button" class="btn btn-light btn-sm rounded-circle shadow-sm close-x"
                    data-bs-dismiss="modal" aria-label="Close">
                <i class="fa fa-times"></i>
            </button>

            {{-- Title + Description --}}
            <div class="modal-header d-flex justify-content-between align-items-start border-0 pt-3 pb-2 px-4">
                <div>
                    <h4 class="modal-title mb-1 fw-bold">{{ $menuItemData->name }}</h4>
                    @if (strlen($menuItemData->description))
                        <p class="text-muted small mb-0">{!! $menuItemData->description !!}</p>
                    @endif
                </div>
            </div>

            {{-- Body --}}
            <div class="modal-body pt-0 px-4 pb-3">

                <input type="hidden" wire:model="menuId" />
                <input type="hidden" wire:model="rowId" />

                {{-- Options --}}
                <div id="menu-options" class="menu-options" x-ref="item-options">
                    @include('igniter-orange::includes.cartbox.item-options')
                </div>
                <x-igniter-orange::forms.error field="menuOptions" class="text-danger mb-3" />

                {{-- Comment --}}
                <div class="menu-comment mt-3">
                    <textarea wire:model="comment" name="comment" class="form-control"
                              rows="2" placeholder="@lang('igniter.cart::default.label_add_comment')">{{ $cartItem ? $cartItem->comment : null }}</textarea>
                    <x-igniter-orange::forms.error field="comment" class="text-danger" />
                </div>
            </div>

            {{-- Footer --}}
            <div class="modal-footer border-0 pt-0 px-4 pb-4">
                <div class="d-flex flex-column flex-sm-row align-items-stretch gap-3 w-100">

                    {{-- Quantity Control --}}
                    <div class="quantity-control d-flex justify-content-between align-items-center border rounded-pill px-3 py-2">
                        <button x-on:click="decrementQuantity()"
                                class="btn btn-outline-secondary border-0 p-0 rounded-circle"
                                type="button" style="width: 36px; height: 36px;">
                            <i class="fa fa-minus"></i>
                        </button>

                        <input x-model="quantity" type="text" name="quantity"
                               class="form-control border-0 text-center bg-transparent fw-bold"
                               readonly style="max-width: 50px;" />

                        <button x-on:click="incrementQuantity()"
                                class="btn btn-outline-secondary border-0 p-0 rounded-circle"
                                type="button" style="width: 36px; height: 36px;">
                            <i class="fa fa-plus"></i>
                        </button>
                    </div>

                    {{-- Submit --}}
                    <button type="submit" class="btn btn-primary btn-lg w-100 text-white" data-attach-loading>
                        <div class="d-flex justify-content-between align-items-center w-100">
                            <span class="fw-semibold">
                                {!! $cartItem
                                    ? lang('igniter.cart::default.button_update')
                                    : lang('igniter.cart::default.button_add_to_order') !!}
                            </span>
                            <span class="fw-normal fs-6" x-text="total"></span>
                        </div>
                    </button>
                </div>
            </div>
        </div>
    </form>

    {{-- Styles --}}
    <style>
        .modal-content {
            border-radius: 1rem;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
            position: relative;
        }

        .modal-top img {
            width: 100%;
            height: 220px;
            object-fit: cover;
            border-top-left-radius: 1rem;
            border-top-right-radius: 1rem;
        }

        .close-x {
            position: absolute;
            top: 12px;
            right: 12px;
            z-index: 10;
            width: 36px;
            height: 36px;
            display: flex;
            justify-content: center;
            align-items: center;
            color: #333;
            background-color: #f4f4f4;
            transition: background-color 0.2s ease;
        }

        .close-x:hover {
            background-color: #e0e0e0;
            color: #000;
        }

        .close-x i {
            font-size: 1rem;
        }

        .menu-comment textarea {
            font-size: 0.95rem;
            border-radius: 0.75rem;
            padding: 0.75rem 1rem;
            border: 1px solid #ddd;
        }

        .menu-comment textarea:focus {
            border-color: #999;
            outline: none;
        }

        .quantity-control {
            background: #f9f9f9;
            min-width: 130px;
        }

        .quantity-control input {
            font-size: 1.1rem;
        }

        .btn-primary.btn-lg {
            background-color: #111;
            border-radius: 999px;
            padding: 0.85rem 1.25rem;
            font-size: 1rem;
            font-weight: 600;
        }

        .btn-primary.btn-lg:hover {
            background-color: #222;
        }

        .btn-outline-secondary {
            transition: background-color 0.2s ease;
        }

        .btn-outline-secondary:hover {
            background-color: #f0f0f0;
        }

        @media (max-width: 576px) {
            .modal-body, .modal-footer {
                padding-left: 1rem;
                padding-right: 1rem;
            }

            .modal-header {
                padding: 1rem;
            }

            .modal-top img {
                height: 180px;
            }

            .close-x {
                top: 8px;
                right: 8px;
                width: 32px;
                height: 32px;
            }
        }
    </style>
</div>
