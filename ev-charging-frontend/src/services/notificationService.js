import BaseApiService from './BaseApiService'

/**
 * NotificationService - Handles all admin notification-related API calls
 * Provides methods for CRUD operations, sending notifications, and tracking progress
 */
class NotificationService extends BaseApiService {
  /**
   * Fetch notifications with filters, sorting, and pagination
   * @param {Object} filters - Filter parameters
   * @param {string} filters.search - Search query for title/body
   * @param {string} filters.status - Filter by status (Draft, Scheduled, Sending, Sent, Cancelled)
   * @param {string} filters.type - Filter by type (manual, promotional, automated, personal)
   * @param {string} filters.priority - Filter by priority (high, medium, low)
   * @param {string} filters.role - Filter by target role
   * @param {string} filters.date_from - Start date filter (ISO 8601)
   * @param {string} filters.date_to - End date filter (ISO 8601)
   * @param {string} filters.sort_by - Sort field (created_at, scheduled_at, status, priority)
   * @param {string} filters.sort_order - Sort direction (asc, desc)
   * @param {number} filters.per_page - Items per page (default: 10)
   * @param {number} filters.page - Page number (default: 1)
   * @returns {Promise<Object>} Response with notifications data and pagination
   */
  async fetchNotifications(filters = {}) {
    const params = {}

    // Add filters only if they have values
    if (filters.search) params.search = filters.search
    if (filters.status) params.status = filters.status
    if (filters.type) params.type = filters.type
    if (filters.priority) params.priority = filters.priority
    if (filters.role) params.role = filters.role
    if (filters.date_from) params.date_from = filters.date_from
    if (filters.date_to) params.date_to = filters.date_to
    if (filters.sort_by) params.sort_by = filters.sort_by
    if (filters.sort_order) params.sort_order = filters.sort_order
    if (filters.per_page) params.per_page = filters.per_page
    if (filters.page) params.page = filters.page

    return await this.get('/notifications', params)
  }

  /**
   * Get single notification by ID with progress data
   * @param {number} id - Notification ID
   * @returns {Promise<Object>} Response with notification data including progress
   */
  async getNotification(id) {
    return await this.get(`/notifications/${id}`)
  }

  /**
   * Create new notification
   * @param {Object} data - Notification data
   * @param {string} data.type - Notification type (manual, promotional, automated, personal)
   * @param {string} data.priority - Priority level (high, medium, low)
   * @param {Object} data.data - Notification content
   * @param {string} data.data.title - Notification title (max 100 chars)
   * @param {string} data.data.body - Notification body (max 500 chars)
   * @param {Object} data.data.action - Optional action configuration
   * @param {string} data.data.action.type - Action type (navigate, url)
   * @param {string} data.data.action.screen - Screen name (required if type is navigate)
   * @param {string} data.data.action.url - URL (required if type is url)
   * @param {Array<string>} data.roles - Array of target role names
   * @param {string} data.scheduled_at - Optional scheduled time (ISO 8601 UTC)
   * @returns {Promise<Object>} Response with created notification data
   */
  async createNotification(data) {
    return await this.post('/notifications', data)
  }

  /**
   * Update existing notification
   * @param {number} id - Notification ID
   * @param {Object} data - Updated notification data (same structure as create)
   * @returns {Promise<Object>} Response with updated notification data
   */
  async updateNotification(id, data) {
    return await this.put(`/notifications/${id}`, data)
  }

  /**
   * Delete notification
   * @param {number} id - Notification ID
   * @returns {Promise<Object>} Response with success message
   */
  async deleteNotification(id) {
    return await this.delete(`/notifications/${id}`)
  }

  /**
   * Send notification immediately
   * @param {number} id - Notification ID
   * @returns {Promise<Object>} Response with send results (sync) or processing status (async)
   * 
   * Response types:
   * - Sync (< 100 recipients): { success_count, failure_count, total_members, ... }
   * - Async (>= 100 recipients): { status: 'processing', message: '...' }
   */
  async sendNotification(id) {
    return await this.post(`/notifications/${id}/send`)
  }

  /**
   * Get notification sending progress
   * @param {number} id - Notification ID
   * @returns {Promise<Object>} Response with progress data
   * 
   * Progress data includes:
   * - total_recipients: Total number of recipients
   * - sent_count: Number of successfully sent notifications
   * - failed_count: Number of failed notifications
   * - percentage_complete: Completion percentage (0-100)
   * - success_rate: Success rate percentage (0-100)
   * - started_at: Start timestamp (ISO 8601)
   * - completed_at: Completion timestamp (ISO 8601) or null if still processing
   */
  async getNotificationProgress(id) {
    return await this.get(`/notifications/${id}/progress`)
  }
}

// Export singleton instance
export default new NotificationService()
