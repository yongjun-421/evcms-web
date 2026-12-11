import { defineStore } from 'pinia'
import api from '@/services/api'
import { useNotificationStore } from '@/stores/notification'

// Define the store with a unique ID 'auth' and its state, getters, and actions.
export const useAuthStore = defineStore('auth', {
  // State is the central data repository for the store.
  state: () => ({
    // Initialize the 'token' from localStorage to persist the login state across page reloads.
    token: localStorage.getItem('token') || null,

    // Initialise the 'admin' user object from localStorage.
    admin: JSON.parse(localStorage.getItem('admin')) || null,
  }),

  getters: {
    // The `isAuthenticated` getter provides a boolean flag indicating the user's login status.
    isAuthenticated: (state) => !!state.token,
  },

  actions: {
    // Asynchoronous action to handle the login process
    async handleLogin(credentials) {
      console.log('Auth store: handleLogin action started.')

      try {
        console.log('Auth store: Attempting to make API call...')

        // Send the user's credentials to the backend login endpoint.
        const response = await api.post('/auth/login', credentials)

        console.log('Auth store: API call successful, response:', response)

        // On success, destructure the token and admin object from the response data.
        const { token, admin } = response.data.data

        // Update the store's state with the received token and admin data.
        this.token = token
        this.admin = admin

        // Persist the token and admin data to localStorage for session persistence.
        localStorage.setItem('token', token)
        localStorage.setItem('admin', JSON.stringify(admin))

        // Redirect the user to the admin dashboard upon successful login.
        this.router.push({ name: 'admin-dashboard' })
      } catch (error) {
        // If an error occurs, log it to the console for debugging.
        console.error('Login failed:', error)

        // Re-throw the error so the component can catch it and display a user-friendly message.
        throw error
      }
    },

    async handleLogout() {
      // Get an instance of the notification store at the beginning of the action.
      const notificationStore = useNotificationStore()

      try {
        // Call the backend logout endpoint to invalidate the current API token.
        await api.post('/auth/logout')

        // Clear the authentication state within the Pinia store.
        this.token = null
        this.admin = null

        // Remove the persisted token and admin data from localStorage.
        localStorage.removeItem('token')
        localStorage.removeItem('admin')

        // Redirect the user to the login page.
        notificationStore.showNotification('Logout Success', 'success')

        this.router.push({ name: 'login' })
      } catch (error) {
        // Even if the API call fails, proceed with client-side cleanup
        console.error('Logout failed:', error)
        this.token = null
        this.admin = null
        localStorage.removeItem('token')
        localStorage.removeItem('admin')
        this.router.push({ name: 'login' })
      }
    },

    async handleForgotPassword(payload) {
      try {
        // Call the backend `/auth/forgot-password` endpoint with the provided email.
        await api.post('/auth/forgot-password', payload)
      } catch (error) {
        // If an error occurs, re-throw it so the component can display a notification.
        console.error('Forgot password failed:', error)
        throw error
      }
    },

    async handleResetPassword(payload) {
      try {
        // Call the backend `/auth/reset-password` endpoint with the necessary payload.
        await api.post('/auth/reset-password', payload)

        // On success, redirect the user to the login page to sign in with their new password.
        this.router.push({ name: 'login' })
      } catch (error) {
        console.error('Reset password failed', error)
        throw error
      }
    },

    updateUserFromProfile(updatedUserData) {
      // 1. Update the admin object in the state
      this.admin = { ...this.admin, ...updatedUserData }

      // 2. Persist the updated object back to localStorage
      localStorage.setItem('admin', JSON.stringify(this.admin))
    },

    resetState() {
      this.token = null
      this.admin = null
      localStorage.removeItem('token')
      localStorage.removeItem('admin')

      this.router.push({ name: 'login' })
    },
  },
})
