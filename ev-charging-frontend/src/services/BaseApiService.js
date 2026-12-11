import api from './api'

/**
 * Base API Service class providing common functionality for all API services
 * Handles HTTP methods, error processing, and data extraction
 */
class BaseApiService {
  constructor() {
    this.api = api
  }

  /**
   * Perform GET request
   * @param {string} url - API endpoint URL
   * @param {Object} params - Query parameters
   * @returns {Promise<Object>} Response data
   */
  async get(url, params = {}) {
    try {
      const response = await this.api.get(url, { params })
      return this.extractData(response)
    } catch (error) {
      throw this.handleError(error)
    }
  }

  /**
   * Perform POST request
   * @param {string} url - API endpoint URL
   * @param {Object|FormData} data - Request body data
   * @param {Object} config - Additional axios config
   * @returns {Promise<Object>} Response data
   */
  async post(url, data, config = {}) {
    try {
      const response = await this.api.post(url, data, config)
      return this.extractData(response)
    } catch (error) {
      throw this.handleError(error)
    }
  }

  /**
   * Perform PUT request
   * @param {string} url - API endpoint URL
   * @param {Object|FormData} data - Request body data
   * @param {Object} config - Additional axios config
   * @returns {Promise<Object>} Response data
   */
  async put(url, data, config = {}) {
    try {
      const response = await this.api.put(url, data, config)
      return this.extractData(response)
    } catch (error) {
      throw this.handleError(error)
    }
  }

  /**
   * Perform DELETE request
   * @param {string} url - API endpoint URL
   * @returns {Promise<Object>} Response data
   */
  async delete(url) {
    try {
      const response = await this.api.delete(url)
      return this.extractData(response)
    } catch (error) {
      throw this.handleError(error)
    }
  }

  /**
   * Standardized error handling
   * @param {Error} error - Axios error object
   * @returns {Object} Standardized error object
   */
  handleError(error) {
    const standardError = {
      type: 'unknown',
      message: 'An unexpected error occurred',
      errors: {},
      statusCode: null
    }

    if (!error.response) {
      // Network error
      standardError.type = 'network'
      standardError.message = 'Network error. Please check your connection.'
      return standardError
    }

    const { status, data } = error.response
    standardError.statusCode = status

    switch (status) {
      case 401:
        standardError.type = 'auth'
        standardError.message = data.message || 'Authentication required. Please log in.'
        break

      case 403:
        standardError.type = 'auth'
        standardError.message = data.message || 'You do not have permission to perform this action.'
        break

      case 404:
        standardError.type = 'not_found'
        standardError.message = data.message || 'Resource not found.'
        break

      case 422:
        standardError.type = 'validation'
        standardError.message = data.message || 'Validation error occurred.'
        standardError.errors = data.errors || {}
        break

      case 500:
        standardError.type = 'server'
        standardError.message = data.message || 'Server error. Please try again later.'
        break

      default:
        standardError.type = 'server'
        standardError.message = data.message || 'An error occurred. Please try again.'
    }

    return standardError
  }

  /**
   * Extract data from successful response
   * @param {Object} response - Axios response object
   * @returns {Object} Extracted data with pagination if present
   */
  extractData(response) {
    const result = {
      success: response.data.success !== false,
      message: response.data.message || null,
      data: null,
      pagination: null
    }

    // Extract main data
    if (response.data.data !== undefined) {
      result.data = response.data.data
    } else {
      result.data = response.data
    }

    // Extract pagination metadata if present
    if (response.data.pagination) {
      result.pagination = this.extractPagination(response)
    }

    return result
  }

  /**
   * Extract pagination metadata from response
   * @param {Object} response - Axios response object
   * @returns {Object} Pagination metadata
   */
  extractPagination(response) {
    const pagination = response.data.pagination || {}

    return {
      currentPage: pagination.current_page || 1,
      perPage: pagination.per_page || 15,
      total: pagination.total || 0,
      lastPage: pagination.last_page || 1,
      from: pagination.from || 0,
      to: pagination.to || 0
    }
  }
}

export default BaseApiService
