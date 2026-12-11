import axios from 'axios'
import { useAuthStore } from '@/stores/auth'

// Create a pre-configured instance of axios for API communication.
const api = axios.create({
  // Set the base URL to match the backend's '/api/admin' prefix.
  baseURL: 'http://localhost:8000/api/admin',
  headers: {
    Accept: 'application/json',
  },
})

// onfigure a request interceptor to automatically attach the authorization header.
api.interceptors.request.use((config) => {
  // Retrieve the authentication token from localStorage.
  const token = localStorage.getItem('token')

  // If a token exists, add it to the 'Authorization' header.
  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }
  return config
})

api.interceptors.response.use(
  (response) => {
    return response
  },
  async (error) => {
    if (error.response && error.response.status === 401) {
      const currentPath = window.location.pathname
      const isPublicPath = currentPath.startsWith('/auth')

      if (!isPublicPath) {
        const authStore = useAuthStore()
        authStore.resetState()
      }
    }

    return Promise.reject(error)
  },
)

export default api
