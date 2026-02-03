<div class="mt-3">
    <label for="simple-address-input" class="form-label">
        <i class="fas fa-location-dot me-2"></i>
        @lang('igniter.cart::default.checkout.label_delivery_address') <small class="text-muted">(@lang('igniter.orange::default.text_optional'))</small>
    </label>
    <div class="input-group">
        <input
            type="text"
            id="simple-address-input"
            wire:model="fields.address_1"
            name="address_1"
            class="form-control"
            placeholder="@lang('igniter.orange::default.text_enter_delivery_address')"
            autocomplete="off"
        />
        <button
            type="button"
            class="btn btn-outline-secondary"
            data-bs-toggle="modal"
            data-bs-target="#mapsPickerModal"
            id="open-maps-picker-btn"
        >
            <i class="fas fa-map-marker-alt me-1"></i>
            @lang('igniter.orange::default.button_select_on_map')
        </button>
    </div>
    <x-igniter-orange::forms.error
        field="delivery_address"
        id="delivery-address-feedback"
        class="text-danger"
    />
</div>

