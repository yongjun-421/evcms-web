/**
 * StationTransformer - Transforms station data between backend and frontend formats
 */
class StationTransformer {
  /**
   * Transform backend station data to frontend format
   * @param {Object} backendStation - Station data from backend API
   * @returns {Object} Station data in frontend format
   */
  static toFrontend(backendStation) {
    if (!backendStation) return null

    return {
      id: backendStation.id || null,
      name: backendStation.name || '',
      operator: backendStation.operator || '',
      location: backendStation.address || '', // Map address to location
      picture: backendStation.picture || null,
      latitude: backendStation.latitude || null,
      longitude: backendStation.longitude || null,
      operatingHours: backendStation.opening_hours || '',
      operationalStatus: backendStation.operational_status || 'inactive',
      sessionsToday: backendStation.sessions_today || 0,
      chargersCount: backendStation.chargers_count || 0,
      chargers: backendStation.chargers
        ? backendStation.chargers.map((c) => this.transformCharger(c))
        : [],
      createdAt: backendStation.created_at || null,
      updatedAt: backendStation.updated_at || null
    }
  }

  /**
   * Transform frontend station data to backend format
   * @param {Object} frontendStation - Station data from frontend
   * @returns {Object} Station data in backend format
   */
  static toBackend(frontendStation) {
    if (!frontendStation) return null

    const backendData = {}

    // Only include fields that are defined
    if (frontendStation.name !== undefined) backendData.name = frontendStation.name
    if (frontendStation.operator !== undefined) backendData.operator = frontendStation.operator
    if (frontendStation.location !== undefined) backendData.address = frontendStation.location // Map location to address
    if (frontendStation.picture !== undefined) backendData.picture = frontendStation.picture
    if (frontendStation.operatingHours !== undefined)
      backendData.operating_hours = frontendStation.operatingHours

    return backendData
  }

  /**
   * Helper method to transform charger data within station
   * @param {Object} charger - Charger data from backend
   * @returns {Object} Transformed charger data
   */
  static transformCharger(charger) {
    if (!charger) return null

    return {
      id: charger.id || null,
      stationId: charger.station_id || null,
      stationName: charger.station_name || '',
      type: charger.connector_type || '', // Map connector_type to type
      powerRating: charger.power_output || 0, // Map power_output to powerRating
      status: charger.status || 'Unknown',
      operationalStatus: charger.operational_status || 'Not Operational',
      fee: charger.fee || 0,
      endpoint: charger.endpoint || '',
      chargePointId: charger.charge_point_id || '',
      model: charger.model || '',
      vendor: charger.vendor || '',
      firmwareVersion: charger.firmware_version || '',
      createdAt: charger.created_at || null,
      updatedAt: charger.updated_at || null
    }
  }
}

export default StationTransformer
