@php
    $locationIsClosed = (!$cart->count() || $this->locationIsClosed() || $this->hasMinimumOrder());
@endphp

<button
    @class([
        'checkout-btn',
        'disabled btn-secondary' => $locationIsClosed,
    ])
    wire:loading.class="disabled"
    wire:click="onProceedToCheckout({{ $this->getLocationId() }})"
>
    {{ $this->buttonLabel($checkout ?? null) }}
</button>


<style>
    .checkout-btn {
        width: 100%;
        background-color: #111;
        color: #fff;
        padding: 0.85rem 1.25rem;
        border: none;
        border-radius: 999px;
        font-weight: 600;
        font-size: 1rem;
        text-align: center;
        transition: all 0.2s ease;
        margin-top: 1rem;
    }

    .checkout-btn:hover {
        background-color: #222;
        transform: translateY(-1px);
    }

    .checkout-btn:active {
        transform: scale(0.98);
        background-color: #000;
    }

    .checkout-btn.disabled,
    .checkout-btn:disabled {
        background-color: #e5e5e5 !important;
        color: #aaa !important;
        cursor: not-allowed;
        pointer-events: none;
        transform: none;
    }
</style>
