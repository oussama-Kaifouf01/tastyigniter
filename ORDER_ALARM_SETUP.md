# Order Alarm Setup

This system plays an alarm sound when new orders are received.

## Setup Instructions

### 1. Include the JavaScript File

Add the order alarm script to any page where you want to be notified of new orders (typically admin pages or order management pages):

```html
<script src="/js/order-alarm.js"></script>
```

### 2. Optional: Add Alarm Sound File

The system includes a fallback beep sound using Web Audio API, but you can add a custom alarm sound:

1. Place an alarm sound file at: `public/sounds/alarm.mp3`
2. The script will automatically use it

You can download free alarm sounds from:
- freesound.org
- zapsplat.com
- Or create your own

### 3. How It Works

- The script polls the API endpoint `/api/orders/check-new` every 3 seconds
- When a new order is detected, it plays an alarm sound
- It also shows a browser notification (if permission is granted)
- The last checked time is stored in localStorage for persistence

### 4. Browser Notifications

The script will request permission to show browser notifications when new orders arrive. Users need to grant permission for this feature.

### 5. Manual Control (Optional)

You can control the alarm system manually using JavaScript:

```javascript
// Start polling
OrderAlarm.start();

// Stop polling
OrderAlarm.stop();

// Check for new orders immediately
OrderAlarm.check();

// Play alarm manually
OrderAlarm.playAlarm();
```

## Configuration

You can modify the polling interval in `public/js/order-alarm.js`:

```javascript
const POLL_INTERVAL = 3000; // Change to desired milliseconds
const ALARM_SOUND_URL = '/sounds/alarm.mp3'; // Change to your sound file path
```

## API Endpoint

The API endpoint `/api/orders/check-new` accepts an optional query parameter:

- `last_checked`: ISO 8601 timestamp of last check (optional)

Returns JSON:
```json
{
    "has_new_orders": true,
    "count": 1,
    "orders": [
        {
            "id": 123,
            "number": "ORD-001",
            "created_at": "2025-01-15T10:30:00Z",
            "total": 25.50
        }
    ],
    "current_time": "2025-01-15T10:35:00Z"
}
```

