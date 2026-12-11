import { io } from 'socket.io-client'

class SocketService {
  constructor() {
    this.socket = null
    this.connected = false
  }

  connect(url = import.meta.env.VITE_SOCKET_URL || 'http://localhost:3001') {
    if (this.socket && this.connected) {
      console.log('Socket already connected')
      return this.socket
    }

    this.socket = io(url, {
      transports: ['websocket', 'polling'],
      reconnection: true,
      reconnectionDelay: 1000,
      reconnectionAttempts: 5
    })

    this.socket.on('connect', () => {
      console.log('Socket connected:', this.socket.id)
      this.connected = true
    })

    this.socket.on('disconnect', (reason) => {
      console.log('Socket disconnected:', reason)
      this.connected = false
    })

    this.socket.on('connect_error', (error) => {
      console.error('Socket connection error:', error)
    })

    return this.socket
  }

  disconnect() {
    if (this.socket) {
      this.socket.disconnect()
      this.socket = null
      this.connected = false
    }
  }

  // Admin joins the system
  adminJoin(adminId, adminName) {
    if (this.socket) {
      this.socket.emit('admin:join', { adminId, adminName })
    }
  }

  // Member initiates chat
  memberInitiateChat(memberId, memberName, sessionId) {
    if (this.socket) {
      this.socket.emit('member:initiate-chat', { memberId, memberName, sessionId })
    }
  }

  // Admin joins specific chat session
  adminJoinSession(sessionId) {
    if (this.socket) {
      this.socket.emit('admin:join-session', { sessionId })
    }
  }

  // Admin leaves specific chat session
  adminLeaveSession(sessionId) {
    if (this.socket) {
      this.socket.emit('admin:leave-session', { sessionId })
    }
  }

  // Send message
  sendMessage(sessionId, message, senderType, senderId, senderName) {
    if (this.socket) {
      this.socket.emit('message:send', {
        sessionId,
        message,
        senderType,
        senderId,
        senderName
      })
    }
  }

  // Typing indicators
  startTyping(sessionId, userType, userName) {
    if (this.socket) {
      this.socket.emit('typing:start', { sessionId, userType, userName })
    }
  }

  stopTyping(sessionId) {
    if (this.socket) {
      this.socket.emit('typing:stop', { sessionId })
    }
  }

  // Mark messages as read
  markMessagesAsRead(sessionId, userType) {
    if (this.socket) {
      this.socket.emit('messages:mark-read', { sessionId, userType })
    }
  }

  // Update session status
  updateSessionStatus(sessionId, status) {
    if (this.socket) {
      this.socket.emit('session:status-update', { sessionId, status })
    }
  }

  // Event listeners
  on(event, callback) {
    if (this.socket) {
      this.socket.on(event, callback)
    }
  }

  off(event, callback) {
    if (this.socket) {
      if (callback) {
        this.socket.off(event, callback)
      } else {
        this.socket.off(event)
      }
    }
  }

  // Helper methods for common events
  onMessageReceive(callback) {
    this.on('message:receive', callback)
  }

  onNewFromMember(callback) {
    this.on('message:new-from-member', callback)
  }

  onNewChatSession(callback) {
    this.on('chat:new-session', callback)
  }

  onTypingStart(callback) {
    this.on('typing:user-typing', callback)
  }

  onTypingStop(callback) {
    this.on('typing:user-stopped', callback)
  }

  onSessionStatusChanged(callback) {
    this.on('session:status-changed', callback)
  }

  onAdminJoined(callback) {
    this.on('admin:joined', callback)
  }

  onSessionJoined(callback) {
    this.on('admin:session-joined', callback)
  }

  // Check if connected
  isConnected() {
    return this.connected && this.socket && this.socket.connected
  }
}

export default new SocketService()
