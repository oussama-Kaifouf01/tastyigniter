# Delivery Flow Analysis - Checkout Page

## Overview
This document explains how the delivery functionality works in the TastyIgniter checkout page (`/checkout`).

---

## 1. Order Type Selection (Fulfillment)

### Component: `Fulfillment` Component
**Location**: `vendor/tastyigniter/ti-theme-orange/src/View/Components/Fulfillment.php`

- Displays the current order type (Delivery/Collection) and timing information
- Shows a "Change" link that opens a modal (`#fulfillmentModal`) to switch between order types
- The active order type is retrieved via `Location::getOrderType()`

### Display Logic
- Shows order type label (e.g., "Delivery" or "Collection")
- Displays timing: ASAP lead time, scheduled time, or closed status
- Only visible on checkout page when order type is Delivery

---

## 2. Delivery Address Preparation

### Method: `prepareDeliveryAddress()`
**Location**: `vendor/tastyigniter/ti-theme-orange/src/Livewire/Checkout.php` (lines 438-455)

**When Called:**
- During component `mount()` (initial load)
- Before validation in `onValidate()`
- Before confirmation in `onConfirm()`

**Functionality:**
```php
protected function prepareDeliveryAddress(): void
{
    if (!$this->getOrder()->isDeliveryType()) {
        return; // Skip if not delivery order
    }

    $userPosition = Location::userPosition();
    
    if ($userPosition && $userPosition->isValid()) {
        $this->fields['address_1'] = session('searchQuery') ?? session()->get('location.searchQuery');
        $this->fields['city'] = $userPosition->getSubLocality();
        $this->fields['state'] = $userPosition->getLocality();
        $this->fields['postcode'] = $userPosition->getPostalCode();
    }
}
```

**Key Points:**
- Only runs if order type is Delivery (`isDeliveryType()` returns true)
- Populates address fields from geolocation data stored in session
- Uses `Location::userPosition()` to get the user's geocoded position
- Address fields are pre-filled from the search query stored in session

---

## 3. Delivery Address Display

### Template: `delivery-address.blade.php`
**Location**: `vendor/tastyigniter/ti-theme-orange/resources/views/includes/checkout/delivery-address.blade.php`

**When Shown:**
- Only displayed when `$order->isDeliveryType()` is true (see `one-step-form.blade.php` line 13)

**Display:**
- Shows formatted delivery address using `format_address()` helper
- Displays address fields: `address_1`, `city`, `state`, `postcode`
- Shows error message if validation fails (field: `delivery_address`)

---

## 4. Address Validation

### Method: `validateDeliveryAddress()`
**Location**: `vendor/tastyigniter/ti-ext-cart/src/Classes/OrderManager.php` (lines 148-183)

**When Called:**
- During checkout validation in `Checkout::validateCheckout()` (line 387)
- Only validates if order is delivery type AND address validation is not skipped

**Validation Logic:**

1. **Geocoding**: 
   - Uses `Geocoder::geocode()` to convert address string to geocoded location
   - Address components used: `address_1`, `address_2`, `city`, `state`, `postcode`, `country`

2. **Street Address Check**:
   - Ensures geocoded result has both street number and street name
   - Throws error if missing: `alert_missing_street_address`

3. **Coverage Area Check**:
   - Updates user position: `$this->location->updateUserPosition($userLocation)`
   - Searches for delivery area: `$this->location->current()->searchDeliveryArea($coordinates)`
   - Must find a `LocationArea` instance, otherwise throws: `error_covered_area`

4. **Area Change Detection**:
   - If found area differs from current area, updates covered area
   - Throws error to notify user: `alert_delivery_area_changed`

**Special Case - Google Maps Link Skip:**
- If `address_1` contains a Google Maps link with coordinates (regex: `/https?:\/\/www\.google\.com\/maps\?q=([-0-9.]+),([-0-9.]+)/`), validation is skipped
- This allows direct coordinate-based addresses to bypass validation

---

## 5. Order Saving Process

### Method: `saveOrder()`
**Location**: `vendor/tastyigniter/ti-ext-cart/src/Classes/OrderManager.php` (lines 190-245)

**Flow:**

1. **Customer Creation/Lookup**:
   - Gets authenticated customer or creates guest customer if needed
   - Guest customers are created with temporary email and flagged as `is_guest`

2. **Address Creation** (lines 210-230):
   ```php
   if (array_key_exists('address_1', $data)) {
       $address = [
           'customer_id' => $customer->getKey(),
           'address_1' => session('searchQuery') ?? session()->get('location.searchQuery'),
           'address_2' => array_pull($data, 'address_2'),
           'city' => $data['city'] ?? 'Fes',
           'state' => $data['state'] ?? 'Fes - Meknes',
           'postcode' => $data['postcode'] ?? '30000',
           'country_id' => $data['country_id'] ?? 144,
       ];
       
       $addressId = Address::createOrUpdateFromRequest($address)->getKey();
       
       // Update customer's default address if changed
       if ($customer->address_id != $addressId) {
           $customer->address_id = $addressId;
           $customer->saveQuietly();
       }
       
       $data['address_id'] = $addressId;
   }
   ```

3. **Order Finalization**:
   - Sets `customer_id` on order
   - Fills order with form data
   - Applies required attributes (location, order type, totals, etc.)
   - Adds order menus and totals from cart

**Key Points:**
- Address is saved from session `searchQuery` (not directly from form)
- Default values used if city/state/postcode missing (Fes, Fes - Meknes, 30000, country_id 144)
- Customer's default address is updated if a new address is created

---

## 6. Checkout Security Validation

### Method: `checkCheckoutSecurity()`
**Location**: `vendor/tastyigniter/ti-theme-orange/src/Livewire/Checkout.php` (lines 331-361)

**Validations Performed:**

1. **Cart Contents**: `$this->cartManager->validateContents()`
2. **Customer**: `$this->orderManager->validateCustomer(Auth::getUser())`
3. **Location**: `$this->cartManager->validateLocation()`
4. **Order Time**: `$this->cartManager->validateOrderTime()`
5. **Minimum Order Total**: Checks if cart total meets location's minimum
6. **Delivery Charge Availability**: 
   ```php
   if ($this->cartManager->deliveryChargeIsUnavailable()) {
       return true; // Redirects away from checkout
   }
   ```

If delivery charge is unavailable, user is redirected away from checkout.

---

## 7. Checkout Flow - Confirmation

### Method: `onConfirm()`
**Location**: `vendor/tastyigniter/ti-theme-orange/src/Livewire/Checkout.php` (lines 239-283)

**Sequence:**

1. **Security Check**: Validates checkout security
2. **Order Status Check**: Ensures order is not already processed
3. **Delivery Address Preparation**: Calls `prepareDeliveryAddress()`
4. **Validation**: Calls `validateCheckout()` which includes:
   - Form field validation
   - Delivery address validation (if delivery type)
   - Payment validation
5. **Order Saving**: 
   - Uses lock mechanism to prevent duplicate processing: `EnsureUniqueProcess::attemptWithLock()`
   - Saves order via `$this->orderManager->saveOrder($order, $data)`
6. **Payment Processing**:
   - If two-page checkout, redirects to payment step
   - Otherwise processes payment immediately
   - If no payment needed (order_total <= 0), marks as processed

---

## 8. JavaScript Handling

### File: `checkout.js`
**Location**: `vendor/tastyigniter/ti-theme-orange/resources/js/checkout.js`

**Key Events:**
- `checkout::validate`: Dispatched when form validation is needed
- `checkout::validated`: Listened to, triggers `completeCheckout()`
- `checkout::confirm`: Dispatched to finalize checkout
- `checkout::choose-payment`: Handles payment method selection

**Flow:**
1. Form submission triggers validation
2. If payment method requires pre-validation, validates first
3. After validation succeeds, dispatches `checkout::confirm`
4. Livewire handles the confirmation server-side

---

## Summary Flow Diagram

```
User on /checkout page
    ↓
1. Checkout Component Mounts
    - prepareDeliveryAddress() fills fields from session
    - Delivery address displayed if order type = Delivery
    ↓
2. User Clicks "Confirm"
    - JavaScript dispatches checkout::validate
    - validateCheckout() runs:
        * Form field validation
        * Delivery address validation (geocoding + coverage check)
    ↓
3. checkout::validated event
    - JavaScript dispatches checkout::confirm
    ↓
4. onConfirm() runs
    - prepareDeliveryAddress() (refresh from session)
    - validateCheckout() (final check)
    - saveOrder():
        * Create/find customer
        * Create/update address from session searchQuery
        * Save order with address_id
    ↓
5. Payment Processing
    - Process payment or redirect to payment step
    - Mark order as processed
    ↓
6. Redirect to Success Page
```

---

## Key Files Reference

1. **Checkout Component**: `vendor/tastyigniter/ti-theme-orange/src/Livewire/Checkout.php`
2. **OrderManager**: `vendor/tastyigniter/ti-ext-cart/src/Classes/OrderManager.php`
3. **Checkout Template**: `vendor/tastyigniter/ti-theme-orange/resources/views/livewire/checkout.blade.php`
4. **One-Step Form**: `vendor/tastyigniter/ti-theme-orange/resources/views/includes/checkout/one-step-form.blade.php`
5. **Delivery Address Template**: `vendor/tastyigniter/ti-theme-orange/resources/views/includes/checkout/delivery-address.blade.php`
6. **Fulfillment Component**: `vendor/tastyigniter/ti-theme-orange/src/View/Components/Fulfillment.php`
7. **Checkout JS**: `vendor/tastyigniter/ti-theme-orange/resources/js/checkout.js`

---

## Important Notes

1. **Address Source**: The actual delivery address saved comes from `session('searchQuery')` or `session()->get('location.searchQuery')`, NOT directly from form fields.

2. **Default Values**: If city/state/postcode are missing, defaults are used (Fes, Fes - Meknes, 30000).

3. **Google Maps Skip**: Addresses containing Google Maps coordinate links bypass validation.

4. **Coverage Areas**: Delivery addresses must be within a configured `LocationArea` that matches the restaurant's coverage.

5. **Geocoding Required**: Addresses must geocode successfully and return valid street number and name.

6. **Lock Mechanism**: Order confirmation uses a lock to prevent duplicate processing based on order date, time, and type.

