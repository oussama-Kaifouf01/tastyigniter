/**
 * Order Alarm System
 * Uses Server-Sent Events (SSE) for real-time order notifications
 */

(function() {
    'use strict';

    // Configuration
    const ALARM_SOUND_URL = '/sounds/alarm.mp3'; // Path to alarm sound file
    const STREAM_URL = '/orders/stream'; // SSE stream endpoint
    
    let eventSource = null;
    let audio = null;
    let audioInitialized = false;
    let hasUserInteracted = false;
    let audioContext = null;
    let audioSource = null;
    let popupVisible = false;

    // Initialize alarm audio
    function initAudio() {
        if (audioInitialized) {
            return;
        }
        
        try {
            audio = new Audio(ALARM_SOUND_URL);
            audio.volume = 1.0;
            audio.loop = true;
            audio.preload = 'auto';
            
            audio.addEventListener('canplaythrough', function() {
                console.log('Audio ready to play');
            });
            
            audio.addEventListener('error', function(e) {
                console.error('Audio error:', e, audio.error);
            });
            
            // Load the audio - handle case where load() doesn't return a promise
            try {
                const loadResult = audio.load();
                if (loadResult && typeof loadResult.catch === 'function') {
                    loadResult.catch(function(error) {
                        console.error('Error loading audio:', error);
                    });
                }
            } catch (loadError) {
                // Some browsers don't support load() or it throws
                console.log('Audio load() not supported or failed, continuing anyway');
            }
            
            audioInitialized = true;
            console.log('Alarm audio initialized:', ALARM_SOUND_URL);
        } catch (e) {
            console.error('Error initializing audio:', e);
            // Mark as initialized anyway to prevent infinite retries
            audioInitialized = true;
            audio = null;
        }
    }
    
    // Enable audio playback (required for autoplay policy)
    function enableAudioPlayback() {
        if (hasUserInteracted) {
            return;
        }
        
        hasUserInteracted = true;
        console.log('User interaction detected, audio playback enabled');
        
        // Initialize Web Audio API context if available (for better MP3 playback)
        try {
            if (typeof AudioContext !== 'undefined' || typeof webkitAudioContext !== 'undefined') {
                audioContext = new (AudioContext || webkitAudioContext)();
                
                // Resume audio context if suspended (some browsers require user interaction)
                if (audioContext.state === 'suspended') {
                    audioContext.resume().then(() => {
                        console.log('AudioContext resumed');
                    });
                }
            }
        } catch (e) {
            console.warn('Web Audio API not available:', e);
        }
    }
    
    // Track beep interval to stop it
    let beepInterval = null;
    
    // Play fallback beep using Web Audio API
    function playFallbackBeep() {
        console.log('Playing fallback beep...');
        
        // Clear any existing beep interval
        if (beepInterval) {
            clearInterval(beepInterval);
            beepInterval = null;
        }
        
        // Ensure AudioContext exists
        if (!audioContext) {
            try {
                if (typeof AudioContext !== 'undefined' || typeof webkitAudioContext !== 'undefined') {
                    audioContext = new (AudioContext || webkitAudioContext)();
                    console.log('AudioContext created for beep');
                }
            } catch (e) {
                console.error('Could not create AudioContext:', e);
                return;
            }
        }
        
        // Try to resume AudioContext if suspended
        if (audioContext.state === 'suspended') {
            audioContext.resume().then(() => {
                console.log('AudioContext resumed for beep');
                startBeepLoop();
            }).catch(e => {
                console.log('Could not resume AudioContext (requires user interaction):', e);
                console.log('Beep cannot play without user interaction - notification/popup shown instead');
                // Don't try to play beep if AudioContext is blocked - it won't work
                // User will see notification/popup instead, and audio will work after they interact
                return;
            });
        } else if (audioContext.state === 'running') {
            startBeepLoop();
        } else {
            console.log('AudioContext state:', audioContext.state, '- cannot play beep');
        }
        
        function startBeepLoop() {
            // Create single beep
            const playSingleBeep = function() {
                try {
                    // Check if AudioContext is still valid
                    if (!audioContext || audioContext.state === 'closed') {
                        console.warn('AudioContext is closed, stopping beep');
                        if (beepInterval) {
                            clearInterval(beepInterval);
                            beepInterval = null;
                        }
                        return;
                    }
                    
                    const oscillator = audioContext.createOscillator();
                    const gainNode = audioContext.createGain();
                    
                    oscillator.connect(gainNode);
                    gainNode.connect(audioContext.destination);
                    
                    oscillator.frequency.value = 800; // 800 Hz tone
                    oscillator.type = 'sine';
                    
                    gainNode.gain.setValueAtTime(0.3, audioContext.currentTime);
                    gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.5);
                    
                    oscillator.start(audioContext.currentTime);
                    oscillator.stop(audioContext.currentTime + 0.5);
                    
                    console.log('Beep played');
                } catch (e) {
                    console.error('Error playing beep:', e);
                }
            };
            
            // Play immediately and repeat every 0.5 seconds
            playSingleBeep();
            beepInterval = setInterval(playSingleBeep, 500);
            
            // Store interval reference
            window.currentBeepInterval = beepInterval;
            console.log('Beep loop started');
        }
    }
    
    // Stop alarm sound
    function stopAlarm() {
        console.log('Stopping alarm sound...');
        
        // Stop beep interval if running
        if (beepInterval) {
            clearInterval(beepInterval);
            beepInterval = null;
            console.log('Beep interval stopped');
        }
        
        if (window.currentBeepInterval) {
            clearInterval(window.currentBeepInterval);
            window.currentBeepInterval = null;
        }
        
        // Stop Web Audio API source if exists
        if (audioSource) {
            try {
                if (typeof audioSource.stop === 'function') {
                    audioSource.stop();
                }
                if (typeof audioSource.disconnect === 'function') {
                    audioSource.disconnect();
                }
                audioSource = null;
                console.log('Web Audio API source stopped');
            } catch (e) {
                console.warn('Error stopping Web Audio API source:', e);
            }
        }
        
        // Stop HTML5 Audio element
        if (audio) {
            try {
                if (typeof audio.pause === 'function') {
                    audio.pause();
                }
                audio.currentTime = 0; // Reset to beginning
                audio.loop = false; // CRITICAL: Disable looping to stop endless loop
                console.log('HTML5 Audio stopped and reset (loop disabled)');
            } catch (e) {
                console.warn('Error stopping HTML5 Audio:', e);
            }
        }
        
        // Clear references
        if (window.currentAlarmAudio) {
            window.currentAlarmAudio = null;
        }
        
        console.log('Alarm sound stopped completely');
    }
    
    // Play alarm sound (loops MP3 file)
    function playAlarm() {
        console.log('Attempting to play alarm sound...');
        console.log('hasUserInteracted:', hasUserInteracted);
        console.log('audio initialized:', audioInitialized);
        
        stopAlarm();
        
        // Ensure audio context is initialized for beep fallback (works without user interaction)
        if (!audioContext) {
            try {
                if (typeof AudioContext !== 'undefined' || typeof webkitAudioContext !== 'undefined') {
                    audioContext = new (AudioContext || webkitAudioContext)();
                    console.log('AudioContext created for beep fallback');
                }
            } catch (e) {
                console.warn('Could not create AudioContext:', e);
            }
        }
        
        // Audio should already be initialized on page load, but check anyway
        if (!audio || !audioInitialized) {
            console.warn('Audio not ready, initializing now...');
            initAudio();
            // Wait a moment and try again, or use beep fallback
            setTimeout(() => {
                if (audio && audioInitialized) {
                    playAlarm(); // Retry playing
                } else {
                    console.warn('Audio still not ready, using beep fallback');
                    playFallbackBeep();
                }
            }, 200);
            return;
        }
        
        // If user hasn't interacted, try MP3 but immediately fallback to beep
        // Beep works even without user interaction in most browsers
        if (!hasUserInteracted) {
            console.log('User has not interacted yet, will try MP3 and fallback to beep');
        }
        
        // Try to play MP3 file first
        if (audio && typeof audio.play === 'function') {
            try {
                audio.currentTime = 0;
                audio.loop = true;
                audio.volume = 1.0;
                
                const playPromise = audio.play();
                if (playPromise !== undefined) {
                    playPromise
                        .then(() => {
                            console.log('Alarm MP3 started playing successfully');
                            window.currentAlarmAudio = audio;
                            hasUserInteracted = true; // Mark as interacted for future
                        })
                        .catch(error => {
                            console.error('Error playing alarm MP3 (autoplay blocked):', error);
                            console.log('MP3 blocked - will show notification/popup instead');
                            console.log('Audio will work after user interacts with the page');
                            // Don't try beep fallback - it will also be blocked without user interaction
                            // Notification and popup will still work, which is better than nothing
                            // Try to enable audio for next time (after user interaction)
                            enableAudioPlayback();
                        });
                } else {
                    // No promise returned - likely blocked
                    console.log('Audio play() did not return promise - notification/popup will show');
                }
            } catch (e) {
                console.error('Error in playAlarm:', e);
                console.log('Notification/popup will show instead - audio requires user interaction');
            }
        } else {
            // Audio element not available
            console.warn('Audio element not available - notification/popup will still work');
        }
    }
    
    // Format currency
    function formatCurrency(amount) {
        return new Intl.NumberFormat('fr-FR', {
            style: 'currency',
            currency: 'MAD',
            minimumFractionDigits: 2
        }).format(amount);
    }
    
    // Format date
    function formatDate(dateString) {
        const date = new Date(dateString);
        return date.toLocaleString('fr-FR', {
            day: '2-digit',
            month: '2-digit',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
    }
    
    // Store pending orders to show when tab becomes visible
    let pendingOrders = [];
    
    // Handle new order - single source of truth for order processing
    function handleNewOrder(order) {
        console.log('handleNewOrder called with order:', order);
        
        // Always play alarm (works in background too)
        playAlarm();
        
        // Show browser notification (works even when tab is hidden)
        if ('Notification' in window && Notification.permission === 'granted') {
            new Notification('Nouvelle commande reçue!', {
                body: 'Commande #' + order.number + ' reçue - Total: ' + formatCurrency(order.total),
                icon: '/favicon.ico',
                tag: 'new-order-' + order.id, // Unique tag per order
                requireInteraction: false,
                badge: '/favicon.ico'
            });
        }
        
        // Show popup only if page is visible (user is looking at it)
        if (!document.hidden) {
            console.log('Page is visible, showing popup');
            showNewOrderPopup([order]);
        } else {
            console.log('Page is hidden, storing order to show when user returns');
            // Store order to show when tab becomes visible
            storePendingOrder(order);
        }
        
        // Always add to list if we're on the orders page
        if (window.location.pathname.includes('/admin/orders') || 
            window.location.pathname.includes('admin/orders')) {
            addOrderToList(order);
        }
    }
    
    // Store pending order to show when tab becomes visible
    function storePendingOrder(order) {
        // Check if order already in pending list
        if (!pendingOrders.find(o => o.id === order.id)) {
            pendingOrders.push(order);
            console.log('Stored pending order:', order.id, 'Total pending:', pendingOrders.length);
        }
    }
    
    // Show pending orders when tab becomes visible
    function showPendingOrders() {
        if (pendingOrders.length > 0 && !document.hidden) {
            console.log('Showing', pendingOrders.length, 'pending order(s)');
            showNewOrderPopup([...pendingOrders]); // Copy array to avoid mutation
            pendingOrders = []; // Clear pending orders
        }
    }
    
    // Show popup with new order details
    function showNewOrderPopup(orders) {
        if (!orders || orders.length === 0) {
            return;
        }
        console.log('showNewOrderPopup called with orders:', orders);
        
        // Remove existing popup if any (allow multiple popups to be replaced)
        const existingPopup = document.getElementById('new-order-popup');
        if (existingPopup) {
            console.log('Removing existing popup');
            existingPopup.remove();
        }
        
        // Reset popupVisible flag before creating new popup
        popupVisible = false;
        
        // Create popup element
        const popup = document.createElement('div');
        popup.id = 'new-order-popup';
        popup.innerHTML = `
            <div class="new-order-popup-overlay"></div>
            <div class="new-order-popup-content">
                <div class="new-order-popup-header">
                    <h3>
                        <i class="fas fa-bell"></i>
                        Nouvelle Commande${orders.length > 1 ? 's' : ''}!
                    </h3>
                </div>
                <div class="new-order-popup-body">
                    ${orders.map(order => `
                        <div class="new-order-item">
                            <strong>Commande #${order.number}</strong>
                            <div class="order-details">
                                <span>Total: ${formatCurrency(order.total)}</span>
                                <span>${formatDate(order.created_at)}</span>
                            </div>
                        </div>
                    `).join('')}
                </div>
                <div class="new-order-popup-footer">
                    <button id="print-receipt-btn" class="btn-print-receipt">
                        <i class="fas fa-print"></i> Imprimer reçu
                    </button>
                    <button id="view-orders-btn" class="btn-view-orders">
                        <i class="fas fa-eye"></i> Voir les commandes
                    </button>
                    <button id="dismiss-popup-btn" class="btn-dismiss">
                        <i class="fas fa-times"></i> Fermer
                    </button>
                </div>
            </div>
        `;
        
        document.body.appendChild(popup);
        popupVisible = true;
        console.log('Popup added to DOM, popupVisible set to true');
        
        // Show popup with animation
        setTimeout(() => {
            popup.classList.add('show');
            console.log('Popup show class added');
        }, 10);
        
        // Handle view orders button - use event delegation to avoid issues with multiple event listeners
        setTimeout(() => {
            const printBtn = document.getElementById('print-receipt-btn');
            const viewBtn = document.getElementById('view-orders-btn');
            const dismissBtn = document.getElementById('dismiss-popup-btn');
            const overlay = popup.querySelector('.new-order-popup-overlay');
            
            if (printBtn) {
                const newPrintBtn = printBtn.cloneNode(true);
                printBtn.parentNode.replaceChild(newPrintBtn, printBtn);
                newPrintBtn.onclick = function() {
                    // Open print receipt page for the first order
                    if (orders && orders.length > 0) {
                        const orderId = orders[0].id;
                        window.open('/orders/' + orderId + '/receipt', '_blank');
                    }
                };
            }
            
            if (viewBtn) {
                // Remove old listeners and add new one
                const newViewBtn = viewBtn.cloneNode(true);
                viewBtn.parentNode.replaceChild(newViewBtn, viewBtn);
                newViewBtn.onclick = function() {
                    stopAlarm();
                    closePopup();
                    window.location.href = '/admin/orders';
                };
            }
            
            if (dismissBtn) {
                // Remove old listeners and add new one
                const newDismissBtn = dismissBtn.cloneNode(true);
                dismissBtn.parentNode.replaceChild(newDismissBtn, dismissBtn);
                newDismissBtn.onclick = function() {
                    closePopup();
                };
            }
            
            if (overlay) {
                overlay.onclick = function() {
                    closePopup();
                };
            }
        }, 50);
    }
    
    // Add order to the orders list dynamically
    function addOrderToList(order) {
        console.log('Adding order to list:', order);
        
        // Fetch full order details
        fetch('/orders/' + order.id + '/detail')
            .then(response => response.json())
            .then(orderData => {
                console.log('Order details fetched:', orderData);
                insertOrderRow(orderData);
            })
            .catch(error => {
                console.error('Error fetching order details:', error);
                // Fallback: try to insert with basic data
                insertOrderRow(order);
            });
    }
    
    // Insert order row into the table/list
    function insertOrderRow(orderData) {
        // Try to find the orders table/list container
        // Look for common table/list selectors
        const table = document.querySelector('table[data-control="table-list"]') ||
                      document.querySelector('.table-responsive table') ||
                      document.querySelector('table.data-list') ||
                      document.querySelector('table tbody')?.closest('table') ||
                      document.querySelector('.orders-list') ||
                      document.querySelector('[data-control="order-list"]');
        
        if (!table) {
            console.warn('Could not find orders table/list, attempting to refresh list');
            // If we can't find the table, try to trigger a Livewire update or refresh
            if (window.Livewire) {
                window.Livewire.emit('refresh');
            }
            return;
        }
        
        // Find tbody or list container
        const tbody = table.querySelector('tbody') || table;
        const firstRow = tbody.querySelector('tr');
        
        if (!firstRow) {
            console.warn('Could not find table row structure');
            return;
        }
        
        // Check if order already exists in the list
        const existingRow = tbody.querySelector(`tr[data-order-id="${orderData.id}"]`);
        if (existingRow) {
            console.log('Order already exists in list, skipping');
            return;
        }
        
        // Clone the first row as a template
        const newRow = firstRow.cloneNode(true);
        newRow.setAttribute('data-order-id', orderData.id);
        newRow.classList.add('new-order-row');
        
        // Update row content with order data
        updateRowContent(newRow, orderData, firstRow);
        
        // Insert at the top of the table
        if (tbody.tagName === 'TBODY') {
            tbody.insertBefore(newRow, tbody.firstChild);
        } else {
            tbody.insertBefore(newRow, tbody.firstElementChild);
        }
        
        // Add highlight animation
        newRow.style.animation = 'highlightNewOrder 2s ease-out';
        setTimeout(() => {
            newRow.classList.remove('new-order-row');
            newRow.style.animation = '';
        }, 2000);
    }
    
    // Update row content with order data
    function updateRowContent(newRow, orderData, templateRow) {
        const cells = newRow.querySelectorAll('td');
        const templateCells = templateRow.querySelectorAll('td');
        
        if (cells.length === 0) {
            console.warn('No cells found in row');
            return;
        }
        
        // Try to match cells by common patterns
        cells.forEach((cell, index) => {
            const templateCell = templateCells[index];
            if (!templateCell) return;
            
            // Look for links to order details
            const link = cell.querySelector('a[href*="orders"]') || cell.querySelector('a');
            if (link) {
                link.href = orderData.view_url || `/admin/orders/${orderData.id}`;
                link.textContent = '#' + (orderData.order_number || orderData.number);
            } else if (cell.querySelector('strong, .text-bold')) {
                // Order number
                const strong = cell.querySelector('strong, .text-bold');
                if (strong) {
                    strong.textContent = '#' + (orderData.order_number || orderData.number);
                }
            }
            
            // Look for date/time cells
            if (cell.textContent.match(/\d{2}\/\d{2}\/\d{4}|\d{2}:\d{2}/)) {
                const date = new Date(orderData.created_at);
                cell.textContent = formatDate(orderData.created_at);
            }
            
            // Look for total/amount cells
            if (cell.textContent.includes('MAD') || cell.textContent.match(/[\d,]+\.?\d*/)) {
                cell.textContent = formatCurrency(orderData.total);
            }
            
            // Look for status cells (badges, labels)
            const badge = cell.querySelector('.badge, .label, [class*="status"]');
            if (badge && orderData.status) {
                badge.textContent = orderData.status;
            }
            
            // Look for customer name
            if (templateCell.textContent && !templateCell.querySelector('a, strong, .badge')) {
                // Might be customer name cell
                if (orderData.customer_name && index === 1) {
                    cell.textContent = orderData.customer_name;
                }
            }
        });
        
        // If it's a more complex structure, try to update common patterns
        // Update any links
        newRow.querySelectorAll('a[href*="orders"]').forEach(link => {
            link.href = orderData.view_url || `/admin/orders/${orderData.id}`;
        });
    }
    
    // Close the popup
    function closePopup() {
        const popup = document.getElementById('new-order-popup');
        if (popup) {
            popup.classList.remove('show');
            setTimeout(() => {
                popup.remove();
                // Always reset popupVisible when popup is removed
                popupVisible = false;
                console.log('Popup closed, popupVisible reset to false');
            }, 300);
        }
        // Stop alarm when popup is closed
        stopAlarm();
        
        // Ensure SSE connection is still active
        if (!eventSource || eventSource.readyState === EventSource.CLOSED) {
            console.log('SSE connection closed, restarting...');
            startStreaming();
        }
    }
    
    // Request notification permission
    function requestNotificationPermission() {
        if ('Notification' in window && Notification.permission === 'default') {
            Notification.requestPermission().then(function(permission) {
                if (permission === 'granted') {
                    console.log('Notification permission granted');
                }
            });
        }
    }
    
    // Start SSE stream
    function startStreaming() {
        // Close existing connection if any
        if (eventSource) {
            eventSource.close();
            eventSource = null;
        }
        
        console.log('Starting SSE stream connection to:', STREAM_URL);
        
        eventSource = new EventSource(STREAM_URL);
        
        eventSource.onopen = function() {
            console.log('SSE connection opened');
        };
        
        eventSource.onmessage = function(event) {
            try {
                const data = JSON.parse(event.data);
                console.log('SSE message received:', data);
                
                if (data.type === 'connected') {
                    console.log('SSE connection established:', data.message);
                } else if (data.type === 'new_order' && data.order) {
                    console.log('New order received via SSE:', data.order);
                    console.log('Page visible:', !document.hidden);
                    
                    // Handle new order - this is the single source of truth
                    handleNewOrder(data.order);
                }
            } catch (e) {
                console.error('Error parsing SSE message:', e, event.data);
            }
        };
        
        eventSource.onerror = function(event) {
            console.error('SSE connection error:', event);
            
            // Reconnect after a delay if connection was closed
            if (eventSource.readyState === EventSource.CLOSED) {
                console.log('SSE connection closed, will attempt to reconnect in 3 seconds');
                setTimeout(() => {
                    if (!eventSource || eventSource.readyState === EventSource.CLOSED) {
                        startStreaming();
                    }
                }, 3000);
            }
        };
    }
    
    // Enable audio on any user interaction
    function setupUserInteraction() {
        const enableAudio = function() {
            if (!hasUserInteracted) {
                console.log('User interaction detected, enabling audio...');
                enableAudioPlayback();
                
                // If there's a pending order that tried to play alarm, retry now
                if (window.pendingAlarmOrder) {
                    console.log('Retrying alarm playback after user interaction');
                    setTimeout(() => {
                        playAlarm();
                        window.pendingAlarmOrder = null;
                    }, 200);
                }
            }
        };
        
        // Listen for multiple interaction types - use 'once: false' initially to catch early interactions
        ['click', 'touchstart', 'keydown', 'mousedown'].forEach(eventType => {
            document.addEventListener(eventType, enableAudio, { passive: true });
        });
    }
    
    // Initialize alarm system
    function initializeAlarmSystem() {
        if (window.orderAlarmInitialized) {
            console.log('Order alarm system already initialized');
            if (!eventSource || eventSource.readyState === EventSource.CLOSED) {
                startStreaming();
            }
            return;
        }
        
        window.orderAlarmInitialized = true;
        
        // Initialize audio FIRST - load it immediately so it's ready when needed
        console.log('Initializing audio on page load...');
        initAudio();
        
        // Wait a bit for audio to load, then continue with other initialization
        setTimeout(() => {
            setupUserInteraction();
            requestNotificationPermission();
            startStreaming();
            console.log('Order alarm system initialized with SSE');
        }, 100);
    }
    
    // Initialize when DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initializeAlarmSystem);
    } else {
        initializeAlarmSystem();
    }
    
    // Also initialize if page was loaded via AJAX/Livewire
    document.addEventListener('livewire:load', initializeAlarmSystem);
    document.addEventListener('livewire:update', function() {
        if (!eventSource || eventSource.readyState === EventSource.CLOSED) {
            startStreaming();
        }
    });
    
    // Handle browser back/forward navigation
    window.addEventListener('popstate', function() {
        setTimeout(function() {
            if (!eventSource || eventSource.readyState === EventSource.CLOSED) {
                startStreaming();
            }
        }, 100);
    });
    
    // Handle page visibility changes
    document.addEventListener('visibilitychange', function() {
        if (document.hidden) {
            console.log('Page hidden, keeping SSE connection alive');
            // Don't stop alarm or popup when hidden - let them continue
        } else {
            console.log('Page visible, ensuring SSE connection is active');
            if (!eventSource || eventSource.readyState === EventSource.CLOSED) {
                startStreaming();
            }
            // Show any pending orders that arrived while tab was hidden
            showPendingOrders();
        }
    });
    
    // Also check when window gains focus
    window.addEventListener('focus', function() {
        console.log('Window focused, ensuring SSE connection is active');
        if (!eventSource || eventSource.readyState === EventSource.CLOSED) {
            startStreaming();
        }
        // Show pending orders when window gains focus
        if (!document.hidden) {
            showPendingOrders();
        }
    });
    
    // Cleanup on page unload
    window.addEventListener('beforeunload', function() {
        if (eventSource) {
            eventSource.close();
        }
        stopAlarm();
    });
    
    // Export functions for manual control
    window.OrderAlarm = {
        start: startStreaming,
        stop: function() {
            if (eventSource) {
                eventSource.close();
            }
        },
        playAlarm: playAlarm,
        stopAlarm: stopAlarm,
        closePopup: closePopup
    };
    
    // Add CSS for popup and animations
    if (!document.getElementById('order-alarm-styles')) {
        const style = document.createElement('style');
        style.id = 'order-alarm-styles';
        style.textContent = `
            #new-order-popup {
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                z-index: 999999;
                display: flex;
                align-items: center;
                justify-content: center;
                opacity: 0;
                visibility: hidden;
                transition: opacity 0.3s ease, visibility 0.3s ease;
            }
            
            #new-order-popup.show {
                opacity: 1;
                visibility: visible;
            }
            
            .new-order-popup-overlay {
                position: absolute;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background-color: rgba(0, 0, 0, 0.7);
                backdrop-filter: blur(3px);
            }
            
            .new-order-popup-content {
                position: relative;
                background: white;
                border-radius: 12px;
                box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
                max-width: 500px;
                width: 90%;
                max-height: 80vh;
                overflow: hidden;
                transform: scale(0.9) translateY(-20px);
                transition: transform 0.3s ease;
            }
            
            #new-order-popup.show .new-order-popup-content {
                transform: scale(1) translateY(0);
            }
            
            .new-order-popup-header {
                background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
                color: white;
                padding: 20px;
                text-align: center;
            }
            
            .new-order-popup-header h3 {
                margin: 0;
                font-size: 24px;
                font-weight: bold;
                display: flex;
                align-items: center;
                justify-content: center;
                gap: 10px;
            }
            
            .new-order-popup-header i {
                animation: bell-ring 1s ease-in-out infinite;
            }
            
            @keyframes bell-ring {
                0%, 100% { transform: rotate(0deg); }
                10%, 30% { transform: rotate(-15deg); }
                20% { transform: rotate(15deg); }
                40% { transform: rotate(0deg); }
            }
            
            .new-order-popup-body {
                padding: 20px;
                max-height: 400px;
                overflow-y: auto;
            }
            
            .new-order-item {
                padding: 15px;
                margin-bottom: 10px;
                background: #f8f9fa;
                border-radius: 8px;
                border-left: 4px solid #dc3545;
            }
            
            .new-order-item strong {
                display: block;
                font-size: 18px;
                color: #212529;
                margin-bottom: 8px;
            }
            
            .order-details {
                display: flex;
                justify-content: space-between;
                font-size: 14px;
                color: #6c757d;
            }
            
            .new-order-popup-footer {
                padding: 20px;
                background: #f8f9fa;
                display: flex;
                gap: 10px;
                justify-content: flex-end;
            }
            
            .btn-print-receipt,
            .btn-view-orders,
            .btn-dismiss {
                padding: 12px 24px;
                border: none;
                border-radius: 6px;
                font-size: 16px;
                font-weight: 600;
                cursor: pointer;
                transition: all 0.3s ease;
                display: flex;
                align-items: center;
                gap: 8px;
            }
            
            .btn-print-receipt {
                background: #28a745;
                color: white;
            }
            
            .btn-print-receipt:hover {
                background: #218838;
            }
            
            .btn-view-orders {
                background: #007bff;
                color: white;
            }
            
            .btn-view-orders:hover {
                background: #0056b3;
            }
            
            .btn-dismiss {
                background: #6c757d;
                color: white;
            }
            
            .btn-dismiss:hover {
                background: #5a6268;
            }
            
            @keyframes highlightNewOrder {
                0% {
                    background-color: #fff3cd;
                    border-left: 4px solid #ffc107;
                }
                50% {
                    background-color: #fff3cd;
                }
                100% {
                    background-color: transparent;
                    border-left: none;
                }
            }
            
            tr.new-order-row {
                animation: highlightNewOrder 2s ease-out;
            }
        `;
        document.head.appendChild(style);
    }
})();
