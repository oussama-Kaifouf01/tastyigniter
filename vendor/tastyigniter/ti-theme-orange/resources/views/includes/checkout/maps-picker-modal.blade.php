<div
    class="modal fade"
    id="mapsPickerModal"
    tabindex="-1"
    aria-labelledby="mapsPickerModalLabel"
    aria-hidden="true"
>
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="mapsPickerModalLabel">
                    <i class="fas fa-map-marker-alt me-2"></i>
                    @lang('igniter.orange::default.text_select_location_on_map')
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0">
                <div id="maps-picker-container" style="height: 500px; width: 100%; position: relative;">
                    <div id="maps-picker-map" style="height: 100%; width: 100%;"></div>
                    <div class="position-absolute top-0 start-0 m-3 bg-white rounded p-2 shadow-sm">
                        <small class="text-muted">
                            <i class="fas fa-info-circle me-1"></i>
                            @lang('igniter.orange::default.text_click_map_to_select')
                        </small>
                    </div>
                </div>
                <div class="p-3 border-top">
                    <div class="mb-2">
                        <strong>@lang('igniter.orange::default.text_selected_coordinates'):</strong>
                        <span id="selected-coordinates" class="text-muted">-</span>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    @lang('igniter.orange::default.button_cancel')
                </button>
                <button type="button" class="btn btn-primary" id="confirm-location-btn" disabled>
                    <i class="fas fa-check me-1"></i>
                    @lang('igniter.orange::default.button_confirm')
                </button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
(function() {
    let map;
    let marker;
    let selectedLat = null;
    let selectedLng = null;
    let mapInitialized = false;
    
    // Wait for Google Maps API to be available
    function initMapsPicker() {
        const modalEl = document.getElementById('mapsPickerModal');
        if (!modalEl) return;
        
        const mapEl = document.getElementById('maps-picker-map');
        if (!mapEl || mapInitialized) return; // Already initialized
        
        // Get default location (center of map) - use restaurant location or default
        const defaultLat = 34.0378; // Default to Fes, Morocco
        const defaultLng = -4.9875;
        
        // Initialize map
        map = new google.maps.Map(mapEl, {
            center: { lat: defaultLat, lng: defaultLng },
            zoom: 13,
            mapTypeControl: true,
            streetViewControl: true,
            fullscreenControl: true,
        });
        
        // Add click listener to map
        map.addListener('click', function(event) {
            const lat = event.latLng.lat();
            const lng = event.latLng.lng();
            
            selectedLat = lat;
            selectedLng = lng;
            
            // Remove existing marker
            if (marker) {
                marker.setMap(null);
            }
            
            // Add new marker
            marker = new google.maps.Marker({
                position: { lat: lat, lng: lng },
                map: map,
                draggable: true,
            });
            
            // Update coordinates display
            document.getElementById('selected-coordinates').textContent = 
                lat.toFixed(6) + ', ' + lng.toFixed(6);
            
            // Enable confirm button
            document.getElementById('confirm-location-btn').disabled = false;
            
            // Update marker position on drag
            marker.addListener('dragend', function(event) {
                const newLat = event.latLng.lat();
                const newLng = event.latLng.lng();
                selectedLat = newLat;
                selectedLng = newLng;
                document.getElementById('selected-coordinates').textContent = 
                    newLat.toFixed(6) + ', ' + newLng.toFixed(6);
            });
        });
        
        // Try to get user's current location
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(
                function(position) {
                    const userLat = position.coords.latitude;
                    const userLng = position.coords.longitude;
                    map.setCenter({ lat: userLat, lng: userLng });
                    map.setZoom(15);
                },
                function() {
                    // Geolocation failed, use default
                }
            );
        }
        
        mapInitialized = true;
    }
    
    // Initialize when modal is shown
    const modalEl = document.getElementById('mapsPickerModal');
    if (modalEl) {
        modalEl.addEventListener('shown.bs.modal', function() {
            // Wait a bit for modal animation
            setTimeout(function() {
                if (typeof google !== 'undefined' && typeof google.maps !== 'undefined') {
                    initMapsPicker();
                } else {
                    // Load Google Maps API if not already loaded
                    const script = document.createElement('script');
                    script.src = 'https://maps.googleapis.com/maps/api/js?key=' + 
                        (window.googleMapsApiKey || '') + '&callback=initMapsPickerCallback';
                    script.async = true;
                    script.defer = true;
                    window.initMapsPickerCallback = initMapsPicker;
                    document.head.appendChild(script);
                }
            }, 300);
        });
    }
    
    // Handle confirm button click
    const confirmBtn = document.getElementById('confirm-location-btn');
    if (confirmBtn) {
        confirmBtn.addEventListener('click', function() {
            if (selectedLat !== null && selectedLng !== null) {
                // Format as Google Maps link
                const mapsLink = 'https://www.google.com/maps?q=' + selectedLat + ',' + selectedLng;
                
                // Update the address input field
                const addressInput = document.getElementById('simple-address-input');
                if (addressInput) {
                    addressInput.value = mapsLink;
                    // Trigger Livewire update if using wire:model
                    if (window.Livewire) {
                        addressInput.dispatchEvent(new Event('input', { bubbles: true }));
                    }
                }
                
                // Close modal
                const modal = bootstrap.Modal.getInstance(document.getElementById('mapsPickerModal'));
                if (modal) {
                    modal.hide();
                }
            }
        });
    }
    
    // Reset when modal is hidden
    if (modalEl) {
        modalEl.addEventListener('hidden.bs.modal', function() {
            selectedLat = null;
            selectedLng = null;
            if (document.getElementById('selected-coordinates')) {
                document.getElementById('selected-coordinates').textContent = '-';
            }
            if (document.getElementById('confirm-location-btn')) {
                document.getElementById('confirm-location-btn').disabled = true;
            }
        });
    }
})();
</script>
@endpush

