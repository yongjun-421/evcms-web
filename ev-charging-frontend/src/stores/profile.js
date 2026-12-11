import { defineStore } from 'pinia'
import api from '@/services/api'
import { useNotificationStore } from '@/stores/notification'
import { useAuthStore } from '@/stores/auth'

export const useProfileStore = defineStore('profile', {
  state: () => ({
    profile: null, 
    isLoading: false, 
  }),
  getters: {},
  actions: {
    /**
     * Fetches the authenticated user's profile from the backend API.
     * Populates the `profile` state with the retrieved data.
     * @throws {Error} Throws an error if the API request fails, allowing the component to handle it.
     */
    async fetchProfile() {
      this.isLoading = true
      try {
        const response = await api.get('/profile')
        this.profile = response.data.data
      } catch (error) {
        console.error('Failed to fetch profile', error)
        throw error
      } finally {
        this.isLoading = false
      }
    },

    /**
     * Updates the user's profile details (e.g., full name).
     * @param {object} payload - An object containing the profile fields to be updated.
     * @throws {Error} Throws an error if the API request fails.
     */
    async updateDetails(payload) {
      const authStore = useAuthStore()
      this.isLoading = true
      try {
        console.log('test put profile')
        // Call the PUT /profile endpoint, sending the payload)
        const response = await api.put('/profile', payload)

        // Update the local profile state.
        this.profile = response.data.data

        // On success, call the authStore's update method
        authStore.updateUserFromProfile(response.data.data)
      } catch (error) {
        console.error('Failed to update profile details', error)
        throw error
      } finally {
        this.isLoading = false
      }
    },

    /**
     * Uploads a new avatar for the user.
     * @param {FormData} formData - The FormData object containing the image file.
     */
    async updateAvatar(formData) {
      console.log('FormData received in updateAvatar action')
      const authStore = useAuthStore()
      const notificationStore = useNotificationStore()
      this.isLoading = true

      try {
        const response = await api.post('/profile/avatar', formData)

        // Update the local profile state.
        this.profile = response.data.data
        authStore.updateUserFromProfile(response.data.data)
        notificationStore.showNotification('Avatar updated successfully!', 'success')
      } catch (error) {
        console.error('Failed to update avatar:', error)
        const errorMessage =
          error.response?.data?.errors?.avatar?.[0] ||
          error.response?.data?.message ||
          'Failed to update avatar.'
        notificationStore.showNotification(errorMessage, 'error')
      } finally {
        this.isLoading = false
      }
    },

    async changePassword(payload) {
      this.isLoading = true
      try {
        // 1. Call the POST /profile/change-password endpoint, sending the payload with the three passwords.
        await api.post('/profile/change-password', payload)

      } catch (error) {
        console.error('Failed to change password:', error)
        throw error
      } finally {
        this.isLoading = false
      }
    },

    async requestEmailChange(payload) {
      this.isLoading = true;
      try {
        const response = await api.post('/profile/request-email-change', payload)
        return response.data.message
      } catch (error) {
        console.error('Failed to request email change:', error)
        throw error
      } finally {
        this.isLoading = false
      }
    },
  },
})
