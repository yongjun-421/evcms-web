/**
 * Message Handler Module
 * Handles saving messages to Laravel backend
 */

const axios = require('axios');

class MessageHandler {
  constructor(backendUrl) {
    this.backendUrl = backendUrl;
  }

  /**
   * Save message to database via Laravel API
   */
  async saveMessage(sessionId, messageData) {
    try {
      const response = await axios.post(
        `${this.backendUrl}/api/admin/chat/${sessionId}/messages`,
        {
          message: messageData.message,
          sender_type: messageData.senderType,
          sender_id: messageData.senderId,
        }
      );
      
      return response.data;
    } catch (error) {
      console.error('Error saving message to database:', error.message);
      throw error;
    }
  }

  /**
   * Update session activity timestamp
   */
  async updateSessionActivity(sessionId) {
    try {
      await axios.put(
        `${this.backendUrl}/api/admin/chat/${sessionId}/activity`,
        {
          last_activity_at: new Date().toISOString()
        }
      );
    } catch (error) {
      console.error('Error updating session activity:', error.message);
    }
  }
}

module.exports = MessageHandler;
