import BaseApiService from './BaseApiService'
import StationTransformer from './transformers/StationTransformer'

/**
 * StationService - Handles all station-related API calls
 */
class StationService extends BaseApiService {
  /**
   * Get list of stations with filtering, sorting, and pagination
   * @param {Object} filters - Filter parameters
   * @param {string} filters.search - Search by name, operator, or address
   * @param {string} filters.status - Filter by status (active, inactive)
   * @param {string} filters.location - Filter by location/address
   * @param {string} filters.operator - Filter by operator name
   * @param {string} filters.connector_type - Filter by charger connector type
   * @param {string} filters.sort_by - Sort field (name, status, location, operator)
   * @param {string} filters.sort_order - Sort order (asc, desc)
   * @param {number} filters.per_page - Items per page (1-100)
   * @param {number} filters.page - Page number
   * @returns {Promise<Object>} Response with stations data and pagination
   */
  async getStations(filters = {}) {
    const params = {}

    // Add filters only if they have values
    if (filters.search) params.search = filters.search
    if (filters.status) params.status = filters.status
    if (filters.location) params.location = filters.location
    if (filters.operator) params.operator = filters.operator
    if (filters.connector_type) params.connector_type = filters.connector_type
    if (filters.sort_by) params.sort_by = filters.sort_by
    if (filters.sort_order) params.sort_order = filters.sort_order
    if (filters.per_page) params.per_page = filters.per_page
    if (filters.page) params.page = filters.page

    const response = await this.get('/stations', params)

    // Transform stations data to frontend format
    if (response.data && Array.isArray(response.data)) {
      response.data = response.data.map((station) => StationTransformer.toFrontend(station))
    }

    return response
  }

  /**
   * Get single station by ID
   * @param {number} id - Station ID
   * @returns {Promise<Object>} Response with station data
   */
  async getStation(id) {
    const response = await this.get(`/stations/${id}`)

    // Transform station data to frontend format
    if (response.data) {
      response.data = StationTransformer.toFrontend(response.data)
    }

    return response
  }

  /**
   * Create new station
   * @param {Object} stationData - Station data
   * @param {string} stationData.name - Station name
   * @param {string} stationData.operator - Operator name
   * @param {string} stationData.location - Address
   * @param {File} stationData.picture - Station image file
   * @param {string} stationData.operatingHours - Operating hours
   * @returns {Promise<Object>} Response with created station data
   */
  async createStation(stationData) {
    // Transform to backend format
    const backendData = StationTransformer.toBackend(stationData)

    // Create FormData for multipart/form-data request
    const formData = new FormData()

    // Add all fields to FormData
    Object.keys(backendData).forEach((key) => {
      if (backendData[key] !== null && backendData[key] !== undefined) {
        formData.append(key, backendData[key])
      }
    })

    const response = await this.post('/stations', formData, {
      headers: {
        'Content-Type': 'multipart/form-data'
      }
    })

    // Transform response data to frontend format
    if (response.data) {
      response.data = StationTransformer.toFrontend(response.data)
    }

    return response
  }

  /**
   * Update existing station
   * @param {number} id - Station ID
   * @param {Object} stationData - Station data (partial updates supported)
   * @returns {Promise<Object>} Response with updated station data
   */
  async updateStation(id, stationData) {
    // Transform to backend format
    const backendData = StationTransformer.toBackend(stationData)

    let response

    // Check if picture is being updated (File object)
    const hasPicture = backendData.picture instanceof File

    if (hasPicture) {
      // Use FormData for multipart/form-data request
      const formData = new FormData()

      Object.keys(backendData).forEach((key) => {
        if (backendData[key] !== null && backendData[key] !== undefined) {
          formData.append(key, backendData[key])
        }
      })

      // Use POST with _method override for FormData compatibility
      formData.append('_method', 'PUT')

      response = await this.post(`/stations/${id}`, formData, {
        headers: {
          'Content-Type': 'multipart/form-data'
        }
      })
    } else {
      // Use regular PUT request for JSON data
      response = await this.put(`/stations/${id}`, backendData)
    }

    // Transform response data to frontend format
    if (response.data) {
      response.data = StationTransformer.toFrontend(response.data)
    }

    return response
  }

  /**
   * Delete station
   * @param {number} id - Station ID
   * @returns {Promise<Object>} Response with success message
   */
  async deleteStation(id) {
    return await this.delete(`/stations/${id}`)
  }
}

export default new StationService()
