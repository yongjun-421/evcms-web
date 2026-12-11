/**
 * MaintenanceTransformer - Transforms maintenance data between backend and frontend formats
 */
class MaintenanceTransformer {
  /**
   * Transform backend maintenance data to frontend format
   * @param {Object} backendMaintenance - Maintenance data from backend API
   * @returns {Object} Maintenance data in frontend format
   */
  static toFrontend(backendMaintenance) {
    if (!backendMaintenance) return null

    return {
      id: backendMaintenance.id || null,
      chargerId: backendMaintenance.charger_id || null,
      charger: backendMaintenance.charger || null,
      performedBy: backendMaintenance.performed_by || '',
      maintenanceType: backendMaintenance.repair_type || '', // Map repair_type to maintenanceType
      notes: backendMaintenance.description || '', // Map description to notes
      cost: backendMaintenance.cost || 0,
      status: backendMaintenance.status || 'scheduled',
      startDate: backendMaintenance.start_date || null,
      endDate: backendMaintenance.end_date || null,
      startTime: backendMaintenance.start_time || null,
      endTime: backendMaintenance.end_time || null,
      attachments: backendMaintenance.attachments || [],
      attachmentsCount: backendMaintenance.attachments_count || 0,
      createdAt: backendMaintenance.created_at || null,
      updatedAt: backendMaintenance.updated_at || null
    }
  }

  /**
   * Transform frontend maintenance data to backend format
   * @param {Object} frontendMaintenance - Maintenance data from frontend
   * @returns {Object} Maintenance data in backend format
   */
  static toBackend(frontendMaintenance) {
    if (!frontendMaintenance) return null

    const backendData = {}

    // Only include fields that are defined
    if (frontendMaintenance.chargerId !== undefined)
      backendData.charger_id = frontendMaintenance.chargerId
    if (frontendMaintenance.performedBy !== undefined)
      backendData.performed_by = frontendMaintenance.performedBy
    if (frontendMaintenance.maintenanceType !== undefined)
      backendData.repair_type = frontendMaintenance.maintenanceType // Map maintenanceType to repair_type
    if (frontendMaintenance.notes !== undefined)
      backendData.description = frontendMaintenance.notes // Map notes to description
    if (frontendMaintenance.cost !== undefined) backendData.cost = frontendMaintenance.cost
    if (frontendMaintenance.status !== undefined) backendData.status = frontendMaintenance.status
    if (frontendMaintenance.startDate !== undefined)
      backendData.start_date = frontendMaintenance.startDate
    if (frontendMaintenance.endDate !== undefined) backendData.end_date = frontendMaintenance.endDate
    
    // Combine date and time for start_time (backend expects YYYY-MM-DD HH:MM:SS)
    if (frontendMaintenance.startDate && frontendMaintenance.startTime) {
      backendData.start_time = `${frontendMaintenance.startDate} ${frontendMaintenance.startTime}:00`
    } else if (frontendMaintenance.startTime !== undefined) {
      // If only time is provided without date, still send it
      backendData.start_time = frontendMaintenance.startTime
    }
    
    // Combine date and time for end_time (backend expects YYYY-MM-DD HH:MM:SS)
    if (frontendMaintenance.endDate && frontendMaintenance.endTime) {
      backendData.end_time = `${frontendMaintenance.endDate} ${frontendMaintenance.endTime}:00`
    } else if (frontendMaintenance.endTime !== undefined) {
      // If only time is provided without date, still send it
      backendData.end_time = frontendMaintenance.endTime
    }
    
    if (frontendMaintenance.attachments !== undefined)
      backendData.attachments = frontendMaintenance.attachments

    return backendData
  }
}

export default MaintenanceTransformer
