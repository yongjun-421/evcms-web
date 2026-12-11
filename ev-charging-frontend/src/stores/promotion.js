import { defineStore } from 'pinia'
import api from '@/services/api'
import { useNotificationStore } from '@/stores/notification'

export const usePromotionStore = defineStore('promotion', {
  /**
   * State: The single source of truth for promotion-related data.
   */
  state: () => ({
    // =========================================
    // VOUCHERS STATE
    // =========================================
    vouchers: [],
    voucher: null, // Stores details of a single voucher for editing
    voucherPagination: {
      currentPage: 1,
      totalPages: 1,
      totalItems: 0,
      perPage: 10,
    },

    // =========================================
    // TEMPLATES STATE
    // =========================================
    // Stores the paginated list for the Template Management Tab
    templates: [],

    // Stores details of a single template for editing
    template: null,

    // Pagination specifically for the Template list
    templatesPagination: {
      currentPage: 1,
      totalPages: 1,
      totalItems: 0,
      perPage: 10,
    },

    // Stores ALL templates (non-paginated) for the "Load from Template" dropdown
    // This prevents conflict with the paginated 'templates' list above.
    allTemplates: [],

    // =========================================
    // PROGRAMS STATE
    // =========================================
    programs: [],
    program: null, // For editing
    programsPagination: {
      currentPage: 1,
      totalPages: 1,
      totalItems: 0,
      perPage: 10,
    },

    // =========================================
    // HISTORY STATE
    // =========================================
    claims: [],
    claim: null, // Single claim details
    claimsPagination: {
      currentPage: 1,
      totalPages: 1,
      totalItems: 0,
      perPage: 10,
    },

    // =========================================
    // PROGRAM TRACKER STATE
    // =========================================
    trackers: [],
    tracker: null, // Single tracker details
    trackersPagination: {
      currentPage: 1,
      totalPages: 1,
      totalItems: 0,
      perPage: 10,
    },

    // Helper state for the "Reward Voucher" dropdown in Program Form
    // Contains only Active & Automatic vouchers
    availableAutomaticVouchers: [],

    // =========================================
    // GLOBAL UI STATE
    // =========================================
    isLoading: false,
    isSubmitting: false,
  }),

  actions: {
    // =========================================
    // VOUCHER MANAGEMENT ACTIONS
    // =========================================

    /**
     * Fetches a paginated list of vouchers with search, filter, and sorting.
     *
     * @param {object} params - Query parameters (page, search, status, claim_type, sortBy, etc.).
     */
    async fetchVouchers(params = {}) {
      this.isLoading = true
      try {
        const response = await api.get('/promotions/vouchers', { params })

        this.vouchers = response.data.data
        this.voucherPagination = {
          currentPage: response.data.meta.current_page,
          totalPages: response.data.meta.last_page,
          totalItems: response.data.meta.total,
          perPage: response.data.meta.per_page,
        }
      } catch (error) {
        const notificationStore = useNotificationStore()
        notificationStore.showNotification('Failed to fetch voucher list.', 'error')
        console.error('Fetch vouchers error:', error)
      } finally {
        this.isLoading = false
      }
    },

    /**
     * Fetches a single voucher's details by ID.
     * Used for the Edit Voucher view.
     *
     * @param {number|string} id - The ID of the voucher.
     */
    async fetchVoucher(id) {
      this.isLoading = true
      try {
        const response = await api.get(`/promotions/vouchers/${id}`)
        this.voucher = response.data.data
      } catch (error) {
        const notificationStore = useNotificationStore()
        notificationStore.showNotification('Failed to fetch voucher details.', 'error')
        console.error(`Fetch voucher ${id} error:`, error)
        throw error
      } finally {
        this.isLoading = false
      }
    },

    /**
     * Generates a unique random voucher code from the backend.
     * Returns the code string to be populated in the form.
     *
     * @returns {Promise<string>} The generated code.
     */
    async generateCode() {
      try {
        const response = await api.post('/promotions/vouchers/generate-code')
        return response.data.code
      } catch (error) {
        const notificationStore = useNotificationStore()
        notificationStore.showNotification('Failed to generate code.', 'error')
        console.error('Generate code error:', error)
        return ''
      }
    },

    /**
     * Creates a new voucher.
     *
     * @param {object} voucherData - The form data.
     */
    async createVoucher(voucherData) {
      this.isSubmitting = true
      try {
        await api.post('/promotions/vouchers', voucherData)

        const notificationStore = useNotificationStore()
        notificationStore.showNotification('Voucher created successfully!', 'success')
      } catch (error) {
        console.error('Create voucher error:', error)
        throw error
      } finally {
        this.isSubmitting = false
      }
    },

    /**
     * Updates an existing voucher.
     *
     * @param {number|string} id - The ID of the voucher.
     * @param {object} voucherData - The form data.
     */
    async updateVoucher(id, voucherData) {
      this.isSubmitting = true
      try {
        await api.put(`/promotions/vouchers/${id}`, voucherData)

        const notificationStore = useNotificationStore()
        notificationStore.showNotification('Voucher updated successfully!', 'success')
      } catch (error) {
        console.error('Update voucher error:', error)
        throw error
      } finally {
        this.isSubmitting = false
      }
    },

    /**
     * Deletes a single voucher.
     */
    async deleteVoucher(id) {
      this.isLoading = true
      try {
        await api.delete(`/promotions/vouchers/${id}`)

        const notificationStore = useNotificationStore()
        notificationStore.showNotification('Voucher deleted successfully.', 'success')

        // Refresh current page
        await this.fetchVouchers({ page: this.voucherPagination.currentPage })
      } catch (error) {
        const notificationStore = useNotificationStore()
        const errorMessage = error.response?.data?.message || 'Failed to delete voucher.'
        notificationStore.showNotification(errorMessage, 'error')
      } finally {
        this.isLoading = false
      }
    },

    /**
     * Bulk deletes multiple vouchers.
     */
    async bulkDeleteVouchers(ids) {
      this.isLoading = true
      try {
        await api.delete('/promotions/vouchers', { data: { ids } })

        const notificationStore = useNotificationStore()
        notificationStore.showNotification('Selected vouchers deleted successfully.', 'success')

        await this.fetchVouchers()
      } catch (error) {
        const notificationStore = useNotificationStore()
        const errorMessage = error.response?.data?.message || 'Failed to delete selected vouchers.'
        notificationStore.showNotification(errorMessage, 'error')
      } finally {
        this.isLoading = false
      }
    },

    // =========================================
    // TEMPLATE MANAGEMENT ACTIONS
    // =========================================
    async fetchTemplatesList(params = {}) {
      this.isLoading = true
      try {
        const response = await api.get('/promotions/voucher-templates', { params })
        this.templates = response.data.data 

        this.templatesPagination = {
          currentPage: response.data.meta.current_page,
          totalPages: response.data.meta.last_page,
          totalItems: response.data.meta.total,
          perPage: response.data.meta.per_page,
        }
      } catch (error) {
        const notificationStore = useNotificationStore()
        const errorMessage = error.response?.data?.message || 'Failed to fetch template details.'
        notificationStore.showNotification(errorMessage, 'error')
      } finally {
        this.isLoading = false
      }
    },

    /**
     * Fetches ALL templates without pagination for the dropdown menu.
     * Stores result in 'allTemplates' to avoid conflict with the list view.
     */
    async fetchAllTemplates() {
      try {
        const response = await api.get('/promotions/voucher-templates', {
          params: { perPage: 100 },
        })
        this.allTemplates = response.data.data // store in separate state
      } catch (error) {
        console.error('Failed to fetch all templates:', error)
      }
    },

    async fetchTemplate(id) {
      this.isLoading = true
      try {
        const response = await api.get(`/promotions/voucher-templates/${id}`)
        this.template = response.data.data 
      } catch (error) {
        const notificationStore = useNotificationStore()
        const errorMessage = error.response?.data?.message || 'Failed to fetch template details.'
        notificationStore.showNotification(errorMessage, 'error')
      } finally {
        this.isLoading = false
      }
    },

    async createTemplate(data) {
      this.isSubmitting = true
      try {
        await api.post('/promotions/voucher-templates', data)
        useNotificationStore().showNotification('Template created!', 'success')
      } catch (error) {
        const notificationStore = useNotificationStore()
        const errorMessage = error.response?.data?.message || 'Failed to create template.'
        notificationStore.showNotification(errorMessage, 'error')
      } finally {
        this.isSubmitting = false
      }
    },

    async updateTemplate(id, data) {
      this.isSubmitting = true
      try {
        await api.put(`/promotions/voucher-templates/${id}`, data)
        useNotificationStore().showNotification('Template updated!', 'success')
      } catch (error) {
        const notificationStore = useNotificationStore()
        const errorMessage = error.response?.data?.message || 'Failed to update template details.'
        notificationStore.showNotification(errorMessage, 'error')
      } finally {
        this.isSubmitting = false
      }
    },

    /**
     * Deletes a single voucher template.
     */
    async deleteTemplate(id) {
      this.isLoading = true
      try {
        await api.delete(`/promotions/voucher-templates/${id}`)

        const notificationStore = useNotificationStore()
        notificationStore.showNotification('Template deleted successfully.', 'success')

        // Refresh current page to reflect deletion
        await this.fetchTemplatesList({ page: this.templatesPagination.currentPage })
      } catch (error) {
        const notificationStore = useNotificationStore()
        const errorMessage = error.response?.data?.message || 'Failed to delete template.'
        notificationStore.showNotification(errorMessage, 'error')
      } finally {
        this.isLoading = false
      }
    },

    /**
     * Bulk deletes multiple voucher templates.
     */
    async bulkDeleteTemplates(ids) {
      this.isLoading = true
      try {
        await api.delete('/promotions/voucher-templates', { data: { ids } })

        const notificationStore = useNotificationStore()
        notificationStore.showNotification('Selected templates deleted successfully.', 'success')

        // Reset to page 1 after bulk delete
        await this.fetchTemplatesList()
      } catch (error) {
        const notificationStore = useNotificationStore()
        const errorMessage = error.response?.data?.message || 'Failed to delete selected templates.'
        notificationStore.showNotification(errorMessage, 'error')
      } finally {
        this.isLoading = false
      }
    },

    // =========================================
    // PROGRAM MANAGEMENT ACTIONS
    // =========================================

    /**
     * Fetches a paginated list of programs.
     *
     * @param {object} params - Query parameters (page, search, status).
     */
    async fetchPrograms(params = {}) {
      this.isLoading = true
      try {
        const response = await api.get('/promotions/programs', { params })
        this.programs = response.data.data
        this.programsPagination = {
          currentPage: response.data.meta.current_page,
          totalPages: response.data.meta.last_page,
          totalItems: response.data.meta.total,
          perPage: response.data.meta.per_page,
        }
      } catch (error) {
        const notificationStore = useNotificationStore()
        notificationStore.showNotification('Failed to fetch programs.', 'error')
        console.error('Fetch programs error:', error)
      } finally {
        this.isLoading = false
      }
    },

    /**
     * Fetches a single program for editing.
     */
    async fetchProgram(id) {
      this.isLoading = true
      try {
        const response = await api.get(`/promotions/programs/${id}`)
        this.program = response.data.data
      } catch (error) {
        const notificationStore = useNotificationStore()
        notificationStore.showNotification('Failed to fetch program details.', 'error')
        console.error(`Fetch program ${id} error:`, error)
        throw error
      } finally {
        this.isLoading = false
      }
    },

    /**
     * Creates a new program.
     */
    async createProgram(data) {
      this.isSubmitting = true
      try {
        await api.post('/promotions/programs', data)
        useNotificationStore().showNotification('Program created successfully!', 'success')
      } catch (error) {
        console.error('Create program error:', error)
        const notificationStore = useNotificationStore()
        notificationStore.showNotification('Failed to create programs.', 'error')
        throw error
      } finally {
        this.isSubmitting = false
      }
    },

    /**
     * Updates an existing program.
     */
    async updateProgram(id, data) {
      this.isSubmitting = true
      try {
        await api.put(`/promotions/programs/${id}`, data)
        useNotificationStore().showNotification('Program updated successfully!', 'success')
      } catch (error) {
        console.error('Update program error:', error)
        const notificationStore = useNotificationStore()
        notificationStore.showNotification('Failed to update programs.', 'error')
        throw error
      } finally {
        this.isSubmitting = false
      }
    },

    /**
     * Deletes a program.
     */
    async deleteProgram(id) {
      this.isLoading = true
      try {
        await api.delete(`/promotions/programs/${id}`)
        useNotificationStore().showNotification('Program deleted.', 'success')
        await this.fetchPrograms({ page: this.programsPagination.currentPage })
      } catch (error) {
        const errorMessage = error.response?.data?.message || 'Failed to delete program.'
        useNotificationStore().showNotification(errorMessage, 'error')
      } finally {
        this.isLoading = false
      }
    },

    async bulkDeletePrograms(ids) {
      this.isLoading = true
      try {
        await api.delete('/promotions/programs', { data: { ids } })
        useNotificationStore().showNotification('Selected programs deleted.', 'success')
        await this.fetchPrograms()
      } catch (error) {
        const errorMessage = error.response?.data?.message || 'Failed to delete programs.'
        useNotificationStore().showNotification(errorMessage, 'error')
      } finally {
        this.isLoading = false
      }
    },

    /**
     * Helper Action: Fetches vouchers specifically for the Program dropdown.
     * Filters by claim_type='Automatic' and status='active' via API params.
     */
    async fetchAvailableAutomaticVouchers() {
      try {
        const response = await api.get('/promotions/all-vouchers', {
          params: {
            claim_type: 'Automatic',
            status: 'active',
          },
        })
        this.availableAutomaticVouchers = response.data
      } catch (error) {
        console.error('Failed to fetch automatic vouchers:', error)
      }
    },

    // =========================================
    // CLAIM HISTORY ACTIONS
    // =========================================
    /**
     * Fetch paginated claim history.
     */
    async fetchClaims(params = {}) {
      this.isLoading = true
      try {
        const response = await api.get('/promotions/voucher-claims', { params })
        this.claims = response.data.data
        this.claimsPagination = {
          currentPage: response.data.meta.current_page,
          totalPages: response.data.meta.last_page,
          totalItems: response.data.meta.total,
          perPage: response.data.meta.per_page,
        }
      } catch (error) {
        const notificationStore = useNotificationStore()
        notificationStore.showNotification('Failed to fetch claim history.', 'error')
        console.error('Fetch claims error:', error)
      } finally {
        this.isLoading = false
      }
    },

    /**
     * Fetch single claim details.
     */
    async fetchClaimDetails(id) {
      this.isLoading = true
      try {
        const response = await api.get(`/promotions/voucher-claims/${id}`)
        this.claim = response.data.data
      } catch (error) {
        const notificationStore = useNotificationStore()
        notificationStore.showNotification('Failed to fetch claim details.', 'error')
        console.error(`Fetch claim ${id} error:`, error)
        throw error
      } finally {
        this.isLoading = false
      }
    },

    // =========================================
    // PROGRAM TRACKER ACTIONS
    // =========================================

    /**
     * Fetch paginated program trackers.
     */
    async fetchTrackers(params = {}) {
      this.isLoading = true
      try {
        const response = await api.get('/promotions/program-trackers', { params })
        this.trackers = response.data.data
        this.trackersPagination = {
          currentPage: response.data.meta.current_page,
          totalPages: response.data.meta.last_page,
          totalItems: response.data.meta.total,
          perPage: response.data.meta.per_page,
        }
      } catch (error) {
        const notificationStore = useNotificationStore()
        notificationStore.showNotification('Failed to fetch trackers.', 'error')
        console.error('Fetch trackers error:', error)
      } finally {
        this.isLoading = false
      }
    },

    /**
     * Fetch single tracker details (including contribution logs).
     */
    async fetchTrackerDetails(id) {
      this.isLoading = true
      try {
        const response = await api.get(`/promotions/program-trackers/${id}`)
        this.tracker = response.data.data
      } catch (error) {
        const notificationStore = useNotificationStore()
        notificationStore.showNotification('Failed to fetch tracker details.', 'error')
        console.error(`Fetch tracker ${id} error:`, error)
        throw error
      } finally {
        this.isLoading = false
      }
    },

    /**
     * Retry issuing a reward for a completed tracker.
     */
    async retryReward(trackerId) {
      this.isLoading = true
      try {
        await api.post(`/promotions/program-trackers/${trackerId}/retry`)

        const notificationStore = useNotificationStore()
        notificationStore.showNotification('Reward issued manually.', 'success')

        // Refresh details to show status change
        await this.fetchTrackerDetails(trackerId)
      } catch (error) {
        const notificationStore = useNotificationStore()
        const msg = error.response?.data?.message || 'Failed to issue reward.'
        notificationStore.showNotification(msg, 'error')
      } finally {
        this.isLoading = false
      }
    },
  },
})
