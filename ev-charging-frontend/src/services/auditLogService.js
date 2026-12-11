import BaseApiService from './BaseApiService';

/**
 * AuditLogService - Handles all admin audit log-related API calls
 * Provides methods for fetching audit logs with filters and retrieving individual audit log details
 */
class AuditLogService extends BaseApiService {
  /**
   * Fetch audit logs with optional filters and pagination
   * 
   * @param {Object} filters - Filter parameters
   * @param {number} [filters.admin_id] - Filter by admin ID
   * @param {string} [filters.action] - Filter by action (created, updated, deleted)
   * @param {string} [filters.entity_type] - Filter by entity type (e.g., App\Models\Station)
   * @param {number} [filters.status_code] - Filter by HTTP status code
   * @param {string} [filters.date_from] - Start date (YYYY-MM-DD)
   * @param {string} [filters.date_to] - End date (YYYY-MM-DD)
   * @param {string} [filters.http_method] - Filter by HTTP method (GET, POST, PUT, DELETE)
   * @param {string} [filters.endpoint_path] - Search by endpoint path
   * @param {number} [filters.per_page=15] - Items per page
   * @param {number} [filters.page=1] - Page number
   * @returns {Promise<Object>} Response with data and pagination
   */
  async fetchAuditLogs(filters = {}) {
    const params = {};

    // Add filters only if they have values
    if (filters.admin_id) params.admin_id = filters.admin_id;
    if (filters.action) params.action = filters.action;
    if (filters.entity_type) params.entity_type = filters.entity_type;
    if (filters.status_code) params.status_code = filters.status_code;
    if (filters.date_from) params.date_from = filters.date_from;
    if (filters.date_to) params.date_to = filters.date_to;
    if (filters.http_method) params.http_method = filters.http_method;
    if (filters.endpoint_path) params.endpoint_path = filters.endpoint_path;
    if (filters.search) params.search = filters.search;
    if (filters.sort_by) params.sort_by = filters.sort_by;
    if (filters.sort_order) params.sort_order = filters.sort_order;
    
    // Always include pagination parameters
    params.per_page = filters.per_page || 15;
    params.page = filters.page || 1;

    return await this.get('/audit-logs', params);
  }

  /**
   * Get single audit log with details
   * 
   * @param {number} id - Audit log ID
   * @returns {Promise<Object>} Audit log object with admin details
   */
  async getAuditLog(id) {
    return await this.get(`/audit-logs/${id}`);
  }
}

// Export singleton instance
export default new AuditLogService();
