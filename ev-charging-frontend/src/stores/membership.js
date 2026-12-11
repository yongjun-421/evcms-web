import { defineStore } from 'pinia'
import api from '@/services/api'
import { useNotificationStore } from '@/stores/notification'

export const useMembershipStore = defineStore('membership', {
  /**
   * State: The single source of truth for membership-related data.
   */
  state: () => ({
    tiers: [], // To hold the list of membership tiers
    pagination: {
      // To hold pagination metadata from the API
      currentPage: 1,
      totalPages: 1,
      totalItems: 0,
      perPage: 10,
    },
    tier: null, // To hold a single tier's data for the edit/details view

    plans: [],
    plansPagination: {
      currentPage: 1,
      totalPages: 1,
      totalItems: 0,
      perPage: 10,
    },
    plan: null,

    // History State
    tierRecords: [],
    tierRecordsPagination: {
      currentPage: 1,
      totalPages: 1,
      totalItems: 0,
      perPage: 10,
    },

    planRecords: [],
    planRecordsPagination: {
      currentPage: 1,
      totalPages: 1,
      totalItems: 0,
      perPage: 10,
    },

    selectedPlanRecord: null, // For the Detail View

    allTiers: [],
    allPlans: [],

    // --- GLOBAL UI STATE ---
    isLoading: false,
    isSubmitting: false,
  }),

  /**
   * Actions: Methods that contain the business logic and API calls.
   */
  actions: {
    // =========================================
    // DROPDOWN HELPER ACTIONS
    // =========================================

    /**
     * Fetches all active membership tiers without pagination.
     * Used for populating dropdown menus in Add/Edit Member forms.
     */
    async fetchAllTiers() {
      try {
        // Calls the helper route defined in api_admin.php: /all-tiers
        const response = await api.get('/all-tiers')
        this.allTiers = response.data
      } catch (error) {
        console.error('Failed to fetch all tiers:', error)
      }
    },

    /**
     * Fetches all active membership plans without pagination.
     * Used for populating dropdown menus in Add/Edit Member forms.
     */
    async fetchAllPlans() {
      try {
        // Calls the helper route defined in api_admin.php: /all-plans
        const response = await api.get('/all-plans')
        this.allPlans = response.data
      } catch (error) {
        console.error('Failed to fetch all plans:', error)
      }
    },

    // =========================================
    // TIERS ACTIONS
    // =========================================
    /**
     * Fetches a paginated list of membership tiers from the API.
     * @param {object} params - Optional parameters for searching, sorting, and pagination.
     */
    async fetchTiers(params = {}) {
      this.isLoading = true
      try {
        const response = await api.get('/membership-tiers', { params })
        this.tiers = response.data.data
        // Extract pagination info from the 'meta' object
        this.pagination = {
          currentPage: response.data.meta.current_page,
          totalPages: response.data.meta.last_page,
          totalItems: response.data.meta.total,
          perPage: response.data.meta.per_page,
        }
      } catch (error) {
        const notificationStore = useNotificationStore()
        notificationStore.showNotification('Failed to fetch membership tiers.', 'error')
        console.error('Failed to fetch tiers:', error)
      } finally {
        this.isLoading = false
      }
    },

    /**
     * Fetches a single membership tier by its ID.
     * Used for populating the edit form.
     * @param {number} id - The ID of the tier to fetch.
     */
    async fetchTier(id) {
      this.isLoading = true
      try {
        const response = await api.get(`/membership-tiers/${id}`)
        this.tier = response.data.data
      } catch (error) {
        const notificationStore = useNotificationStore()
        notificationStore.showNotification('Failed to fetch tier details.', 'error')
        console.error(`Failed to fetch tier ${id}:`, error)
        throw error // Re-throw to let the component know it failed
      } finally {
        this.isLoading = false
      }
    },

    /**
     * Creates a new membership tier.
     * @param {object} tierData - The data for the new tier.
     */
    async createTier(tierData) {
      this.isSubmitting = true
      try {
        await api.post('/membership-tiers', tierData)
        const notificationStore = useNotificationStore()
        notificationStore.showNotification('Tier created successfully!', 'success')
      } catch (error) {
        console.error('Failed to create tier:', error)
        throw error // Re-throw for the component to handle form errors
      } finally {
        this.isSubmitting = false
      }
    },

    /**
     * Updates an existing membership tier.
     * @param {number} id - The ID of the tier to update.
     * @param {object} tierData - The updated data for the tier.
     */
    async updateTier(id, tierData) {
      this.isSubmitting = true
      try {
        await api.put(`/membership-tiers/${id}`, tierData)
        const notificationStore = useNotificationStore()
        notificationStore.showNotification('Tier updated successfully!', 'success')
      } catch (error) {
        console.error('Failed to update tier:', error)
        throw error
      } finally {
        this.isSubmitting = false
      }
    },

    /**
     * Deletes a single inactive membership tier.
     * @param {number} id - The ID of the tier to delete.
     */
    async deleteTier(id) {
      this.isLoading = true
      try {
        await api.delete(`/membership-tiers/${id}`)
        const notificationStore = useNotificationStore()
        notificationStore.showNotification('Tier deleted successfully.', 'success')
        // After deletion, refresh the list to show the change.
        await this.fetchTiers({ page: this.pagination.currentPage })
      } catch (error) {
        const notificationStore = useNotificationStore()
        const errorMessage = error.response?.data?.message || 'Failed to delete tier.'
        notificationStore.showNotification(errorMessage, 'error')
        console.error('Failed to delete tier:', error)
      } finally {
        this.isLoading = false
      }
    },

    /**
     * Deletes multiple inactive membership tiers.
     * @param {Array<number>} ids - An array of tier IDs to delete.
     */
    async bulkDeleteTiers(ids) {
      this.isLoading = true
      try {
        await api.delete('/membership-tiers', { data: { ids } })
        const notificationStore = useNotificationStore()
        notificationStore.showNotification('Selected tiers deleted successfully.', 'success')
        // Reset to page 1 after a bulk delete.
        await this.fetchTiers()
      } catch (error) {
        const notificationStore = useNotificationStore()
        const errorMessage = error.response?.data?.message || 'Failed to delete selected tiers.'
        notificationStore.showNotification(errorMessage, 'error')
        console.error('Failed to bulk delete tiers:', error)
      } finally {
        this.isLoading = false
      }
    },

    /**
     * Saves the adjusted point range structure.
     * @param {Array<object>} tiersPayload - The array of tiers with their new point ranges.
     */
    async adjustTierRanges(tiersPayload) {
      this.isSubmitting = true
      try {
        await api.put('/membership-tiers/adjust-ranges', { tiers: tiersPayload })
        const notificationStore = useNotificationStore()
        notificationStore.showNotification('Tier structure updated successfully!', 'success')
      } catch (error) {
        console.error('Failed to adjust tier ranges:', error)
        throw error
      } finally {
        this.isSubmitting = false
      }
    },

    // =========================================
    // PLANS ACTIONS
    // =========================================

    /**
     * Asynchronously fetches a list of membership plans from the API.
     * Updates the store's 'plans' array and pagination metadata.
     * * @param {object} [params={}] - Optional query parameters for filtering/pagination (e.g., { page: 2, limit: 10 }).
     * @returns {void}
     */
    async fetchPlans(params = {}) {
      // 1. Set loading state to true to indicate an API call is in progress.
      this.isLoading = true
      try {
        // 2. Make GET request to the '/membership-plans' endpoint with optional parameters.
        const response = await api.get('/membership-plans', { params })

        // 3. Update the plans data in the store.
        this.plans = response.data.data

        // 4. Extract and store pagination metadata from the API response.
        this.plansPagination = {
          currentPage: response.data.meta.current_page,
          totalPages: response.data.meta.last_page,
          totalItems: response.data.meta.total,
          perPage: response.data.meta.per_page,
        }
      } catch (error) {
        // 5. Handle errors: Show a user-friendly notification and log the error.
        const notificationStore = useNotificationStore()
        notificationStore.showNotification('Failed to fetch membership plans.', 'error')
        console.error('Failed to fetch plans:', error)
      } finally {
        // 6. Reset loading state regardless of success or failure.
        this.isLoading = false
      }
    },

    /**
     * Asynchronously fetches the details of a single membership plan by its ID.
     * The retrieved data is stored in the store's 'plan' state property for use in views (e.g., an Edit form).
     * * @param {number|string} id - The unique identifier of the plan to be retrieved.
     * @returns {void}
     * @throws {Error} Throws an error if the API call fails, allowing the calling component to handle navigation or display errors.
     */
    async fetchPlan(id) {
      // 1. Set the loading state to true to indicate an API call is in progress.
      this.isLoading = true
      try {
        // 2. Execute a GET request to the specific plan endpoint using the provided ID.
        const response = await api.get(`/membership-plans/${id}`)

        // 3. Store the retrieved plan data in the component's state.
        this.plan = response.data.data
      } catch (error) {
        // 4. Handle errors: Show a user-friendly notification upon failure.
        const notificationStore = useNotificationStore()
        notificationStore.showNotification('Failed to fetch plan details.', 'error')

        // 5. Log the detailed error for internal debugging.
        console.error(`Failed to fetch plan ${id}:`, error)

        // 6. Re-throw the error to signal failure to the component, enabling component-level error handling (e.g., redirecting the user).
        throw error
      } finally {
        // 7. Reset the loading state regardless of success or failure.
        this.isLoading = false
      }
    },

    /**
     * Asynchronously creates a new membership plan by sending data to the API.
     * Sets the 'isSubmitting' state during execution and provides user feedback.
     * * @param {object} planData - The data object containing the new plan details (e.g., name, price, duration).
     * @returns {void}
     * @throws {Error} Re-throws the error object to allow the calling component to handle specific validation failures.
     */
    async createPlan(planData) {
      // 1. Set the submission state to true to disable UI elements or show a loader.
      this.isSubmitting = true
      try {
        // 2. Execute a POST request to the '/membership-plans' endpoint with the plan data.
        await api.post('/membership-plans', planData)

        // 3. Show a success notification upon successful API response.
        const notificationStore = useNotificationStore()
        notificationStore.showNotification('Plan created successfully!', 'success')
      } catch (error) {
        // 4. Log the detailed error to the console for debugging purposes.
        console.error('Failed to create plan:', error)
        // 5. Re-throw the error. This is crucial for enabling the calling component
        //    (e.g., a Vue component) to catch the error and display API-returned
        //    validation messages to the user.
        throw error
      } finally {
        // 6. Reset the submission state regardless of success or failure.
        this.isSubmitting = false
      }
    },

    /**
     * Asynchronously updates an existing membership plan by sending the modified data to the API.
     * Sets the 'isSubmitting' state during execution and provides user feedback.
     * * @param {number|string} id - The unique identifier of the plan to be updated.
     * @param {object} planData - The data object containing the updated plan details.
     * @returns {void}
     * @throws {Error} Re-throws the error object to allow the calling component to handle specific validation failures.
     */
    async updatePlan(id, planData) {
      // 1. Set the submission state to true.
      this.isSubmitting = true
      try {
        // 2. Execute a PUT request to the specific plan endpoint using the provided ID and data.
        await api.put(`/membership-plans/${id}`, planData)

        // 3. Show a success notification.
        const notificationStore = useNotificationStore()
        notificationStore.showNotification('Plan updated successfully!', 'success')
      } catch (error) {
        // 4. Log the detailed error.
        console.error('Failed to update plan:', error)
        // 5. Re-throw the error for component-level validation handling.
        throw error
      } finally {
        // 6. Reset the submission state.
        this.isSubmitting = false
      }
    },

    /**
     * Asynchronously deletes a single membership plan by its ID.
     * Refreshes the plan list on the current page after successful deletion.
     * * @param {number|string} id - The unique identifier of the plan to be deleted.
     * @returns {void}
     */
    async deletePlan(id) {
      // 1. Set loading state.
      this.isLoading = true
      try {
        // 2. Make DELETE request to the plan-specific endpoint.
        await api.delete(`/membership-plans/${id}`)

        // 3. Show success notification.
        const notificationStore = useNotificationStore()
        notificationStore.showNotification('Plan deleted successfully.', 'success')

        // 4. Refresh the list on the current page to reflect the change.
        await this.fetchPlans({ page: this.plansPagination.currentPage })
      } catch (error) {
        // 5. Handle errors: Extract specific error message from response or use a default.
        const notificationStore = useNotificationStore()
        const errorMessage = error.response?.data?.message || 'Failed to delete plan.'
        notificationStore.showNotification(errorMessage, 'error')
      } finally {
        // 6. Reset loading state.
        this.isLoading = false
      }
    },

    /**
     * Asynchronously deletes multiple membership plans using an array of IDs.
     * Resets the plan list to page 1 after successful bulk deletion.
     * * @param {Array<number|string>} ids - An array of unique identifiers for the plans to be deleted.
     * @returns {void}
     */
    async bulkDeletePlans(ids) {
      // 1. Set loading state.
      this.isLoading = true
      try {
        // 2. Make DELETE request to the general endpoint, passing the IDs in the request body ('data').
        // Note: Axios uses the 'data' property for DELETE request bodies.
        await api.delete('/membership-plans', { data: { ids } })

        // 3. Show success notification.
        const notificationStore = useNotificationStore()
        notificationStore.showNotification('Selected plans deleted successfully.', 'success')

        // 4. Refresh the list. Default behavior for fetchPlans is to reset to the first page.
        await this.fetchPlans()
      } catch (error) {
        // 5. Handle errors: Extract specific error message from response or use a default.
        const notificationStore = useNotificationStore()
        const errorMessage = error.response?.data?.message || 'Failed to delete selected plans.'
        notificationStore.showNotification(errorMessage, 'error')
      } finally {
        // 6. Reset loading state.
        this.isLoading = false
      }
    },

    /**
     * Fetches a paginated list of membership tier history records.
     * Supports searching by Member Name or ID.
     *
     * @param {object} params - Query parameters for search and pagination.
     */
    async fetchTierRecords(params = {}) {
      this.isLoading = true
      try {
        const response = await api.get('/membership-tier-records', { params })
        this.tierRecords = response.data.data
        this.tierRecordsPagination = {
          currentPage: response.data.meta.current_page,
          totalPages: response.data.meta.last_page,
          totalItems: response.data.meta.total,
          perPage: response.data.meta.per_page,
        }
      } catch (error) {
        const notificationStore = useNotificationStore()
        notificationStore.showNotification('Failed to fetch tier history.', 'error')
        console.error('Failed to fetch tier records:', error)
      } finally {
        this.isLoading = false
      }
    },

    /**
     * Fetches a paginated list of membership plan purchase history records.
     *
     * @param {object} params - Query parameters for search and pagination.
     */
    async fetchPlanRecords(params = {}) {
      this.isLoading = true
      try {
        const response = await api.get('/membership-plan-records', { params })
        this.planRecords = response.data.data
        this.planRecordsPagination = {
          currentPage: response.data.meta.current_page,
          totalPages: response.data.meta.last_page,
          totalItems: response.data.meta.total,
          perPage: response.data.meta.per_page,
        }
      } catch (error) {
        const notificationStore = useNotificationStore()
        notificationStore.showNotification('Failed to fetch plan history.', 'error')
        console.error('Failed to fetch plan records:', error)
      } finally {
        this.isLoading = false
      }
    },

    /**
     * Fetches a single plan purchase record by ID for the detail view.
     *
     * @param {number|string} id - The ID of the record.
     */
    async fetchPlanRecord(id) {
      this.isLoading = true
      try {
        const response = await api.get(`/membership-plan-records/${id}`)
        this.selectedPlanRecord = response.data.data
      } catch (error) {
        const notificationStore = useNotificationStore()
        notificationStore.showNotification('Failed to fetch record details.', 'error')
        console.error(`Failed to fetch plan record ${id}:`, error)
        throw error
      } finally {
        this.isLoading = false
      }
    },
  },
})
