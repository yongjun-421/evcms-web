const express = require('express');
const http = require('http');
const socketIo = require('socket.io');
const cors = require('cors');
const axios = require('axios');
require('dotenv').config();

const app = express();
app.use(cors());
app.use(express.json());

const server = http.createServer(app);
const io = socketIo(server, {
  cors: {
    origin: "*", // Allow all origins for testing (restrict in production)
    methods: ["GET", "POST"],
    credentials: true
  }
});

// Store active connections
const activeConnections = new Map();
const adminConnections = new Set();
const inactivityTimers = new Map();
const archivingTimers = new Map(); // Separate timers for archiving resolved sessions

const INACTIVITY_TIMEOUT = 30 * 1000; // 30 seconds (for testing - change back to 5 * 60 * 1000 for production)
const ARCHIVE_DELAY = 60 * 1000; // 1 minute after resolution before archiving

// Helper function to notify admins
function notifyAdmins(event, data) {
  adminConnections.forEach(socketId => {
    io.to(socketId).emit(event, data);
  });
}

// Helper function to clear inactivity timer (auto-resolve disabled - only manual resolve allowed)
// This function now only clears existing timers but does not set new ones
async function resetInactivityTimer(sessionId, lastActivityAt = null) {
  // Clear existing inactivity timer if it exists
  if (inactivityTimers.has(sessionId)) {
    clearTimeout(inactivityTimers.get(sessionId));
    inactivityTimers.delete(sessionId);
    console.log(`Cleared inactivity timer for session ${sessionId} (auto-resolve is disabled)`);
  }
  
  // Don't clear archiving timer here - it should continue even if there's new activity
  // The archiving timer only fires once when a session is resolved

  // Auto-resolve functionality has been disabled
  // Sessions can only be resolved manually via the "Mark as Resolved" button
  // No new timers will be set
}

io.on('connection', (socket) => {
  console.log('User connected:', socket.id);

  // Admin joins the system
  socket.on('admin:join', (data) => {
    const { adminId, adminName } = data;
    socket.adminId = adminId;
    socket.userType = 'admin';
    adminConnections.add(socket.id);
    
    console.log(`Admin ${adminName} (${adminId}) joined`);
    
    socket.emit('admin:joined', { success: true });
  });

  // Member requests to create a new session
  socket.on('member:create-session', async (data) => {
    const { memberId, memberName } = data;
    
    try {
      const response = await axios.post(`${process.env.BACKEND_URL}/api/webhook/chat/create-session`, {
        member_id: memberId,
        member_name: memberName
      });
      
      socket.emit('member:session-created', {
        session_id: response.data.session_id,
        message: response.data.message
      });
      
      console.log(`Created new chat session ${response.data.session_id} for member ${memberId}`);
    } catch (error) {
      console.error('Error creating chat session:', error.message);
      socket.emit('member:session-error', {
        error: error.message,
        details: error.response?.data || null
      });
    }
  });

  // Member initiates chat
  socket.on('member:initiate-chat', async (data) => {
    const { memberId, memberName, sessionId } = data;
    
    let finalSessionId = sessionId;
    
    // If no sessionId provided, create a new session
    if (!finalSessionId) {
      try {
        const response = await axios.post(`${process.env.BACKEND_URL}/api/webhook/chat/create-session`, {
          member_id: memberId,
          member_name: memberName
        });
        finalSessionId = response.data.session_id;
        console.log(`Created new chat session ${finalSessionId} for member ${memberId}`);
      } catch (error) {
        console.error('Error creating chat session:', error.message);
        console.error('Full error:', error);
        if (error.response) {
          console.error('Backend response status:', error.response.status);
          console.error('Backend response data:', error.response.data);
        }
        if (error.request) {
          console.error('Request was made but no response received. Backend URL:', process.env.BACKEND_URL);
        }
        socket.emit('member:chat-initiated', { 
          success: false, 
          error: error.response?.data?.message || error.message || 'Failed to create chat session' 
        });
        return;
      }
    }
    
    socket.memberId = memberId;
    socket.userType = 'member';
    socket.sessionId = finalSessionId;
    
    // Join session room
    socket.join(`session:${finalSessionId}`);
    
    activeConnections.set(memberId, {
      socketId: socket.id,
      sessionId: finalSessionId,
      memberName,
      joinedAt: new Date()
    });

    // Auto-resolve disabled - sessions can only be resolved manually
    // Clear any existing timers (if any) but don't set new ones
    resetInactivityTimer(finalSessionId);

    console.log(`Member ${memberName} (${memberId}) initiated chat session ${finalSessionId}`);

    // Notify all admins about new chat
    notifyAdmins('chat:new-session', {
      sessionId: finalSessionId,
      memberId,
      memberName,
      timestamp: new Date()
    });

    socket.emit('member:chat-initiated', { success: true, sessionId: finalSessionId });
  });

  // Admin joins specific chat session
  socket.on('admin:join-session', async (data) => {
    const { sessionId } = data;
    socket.join(`session:${sessionId}`);
    
    console.log(`Admin ${socket.adminId} joined session ${sessionId}`);
    
    // Auto-resolve disabled - sessions can only be resolved manually
    // Clear any existing timers (if any) but don't set new ones
    resetInactivityTimer(sessionId);
    
    socket.emit('admin:session-joined', { success: true, sessionId });
  });

  // Admin leaves specific chat session
  socket.on('admin:leave-session', (data) => {
    const { sessionId } = data;
    socket.leave(`session:${sessionId}`);
    
    console.log(`Admin ${socket.adminId} left session ${sessionId}`);
  });

  // Send message
  socket.on('message:send', async (data) => {
    const { sessionId, message, senderType, senderId, senderName } = data;
    
    const messageData = {
      sessionId,
      message,
      senderType,
      senderId,
      senderName,
      timestamp: new Date(),
      socketId: socket.id
    };

    // Save message to database via Laravel API webhook
    let lastActivityAt = null;
    try {
      const response = await axios.post(`${process.env.BACKEND_URL}/api/webhook/chat/${sessionId}/message`, {
        message: message,
        sender_type: senderType,
        sender_id: senderId
      });
      console.log(`Message saved to database for session ${sessionId}`);
      
      // Get last_activity_at from response if available
      if (response.data && response.data.data && response.data.data.session) {
        lastActivityAt = response.data.data.session.last_activity_at;
      }
    } catch (error) {
      console.error('Error saving message to database:', error.message);
      if (error.response) {
        console.error('Response data:', error.response.data);
        console.error('Response status:', error.response.status);
      }
    }

    // Auto-resolve disabled - sessions can only be resolved manually
    // Clear any existing timers (if any) but don't set new ones
    resetInactivityTimer(sessionId, lastActivityAt);

    // Broadcast to all users in the session
    io.to(`session:${sessionId}`).emit('message:receive', messageData);

    // If member sent message, notify admins
    if (senderType === 'member') {
      notifyAdmins('message:new-from-member', {
        sessionId,
        memberId: senderId,
        memberName: senderName,
        message,
        timestamp: new Date()
      });
    }

    console.log(`Message sent in session ${sessionId} by ${senderType} ${senderId}`);
  });

  // Typing indicator
  socket.on('typing:start', (data) => {
    const { sessionId, userType, userName } = data;
    socket.to(`session:${sessionId}`).emit('typing:user-typing', {
      sessionId,
      userType,
      userName
    });
  });

  socket.on('typing:stop', (data) => {
    const { sessionId } = data;
    socket.to(`session:${sessionId}`).emit('typing:user-stopped');
  });

  // Mark messages as read
  socket.on('messages:mark-read', (data) => {
    const { sessionId, userType } = data;
    io.to(`session:${sessionId}`).emit('messages:marked-read', {
      sessionId,
      userType
    });
  });

  // Session status update
  socket.on('session:status-update', (data) => {
    const { sessionId, status } = data;
    
    // Clear inactivity timer if resolved
    if (status === 'resolved' && inactivityTimers.has(sessionId)) {
      clearTimeout(inactivityTimers.get(sessionId));
      inactivityTimers.delete(sessionId);
      console.log(`Cleared inactivity timer for manually resolved session ${sessionId}`);
    }
    
    // If manually resolved, set up archiving timer
    if (status === 'resolved') {
      // Clear any existing archiving timer for this session
      if (archivingTimers.has(sessionId)) {
        clearTimeout(archivingTimers.get(sessionId));
        archivingTimers.delete(sessionId);
      }
      
      // Set up new archiving timer (1 minute after resolution)
      console.log(`Setting up archiving timer for manually resolved session ${sessionId} (will archive in 1 minute)`);
      const archiveTimer = setTimeout(async () => {
        try {
          console.log(`Archiving manually resolved session ${sessionId} and changing status to closed`);
          const archiveResponse = await axios.post(`${process.env.BACKEND_URL}/api/webhook/chat/${sessionId}/archive`);
          console.log(`Successfully archived session ${sessionId}:`, archiveResponse.data?.message || 'OK');
          
          const archivedData = { 
            sessionId,
            status: 'closed'  // Status changed to closed
          };
          io.to(`session:${sessionId}`).emit('session:archived', archivedData);
          // Also notify all admins globally about status change
          notifyAdmins('session:archived', archivedData);
          // Also emit status change event
          notifyAdmins('session:status-changed', {
            sessionId,
            status: 'closed',
            message: 'Chat session has been closed and archived'
          });
          
          // Clean up timer
          archivingTimers.delete(sessionId);
        } catch (error) {
          console.error('Error archiving manually resolved session:', error.message);
          if (error.response) {
            console.error('Archive error response:', error.response.status, error.response.data);
          }
          // Clean up timer even on error
          archivingTimers.delete(sessionId);
        }
      }, ARCHIVE_DELAY);
      
      archivingTimers.set(sessionId, archiveTimer);
    }
    
    io.to(`session:${sessionId}`).emit('session:status-changed', {
      sessionId,
      status,
      timestamp: new Date()
    });
  });

  // Disconnect
  socket.on('disconnect', () => {
    console.log('User disconnected:', socket.id);

    // Remove from admin connections
    if (socket.userType === 'admin') {
      adminConnections.delete(socket.id);
      console.log(`Admin ${socket.adminId} disconnected`);
    }

    // Remove from active connections
    if (socket.userType === 'member' && socket.memberId) {
      activeConnections.delete(socket.memberId);
      console.log(`Member ${socket.memberId} disconnected`);
      
      // Notify admins
      if (socket.sessionId) {
        notifyAdmins('member:disconnected', {
          sessionId: socket.sessionId,
          memberId: socket.memberId
        });
      }
    }
  });
});

// Health check endpoint
app.get('/health', (req, res) => {
  res.json({
    status: 'ok',
    activeConnections: activeConnections.size,
    adminConnections: adminConnections.size,
    timestamp: new Date()
  });
});

// Auto-resolve has been disabled - sessions can only be resolved manually
// This function is kept for backwards compatibility but no longer sets timers
async function initializeSessionTimers() {
  // Auto-resolve is disabled - no timers need to be initialized
  // Sessions can only be resolved manually via the "Mark as Resolved" button
  console.log('Auto-resolve is disabled - sessions can only be resolved manually');
}

const PORT = process.env.PORT || 3001;
server.listen(PORT, '0.0.0.0', async () => {
  console.log(`Socket.IO server running on port ${PORT}`);
  console.log(`Environment: ${process.env.NODE_ENV}`);
  
  // Auto-resolve is disabled - sessions can only be resolved manually
  await initializeSessionTimers();
});
