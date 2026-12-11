# Port 8080 Conflict - Oracle TNS Listener

## Problem

When starting Reverb, you get this error:
```
RuntimeException: Failed to listen on "tcp://0.0.0.0:8080": 
An attempt was made to access a socket in a way forbidden by its access permissions
```

## Cause

**Oracle TNS Listener** (TNSLSNR.EXE) is already using port 8080.

## Solution: Use Port 8081 for Reverb ✅

The `.env` and `.env.example` files have been updated to use port **8081** instead:

```env
REVERB_PORT=8081
```

### Start Reverb on Port 8081

```bash
php artisan reverb:start
```

You should see:
```
INFO  Reverb server started.
  Local: http://127.0.0.1:8081
```

### Update Mobile App Configuration

Change your mobile app to connect to port **8081**:

```javascript
const echo = new Echo({
  broadcaster: 'reverb',
  key: 'local-app-key',
  wsHost: 'localhost',
  wsPort: 8081,  // Changed from 8080
  forceTLS: false,
});
```

## Alternative Solutions

### Option 1: Stop Oracle (If Not Needed)

If you're not using Oracle Database:

```bash
# Find Oracle services
net stop | findstr Oracle

# Stop the TNS Listener
net stop OracleOraDB19Home1TNSListener
```

### Option 2: Check What's Using Port 8080

```bash
# Find process using port 8080
netstat -ano | findstr :8080

# Example output:
# TCP    0.0.0.0:8080    0.0.0.0:0    LISTENING    5484

# Find what process ID 5484 is
tasklist | findstr 5484
```

### Option 3: Kill the Process (Use Carefully)

```bash
# Kill the process (replace 5484 with your PID)
taskkill /PID 5484 /F
```

**Warning:** Only kill processes you recognize!

## Why Port 8081?

- Port 8080 is commonly used by many applications (Oracle, Tomcat, etc.)
- Port 8081 is less commonly used
- Both ports work equally well for Reverb
- No functional difference, just availability

## Summary

✅ **Reverb now uses port 8081**  
✅ **No conflict with Oracle**  
✅ **Update mobile app to use 8081**  
✅ **Everything else stays the same**

