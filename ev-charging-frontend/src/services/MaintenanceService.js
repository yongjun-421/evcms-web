import BaseApiService from './BaseApiService'
import MaintenanceTransformer from './transformers/MaintenanceTransformer'

/**
 * MaintenanceService - Handles all maintenance-related API calls
 */
class MaintenanceService extends BaseApiService {
  /**
   * Get list of maintenance records with filtering and pagination
   * @param {Object} filters - Filter parameters
   * @param {number} filters.charger_id - Filter by charger ID
   * @param {number} filters.station_id - Filter by station ID
   * @param {string} filters.status - Filter by status (scheduled, in-progress, completed, overdue)
   * @param {string} filters.repair_type - Filter by repair type
   * @param {string} filters.start_date - Filter by start date (YYYY-MM-DD)
   * @param {string} filters.end_date - Filter by end date (YYYY-MM-DD)
   * @param {number} filters.per_page - Items per page (1-100)
   * @param {number} filters.page - Page number
   * @returns {Promise<Object>} Response with maintenance records and pagination
   */
  async getMaintenanceRecords(filters = {}) {
    const params = {}

    // Add filters only if they have values
    if (filters.charger_id) params.charger_id = filters.charger_id
    if (filters.station_id) params.station_id = filters.station_id
    if (filters.status) params.status = filters.status
    if (filters.repair_type) params.repair_type = filters.repair_type
    if (filters.start_date) params.start_date = filters.start_date
    if (filters.end_date) params.end_date = filters.end_date
    if (filters.per_page) params.per_page = filters.per_page
    if (filters.page) params.page = filters.page

    const response = await this.get('/maintenance', params)

    // Transform maintenance data to frontend format
    if (response.data && Array.isArray(response.data)) {
      response.data = response.data.map((maintenance) =>
        MaintenanceTransformer.toFrontend(maintenance)
      )
    }

    return response
  }

  /**
   * Get single maintenance record by ID
   * @param {number} id - Maintenance record ID
   * @returns {Promise<Object>} Response with maintenance record data
   */
  async getMaintenanceRecord(id) {
    const response = await this.get(`/maintenance/${id}`)

    // Transform maintenance data to frontend format
    if (response.data) {
      response.data = MaintenanceTransformer.toFrontend(response.data)
    }

    return response
  }

  /**
   * Create new maintenance record
   * @param {Object} maintenanceData - Maintenance data
   * @param {number} maintenanceData.chargerId - Charger ID
   * @param {string} maintenanceData.performedBy - Technician name
   * @param {string} maintenanceData.maintenanceType - Type of repair/maintenance
   * @param {string} maintenanceData.notes - Detailed description
   * @param {number} maintenanceData.cost - Maintenance cost
   * @param {string} maintenanceData.status - Status (scheduled, in-progress, completed, overdue)
   * @param {string} maintenanceData.startDate - Start date (YYYY-MM-DD)
   * @param {string} maintenanceData.endDate - End date (YYYY-MM-DD)
   * @param {string} maintenanceData.startTime - Start timestamp (YYYY-MM-DD HH:MM:SS)
   * @param {string} maintenanceData.endTime - End timestamp (YYYY-MM-DD HH:MM:SS)
   * @param {Array<File>} maintenanceData.attachments - Attachment files
   * @returns {Promise<Object>} Response with created maintenance record
   */
  async createMaintenance(maintenanceData) {
    // Transform to backend format
    const backendData = MaintenanceTransformer.toBackend(maintenanceData)

    // Create FormData for multipart/form-data request
    const formData = new FormData()

    // Add all fields to FormData except attachments
    Object.keys(backendData).forEach((key) => {
      if (key !== 'attachments' && backendData[key] !== null && backendData[key] !== undefined) {
        formData.append(key, backendData[key])
      }
    })

    // Add attachments as array
    if (backendData.attachments && Array.isArray(backendData.attachments)) {
      backendData.attachments.forEach((file) => {
        formData.append('attachments[]', file)
      })
    }

    const response = await this.post('/maintenance', formData, {
      headers: {
        'Content-Type': 'multipart/form-data'
      }
    })

    // Transform response data to frontend format
    if (response.data) {
      response.data = MaintenanceTransformer.toFrontend(response.data)
    }

    return response
  }

  /**
   * Update existing maintenance record
   * @param {number} id - Maintenance record ID
   * @param {Object} maintenanceData - Maintenance data (partial updates supported)
   * @returns {Promise<Object>} Response with updated maintenance record
   */
  async updateMaintenance(id, maintenanceData) {
    // Transform to backend format
    const backendData = MaintenanceTransformer.toBackend(maintenanceData)

    let response

    // Check if attachments are being updated (File objects)
    const hasAttachments =
      backendData.attachments &&
      Array.isArray(backendData.attachments) &&
      backendData.attachments.some((item) => item instanceof File)

    if (hasAttachments) {
      // Use FormData for multipart/form-data request
      const formData = new FormData()

      Object.keys(backendData).forEach((key) => {
        if (key !== 'attachments' && backendData[key] !== null && backendData[key] !== undefined) {
          formData.append(key, backendData[key])
        }
      })

      // Add attachments as array
      backendData.attachments.forEach((file) => {
        if (file instanceof File) {
          formData.append('attachments[]', file)
        }
      })

      // Use POST with _method override for FormData compatibility
      formData.append('_method', 'PUT')

      response = await this.post(`/maintenance/${id}`, formData, {
        headers: {
          'Content-Type': 'multipart/form-data'
        }
      })
    } else {
      // Use regular PUT request for JSON data
      response = await this.put(`/maintenance/${id}`, backendData)
    }

    // Transform response data to frontend format
    if (response.data) {
      response.data = MaintenanceTransformer.toFrontend(response.data)
    }

    return response
  }

  /**
   * Delete maintenance record
   * @param {number} id - Maintenance record ID
   * @returns {Promise<Object>} Response with success message
   */
  async deleteMaintenance(id) {
    return await this.delete(`/maintenance/${id}`)
  }

  /**
   * Get maintenance calendar view
   * @param {Object} filters - Filter parameters
   * @param {string} filters.start_date - Calendar start date (YYYY-MM-DD) - Required
   * @param {string} filters.end_date - Calendar end date (YYYY-MM-DD) - Required
   * @param {number} filters.station_id - Filter by station ID
   * @param {number} filters.charger_id - Filter by charger ID
   * @param {string} filters.status - Filter by status
   * @returns {Promise<Object>} Response with maintenance calendar data
   */
  async getMaintenanceCalendar(filters = {}) {
    const params = {}

    // Required parameters
    if (!filters.start_date || !filters.end_date) {
      throw new Error('start_date and end_date are required for calendar view')
    }

    params.start_date = filters.start_date
    params.end_date = filters.end_date

    // Optional filters
    if (filters.station_id) params.station_id = filters.station_id
    if (filters.charger_id) params.charger_id = filters.charger_id
    if (filters.status) params.status = filters.status

    const response = await this.get('/maintenance/calendar', params)

    // Transform maintenance data to frontend format
    if (response.data && Array.isArray(response.data)) {
      response.data = response.data.map((maintenance) => ({
        id: maintenance.id,
        title: maintenance.title,
        chargerId: maintenance.charger_id,
        charger: maintenance.charger,
        start: maintenance.start,
        end: maintenance.end,
        status: maintenance.status,
        description: maintenance.description,
        performedBy: maintenance.performed_by,
        cost: maintenance.cost
      }))
    }

    return response
  }
}

export default new MaintenanceService()
