/**
 * Error Handler Utility
 * Provides standardized error handling for API responses
 * Maps HTTP status codes to user-friendly messages
 */

/**
 * Handle API errors and return user-friendly messages
 * @param {Error} error - Axios error object
 * @returns {Object} Formatted error object with message, type, and optional field errors
 * 
 * Return structure:
 * {
 *   message: string,     // User-friendly error message
 *   type: string,        // Error type (error, validation, network)
 *   errors: Object       // Field-specific errors (for 422 validation errors)
 * }
 */
export function handleApiError(error) {
  // Handle network errors (no response from server)
  if (!error.response) {
    return {
      message: 'Network error. Please check your connection.',
      type: 'network',
      errors: {}
    }
  }

  const status = error.response.status
  const data = error.response.data

  // Map HTTP status codes to user-friendly messages
  switch (status) {
    case 400:
      // Bad Request - Invalid request format or parameters
      return {
        message: data.message || 'Invalid request. Please check your input.',
        type: 'error',
        errors: {}
      }

    case 403:
      // Forbidden - User doesn't have permission
      return {
        message: data.message || 'You do not have permission to perform this action.',
        type: 'error',
        errors: {}
      }

    case 404:
      // Not Found - Resource doesn't exist
      return {
        message: data.message || 'Notification not found.',
        type: 'error',
        errors: {}
      }

    case 422:
      // Validation Error - Form validation failed
      return {
        message: data.message || 'Validation error. Please check the form.',
        type: 'validation',
        errors: data.errors || {}
      }

    case 429:
      // Rate Limit Exceeded - Too many requests or FCM quota exceeded
      return {
        message: data.message || 'Too many requests. Please try again later.',
        type: 'error',
        errors: {}
      }

    case 500:
      // Server Error - Internal server error
      return {
        message: data.message || 'Server error. Please try again.',
        type: 'error',
        errors: {}
      }

    default:
      // Unknown error
      return {
        message: data.message || 'An unexpected error occurred.',
        type: 'error',
        errors: {}
      }
  }
}

/**
 * Format validation errors for display
 * Converts Laravel validation error format to a flat object
 * @param {Object} errors - Validation errors object from API
 * @returns {Object} Formatted errors with field names as keys
 * 
 * Example input:
 * {
 *   "data.title": ["The title field is required."],
 *   "roles": ["At least one role must be selected."]
 * }
 * 
 * Example output:
 * {
 *   "data.title": "The title field is required.",
 *   "roles": "At least one role must be selected."
 * }
 */
export function formatValidationErrors(errors) {
  const formatted = {}

  for (const [field, messages] of Object.entries(errors)) {
    // Take the first error message for each field
    formatted[field] = Array.isArray(messages) ? messages[0] : messages
  }

  return formatted
}

/**
 * Check if error is a validation error
 * @param {Object} error - Error object from handleApiError
 * @returns {boolean} True if validation error
 */
export function isValidationError(error) {
  return error.type === 'validation' && Object.keys(error.errors).length > 0
}

/**
 * Check if error is a network error
 * @param {Object} error - Error object from handleApiError
 * @returns {boolean} True if network error
 */
export function isNetworkError(error) {
  return error.type === 'network'
}
