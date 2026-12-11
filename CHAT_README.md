# Customer Service Chat System

Real-time customer service chat integrated into the EV Charging admin panel.

## Setup (For New Team Members)

### First Time Setup

Run the installation script:

**Windows:**
```bash
install-chat-system.bat
```

**Linux/Mac:**
```bash
chmod +x install-chat-system.sh
./install-chat-system.sh
```

This will:
- Install socket server dependencies
- Install frontend dependencies  
- Run database migrations

### After Setup - Start Services

```bash
# Terminal 1 - Laravel Backend
cd ev-charging-backend
php artisan serve

# Terminal 2 - Socket Server
cd ev-charging-backend/socket-server
npm run dev

# Terminal 3 - Vue Frontend
cd ev-charging-frontend
npm run dev
```

### Access Chat

1. Login to admin panel: `http://localhost:5173`
2. Click **"Live Chat"** in sidebar
3. Start chatting!

## Features

- ✅ Real-time messaging via Socket.IO
- ✅ Message persistence to database
- ✅ Typing indicators
- ✅ Read receipts
- ✅ Status management (open/resolved/escalated)
- ✅ Search and filters
- ✅ Export to PDF/CSV
- ✅ Auto-resolve inactive chats (5 min)
- ✅ Statistics dashboard

## Architecture

```
Vue Frontend ←→ Socket.IO Server ←→ Laravel Backend
   (UI)         (Real-time)          (API + DB)
```

## Configuration

### Socket Server
File: `ev-charging-backend/socket-server/.env`
```env
PORT=3001
FRONTEND_URL=http://localhost:5173
BACKEND_URL=http://localhost:8000
```

### Laravel
File: `ev-charging-backend/.env`
```env
# No special config needed
```

## Database Tables

- `chat_sessions` - Chat sessions with status tracking
- `chat_messages` - Individual messages

## API Endpoints

All routes under `/api/admin/chat/*`:
- `GET /statistics` - Get chat statistics
- `GET /` - List active chats
- `GET /{id}` - Get chat session with messages
- `PUT /{id}/status` - Update status
- `GET /{id}/export/pdf` - Export as PDF
- `GET /{id}/export/csv` - Export as CSV

## Socket Events

### Admin Events
- `admin:join` - Join as admin
- `admin:join-session` - Join specific chat
- `message:send` - Send message

### Received Events
- `message:receive` - New message
- `typing:user-typing` - User typing
- `session:status-changed` - Status updated

## Troubleshooting

### Socket won't connect
```bash
# Check if running
curl http://localhost:3001/health

# Restart
cd ev-charging-backend/socket-server
npm run dev
```

### Messages not saving
- Check Laravel logs: `storage/logs/laravel.log`
- Verify socket server can reach Laravel API
- Check webhook endpoint: `/api/webhook/chat/{id}/message`

### No chats showing
- Check database: `SELECT * FROM chat_sessions;`
- Create test data: `php artisan db:seed --class=ChatTestSeeder`

## Production Deployment

See **DEPLOYMENT_GUIDE.md** for complete production setup instructions.

## Support

- Socket Server Docs: `ev-charging-backend/socket-server/README.md`
- Deployment Guide: `DEPLOYMENT_GUIDE.md`

---

**Version:** 1.0.0  
**Status:** Production Ready
