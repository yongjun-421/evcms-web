import api from './api'

class ChatService {
  // Get all chat sessions with filters
  async getChatSessions(params = {}) {
    const response = await api.get('/chat', { params })
    return response.data
  }

  // Get resolved chat sessions (history)
  async getArchivedSessions(params = {}) {
    const response = await api.get('/chat/archived', { params })
    return response.data
  }

  // Get closed/archived chat sessions (separate from resolved)
  async getClosedSessions(params = {}) {
    const response = await api.get('/chat/closed', { params })
    return response.data
  }

  // Get single chat session
  async getChatSession(id) {
    const response = await api.get(`/chat/${id}`)
    return response.data
  }

  // Get messages for a chat session
  async getMessages(sessionId, params = {}) {
    const response = await api.get(`/chat/${sessionId}/messages`, { params })
    return response.data
  }

  // Update chat status
  async updateStatus(sessionId, status) {
    const response = await api.put(`/chat/${sessionId}/status`, { status })
    return response.data
  }

  // Assign admin to chat
  async assignAdmin(sessionId, adminId) {
    const response = await api.put(`/chat/${sessionId}/assign`, { admin_id: adminId })
    return response.data
  }

  // Get unread count
  async getUnreadCount() {
    const response = await api.get('/chat/unread-count')
    return response.data
  }

  // Get chat statistics
  async getStatistics() {
    const response = await api.get('/chat/statistics')
    return response.data
  }

  // Mark messages as read
  async markAsRead(sessionId) {
    try {
      const response = await api.post(`/chat/${sessionId}/mark-read`)
      return response.data
    } catch (error) {
      console.error('Error marking as read:', error)
      throw error
    }
  }

  // Export chat as PDF
  async exportPdf(sessionId) {
    try {
      const response = await api.get(`/chat/${sessionId}/export/pdf`, {
        responseType: 'blob', // Important: tells axios to handle binary data
      })
      
      // Check if response is actually an error (blob error responses need special handling)
      if (response.data instanceof Blob && response.data.type === 'application/json') {
        // Error response returned as blob - convert to text to get error message
        const errorText = await response.data.text()
        const errorData = JSON.parse(errorText)
        throw new Error(errorData.message || 'Failed to export PDF')
      }
      
      // Create a blob URL and trigger download
      const blob = new Blob([response.data], { type: 'application/pdf' })
      const url = window.URL.createObjectURL(blob)
      const link = document.createElement('a')
      link.href = url
      link.download = `chat-transcript-${sessionId}-${new Date().toISOString().split('T')[0]}.pdf`
      document.body.appendChild(link)
      link.click()
      document.body.removeChild(link)
      window.URL.revokeObjectURL(url)
    } catch (error) {
      console.error('Error exporting PDF:', error)
      // Extract meaningful error message
      const errorMessage = error.response?.data?.message || error.message || 'Failed to export PDF'
      throw new Error(errorMessage)
    }
  }

  // Export chat as CSV
  async exportCsv(sessionId) {
    try {
      const response = await api.get(`/chat/${sessionId}/export/csv`, {
        responseType: 'blob', // Important: tells axios to handle binary data
      })
      
      // Create a blob URL and trigger download
      const blob = new Blob([response.data], { type: 'text/csv' })
      const url = window.URL.createObjectURL(blob)
      const link = document.createElement('a')
      link.href = url
      link.download = `chat-transcript-${sessionId}-${new Date().toISOString().split('T')[0]}.csv`
      document.body.appendChild(link)
      link.click()
      document.body.removeChild(link)
      window.URL.revokeObjectURL(url)
    } catch (error) {
      console.error('Error exporting CSV:', error)
      throw error
    }
  }
}

export default new ChatService()
