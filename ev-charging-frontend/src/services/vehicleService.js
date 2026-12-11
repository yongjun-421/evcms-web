import api from './api'

class VehicleService {
  // ==================== Vehicle Brands ====================
  
  async getBrands(params = {}) {
    const response = await api.get('/vehicle-brands', { params })
    return response.data
  }

  async getBrand(id) {
    const response = await api.get(`/vehicle-brands/${id}`)
    return response.data
  }

  async createBrand(formData) {
    const response = await api.post('/vehicle-brands', formData, {
      headers: {
        'Content-Type': 'multipart/form-data'
      }
    })
    return response.data
  }

  async updateBrand(id, formData) {
    // Use POST with _method=PUT for FormData compatibility
    // FormData with PUT can have parsing issues in Laravel
    formData.append('_method', 'PUT')
    const response = await api.post(`/vehicle-brands/${id}`, formData)
    return response.data
  }

  async deleteBrand(id) {
    const response = await api.delete(`/vehicle-brands/${id}`)
    return response.data
  }

  async bulkDeleteBrands(ids) {
    const response = await api.delete('/vehicle-brands', {
      data: { ids }
    })
    return response.data
  }

  // ==================== Vehicle Models ====================
  
  async getModels(params = {}) {
    const response = await api.get('/vehicle-models', { params })
    return response.data
  }

  async getModel(id) {
    const response = await api.get(`/vehicle-models/${id}`)
    return response.data
  }

  async createModel(formData) {
    const response = await api.post('/vehicle-models', formData, {
      headers: {
        'Content-Type': 'multipart/form-data'
      }
    })
    return response.data
  }

  async updateModel(id, formData) {
    // Use POST with _method=PUT for FormData compatibility
    // FormData with PUT can have parsing issues in Laravel
    formData.append('_method', 'PUT')
    const response = await api.post(`/vehicle-models/${id}`, formData)
    return response.data
  }

  async deleteModel(id) {
    const response = await api.delete(`/vehicle-models/${id}`)
    return response.data
  }

  async bulkDeleteModels(ids) {
    const response = await api.delete('/vehicle-models', {
      data: { ids }
    })
    return response.data
  }

  // ==================== Vehicles ====================
  
  async getVehicles(params = {}) {
    const response = await api.get('/vehicles', { params })
    return response.data
  }

  async getVehicle(id) {
    const response = await api.get(`/vehicles/${id}`)
    return response.data
  }

}

export default new VehicleService()

