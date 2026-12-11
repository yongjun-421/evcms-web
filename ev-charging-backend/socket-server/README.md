# EV Charging Socket.IO Server

Real-time WebSocket server for customer service chat functionality.

## Installation

```bash
npm install
```

## Configuration

Copy `.env.example` to `.env` and configure:

```env
PORT=3001
NODE_ENV=development
FRONTEND_URL=http://localhost:5173
BACKEND_URL=http://localhost:8000
```

## Running the Server

### Development
```bash
npm run dev
```

### Production
```bash
npm start
```

## Features

- Real-time bidirectional communication
- Admin and member chat support
- Typing indicators
- Read receipts
- Auto-resolve inactive sessions (5 minutes)
- Connection management
- Health check endpoint

## API Endpoints

### Health Check
```
GET /health
```

Returns server status and connection counts.

## Socket Events

### Admin Events
- `admin:join` - Admin joins the system
- `admin:join-session` - Admin joins specific chat
- `admin:leave-session` - Admin leaves specific chat

### Member Events
- `member:initiate-chat` - Member starts a chat session

### Message Events
- `message:send` - Send a message
- `message:receive` - Receive a message
- `typing:start` - User starts typing
- `typing:stop` - User stops typing
- `messages:mark-read` - Mark messages as read

### Session Events
- `session:status-update` - Update session status
- `session:auto-resolved` - Session auto-resolved due to inactivity
- `session:archived` - Session archived

## Architecture

The server maintains:
- Active connections map (member ID → connection info)
- Admin connections set
- Inactivity timers for auto-resolution

Sessions are automatically resolved after 5 minutes of inactivity and archived 1 minute later.
