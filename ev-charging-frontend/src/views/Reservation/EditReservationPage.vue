<template>
  <div>
    <!-- Confirm Discard Dialog -->
    <ConfirmDialog
      :show="showDiscardDialog"
      title="Discard Changes?"
      message="Are you sure you want to discard changes?"
      sub-message="All unsaved changes will be lost."
      confirm-text="Discard"
      cancel-text="Cancel"
      type="warning"
      @confirm="confirmDiscard"
      @cancel="cancelDiscard"
    />

    <!-- Error Toast Notification -->
    <div
      v-if="showError"
      class="fixed top-4 right-4 z-50 max-w-md bg-red-50 border-l-4 border-red-500 rounded-lg shadow-lg p-4 animate-slide-in"
    >
      <div class="flex items-start">
        <svg class="w-5 h-5 text-red-500 mt-0.5 mr-3 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
          <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path>
        </svg>
        <div class="flex-1">
          <h3 class="text-sm font-medium text-red-800">Error</h3>
          <p class="mt-1 text-sm text-red-700">{{ errorMessage }}</p>
        </div>
        <button
          @click="showError = false"
          class="ml-3 text-red-400 hover:text-red-600 transition-colors"
        >
          <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
            <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"></path>
          </svg>
        </button>
      </div>
    </div>

    <!-- Header of the page -->
    <header class="flex justify-between items-center mb-8 border-b border-gray-300 pb-5">
      <div class="flex items-center">
        <div class="w-10 h-10 bg-green-500 rounded-lg flex items-center justify-center mr-3">
          <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path
              stroke-linecap="round"
              stroke-linejoin="round"
              stroke-width="2"
              d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"
            ></path>
          </svg>
        </div>
        <h1 class="text-3xl font-bold text-gray-900">Edit Reservation Details</h1>
      </div>
      <button
        @click="handleDiscard"
        class="bg-red-500 text-white px-4 py-2 rounded-md text-sm font-medium hover:bg-red-600 focus:ring-2 focus:ring-red-500 focus:ring-offset-2 transition-colors flex items-center"
        :disabled="isProcessing"
      >
        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
        </svg>
        Discard
      </button>
    </header>

    <!-- Main Content -->
    <div class="bg-white rounded-lg shadow-md p-8">
      <!-- Reservation Details Form -->
      <form @submit.prevent="saveReservation" class="space-y-6">
        <!-- Reservation ID (Read-only) -->
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Reservation ID</label>
          <div class="bg-gray-100 rounded-md px-3 py-2 text-gray-900 font-medium text-sm border border-gray-200">
            {{ reservation?.id || 'Loading...' }}
          </div>
        </div>

        <!-- User ID (Read-only) -->
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Member Name</label>
          <div class="bg-gray-100 rounded-md px-3 py-2 text-gray-700 text-sm border border-gray-200">
            {{ reservation?.userId || 'Loading...' }}
          </div>
        </div>

        <!-- Charger Type -->
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">
            Charger Type <span class="text-red-500">*</span>
          </label>
          <div class="bg-gray-100 rounded-md px-3 py-2 text-gray-700 text-sm border border-gray-200">
            {{ reservation?.chargerType || '-' }}
          </div>
          <p v-if="!formData.chargerType && showValidation" class="text-red-500 text-xs mt-1">
            Please select a charger type
          </p>
        </div>

        <!-- Date -->
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">
            Date <span class="text-red-500">*</span>
          </label>
          <input
            v-model="formData.date"
            type="date"
            class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-2 focus:ring-green-500 focus:border-transparent bg-white"
            :class="{ 'border-red-300': !formData.date && showValidation }"
            required
          />
          <p v-if="!formData.date && showValidation" class="text-red-500 text-xs mt-1">
            Please select a date
          </p>
        </div>

        <!-- Time Range -->
        <div class="grid grid-cols-2 gap-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">
              Start Time <span class="text-red-500">*</span>
            </label>
            <input
              v-model="formData.startTime"
              type="time"
              class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-2 focus:ring-green-500 focus:border-transparent bg-white"
              :class="{ 'border-red-300': !formData.startTime && showValidation }"
              required
            />
            <p v-if="!formData.startTime && showValidation" class="text-red-500 text-xs mt-1">
              Please select start time
            </p>
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">
              End Time <span class="text-red-500">*</span>
            </label>
            <input
              v-model="formData.endTime"
              type="time"
              class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-2 focus:ring-green-500 focus:border-transparent bg-white"
              :class="{ 'border-red-300': !formData.endTime && showValidation }"
              required
            />
            <p v-if="!formData.endTime && showValidation" class="text-red-500 text-xs mt-1">
              Please select end time
            </p>
          </div>
        </div>

        <!-- Status -->
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">
            Status <span class="text-red-500">*</span>
          </label>
          <select
            v-model="formData.status"
            class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-2 focus:ring-green-500 focus:border-transparent bg-white"
            :class="{ 'border-red-300': !formData.status && showValidation }"
            required
          >
            <option value="">Select status</option>
            <option value="upcoming">Upcoming</option>
            <option value="ongoing">Ongoing</option>
            <option value="completed">Completed</option>
            <option value="cancelled">Cancelled</option>
          </select>
          <p v-if="!formData.status && showValidation" class="text-red-500 text-xs mt-1">
            Please select a status
          </p>
        </div>



        <!-- Validation Messages -->
        <div v-if="showValidation && hasValidationErrors" class="bg-red-50 border border-red-200 rounded-md p-3">
          <div class="flex">
            <svg class="w-4 h-4 text-red-400 mt-0.5 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
              <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path>
            </svg>
            <div class="text-sm text-red-800">
              <p class="font-medium mb-1">Please fix the following errors:</p>
              <ul class="list-disc list-inside space-y-1">
                <li v-if="!formData.chargerType">Charger type is required</li>
                <li v-if="!formData.date">Date is required</li>
                <li v-if="!formData.startTime">Start time is required</li>
                <li v-if="!formData.endTime">End time is required</li>
                <li v-if="!formData.status">Status is required</li>
              </ul>
            </div>
          </div>
        </div>

        <!-- Action Buttons -->
        <div class="flex justify-center space-x-4 pt-4">
          <button
            type="submit"
            class="bg-green-600 text-white px-8 py-2 rounded-md text-sm font-medium hover:bg-green-700 focus:ring-2 focus:ring-green-500 focus:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed min-w-[100px] transition-colors"
            :disabled="isProcessing"
          >
            <div v-if="isProcessing" class="flex items-center justify-center">
              <svg
                class="animate-spin -ml-1 mr-2 h-4 w-4 text-white"
                xmlns="http://www.w3.org/2000/svg"
                fill="none"
                viewBox="0 0 24 24"
              >
                <circle
                  class="opacity-25"
                  cx="12"
                  cy="12"
                  r="10"
                  stroke="currentColor"
                  stroke-width="4"
                ></circle>
                <path
                  class="opacity-75"
                  fill="currentColor"
                  d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
                ></path>
              </svg>
              Saving...
            </div>
            <span v-else>Save</span>
          </button>

          <button
            type="button"
            @click="goBack"
            class="bg-gray-500 text-white px-8 py-2 rounded-md text-sm font-medium hover:bg-gray-600 focus:ring-2 focus:ring-gray-500 focus:ring-offset-2 min-w-[100px] transition-colors"
            :disabled="isProcessing"
          >
            No
          </button>
        </div>
      </form>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import ConfirmDialog from '@/components/shared/ConfirmDialog.vue'

const route = useRoute()
const router = useRouter()

// Props and reactive state
const reservation = ref(null)
const isProcessing = ref(false)
const isLoading = ref(true)
const showValidation = ref(false)
const errorMessage = ref('')
const showError = ref(false)
const showDiscardDialog = ref(false)

// Form data
const formData = ref({
  chargerType: '',
  date: '',
  startTime: '',
  endTime: '',
  status: ''
})

// Computed properties
const hasValidationErrors = computed(() => {
  return !formData.value.chargerType || 
         !formData.value.date || 
         !formData.value.startTime || 
         !formData.value.endTime || 
         !formData.value.status
})

// Methods
const handleDiscard = () => {
  if (!isProcessing.value) {
    showDiscardDialog.value = true
  }
}

const confirmDiscard = () => {
  showDiscardDialog.value = false
  router.push('/admin/reservation')
}

const cancelDiscard = () => {
  showDiscardDialog.value = false
}

const goBack = () => {
  if (!isProcessing.value) {
    router.push('/admin/reservation')
  }
}

const saveReservation = async () => {
  showValidation.value = true

  if (hasValidationErrors.value) {
    // Scroll to the first error field
    const firstErrorField = document.querySelector('.border-red-300')
    if (firstErrorField) {
      firstErrorField.scrollIntoView({ behavior: 'smooth', block: 'center' })
    }
    return
  }

  isProcessing.value = true

  try {
    // Get reservation ID from route params
    const reservationId = route.params.id

    // Prepare update data - send all editable fields
    const updateData = {}
    
    // Add date and time fields separately
    if (formData.value.date) {
      updateData.date = formData.value.date
    }
    if (formData.value.startTime) {
      updateData.start_time = formData.value.startTime
    }
    if (formData.value.endTime) {
      updateData.end_time = formData.value.endTime
    }
    
    // Add status
    if (formData.value.status) {
      updateData.status = formData.value.status
    }
    
    console.log('Sending update data:', updateData)

    // Call the actual API
    const { reservationService } = await import('@/services/reservationService')
    await reservationService.updateReservation(reservationId, updateData)

    // Redirect with success state
    router.push({ 
      path: '/admin/reservation',
      state: { successMessage: 'Reservation updated successfully!' }
    })
  } catch (error) {
    console.error('Update failed:', error)
    errorMessage.value = error.response?.data?.message || 'Failed to update reservation. Please try again.'
    showError.value = true
    
    // Auto-hide after 5 seconds
    setTimeout(() => {
      showError.value = false
    }, 5000)
  } finally {
    isProcessing.value = false
  }
}

// Load reservation data on mount
onMounted(async () => {
  try {
    isLoading.value = true
    
    // Get reservation ID from route params
    const reservationId = route.params.id

    // Fetch real data from API
    const { reservationService } = await import('@/services/reservationService')
    const response = await reservationService.getReservation(reservationId)
    
    const data = response.data
    
    console.log('Loaded reservation data:', data) // Debug log
    
    // Format date as YYYY-MM-DD for input[type="date"]
    // The API returns date in YYYY-MM-DD format already, but we need to ensure it's a string
    let formattedDate = ''
    if (data.date) {
      // If it's already a string in YYYY-MM-DD format, use it directly
      if (typeof data.date === 'string' && data.date.match(/^\d{4}-\d{2}-\d{2}/)) {
        formattedDate = data.date.split('T')[0] // Remove time part if exists
      } else {
        // Otherwise parse as date
        const dateObj = new Date(data.date)
        formattedDate = `${dateObj.getFullYear()}-${String(dateObj.getMonth() + 1).padStart(2, '0')}-${String(dateObj.getDate()).padStart(2, '0')}`
      }
    }
    
    // Format time as HH:MM for input[type="time"] (already in correct format from API)
    const formattedStartTime = data.start_time || ''
    const formattedEndTime = data.end_time || ''
    
    console.log('Formatted date:', formattedDate) // Debug log
    
    // Format the data for display
    reservation.value = {
      id: data.formatted_id || `R${String(data.id).padStart(4, '0')}`,
      userId: data.member?.full_name || '-',
      stationName: data.charger?.station?.name || '-',
      chargerType: data.charger?.connector_type || '-',
      date: formattedDate,
      startTime: formattedStartTime,
      endTime: formattedEndTime,
      status: data.status || ''
    }

    // Populate form data
    formData.value = {
      chargerType: reservation.value.chargerType,
      date: reservation.value.date,
      startTime: reservation.value.startTime,
      endTime: reservation.value.endTime,
      status: reservation.value.status
    }
  } catch (error) {
    console.error('Failed to load reservation:', error)
    errorMessage.value = 'Failed to load reservation data'
    showError.value = true
    
    setTimeout(() => {
      router.push('/admin/reservation')
    }, 2000)
  } finally {
    isLoading.value = false
  }
})
</script>

<style scoped>
@keyframes slide-in {
  from {
    transform: translateX(100%);
    opacity: 0;
  }
  to {
    transform: translateX(0);
    opacity: 1;
  }
}

.animate-slide-in {
  animation: slide-in 0.3s ease-out;
}
</style> 