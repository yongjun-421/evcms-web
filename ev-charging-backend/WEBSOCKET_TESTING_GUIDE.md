# WebSocket Testing Guide

## Overview
This guide explains how to test real-time broadcasting for charging sessions using the improved test interface.

## Quick Start

### 1. Start Required Services

```bash
# Terminal 1: Start Reverb WebSocket server
php artisan reverb:start

# Terminal 2: Start Queue Worker
php artisan queue:work

# Terminal 3: Start Laravel dev server (if not already running)
php artisan serve
```

### 2. Open Test Page

Navigate to: `http://localhost:8000/test-reverb-simple.html`

### 3. Load Available Sessions

1. Click **"Load Available Sessions"** button
2. You'll see a list of existing charging sessions with their IDs and status
3. Click **"Select"** next to any session to subscribe to it

### 4. Or Enter Session ID Manually

If you know the session ID:
1. Enter it in the "Session ID" input field
2. Click **"Subscribe"**

### 5. Test Broadcasting

Once subscribed:
1. Click **"Test Broadcast"** button
2. Watch for events in the "Received Messages" section
3. You should see:
   - TestBroadcastEvent
   - ChargingStartedEvent
   - ChargingProgressEvent

## How to Get Session IDs

### Method 1: Via Web Interface (Easiest)
Use the "Load Available Sessions" button in the test page.

### Method 2: Via API
```bash
curl http://localhost:8000/api/v1/charging-sessions
```

### Method 3: Via Tinker
```bash
php artisan tinker

# List all sessions
App\Models\ChargingSession::select('id', 'status', 'user_id')->get();

# Get specific session
$session = App\Models\ChargingSession::find(1);
```

### Method 4: Create a New Test Session
```bash
php artisan tinker

$user = App\Models\User::first();
$charger = App\Models\Charger::first();

$session = App\Models\ChargingSession::create([
    'user_id' => $user->id,
    'charger_id' => $charger->id,
    'status' => 'active',
    'start_time' => now(),
]);

echo "Created session ID: " . $session->id;
```

## Testing Real OCPP Events

To test with actual OCPP charger events:

1. Subscribe to a session in the test page
2. Use the OCPP simulator or real charger to trigger events
3. Watch the events appear in real-time

Example OCPP commands:
```bash
# Start charging
curl -X POST http://localhost:8000/api/admin/ocpp/remote-start \
  -H "Content-Type: application/json" \
  -d '{
    "charger_id": 1,
    "connector_id": 1,
    "id_tag": "USER123"
  }'

# Stop charging
curl -X POST http://localhost:8000/api/admin/ocpp/remote-stop \
  -H "Content-Type: application/json" \
  -d '{
    "charger_id": 1,
    "transaction_id": 1
  }'
```

## Manual Event Triggering

You can also trigger events manually via tinker:

```bash
php artisan tinker

$session = App\Models\ChargingSession::find(1); // Use your session ID

// Trigger started event
event(new App\Events\ChargingStartedEvent($session));

// Trigger progress event
$progressData = [
    'session_id' => $session->id,
    'energy_delivered' => 25.5,
    'current_power' => 7.2,
    'percentage' => 50,
    'estimated_time_remaining' => 30
];
event(new App\Events\ChargingProgressEvent($session, $progressData));

// Trigger complete event
event(new App\Events\ChargingCompleteEvent($session));
```

## Troubleshooting

### No Sessions Available
If "Load Available Sessions" shows no sessions:
1. Create a test session using Method 4 above
2. Or check your database: `SELECT * FROM charging_sessions;`

### Events Not Appearing
1. **Check Reverb is running**: Look for "Reverb server started" message
2. **Check Queue Worker**: Should show "Processing: App\Events\..." messages
3. **Check Browser Console (F12)**: Look for connection errors
4. **Verify subscription**: Should see "Subscribed to charging-session.X" message

### Connection Issues
- **Port 8081 blocked**: Check firewall settings
- **Reverb not running**: Start with `php artisan reverb:start`
- **Wrong port**: Verify `.env` has `REVERB_PORT=8081`

### Wrong Session ID
If you're subscribed to the wrong session:
1. Enter the correct session ID
2. Click "Subscribe" again
3. The page will automatically unsubscribe from the old channel

## Architecture

```
User Browser (test-reverb-simple.html)
    ↓ WebSocket Connection (port 8081)
Reverb Server
    ↑ Broadcasts events
Laravel Application
    ↑ Dispatches events to queue
Queue Worker
    ↑ Processes queued broadcast jobs
Event Classes (ChargingStartedEvent, etc.)
```

## Files Involved

- **Test Page**: `public/test-reverb-simple.html`
- **Test Endpoint**: `public/test-broadcast-session.php`
- **API Endpoint**: `routes/web.php` (GET /api/v1/charging-sessions)
- **Channel Auth**: `routes/channels.php`
- **Events**: `app/Events/Charging*.php`
- **Config**: `config/reverb.php`, `.env`

## Next Steps

Once you've verified broadcasting works:
1. Switch back to private channels for production (see `routes/channels.php`)
2. Implement proper authentication in your frontend
3. Add error handling and reconnection logic
4. Monitor queue worker performance
