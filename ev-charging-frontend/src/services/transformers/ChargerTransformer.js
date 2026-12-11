/**
 * ChargerTransformer - Transforms charger data between backend and frontend formats
 */
class ChargerTransformer {
  /**
   * Transform backend charger data to frontend format
   * @param {Object} backendCharger - Charger data from backend API
   * @returns {Object} Charger data in frontend format
   */
  static toFrontend(backendCharger) {
    if (!backendCharger) return null

    return {
      id: backendCharger.id || null,
      stationId: backendCharger.station_id || null,
      stationName: backendCharger.station_name || '',
      type: backendCharger.connector_type || '', // Map connector_type to type
      powerRating: backendCharger.power_output || 0, // Map power_output to powerRating
      status: backendCharger.status || 'Unknown',
      operationalStatus: backendCharger.operational_status || 'Not Operational',
      fee: backendCharger.fee || 0,
      endpoint: backendCharger.endpoint || '',
      chargePointId: backendCharger.charge_point_id || '',
      model: backendCharger.model || '',
      vendor: backendCharger.vendor || '',
      firmwareVersion: backendCharger.firmware_version || '',
      createdAt: backendCharger.created_at || null,
      updatedAt: backendCharger.updated_at || null
    }
  }

  /**
   * Transform frontend charger data to backend format
   * @param {Object} frontendCharger - Charger data from frontend
   * @returns {Object} Charger data in backend format
   */
  static toBackend(frontendCharger) {
    if (!frontendCharger) return null

    const backendData = {}

    // Only include fields that are defined
    if (frontendCharger.stationId !== undefined) backendData.station_id = frontendCharger.stationId
    if (frontendCharger.type !== undefined) backendData.connector_type = frontendCharger.type
    if (frontendCharger.powerRating !== undefined)
      backendData.power_output = frontendCharger.powerRating
    if (frontendCharger.fee !== undefined) backendData.fee = frontendCharger.fee
    if (frontendCharger.endpoint !== undefined) backendData.endpoint = frontendCharger.endpoint
    if (frontendCharger.chargePointId !== undefined)
      backendData.charge_point_id = frontendCharger.chargePointId
    if (frontendCharger.model !== undefined) backendData.model = frontendCharger.model
    if (frontendCharger.vendor !== undefined) backendData.vendor = frontendCharger.vendor
    if (frontendCharger.firmwareVersion !== undefined)
      backendData.firmware_version = frontendCharger.firmwareVersion
    if (frontendCharger.operationalStatus !== undefined)
      backendData.operational_status = frontendCharger.operationalStatus
    if (frontendCharger.status !== undefined) backendData.status = frontendCharger.status

    return backendData
  }
}

export default ChargerTransformer
