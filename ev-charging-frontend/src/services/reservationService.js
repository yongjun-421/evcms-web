import api from './api'

export const reservationService = {
  /**
   * Get reservation overview/statistics
   */
  async getOverview() {
    const response = await api.get('/reservations/overview')
    return response.data
  },

  /**
   * Get paginated list of reservations with filters
   */
  async getReservations(params = {}) {
    const response = await api.get('/reservations', { params })
    return response.data
  },

  /**
   * Get single reservation details
   */
  async getReservation(id) {
    const response = await api.get(`/reservations/${id}`)
    return response.data
  },

  /**
   * Update reservation
   */
  async updateReservation(id, data) {
    const response = await api.put(`/reservations/${id}`, data)
    return response.data
  },

  /**
   * Cancel reservation
   */
  async cancelReservation(id, reason) {
    const response = await api.post(`/reservations/${id}/cancel`, {
      cancellation_reason: reason
    })
    return response.data
  },

  /**
   * Delete reservation (hard delete)
   */
  async deleteReservation(id) {
    const response = await api.delete(`/reservations/${id}`)
    return response.data
  },

  /**
   * Get accessible stations for filters
   */
  async getStations() {
    const response = await api.get('/reservations/stations')
    return response.data
  }
}
