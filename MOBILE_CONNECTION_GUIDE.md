# Mobile Chat Connection Guide - Step by Step

This guide explains exactly how a mobile app connects to the chat system endpoints.

## Overview

The mobile app uses **two connection methods**:
1. **REST API** (HTTP/HTTPS) - For fetching data and initial setup
2. **Socket.IO** (WebSocket) - For real-time messaging

```
┌─────────────┐         ┌──────────────┐         ┌─────────────┐
│  Mobile App │────────▶│ Laravel API  │────────▶│  Database   │
│             │  REST   │  (Port 8000) │         │             │
└─────────────┘         └──────────────┘         └─────────────┘
       │                        ▲
       │                        │
       │            Socket.IO   │
       └────────────────────────┘
         (Port 3001)
```

---

## Step-by-Step Connection Flow

### Step 1: User Login (REST API)

**Purpose:** Get authentication token

**Request:**
```http
POST http://localhost:8000/api/mobile/auth/login
Content-Type: application/json

{
  "email": "member@example.com",
  "password": "mypassword123"
}
```

**What Happens:**
1. Mobile app sends login credentials
2. Laravel validates credentials
3. Laravel creates a Sanctum token
4. Laravel returns token + member info

**Response:**
```json
{
  "message": "Login successful",
  "data": {
    "token": "1|abcdefghijklmnopqrstuvwxyz1234567890",
    "member": {
      "id": 1,
      "full_name": "John Doe",
      "email": "member@example.com"
    }
  }
}
```

**Mobile App Action:**
- Store the token securely (e.g., SecureStorage, Keychain)
- Store member ID for later use

---

### Step 2: Get or Create Chat Session (REST API)

**Purpose:** Get an active chat session, or create one if none exists

**Request:**
```http
GET http://localhost:8000/api/mobile/chat/session
Authorization: Bearer 1|abcdefghijklmnopqrstuvwxyz1234567890
Accept: application/json
```

**What Happens Behind the Scenes:**
1. Laravel receives request with Bearer token
2. Laravel validates token using Sanctum
3. Laravel extracts member ID from token
4. Laravel checks database for existing active session:
   ```sql
   SELECT * FROM chat_sessions 
   WHERE member_id = 1 
   AND status != 'resolved'
   AND deleted_at IS NULL
   ```
5. If found → returns existing session
6. If not found → creates new session:
   ```sql
   INSERT INTO chat_sessions (member_id, status, last_activity_at, created_at)
   VALUES (1, 'open', NOW(), NOW())
   ```

**Response:**
```json
{
  "data": {
    "id": 7,              // Session ID - IMPORTANT: Save this!
    "status": "open",
    "created_at": "2025-01-20T10:30:00.000000Z"
  }
}
```

**Mobile App Action:**
- Save `sessionId = 7` for use in subsequent requests
- Display chat interface

---

### Step 3: Get Existing Messages (REST API)

**Purpose:** Load previous messages when opening chat

**Request:**
```http
GET http://localhost:8000/api/mobile/chat/session/7/messages
Authorization: Bearer 1|abcdefghijklmnopqrstuvwxyz1234567890
Accept: application/json
```

**What Happens:**
1. Laravel validates token
2. Laravel checks if session belongs to member (security)
3. Laravel fetches messages from database:
   ```sql
   SELECT * FROM chat_messages 
   WHERE chat_session_id = 7 
   ORDER BY created_at ASC
   ```
4. Laravel marks all admin messages as read
5. Laravel resets unread count for member

**Response:**
```json
{
  "data": [
    {
      "id": 1,
      "message": "Hello, I need help",
      "sender_type": "member",
      "created_at": "2025-01-20T10:30:00.000000Z",
      "is_read": true
    },
    {
      "id": 2,
      "message": "Hello! How can I help you?",
      "sender_type": "admin",
      "created_at": "2025-01-20T10:31:00.000000Z",
      "is_read": true
    }
  ]
}
```

**Mobile App Action:**
- Display messages in chat UI
- Show oldest messages at top, newest at bottom

---

### Step 4: Connect to Socket.IO (Real-time)

**Purpose:** Enable real-time messaging (instant delivery, no polling)

**Connection Code:**
```javascript
import io from 'socket.io-client';

const socket = io('http://localhost:3001', {
  transports: ['websocket', 'polling'],
  reconnection: true,
  reconnectionDelay: 1000,
  reconnectionAttempts: 5
});
```

**What Happens:**
1. Mobile app opens WebSocket connection to Socket.IO server
2. Socket.IO server accepts connection
3. Connection is established (you'll see `socket.on('connect')` fire)

**Mobile App Action:**
- Setup event listeners (see Step 5)
- Connect as member (see Step 6)

---

### Step 5: Setup Socket Event Listeners

**Purpose:** Handle incoming real-time events

**Code:**
```javascript
// Listen for connection
socket.on('connect', () => {
  console.log('Connected to Socket.IO server');
});

// Listen for incoming messages from admin
socket.on('message:receive', (data) => {
  console.log('New message:', data);
  // Update UI with new message
  displayMessage(data);
});

// Listen for typing indicators
socket.on('typing:admin-typing', (data) => {
  console.log('Admin is typing...');
  // Show "Admin is typing..." indicator
});

// Listen for session status changes
socket.on('session:status-changed', (data) => {
  console.log('Session status changed:', data.status);
  // Update UI to show status
});

// Listen for errors
socket.on('member:error', (error) => {
  console.error('Socket error:', error);
});
```

---

### Step 6: Identify as Member (Socket.IO)

**Purpose:** Tell Socket.IO server who you are

**Emit Event:**
```javascript
socket.emit('member:connect', {
  memberId: 1,           // From login response
  sessionId: 7           // From Step 2 response
});
```

**What Happens:**
1. Mobile app sends member info to Socket.IO server
2. Socket.IO server:
   - Stores connection info
   - Joins member to session room: `socket.join('session:7')`
   - Joins member to their personal room: `socket.join('member:1')`
3. Socket.IO server sends confirmation

**Response Event:**
```javascript
socket.on('member:connected', (data) => {
  console.log('Successfully connected as member');
  // Now you're ready to send/receive messages
});
```

---

### Step 7: Send Message (Socket.IO)

**Purpose:** Send a message in real-time

**Emit Event:**
```javascript
socket.emit('message:send', {
  sessionId: 7,
  message: "Hello, I need help with my reservation",
  sender_type: "member",
  sender_id: 1
});
```

**What Happens:**
1. Mobile app emits message to Socket.IO server
2. Socket.IO server:
   - Validates the data
   - Saves message to database via webhook:
     ```http
     POST http://localhost:8000/api/webhook/chat/7/message
     {
       "message": "Hello, I need help...",
       "sender_type": "member",
       "sender_id": 1
     }
     ```
   - Broadcasts to admin panel: `io.to('session:7').emit('message:receive', ...)`
   - Sends confirmation back to mobile: `socket.emit('message:sent', ...)`
3. Database is updated
4. Admin sees message instantly

**Response Event:**
```javascript
socket.on('message:sent', (data) => {
  console.log('Message sent successfully:', data);
  // Optional: Show checkmark or update UI
});
```

---

### Step 8: Receive Messages (Socket.IO)

**Purpose:** Get messages instantly without polling

**When Admin Sends Message:**
1. Admin sends message from web panel
2. Socket.IO server receives it
3. Socket.IO server:
   - Saves to database
   - Broadcasts to session room
4. Mobile app receives event:
   ```javascript
   socket.on('message:receive', (data) => {
     // data contains:
     // {
     //   id: 123,
     //   sessionId: 7,
     //   message: "Hello! How can I help?",
     //   sender_type: "admin",
     //   sender_id: 2,
     //   created_at: "2025-01-20T10:35:00.000000Z"
     // }
     
     // Add to messages array
     messages.push(data);
     
     // Update UI
     displayMessage(data);
     
     // Play notification sound
     playNotificationSound();
   });
   ```

---

## Complete Flow Diagram

```
Mobile App                    Laravel API              Socket.IO Server              Database
    │                              │                          │                          │
    │──1. Login───────────────────▶│                          │                          │
    │                              │──Validate───────────────▶│                          │
    │                              │                          │                          │
    │◀──Token + Member Info────────│                          │                          │
    │                              │                          │                          │
    │──2. Get Session──────────────▶│                          │                          │
    │  (Bearer: Token)             │──Check DB───────────────▶│                          │
    │                              │                          │                          │
    │◀──Session ID: 7──────────────│                          │                          │
    │                              │                          │                          │
    │──3. Get Messages─────────────▶│                          │                          │
    │  (Session ID: 7)             │──Fetch Messages─────────▶│                          │
    │                              │                          │                          │
    │◀──Messages Array──────────────│                          │                          │
    │                              │                          │                          │
    │──4. Connect Socket────────────┼─────────────────────────▶│                          │
    │                              │                          │                          │
    │──5. Identify as Member───────┼─────────────────────────▶│                          │
    │  (Member ID: 1, Session: 7)  │                          │                          │
    │                              │                          │                          │
    │                              │                          │                          │
    │──6. Send Message──────────────┼─────────────────────────▶│                          │
    │  "Hello, I need help"        │                          │                          │
    │                              │                          │──Save Message───────────▶│
    │                              │                          │                          │
    │                              │                          │◀──Message Saved──────────│
    │                              │                          │                          │
    │                              │                          │──Broadcast to Admins────▶│
    │                              │                          │                          │
    │◀──Message Confirmation────────┼──────────────────────────│                          │
    │                              │                          │                          │
    │                              │                          │                          │
    │                              │  (Admin sends reply)     │                          │
    │                              │                          │                          │
    │◀──New Message─────────────────┼──────────────────────────│                          │
    │  "Hello! How can I help?"    │                          │                          │
    │                              │                          │                          │
```

---

## Connection Details

### REST API Connection

**Base URL:** `http://localhost:8000` (development)  
**Protocol:** HTTP/HTTPS  
**Authentication:** Bearer Token in `Authorization` header

**Headers Required:**
```http
Authorization: Bearer {token}
Content-Type: application/json
Accept: application/json
```

**Example Request (Full):**
```javascript
fetch('http://localhost:8000/api/mobile/chat/session', {
  method: 'GET',
  headers: {
    'Authorization': 'Bearer 1|abcdefghijklmnopqrstuvwxyz1234567890',
    'Accept': 'application/json'
  }
})
.then(response => response.json())
.then(data => console.log(data));
```

---

### Socket.IO Connection

**Base URL:** `http://localhost:3001` (development)  
**Protocol:** WebSocket (falls back to polling)  
**Authentication:** Member ID and Session ID sent via events

**Connection:**
```javascript
const socket = io('http://localhost:3001', {
  transports: ['websocket', 'polling'],  // Try WebSocket first, fallback to polling
  reconnection: true,                     // Auto-reconnect if disconnected
  reconnectionDelay: 1000,                // Wait 1 second before reconnect
  reconnectionAttempts: 5                 // Try 5 times before giving up
});
```

---

## Error Handling

### REST API Errors

**401 Unauthorized:**
```json
{
  "message": "Unauthenticated."
}
```
**Solution:** Token expired or invalid. Re-login to get new token.

**404 Not Found:**
```json
{
  "message": "Session not found"
}
```
**Solution:** Session ID doesn't exist or doesn't belong to member.

**422 Validation Error:**
```json
{
  "message": "The given data was invalid.",
  "errors": {
    "message": ["The message field is required."]
  }
}
```
**Solution:** Check request body matches required format.

---

### Socket.IO Errors

**Connection Failed:**
```javascript
socket.on('connect_error', (error) => {
  console.error('Connection failed:', error);
  // Fallback: Use REST API to send messages
});
```

**Disconnected:**
```javascript
socket.on('disconnect', (reason) => {
  console.log('Disconnected:', reason);
  // Socket.IO will auto-reconnect
  // But you might want to show "Reconnecting..." message
});
```

**Member Error:**
```javascript
socket.on('member:error', (error) => {
  console.error('Member error:', error);
  // Handle error (e.g., invalid member ID)
});
```

---

## Best Practices

### 1. Store Credentials Securely
```javascript
// iOS - Keychain
// Android - EncryptedSharedPreferences
// React Native - react-native-keychain
import * as Keychain from 'react-native-keychain';

// Store token
await Keychain.setGenericPassword('token', token);

// Retrieve token
const credentials = await Keychain.getGenericPassword();
const token = credentials.password;
```

### 2. Handle Network Changes
```javascript
import NetInfo from '@react-native-community/netinfo';

NetInfo.addEventListener(state => {
  if (!state.isConnected) {
    // Show offline message
    // Queue messages to send when reconnected
  } else {
    // Reconnect socket
    // Send queued messages
  }
});
```

### 3. Reconnection Strategy
```javascript
let reconnectAttempts = 0;
const MAX_RECONNECT_ATTEMPTS = 5;

socket.on('disconnect', () => {
  if (reconnectAttempts < MAX_RECONNECT_ATTEMPTS) {
    setTimeout(() => {
      socket.connect();
      reconnectAttempts++;
    }, 1000 * reconnectAttempts); // Exponential backoff
  } else {
    // Fallback to REST API polling
    startPollingMessages();
  }
});

socket.on('connect', () => {
  reconnectAttempts = 0; // Reset on successful connection
  stopPollingMessages();
});
```

### 4. Fallback to REST API
If Socket.IO fails, poll for messages:
```javascript
let pollingInterval = null;

function startPollingMessages(sessionId) {
  pollingInterval = setInterval(async () => {
    try {
      const response = await fetch(
        `http://localhost:8000/api/mobile/chat/session/${sessionId}/messages`,
        {
          headers: {
            'Authorization': `Bearer ${token}`
          }
        }
      );
      const data = await response.json();
      // Update messages
      updateMessages(data.data);
    } catch (error) {
      console.error('Polling error:', error);
    }
  }, 5000); // Poll every 5 seconds
}

function stopPollingMessages() {
  if (pollingInterval) {
    clearInterval(pollingInterval);
    pollingInterval = null;
  }
}
```

---

## Quick Reference

### REST API Endpoints

| Endpoint | Method | Purpose |
|----------|--------|---------|
| `/api/mobile/auth/login` | POST | Get authentication token |
| `/api/mobile/chat/session` | GET | Get or create session |
| `/api/mobile/chat/session/{id}/messages` | GET | Get messages |
| `/api/mobile/chat/history` | GET | Get all sessions |
| `/api/mobile/chat/session/{id}/message` | POST | Save message (backup) |

### Socket.IO Events

| Event | Direction | Purpose |
|-------|-----------|---------|
| `member:connect` | Mobile → Server | Identify as member |
| `member:create-session` | Mobile → Server | Create new session |
| `member:join-session` | Mobile → Server | Join existing session |
| `message:send` | Mobile → Server | Send message |
| `message:receive` | Server → Mobile | Receive message |
| `message:sent` | Server → Mobile | Message sent confirmation |
| `typing:start` | Mobile → Server | Show typing indicator |
| `typing:admin-typing` | Server → Mobile | Admin is typing |
| `session:status-changed` | Server → Mobile | Status updated |
| `session:auto-resolved` | Server → Mobile | Session auto-resolved |
| `session:archived` | Server → Mobile | Session archived |

---

## Testing Checklist

- [ ] Can login and get token
- [ ] Can get/create chat session
- [ ] Can fetch existing messages
- [ ] Can connect to Socket.IO server
- [ ] Can identify as member
- [ ] Can send messages via Socket.IO
- [ ] Can receive messages in real-time
- [ ] Can handle disconnection and reconnect
- [ ] Can fallback to REST API if Socket.IO fails
- [ ] Can handle errors gracefully

---

## Need Help?

- Check backend logs: `ev-charging-backend/storage/logs/laravel.log`
- Check socket server: Console output from socket server process
- See full API docs: `MOBILE_CHAT_API.md`

