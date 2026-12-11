import { defineStore } from 'pinia'
import api from '@/services/api'
import { useNotificationStore } from '@/stores/notification'

export const useUserManagementStore = defineStore('userManagement', {
  /**
   * State: The single source of truth for user management data.
   */
  state: () => ({
    // --- ADMINS STATE ---
    admins: [], // Stores the list of admin users
    adminsPagination: {
      currentPage: 1,
      totalPages: 1,
      totalItems: 0,
      perPage: 10,
    },
    admin: null, // Used when editing a specific admin

    // --- MEMBERS STATE ---
    members: [], // Stores the list of members
    membersPagination: {
      currentPage: 1,
      totalPages: 1,
      totalItems: 0,
      perPage: 10,
    },
    member: null,

    // --- GLOBAL UI STATE ---
    isLoading: false, // Controls the loading spinner
    isSubmitting: false, // Controls button disabled states during form submission
  }),

  actions: {
    // =========================================
    // ADMIN MANAGEMENT ACTIONS
    // =========================================

    /**
     * Fetches a paginated list of admins from the API.
     * @param {object} params - Query parameters (page, search, role, status, etc.)
     */
    async fetchAdmins(params = {}) {
      this.isLoading = true
      try {
        // Call the GET /api/admin/users/admins endpoint
        const response = await api.get('/users/admins', { params })

        // Update state with the fresh data
        this.admins = response.data.data
        this.adminsPagination = {
          currentPage: response.data.meta.current_page,
          totalPages: response.data.meta.last_page,
          totalItems: response.data.meta.total,
          perPage: response.data.meta.per_page,
        }
      } catch (error) {
        const notificationStore = useNotificationStore()
        notificationStore.showNotification('Failed to fetch admin list.', 'error')
        console.error('Failed to fetch admins:', error)
      } finally {
        this.isLoading = false
      }
    },

    /**
     * Deletes a single admin user.
     * @param {number} id - The ID of the admin to delete.
     */
    async deleteAdmin(id) {
      this.isLoading = true
      try {
        // Call DELETE /api/admin/users/admins/{id}
        await api.delete(`/users/admins/${id}`)

        const notificationStore = useNotificationStore()
        notificationStore.showNotification('Admin deleted successfully.', 'success')

        // Refresh the list to reflect the deletion
        await this.fetchAdmins({ page: this.adminsPagination.currentPage })
      } catch (error) {
        const notificationStore = useNotificationStore()
        // Display the specific error message from backend (e.g., "Cannot delete Root")
        const errorMessage = error.response?.data?.message || 'Failed to delete admin.'
        notificationStore.showNotification(errorMessage, 'error')
      } finally {
        this.isLoading = false
      }
    },

    /**
     * Bulk deletes multiple admin users.
     * @param {Array<number>} ids - Array of admin IDs to delete.
     */
    async bulkDeleteAdmins(ids) {
      this.isLoading = true
      try {
        // Call DELETE /api/admin/users/admins with a body
        await api.delete('/users/admins', { data: { ids } })

        const notificationStore = useNotificationStore()
        notificationStore.showNotification('Selected admins deleted successfully.', 'success')

        // Refresh the list (reset to page 1 is safer for bulk actions)
        await this.fetchAdmins()
      } catch (error) {
        const notificationStore = useNotificationStore()
        const errorMessage = error.response?.data?.message || 'Failed to delete selected admins.'
        notificationStore.showNotification(errorMessage, 'error')
      } finally {
        this.isLoading = false
      }
    },

    /**
     * Triggers a forced password reset email for an admin.
     * @param {number} id - The ID of the admin.
     */
    async forceResetPassword(id) {
      this.isLoading = true
      try {
        // Call POST /api/admin/users/admins/{id}/force-reset-password
        await api.post(`/users/admins/${id}/force-reset-password`)

        const notificationStore = useNotificationStore()
        notificationStore.showNotification('Password reset link sent successfully.', 'success')
      } catch (error) {
        const notificationStore = useNotificationStore()
        notificationStore.showNotification('Failed to send password reset link.', 'error')
        console.error('Force reset password error:', error)
      } finally {
        this.isLoading = false
      }
    },

    /**
     * Fetches a single admin details by ID.
     * Used for populating the Edit Admin form.
     *
     * @param {number|string} id - The ID of the admin to fetch.
     */
    async fetchAdmin(id) {
      this.isLoading = true
      try {
        const response = await api.get(`/users/admins/${id}`)
        this.admin = response.data.data
      } catch (error) {
        const notificationStore = useNotificationStore()
        notificationStore.showNotification('Failed to fetch admin details.', 'error')
        console.error(`Failed to fetch admin ${id}:`, error)
        throw error
      } finally {
        this.isLoading = false
      }
    },

    /**
     * Creates a new admin.
     * Accepts FormData to handle file uploads (avatar).
     *
     * @param {FormData} adminData - The form data containing fields and file.
     */
    async createAdmin(adminData) {
      this.isSubmitting = true
      try {
        // Axios automatically detects FormData and sets 'Content-Type: multipart/form-data'
        await api.post('/users/admins', adminData)

        const notificationStore = useNotificationStore()
        notificationStore.showNotification(
          'Admin created successfully! Setup email sent.',
          'success',
        )
      } catch (error) {
        console.error('Failed to create admin:', error)
        throw error // Re-throw for component error handling
      } finally {
        this.isSubmitting = false
      }
    },

    /**
     * Updates an existing admin.
     * Accepts FormData. Handles the method spoofing for Laravel.
     *
     * @param {number|string} id - The ID of the admin to update.
     * @param {FormData} adminData - The form data containing updates.
     */
    async updateAdmin(id, adminData) {
      this.isSubmitting = true
      try {
        // Method PUT for update data
        adminData.append('_method', 'PUT')

        await api.post(`/users/admins/${id}`, adminData)

        const notificationStore = useNotificationStore()
        notificationStore.showNotification('Admin updated successfully.', 'success')
      } catch (error) {
        console.error('Failed to update admin:', error)
        throw error
      } finally {
        this.isSubmitting = false
      }
    },

    // =========================================
    // MEMBER MANAGEMENT ACTIONS
    // =========================================

    /**
     * Fetches a paginated list of members with search and filter options.
     *
     * @param {object} params - Query parameters (page, search, status, sort).
     */
    async fetchMembers(params = {}) {
      this.isLoading = true
      try {
        const response = await api.get('/users/members', { params })

        this.members = response.data.data
        this.membersPagination = {
          currentPage: response.data.meta.current_page,
          totalPages: response.data.meta.last_page,
          totalItems: response.data.meta.total,
          perPage: response.data.meta.per_page,
        }
      } catch (error) {
        const notificationStore = useNotificationStore()
        notificationStore.showNotification('Failed to fetch member list.', 'error')
        console.error('Fetch members error:', error)
      } finally {
        this.isLoading = false
      }
    },

    /**
     * Fetches a single member's details by ID.
     * Used for the Edit Member view to pre-fill the form.
     *
     * @param {number|string} id - The ID of the member.
     */
    async fetchMember(id) {
      this.isLoading = true
      try {
        const response = await api.get(`/users/members/${id}`)
        this.member = response.data.data
      } catch (error) {
        const notificationStore = useNotificationStore()
        notificationStore.showNotification('Failed to fetch member details.', 'error')
        console.error(`Fetch member ${id} error:`, error)
        throw error
      } finally {
        this.isLoading = false
      }
    },

    /**
     * Creates a new member.
     * Handles the transactional creation (User + Points + Tier + Plan).
     *
     * @param {object} memberData - The form data.
     */
    async createMember(memberData) {
      this.isSubmitting = true
      try {
        await api.post('/users/members', memberData)

        const notificationStore = useNotificationStore()
        notificationStore.showNotification(
          'Member created successfully! Welcome email sent.',
          'success',
        )
      } catch (error) {
        console.error('Create member error:', error)
        throw error
      } finally {
        this.isSubmitting = false
      }
    },

    /**
     * Updates an existing member's details.
     *
     * @param {number|string} id - The ID of the member.
     * @param {object} memberData - The form data containing updates.
     */
    async updateMember(id, memberData) {
      this.isSubmitting = true
      try {
        await api.put(`/users/members/${id}`, memberData)

        const notificationStore = useNotificationStore()
        notificationStore.showNotification('Member details updated successfully.', 'success')
      } catch (error) {
        console.error('Update member error:', error)
        throw error
      } finally {
        this.isSubmitting = false
      }
    },

    /**
     * Deletes a single member (Soft Delete).
     *
     * @param {number|string} id - The ID of the member to delete.
     */
    async deleteMember(id) {
      this.isLoading = true
      try {
        await api.delete(`/users/members/${id}`)

        const notificationStore = useNotificationStore()
        notificationStore.showNotification('Member deleted successfully.', 'success')

        // Refresh current page to reflect changes
        await this.fetchMembers({ page: this.membersPagination.currentPage })
      } catch (error) {
        const notificationStore = useNotificationStore()
        notificationStore.showNotification('Failed to delete member.', 'error')
        console.error('Delete member error:', error)
      } finally {
        this.isLoading = false
      }
    },

    /**
     * Bulk deletes multiple members.
     *
     * @param {Array<number|string>} ids - The IDs of members to delete.
     */
    async bulkDeleteMembers(ids) {
      this.isLoading = true
      try {
        await api.delete('/users/members', { data: { ids } })

        const notificationStore = useNotificationStore()
        notificationStore.showNotification('Selected members deleted successfully.', 'success')

        // Reset to page 1
        await this.fetchMembers()
      } catch (error) {
        const notificationStore = useNotificationStore()
        notificationStore.showNotification('Failed to delete selected members.', 'error')
        console.error('Bulk delete error:', error)
      } finally {
        this.isLoading = false
      }
    },

    /**
     * Unbans a member by clearing the 'banned_until' timestamp via the API.
     *
     * @param {number|string} id - The ID of the member to unban.
     */
    async unbanMember(id) {
      this.isSubmitting = true
      try {
        await api.post(`/users/members/${id}/unban`)

        const notificationStore = useNotificationStore()
        notificationStore.showNotification('Member has been unbanned.', 'success')

        // Refresh the specific member details to update the UI immediately
        await this.fetchMember(id)
      } catch (error) {
        const notificationStore = useNotificationStore()
        notificationStore.showNotification('Failed to unban member.', 'error')
        console.error('Unban error:', error)
      } finally {
        this.isSubmitting = false
      }
    },

    /**
     * Triggers a forced password reset email for a MEMBER.
     * @param {number|string} id - The ID of the member.
     */
    async forceMemberResetPassword(id) {
      this.isLoading = true
      try {
        await api.post(`/users/members/${id}/force-reset-password`)
        const notificationStore = useNotificationStore()
        notificationStore.showNotification('Password reset link sent to member.', 'success')
      } catch (error) {
        const notificationStore = useNotificationStore()
        notificationStore.showNotification('Failed to send password reset link.', 'error')
        console.error('Force member reset password error:', error)
      } finally {
        this.isLoading = false
      }
    },
  },
})
