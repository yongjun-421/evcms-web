# Laravel Reverb Broadcasting - Complete Guide

> **Complete guide for implementing real-time WebSocket broadcasting in the EV Charging system using Laravel Reverb**

---

## Table of Contents

1. [Quick Start (3 Minutes)](#quick-start-3-minutes)
2. [What is Laravel Reverb?](#what-is-laravel-reverb)
3. [Architecture Overview](#architecture-overview)
4. [Backend Setup](#backend-setup)
5. [Mobile App Integration](#mobile-app-integration)
6. [Testing & Verification](#testing--verification)
7. [Production Deployment](#production-deployment)
8. [Troubleshooting](#troubleshooting)
9. [Performance Optimization](#performance-optimization)

---

## Quick Start (3 Minutes)

### 1. Install Reverb
```bash
composer require laravel/reverb
php artisan reverb:install
```

### 2. Configure Environment
Copy `.env.example` to `.env` - it already includes shared development keys:

```env
BROADCAST_CONNECTION=reverb
REVERB_APP_ID=ev-charging-app
REVERB_APP_KEY=local-app-key
REVERB_APP_SECRET=local-app-secret
REVERB_HOST=localhost
REVERB_PORT=8080
REVERB_SCHEME=http
QUEUE_CONNECTION=database
```

**Note:** These are shared development keys for the team. No key generation needed for local development!

### 3. Start Services (3 terminals)

```bash
# Terminal 1: Reverb Server
php artisan reverb:start

# Terminal 2: Queue Worker
php artisan queue:work

# Terminal 3: Laravel App
php artisan serve
```

### 4. Test It
```bash
php artisan tinker
>>> $session = App\Models\ChargingSession::first();
>>> event(new App\Events\ChargingStartedEvent($session));
```

Watch Terminal 2 process the job and Terminal 1 broadcast it! ✅

---

## What is Laravel Reverb?

Laravel Reverb is Laravel's official WebSocket server:

- ✅ **Free & Open Source** - No subscription fees
- ✅ **Self-Hosted** - Complete control over your infrastructure
- ✅ **Built for Laravel** - Seamless integration with Laravel events
- ✅ **Production Ready** - Handles thousands of concurrent connections
- ✅ **Scalable** - Horizontal scaling with Redis adapter

---

## Architecture Overview

```
┌─────────────────────────────────────────────────────────────────┐
│                    Laravel Backend (OCPP Server)                 │
│                                                                   │
│  1. Charging event occurs (session starts, progress, complete)  │
│  2. Event dispatched → broadcast(new ChargingStartedEvent())    │
│  3. Laravel queues the broadcast job                             │
│  4. Queue worker processes → sends to Reverb                     │
└─────────────────────────────────────────────────────────────────┘
                              ↓
┌─────────────────────────────────────────────────────────────────┐
│                    Laravel Reverb Server                         │
│                    (WebSocket Server - Port 8080)                │
│                                                                   │
│  - Receives broadcast from Laravel                               │
│  - Manages WebSocket connections                                 │
│  - Pushes updates to connected clients                           │
└─────────────────────────────────────────────────────────────────┘
                              ↓
┌─────────────────────────────────────────────────────────────────┐
│                    Mobile App (React Native/Flutter)             │
│                                                                   │
│  - Connects via WebSocket                                        │
│  - Subscribes to channels                                        │
│  - Receives real-time updates                                    │
│  - Updates UI instantly                                          │
└─────────────────────────────────────────────────────────────────┘
```

---

## Backend Setup

### Environment Configuration

#### Development (.env)
```env
BROADCAST_CONNECTION=reverb
REVERB_APP_ID=ev-charging-app
REVERB_APP_KEY=local-app-key
REVERB_APP_SECRET=local-app-secret
REVERB_HOST=localhost
REVERB_PORT=8080
REVERB_SCHEME=http
QUEUE_CONNECTION=database
```

**Why shared keys for development?**
- ✅ Easy setup - just copy `.env.example` to `.env`
- ✅ No coordination needed between team members
- ✅ Mobile app developers know the key to use
- ✅ Faster onboarding for new developers
- ⚠️ Not secure - but that's fine for localhost

#### Production (.env)
```env
BROADCAST_CONNECTION=reverb
REVERB_APP_ID=ev-charging-app
REVERB_APP_KEY=<generate-secure-key>
REVERB_APP_SECRET=<generate-secure-key>
REVERB_HOST=api.yourdomain.com
REVERB_PORT=443
REVERB_SCHEME=https
QUEUE_CONNECTION=database
```

**Generate production keys:**
```bash
php artisan tinker
>>> Str::random(32)  # Copy for REVERB_APP_KEY
>>> Str::random(32)  # Copy for REVERB_APP_SECRET
```

### Broadcasting Events

Four events broadcast real-time updates in the EV Charging system:

#### 1. ChargingStartedEvent
- **Channels:** `user.{userId}`, `charging-session.{sessionId}`
- **When:** Charging session begins
- **Data:** Session details, charger info, station info

```php
class ChargingStartedEvent implements ShouldBroadcast
{
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('charging-session.' . $this->session->id),
            new PrivateChannel('user.' . $this->session->member_id),
        ];
    }
}
```

#### 2. ChargingProgressEvent
- **Channel:** `charging-session.{sessionId}`
- **When:** Meter values update (every few seconds)
- **Data:** Battery %, energy consumed, cost, ETA

```php
class ChargingProgressEvent implements ShouldBroadcast
{
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('charging-session.' . $this->session->id),
        ];
    }
}
```

#### 3. ChargingCompleteEvent
- **Channels:** `user.{userId}`, `charging-session.{sessionId}`
- **When:** Charging session ends
- **Data:** Final energy, cost, duration

```php
class ChargingCompleteEvent implements ShouldBroadcast
{
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('charging-session.' . $this->session->id),
            new PrivateChannel('user.' . $this->session->member_id),
        ];
    }
}
```

#### 4. ChargerStatusChanged
- **Channel:** `chargers` (public)
- **When:** Charger status changes (available, in use, offline)
- **Data:** Charger ID, new status

### Channel Authorization

**routes/channels.php:**
```php
// Private: User channel - users can only listen to their own channel
Broadcast::channel('user.{userId}', function ($user, $userId) {
    return (int) $user->id === (int) $userId;
});

// Private: Session channel - users can only listen to their own sessions
Broadcast::channel('charging-session.{sessionId}', function ($user, $sessionId) {
    $session = \App\Models\ChargingSession::find($sessionId);
    return $session && (int) $session->member_id === (int) $user->id;
});

// Public: Chargers channel - anyone can listen
Broadcast::channel('chargers', function () {
    return true;
});
```

### Event Payloads

#### ChargingStartedEvent
```json
{
  "session_id": 123,
  "transaction_id": "TXN-12345",
  "charger_id": 45,
  "member_id": 67,
  "start_time": "2024-01-15T10:30:00Z",
  "status": "Active",
  "charger": {
    "id": 45,
    "charge_point_id": "CP001",
    "status": "In Use"
  },
  "station": {
    "id": 12,
    "name": "Downtown Station"
  }
}
```

#### ChargingProgressEvent
```json
{
  "session_id": 123,
  "energy_consumed": 25.5,
  "charging_percentage": 50,
  "cost": 12.75,
  "estimated_completion_time": "2024-01-15T11:30:00Z"
}
```

#### ChargingCompleteEvent
```json
{
  "session_id": 123,
  "end_time": "2024-01-15T11:30:00Z",
  "energy_consumed": 51.0,
  "charging_percentage": 100,
  "cost": 25.50,
  "status": "Completed"
}
```

---

## Mobile App Integration

### Installation

#### React Native
```bash
npm install laravel-echo pusher-js
# or
yarn add laravel-echo pusher-js
```

#### Flutter
```yaml
# pubspec.yaml
dependencies:
  laravel_echo: ^1.0.0
  pusher_channels_flutter: ^2.0.0
```

### Configure Laravel Echo

Create `src/services/echo.js`:

```javascript
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.Pusher = Pusher;

// Environment-based configuration
const isDevelopment = __DEV__ || process.env.NODE_ENV === 'development';

const REVERB_CONFIG = {
  development: {
    host: 'localhost',
    port: 8080,
    scheme: 'http',
    key: 'local-app-key',  // Matches backend .env.example
    authEndpoint: 'http://localhost:8000/broadcasting/auth',
  },
  production: {
    host: 'api.yourdomain.com',
    port: 443,
    scheme: 'https',
    key: 'your-production-key',  // From production backend
    authEndpoint: 'https://api.yourdomain.com/broadcasting/auth',
  },
};

/**
 * Initialize Laravel Echo with Reverb
 * @param {string} authToken - Sanctum authentication token
 * @returns {Echo} Configured Echo instance
 */
export function initializeEcho(authToken) {
  const config = isDevelopment ? REVERB_CONFIG.development : REVERB_CONFIG.production;
  
  const echo = new Echo({
    broadcaster: 'reverb',
    key: config.key,
    wsHost: config.host,
    wsPort: config.port,
    wssPort: config.port,
    forceTLS: config.scheme === 'https',
    enabledTransports: ['ws', 'wss'],
    
    // Authentication for private channels
    authEndpoint: config.authEndpoint,
    auth: {
      headers: {
        Authorization: `Bearer ${authToken}`,
        Accept: 'application/json',
      },
    },
  });

  setupConnectionHandlers(echo);
  
  return echo;
}

/**
 * Setup connection state handlers
 */
function setupConnectionHandlers(echo) {
  echo.connector.pusher.connection.bind('connected', () => {
    console.log('✅ WebSocket connected to Reverb');
  });

  echo.connector.pusher.connection.bind('error', (error) => {
    console.error('❌ WebSocket connection error:', error);
  });

  echo.connector.pusher.connection.bind('disconnected', () => {
    console.log('⚠️ WebSocket disconnected');
  });

  echo.connector.pusher.connection.bind('connecting', () => {
    console.log('🔄 WebSocket reconnecting...');
  });
}

export default initializeEcho;
```

### Initialize Echo After Login

```javascript
// src/services/auth.js
import { initializeEcho } from './echo';
import AsyncStorage from '@react-native-async-storage/async-storage';

let echoInstance = null;

export async function login(email, password) {
  try {
    const response = await fetch('http://your-backend-server.com/api/v1/login', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
      },
      body: JSON.stringify({ email, password }),
    });

    const data = await response.json();

    if (data.success) {
      const authToken = data.token;
      
      // Store token securely
      await AsyncStorage.setItem('auth_token', authToken);
      await AsyncStorage.setItem('user_id', data.user.id.toString());

      // Initialize Echo with the token
      echoInstance = initializeEcho(authToken);

      // Subscribe to user's personal channel
      subscribeToUserChannel(data.user.id);

      return { success: true, user: data.user };
    }

    return { success: false, message: data.message };
  } catch (error) {
    console.error('Login error:', error);
    return { success: false, message: 'Network error' };
  }
}

export function getEcho() {
  return echoInstance;
}

export function logout() {
  // Disconnect Echo
  if (echoInstance) {
    echoInstance.disconnect();
    echoInstance = null;
  }

  // Clear stored token
  AsyncStorage.removeItem('auth_token');
  AsyncStorage.removeItem('user_id');
}
```

### Subscribe to Channels

#### User Channel (Session Start/Complete Notifications)

```javascript
// src/services/chargingNotifications.js
import { getEcho } from './auth';

export function subscribeToUserChannel(userId) {
  const echo = getEcho();

  if (!echo) {
    console.error('Echo not initialized');
    return;
  }

  echo.private(`user.${userId}`)
    .listen('ChargingStartedEvent', (event) => {
      console.log('Charging session started:', event);
      
      // Show push notification
      showNotification({
        title: 'Charging Started',
        body: `Your charging session has begun at ${event.station?.name}`,
        data: event,
      });

      // Navigate to charging screen
      navigation.navigate('ChargingSession', { 
        sessionId: event.session_id 
      });
    })
    .listen('ChargingCompleteEvent', (event) => {
      console.log('Charging session completed:', event);
      
      // Show push notification
      showNotification({
        title: 'Charging Complete',
        body: `Your vehicle is fully charged. Total: ${event.energy_consumed} kWh, Cost: $${event.cost}`,
        data: event,
      });

      // Navigate to completion screen
      navigation.navigate('ChargingComplete', { 
        sessionId: event.session_id 
      });
    });
}
```

#### Session Channel (Real-Time Progress Updates)

```javascript
// src/screens/ChargingSessionScreen.js
import React, { useEffect, useState } from 'react';
import { View, Text, StyleSheet } from 'react-native';
import { getEcho } from '../services/auth';

export default function ChargingSessionScreen({ route }) {
  const { sessionId } = route.params;
  const [progress, setProgress] = useState({
    percentage: 0,
    energyConsumed: 0,
    cost: 0,
    estimatedCompletion: null,
  });

  useEffect(() => {
    const echo = getEcho();

    if (!echo) {
      console.error('Echo not initialized');
      return;
    }

    // Subscribe to session-specific channel
    echo.private(`charging-session.${sessionId}`)
      .listen('ChargingProgressEvent', (event) => {
        console.log('Progress update:', event);
        
        // Update state with real-time data
        setProgress({
          percentage: event.charging_percentage || 0,
          energyConsumed: event.energy_consumed || 0,
          cost: event.cost || 0,
          estimatedCompletion: event.estimated_completion_time,
        });
      });

    // Cleanup: unsubscribe when component unmounts
    return () => {
      echo.leave(`charging-session.${sessionId}`);
    };
  }, [sessionId]);

  return (
    <View style={styles.container}>
      <Text style={styles.title}>Charging in Progress</Text>
      
      <View style={styles.progressContainer}>
        <Text style={styles.percentage}>{progress.percentage}%</Text>
        <Text style={styles.label}>Battery Level</Text>
      </View>

      <View style={styles.statsContainer}>
        <View style={styles.stat}>
          <Text style={styles.statValue}>{progress.energyConsumed} kWh</Text>
          <Text style={styles.statLabel}>Energy Consumed</Text>
        </View>

        <View style={styles.stat}>
          <Text style={styles.statValue}>${progress.cost}</Text>
          <Text style={styles.statLabel}>Current Cost</Text>
        </View>
      </View>

      {progress.estimatedCompletion && (
        <Text style={styles.eta}>
          Estimated completion: {new Date(progress.estimatedCompletion).toLocaleTimeString()}
        </Text>
      )}
    </View>
  );
}

const styles = StyleSheet.create({
  container: {
    flex: 1,
    padding: 20,
    backgroundColor: '#fff',
  },
  title: {
    fontSize: 24,
    fontWeight: 'bold',
    marginBottom: 30,
  },
  progressContainer: {
    alignItems: 'center',
    marginBottom: 40,
  },
  percentage: {
    fontSize: 72,
    fontWeight: 'bold',
    color: '#4CAF50',
  },
  label: {
    fontSize: 18,
    color: '#666',
  },
  statsContainer: {
    flexDirection: 'row',
    justifyContent: 'space-around',
    marginBottom: 30,
  },
  stat: {
    alignItems: 'center',
  },
  statValue: {
    fontSize: 28,
    fontWeight: 'bold',
  },
  statLabel: {
    fontSize: 14,
    color: '#666',
    marginTop: 5,
  },
  eta: {
    fontSize: 16,
    textAlign: 'center',
    color: '#666',
  },
});
```

#### Chargers Channel (Public Status Updates)

```javascript
// src/services/chargerUpdates.js
import { getEcho } from './auth';

export function subscribeToChargersChannel(onChargerUpdate) {
  const echo = getEcho();

  if (!echo) {
    console.error('Echo not initialized');
    return;
  }

  echo.channel('chargers')
    .listen('ChargerStatusChanged', (event) => {
      console.log('Charger status changed:', event);
      
      // Update charger list/map in UI
      if (onChargerUpdate) {
        onChargerUpdate(event.charger);
      }
    });
}

// Usage in ChargerMapScreen
export default function ChargerMapScreen() {
  const [chargers, setChargers] = useState([]);

  useEffect(() => {
    subscribeToChargersChannel((updatedCharger) => {
      setChargers(prevChargers => 
        prevChargers.map(charger => 
          charger.id === updatedCharger.id ? updatedCharger : charger
        )
      );
    });
  }, []);

  // ... rest of component
}
```

---

## Testing & Verification

### 1. Check Configuration
```bash
php artisan config:clear
php artisan tinker --execute="echo config('broadcasting.default');"
# Expected: reverb
```

### 2. Test Broadcasting from Backend
```bash
php artisan tinker
```
```php
$session = App\Models\ChargingSession::first();
event(new App\Events\ChargingStartedEvent($session));
DB::table('jobs')->latest()->first(); // Should show queued job
```

### 3. Process Queue
```bash
php artisan queue:work --once
```
Watch Reverb terminal for broadcast confirmation.

### 4. Test with HTML Client

Create `public/test-reverb.html`:
```html
<!DOCTYPE html>
<html>
<head>
    <script src="https://cdn.jsdelivr.net/npm/pusher-js@8.3.0/dist/web/pusher.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/laravel-echo@1.15.3/dist/echo.iife.js"></script>
</head>
<body>
    <h1>Reverb Test</h1>
    <div id="status">Connecting...</div>
    <div id="messages"></div>

    <script>
        const echo = new Echo({
            broadcaster: 'reverb',
            key: 'local-app-key',
            wsHost: 'localhost',
            wsPort: 8080,
            forceTLS: false,
        });

        echo.connector.pusher.connection.bind('connected', () => {
            document.getElementById('status').innerHTML = '✅ Connected';
        });

        echo.channel('chargers')
            .listen('ChargerStatusChanged', (e) => {
                const msg = document.createElement('div');
                msg.innerHTML = `Charger ${e.charger.id}: ${e.charger.status}`;
                document.getElementById('messages').appendChild(msg);
            });
    </script>
</body>
</html>
```

Open `http://localhost:8000/test-reverb.html` in your browser.

### 5. Monitor Reverb Logs

In the terminal running Reverb, you should see:
```
[2024-01-15 10:30:45] Broadcasting to private-charging-session.123
[2024-01-15 10:30:45] Broadcasting to private-user.456
```

---

## Production Deployment

### SSL/TLS Configuration

Update `.env` for production:
```env
REVERB_SCHEME=https
REVERB_HOST=api.yourdomain.com
REVERB_PORT=443
```

### Nginx Configuration

Add to your Nginx config:

```nginx
# WebSocket proxy for Reverb
location /app {
    proxy_pass http://127.0.0.1:8080;
    proxy_http_version 1.1;
    proxy_set_header Upgrade $http_upgrade;
    proxy_set_header Connection "Upgrade";
    proxy_set_header Host $host;
    proxy_set_header X-Real-IP $remote_addr;
    proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
    proxy_set_header X-Forwarded-Proto $scheme;
    proxy_cache_bypass $http_upgrade;
}
```

### Supervisor Configuration

#### Reverb Server

Create `/etc/supervisor/conf.d/reverb.conf`:
```ini
[program:reverb]
command=php /var/www/html/ev-charging-backend/artisan reverb:start
directory=/var/www/html/ev-charging-backend
autostart=true
autorestart=true
user=www-data
redirect_stderr=true
stdout_logfile=/var/log/reverb.log
stopwaitsecs=3600
```

#### Queue Worker

Create `/etc/supervisor/conf.d/queue-worker.conf`:
```ini
[program:queue-worker]
command=php /var/www/html/ev-charging-backend/artisan queue:work --sleep=3 --tries=3 --max-time=3600
directory=/var/www/html/ev-charging-backend
autostart=true
autorestart=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/var/log/queue-worker.log
stopwaitsecs=3600
```

#### Start Services

```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start reverb
sudo supervisorctl start queue-worker
```

---

## Troubleshooting

### Events Not Broadcasting

**Problem:** Events dispatched but not received

**Check:**
- Queue worker running: `ps aux | grep queue:work`
- Reverb running: `ps aux | grep reverb`
- Config: `grep BROADCAST_CONNECTION .env`

**Solution:**
```bash
php artisan config:clear
php artisan queue:restart
php artisan reverb:restart
```

### Mobile App Can't Connect

**Problem:** WebSocket connection fails

**Check:**
- REVERB_APP_KEY matches in backend and mobile app
- Port 8080 accessible: `curl http://localhost:8080`
- Firewall allows port 8080

**Debug:**
```javascript
echo.connector.pusher.connection.bind('state_change', (states) => {
  console.log('Connection state:', states.current);
});
```

### Authorization Failed

**Problem:** Private channel subscription rejected

**Check:**
- Sanctum token is valid
- Channel authorization logic in `routes/channels.php`
- Token sent in headers

**Test:**
```bash
curl -X POST http://localhost:8000/broadcasting/auth \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"channel_name":"private-user.1"}'
```

### Connection Refused

**Problem:** Can't connect to port 8080

**Solution:**
```bash
# Check if Reverb is running
php artisan reverb:start

# Check port is listening
netstat -an | grep 8080

# Check firewall
sudo ufw allow 8080
```

### Mobile App Not Receiving Updates

**Check:**
1. Echo is initialized after login
2. Correct channel names are used
3. Event names match (e.g., 'ChargingStartedEvent')
4. WebSocket connection is established

**Debug:**
```javascript
echo.connector.pusher.connection.bind('message', (event) => {
  console.log('Received message:', event);
});
```

---

## Performance Optimization

### Scaling Reverb

For high-traffic applications:

#### Horizontal Scaling
Run multiple Reverb instances behind a load balancer.

#### Redis Adapter
Use Redis for pub/sub across multiple Reverb servers.

Update `config/reverb.php`:
```php
'scaling' => [
    'enabled' => env('REVERB_SCALING_ENABLED', false),
    'channel' => env('REVERB_SCALING_CHANNEL', 'reverb'),
],
```

### Queue Optimization

```bash
# Run multiple queue workers
php artisan queue:work --queue=broadcasts,default --sleep=3 --tries=3
```

### Connection Limits

Update `config/reverb.php`:
```php
'max_connections' => env('REVERB_MAX_CONNECTIONS', 10000),
```

---

## Summary

✅ **Free & Self-Hosted** - No subscription fees  
✅ **Easy Setup** - 5 minutes to get started  
✅ **Real-Time Updates** - Instant charging progress  
✅ **Secure** - Private channels with Sanctum authentication  
✅ **Scalable** - Ready for production deployment  
✅ **Production Ready** - Supervisor, SSL, horizontal scaling  

Your EV Charging system now has real-time WebSocket broadcasting! The mobile app will receive instant updates whenever:
- A charging session starts
- Progress updates occur (battery %, energy, cost)
- A charging session completes
- Charger status changes

All without polling or manual refreshing! 🚀
