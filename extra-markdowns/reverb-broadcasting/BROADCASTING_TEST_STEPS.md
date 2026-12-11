# Broadcasting Test - Quick Steps

## Setup (One Time)

1. **Install dependencies:**
   ```bash
   composer require laravel/reverb
   php artisan reverb:install
   ```

2. **Create queue tables:**
   ```bash
   php artisan queue:table
   php artisan queue:failed-table
   php artisan queue:batches-table
   php artisan migrate
   ```

3. **Verify .env settings:**
   ```env
   BROADCAST_CONNECTION=reverb
   QUEUE_CONNECTION=database
   REVERB_APP_KEY=local-app-key
   REVERB_APP_SECRET=local-app-secret
   REVERB_PORT=8081
   ```

4. **Create test data (if needed):**
   ```bash
   php artisan db:seed --class=MemberSeeder
   php artisan db:seed --class=StationsChargersSeeder
   ```

---

## Testing (Every Time)

### Step 1: Start Reverb (Terminal 1)
```bash
cd ev-charging-backend
php artisan reverb:start
```
**Expected:** `INFO Reverb server started. Local: http://127.0.0.1:8081`

### Step 2: Start Queue Worker (Terminal 2)
```bash
cd ev-charging-backend
php artisan queue:work
```
**Expected:** `INFO Processing jobs from the [default] queue.`

### Step 3: Open Test Page
Open in browser: `http://localhost:8000/test-reverb-simple.html`

**Expected:** ✅ Connected to Reverb!

### Step 4: Dispatch Test Event (Terminal 3)
```bash
php artisan tinker
```
```php
event(new App\Events\TestBroadcastEvent('Hello!'));
```

### Step 5: Verify
**Browser should show:**
- Message received with timestamp
- Event data displayed

**Queue Worker should show:**
- Processing: Illuminate\Broadcasting\BroadcastEvent
- Processed: Illuminate\Broadcasting\BroadcastEvent

---

## Success Checklist

- ✅ Reverb running on port 8081
- ✅ Queue worker processing jobs
- ✅ Browser connected to Reverb
- ✅ Events appear in browser in real-time

---

## Troubleshooting

**Port 8080 conflict?**
- Oracle uses port 8080
- We use port 8081 instead

**Queue worker not starting?**
- Run migrations first
- Check QUEUE_CONNECTION=database in .env

**Browser not connecting?**
- Check Reverb is running
- Check port 8081 is accessible
- Open browser console (F12) for errors

**No events received?**
- Check queue worker is processing
- Check browser console for event logs
- Verify you're subscribed to correct channel

---

## Quick Test Command

```bash
php test-broadcasting.php
```

This creates a session and queues a broadcast event for testing.
