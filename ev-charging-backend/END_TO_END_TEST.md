# End-to-End Broadcasting Test
## VCP → OCPP Server → Broadcasting → HTML

## Setup (4 Terminals + Browser)

### Terminal 1: OCPP Server
```bash
cd ev-charging-backend
php artisan ocpp:serve
```
**Expected:** `Workerman started`

### Terminal 2: Reverb
```bash
cd ev-charging-backend
php artisan reverb:start
```
**Expected:** `INFO Reverb server started. Local: http://127.0.0.1:8081`

### Terminal 3: Queue Worker
```bash
cd ev-charging-backend
php artisan queue:work
```
**Expected:** `INFO Processing jobs from the [default] queue.`

### Terminal 4: Choose ONE Option

**Option A: Auto-Pilot Proxy (Easiest)**
```bash
cd ev-charging-backend/Scripts
node proxy.cjs
```
**Expected:** `⚡ AUTO-PILOT PROXY RUNNING`
- Automatically simulates complete charging session
- No manual commands needed!

**Option B: Manual VCP Simulator**
```bash
cd ocpp-virtual-charge-point
npx tsx index_201.ts
```
**Expected:** `Connected to OCPP server`
- Type commands manually: `start`, `meter`, `stop`

### Browser
Open: `http://localhost:8000/test-reverb-simple.html`

**Expected:** ✅ Connected to Reverb!

---

## Test Flow

### Using Auto-Pilot Proxy (Automatic)

**Just wait!** The proxy automatically:
1. Waits 5 seconds
2. Sends TransactionEvent Started
3. Waits 3 seconds
4. Sends MeterValues (15 kWh)
5. Waits 3 seconds
6. Sends TransactionEvent Ended

**Watch the browser** - events appear automatically! 🎉

---

### Using Manual VCP (Interactive)

### 1. Start Charging Session

**In VCP terminal, type:**
```
start
```

**What happens:**
1. VCP sends `TransactionEvent Started` to OCPP Server
2. OCPP Server creates charging session in database
3. OCPP Server dispatches `ChargingStartedEvent`
4. Queue Worker processes the event
5. Reverb broadcasts to browser
6. **Browser shows:** ChargingStartedEvent with session data

### 2. Send Progress Updates

**In VCP terminal, type:**
```
meter
```

**What happens:**
1. VCP sends `MeterValues` to OCPP Server
2. OCPP Server updates session with energy/SoC
3. OCPP Server dispatches `ChargingProgressEvent`
4. Queue Worker processes the event
5. Reverb broadcasts to browser
6. **Browser shows:** ChargingProgressEvent with updated values

**Repeat `meter` command** to see multiple progress updates!

### 3. Stop Charging Session

**In VCP terminal, type:**
```
stop
```

**What happens:**
1. VCP sends `TransactionEvent Ended` to OCPP Server
2. OCPP Server completes the session
3. OCPP Server dispatches `ChargingCompleteEvent`
4. Queue Worker processes the event
5. Reverb broadcasts to browser
6. **Browser shows:** ChargingCompleteEvent with final data

---

## Success Checklist

- ✅ OCPP Server running (Terminal 1)
- ✅ Reverb running (Terminal 2)
- ✅ Queue Worker running (Terminal 3)
- ✅ VCP connected (Terminal 4)
- ✅ Browser connected to Reverb
- ✅ ChargingStartedEvent received in browser
- ✅ ChargingProgressEvent received in browser
- ✅ ChargingCompleteEvent received in browser

---

## What to Watch

**Terminal 1 (OCPP Server):**
```
Received: TransactionEvent (Started)
Received: MeterValues
Received: TransactionEvent (Ended)
```

**Terminal 3 (Queue Worker):**
```
Processing: Illuminate\Broadcasting\BroadcastEvent
Processed:  Illuminate\Broadcasting\BroadcastEvent
```

**Browser Console (F12):**
```
Pusher: Event recd: {"event":"App\\Events\\ChargingStartedEvent"...}
Pusher: Event recd: {"event":"App\\Events\\ChargingProgressEvent"...}
Pusher: Event recd: {"event":"App\\Events\\ChargingCompleteEvent"...}
```

**Browser Page:**
- Messages appear with event data
- Timestamps show real-time updates
- Session details displayed

---

## Troubleshooting

**VCP won't connect?**
- Check OCPP Server is running on port 6002
- Check VCP config points to `ws://localhost:6002`

**No events in browser?**
- Check Queue Worker is processing jobs
- Check browser is subscribed to correct channel
- Open browser console (F12) for errors

**Events not processing?**
- Restart Queue Worker (Ctrl+C, then restart)
- Check `DB::table('jobs')->count()` in tinker

**Wrong session ID?**
- Check which session ID VCP created
- Update browser to subscribe to that session ID

---

## Quick Commands

**Check active sessions:**
```bash
php artisan tinker
>>> App\Models\ChargingSession::where('status', 'Active')->get()
```

**Check queued jobs:**
```bash
php artisan tinker
>>> DB::table('jobs')->count()
```

**Manually trigger event:**
```bash
php artisan tinker
>>> $session = App\Models\ChargingSession::first();
>>> event(new App\Events\ChargingStartedEvent($session));
```

---

## Complete Flow Diagram

```
VCP Simulator
    ↓ (WebSocket OCPP 2.0.1)
OCPP Server (port 6002)
    ↓ (Creates/Updates Session)
Database
    ↓ (Dispatches Event)
Queue (jobs table)
    ↓ (Processes Job)
Queue Worker
    ↓ (Broadcasts)
Reverb (port 8081)
    ↓ (WebSocket)
Browser (HTML)
    ↓ (Displays)
User sees real-time updates! 🎉
```

---

## Expected Timeline

1. **0:00** - Start all servers
2. **0:10** - VCP connects to OCPP
3. **0:15** - Browser connects to Reverb
4. **0:20** - Type `start` in VCP
5. **0:21** - Browser shows ChargingStartedEvent
6. **0:30** - Type `meter` in VCP
7. **0:31** - Browser shows ChargingProgressEvent
8. **0:40** - Type `stop` in VCP
9. **0:41** - Browser shows ChargingCompleteEvent

**Total test time: ~1 minute** ⏱️

---

## Done! 🎉

You've successfully tested the complete real-time broadcasting flow from physical charger simulation to mobile app display!
