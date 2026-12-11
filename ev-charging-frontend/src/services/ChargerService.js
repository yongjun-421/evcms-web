import BaseApiService from './BaseApiService'
import ChargerTransformer from './transformers/ChargerTransformer'

/**
 * ChargerService - Handles all charger-related API calls
 * Note: Chargers are NOT manually created in the frontend.
 * They are automatically created by the backend when virtual charge points connect via OCPP.
 * The frontend can only view, attach, detach, edit (limited fields), and delete chargers.
 */
class ChargerService extends BaseApiService {
  /**
   * Get all chargers
   * @returns {Promise<Object>} Response with all chargers data
   */
  async getAllChargers() {
    const response = await this.get('/chargers', {})
    
    // Transform chargers data to frontend format
    if (response.data && Array.isArray(response.data)) {
      response.data = response.data.map((charger) => ChargerTransformer.toFrontend(charger))
    }
    
    return response
  }

  /**
   * Get list of unattached chargers (station_id = null)
   * @returns {Promise<Object>} Response with unattached chargers data
   */
  async getUnattachedChargers() {
    const response = await this.get('/chargers', { 
      unattached: true 
    })
    
    // Transform chargers data to frontend format
    if (response.data && Array.isArray(response.data)) {
      response.data = response.data.map((charger) => ChargerTransformer.toFrontend(charger))
    }
    
    return response
  }

  /**
   * Get chargers for a specific station
   * @param {number} stationId - Station ID
   * @returns {Promise<Object>} Response with chargers data
   */
  async getChargersByStation(stationId) {
    // Chargers are included when fetching a single station
    const response = await this.get(`/stations/${stationId}`)
    
    // Extract and transform chargers from station data
    if (response.data && response.data.chargers) {
      const chargers = response.data.chargers.map((charger) =>
        ChargerTransformer.toFrontend(charger)
      )
      
      return {
        success: true,
        data: chargers,
        message: response.message
      }
    }
    
    return {
      success: true,
      data: [],
      message: 'No chargers found for this station'
    }
  }

  /**
   * Attach charger to a station
   * @param {number} chargerId - Charger ID
   * @param {number} stationId - Station ID to attach to
   * @returns {Promise<Object>} Response with updated charger data
   */
  async attachChargerToStation(chargerId, stationId) {
    const response = await this.put(`/chargers/${chargerId}`, {
      station_id: stationId
    })

    // Transform response data to frontend format
    if (response.data) {
      response.data = ChargerTransformer.toFrontend(response.data)
    }

    return response
  }

  /**
   * Detach charger from station (set station_id to null)
   * @param {number} chargerId - Charger ID
   * @returns {Promise<Object>} Response with updated charger data
   */
  async detachChargerFromStation(chargerId) {
    const response = await this.put(`/chargers/${chargerId}`, {
      station_id: null
    })

    // Transform response data to frontend format
    if (response.data) {
      response.data = ChargerTransformer.toFrontend(response.data)
    }

    return response
  }

  /**
   * Update charger - RESTRICTED to fee field only
   * 
   * Frontend administrators can only modify the fee field through the admin panel.
   * All other charger properties (status, operational_status, power_output, etc.) 
   * are managed by backend processes (OCPP handlers, maintenance services).
   * 
   * This restriction ensures charger properties remain synchronized with physical hardware
   * and system state, while allowing pricing adjustments.
   * 
   * @param {number} id - Charger ID
   * @param {Object} chargerData - Charger data (only fee field will be sent)
   * @param {number} chargerData.fee - The fee per unit (kWh or time) for using the charger
   * @returns {Promise<Object>} Response with updated charger data
   * @see Requirements 2.1, 2.2, 5.2 in charger-access-control specification
   */
  async updateCharger(id, chargerData) {
    // Only send the fee field to the backend, filtering out all other fields
    // This enforces the frontend restriction that only fee can be modified
    const restrictedData = {
      fee: chargerData.fee
    }

    const response = await this.put(`/chargers/${id}`, restrictedData)

    // Transform response data to frontend format
    if (response.data) {
      response.data = ChargerTransformer.toFrontend(response.data)
    }

    return response
  }

  /**
   * REMOVED: createCharger() method
   * 
   * Charger creation is not allowed through the frontend admin panel.
   * Chargers are automatically created when physical devices connect via OCPP protocol.
   * This restriction ensures charger creation is controlled and synchronized with physical hardware.
   * 
   * @see Requirements 1.1, 5.1 in charger-access-control specification
   */

  /**
   * Delete charger permanently (admin only)
   * @param {number} id - Charger ID
   * @returns {Promise<Object>} Response with success message
   */
  async deleteCharger(id) {
    return await this.delete(`/chargers/${id}`)
  }
}

export default new ChargerService()
