<style>
    .menu-card-container {
        margin-bottom: 1.5rem;
    }

    .menu-card {
        background-color: #fff;
        padding: 1.25rem;
        border: 1px solid #e5e7eb;
        border-radius: 1rem;
        box-shadow: 0 2px 10px rgba(0,0,0,0.04);
        display: flex;
        gap: 1.25rem;
        transition: box-shadow 0.2s ease;
        position: relative;
        cursor: pointer;
    }

    .menu-card:hover {
        box-shadow: 0 6px 18px rgba(0, 0, 0, 0.08);
    }

    .menu-card.unavailable {
        opacity: 0.6;
        cursor: not-allowed;
    }

    .menu-thumb {
        width: 120px;
        height: 120px;
        border-radius: 0.75rem;
        background-size: cover;
        background-position: center;
        flex-shrink: 0;
    }

    .menu-content {
        flex-grow: 1;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }

    .menu-name {
        font-weight: 700;
        font-size: 1.1rem;
        margin-bottom: 0.25rem;
    }

    .menu-desc {
        font-size: 0.9rem;
        color: #666;
        margin-bottom: 0.5rem;
    }

    .menu-price-line {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.75rem;
        font-size: 0.85rem;
    }

    .menu-price-line s {
        color: #aaa;
    }

    .menu-price-line .text-dark {
        font-weight: 600;
        font-size: 1rem;
    }

    .menu-badge {
        font-size: 0.75rem;
        color: #f59e0b;
    }

    .menu-clock {
        display: flex;
        align-items: center;
        color: #e3342f;
        font-size: 0.8rem;
        gap: 0.25rem;
    }

    .menu-ingredients {
        font-size: 0.75rem;
        color: #888;
        margin-top: 0.5rem;
    }

    .menu-action-btn-circle {
        width: 36px;
        height: 36px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background-color: #f0f0f0;
        border: none;
        border-radius: 8px;
        box-shadow: 0 1px 2px rgba(0,0,0,0.05);
        transition: background 0.2s ease;
        cursor: pointer;
        position: absolute;
        top: 1rem;
        right: 1rem;
    }

    .menu-action-btn-circle:hover {
        background-color: #e5e5e5;
    }

    .menu-action-btn-circle i {
        font-size: 1rem;
        color: #333;
    }
</style>

<div
    id="menu{{ $menuItemData->id }}"
    class="menu-card-container"
>
    <div
        class="menu-card {{ !$menuItemData->mealtimeIsAvailable() ? 'unavailable' : '' }}"
        @if($menuItemData->mealtimeIsAvailable())
            @if($menuItemData->hasOptions())
                data-toggle="orange-modal"
                data-component="igniter-orange::cart-item-modal"
                data-arguments='{"menuId": {{ $menuItemData->id }}}'
            @else
                wire:click="$dispatch('cart-box:add-item', {menuId: {{ $menuItemData->id }}, quantity: {{ $menuItemData->minimumQuantity }}})"
                data-control="menu-item"
            @endif
        @endif
    >
        {{-- Add button --}}
        @unless($showThumb)
            <button type="button" class="menu-action-btn-circle">
                <i @class([
                    'fa fa-plus' => $menuItemData->mealtimeIsAvailable(),
                    'far fa-clock' => !$menuItemData->mealtimeIsAvailable()
                ]) wire:loading.class="fa-spinner fa-spin"></i>
            </button>
        @endunless

        {{-- Thumbnail --}}
        @if (!$showThumb)
            <div
                class="menu-thumb"
                style="background-image: url('{{ $menuItemData->getThumb() }}');"
            ></div>
        @endif

        {{-- Content --}}
        <div class="menu-content">
            <div>
                <h6 class="menu-name">{{ $menuItemData->name }}</h6>
                <p class="menu-desc">{!! $menuItemData->description !!}</p>

                {{-- Pricing --}}
                <div class="menu-price-line">
                    @if ($menuItemData->specialIsActive())
                        <s>{!! currency_format($menuItemData->priceBeforeSpecial) !!}</s>
                    @endif
                    <span class="text-dark">
                        {!! $menuItemData->price() > 0 ? currency_format($menuItemData->price()) : lang('igniter::main.text_free') !!}
                    </span>

                    @if ($menuItemData->specialIsActive() && $menuItemData->specialDaysRemaining())
                        <span class="menu-badge">
                            {!! sprintf(lang('igniter.local::default.text_end_elapsed'), $menuItemData->specialDaysRemaining()) !!}
                        </span>
                    @endif

                    @if (!$menuItemData->mealtimeIsAvailable())
                        <span class="menu-clock">
                            <i class="far fa-clock"></i>
                            <small>{{ $menuItemData->mealtimeTitles() }}</small>
                        </span>
                    @endif
                </div>
            </div>

            {{-- Ingredients --}}
            <div class="menu-ingredients">
                @includeWhen($menuItemData->hasIngredients(), 'igniter-orange::includes.menu.ingredients', [
                    'ingredients' => $menuItemData->ingredients()
                ])
            </div>
        </div>
    </div>
</div>
