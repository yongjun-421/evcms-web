<template>
  <div>
    <!-- Confirm Discard Dialog -->
    <ConfirmDialog
      :show="showDiscardDialog"
      title="Discard Cancellation?"
      message="Are you sure you want to discard the cancellation?"
      sub-message="All entered information will be lost."
      confirm-text="Discard"
      cancel-text="Cancel"
      type="warning"
      @confirm="confirmDiscard"
      @cancel="cancelDiscard"
    />

    <!-- Header of the page -->
    <header class="flex justify-between items-center mb-8 border-b border-gray-300 pb-5">
      <div class="flex items-center">
        <div class="w-10 h-10 bg-green-500 rounded-lg flex items-center justify-center mr-3">
          <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path
              stroke-linecap="round"
              stroke-linejoin="round"
              stroke-width="2"
              d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"
            ></path>
          </svg>
        </div>
        <h1 class="text-3xl font-bold text-gray-900">Cancel Reservation</h1>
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
            <!-- Question -->
            <p class="text-gray-700 mb-6 font-medium text-lg">Are you sure you want to cancel the following reservation?</p>

            <!-- Reservation Details -->
            <div class="space-y-4 mb-6">
              <!-- Reservation ID -->
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Reservation ID</label>
                <div class="bg-gray-100 rounded-md px-3 py-2 text-gray-900 font-medium text-sm border border-gray-200">
                  {{ reservation?.id || 'Loading...' }}
                </div>
              </div>

              <!-- User ID -->
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Member Name</label>
                <div class="bg-gray-100 rounded-md px-3 py-2 text-gray-700 text-sm border border-gray-200">
                  {{ reservation?.userId || 'Loading...' }}
                </div>
              </div>

              <!-- Charger Type -->
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Charger Type</label>
                <div class="bg-gray-100 rounded-md px-3 py-2 text-gray-700 text-sm border border-gray-200">
                  {{ reservation?.chargerType || '-' }}
                </div>
              </div>

              <!-- Date -->
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Date</label>
                <div class="bg-gray-100 rounded-md px-3 py-2 text-gray-700 text-sm border border-gray-200">
                  {{ reservation?.date || '-' }}
                </div>
              </div>

              <!-- Time Range -->
              <div class="grid grid-cols-2 gap-4">
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-1">Start Time</label>
                  <div class="bg-gray-100 rounded-md px-3 py-2 text-gray-700 text-sm border border-gray-200">
                    {{ reservation?.startTime || '-' }}
                  </div>
                </div>
                <div>
                  <label class="block text-sm font-medium text-gray-700 mb-1">End Time</label>
                  <div class="bg-gray-100 rounded-md px-3 py-2 text-gray-700 text-sm border border-gray-200">
                    {{ reservation?.endTime || '-' }}
                  </div>
                </div>
              </div>
            </div>

            <!-- Cancellation Reason -->
            <div class="mb-6">
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Reason for Cancellation <span class="text-red-500">*</span>
              </label>
              <select
                v-model="selectedReason"
                class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-2 focus:ring-green-500 focus:border-transparent bg-white"
                :class="{ 'border-red-300': !selectedReason && showValidation }"
              >
                <option value="">Select a reason</option>
                <option value="user_request">User Request</option>
                <option value="maintenance">Charger Maintenance</option>
                <option value="emergency">Emergency</option>
                <option value="technical_issue">Technical Issue</option>
                <option value="weather">Weather Conditions</option>
                <option value="other">Other</option>
              </select>
              <p v-if="!selectedReason && showValidation" class="text-red-500 text-xs mt-1">
                Please select a cancellation reason
              </p>
            </div>

            <!-- Additional Notes -->
            <div class="mb-6">
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Additional Notes (Optional)
              </label>
              <textarea
                v-model="notes"
                rows="3"
                placeholder="Add any additional notes about the cancellation..."
                class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-2 focus:ring-green-500 focus:border-transparent resize-none bg-white"
              ></textarea>
            </div>

            <!-- Policy Notices -->
            <div class="space-y-3 mb-6">
              <!-- Cancellation Policy -->
              <div class="bg-yellow-50 border border-yellow-200 rounded-md p-3">
                <div class="flex">
                  <svg
                    class="w-4 h-4 text-yellow-400 mt-0.5 mr-2 flex-shrink-0"
                    fill="currentColor"
                    viewBox="0 0 20 20"
                  >
                    <path
                      fill-rule="evenodd"
                      d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z"
                      clip-rule="evenodd"
                    ></path>
                  </svg>
                  <div class="text-xs text-yellow-800">
                    <p class="font-medium mb-1">Cancellation Policy</p>
                    <p>
                      Cancellations made less than 2 hours before the scheduled time may incur a
                      cancellation fee.
                    </p>
                  </div>
                </div>
              </div>

              <!-- Refund Information -->
              <div v-if="showRefundInfo" class="bg-blue-50 border border-blue-200 rounded-md p-3">
                <div class="flex">
                  <svg
                    class="w-4 h-4 text-blue-400 mt-0.5 mr-2 flex-shrink-0"
                    fill="currentColor"
                    viewBox="0 0 20 20"
                  >
                    <path
                      fill-rule="evenodd"
                      d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z"
                      clip-rule="evenodd"
                    ></path>
                  </svg>
                  <div class="text-xs text-blue-800">
                    <p class="font-medium mb-1">Refund Information</p>
                    <p>
                      Refunds will be processed within 5-7 business days to your original payment method.
                    </p>
                  </div>
                </div>
              </div>
            </div>

            <!-- Action Buttons -->
            <div class="flex justify-center space-x-4">
              <button
                @click="confirmCancellation"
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
                  Processing...
                </div>
                <span v-else>Yes</span>
              </button>

              <button
                @click="goBack"
                class="bg-gray-500 text-white px-8 py-2 rounded-md text-sm font-medium hover:bg-gray-600 focus:ring-2 focus:ring-gray-500 focus:ring-offset-2 min-w-[100px] transition-colors"
                :disabled="isProcessing"
              >
                No
              </button>
            </div>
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
const selectedReason = ref('')
const notes = ref('')
const isProcessing = ref(false)
const showValidation = ref(false)
const showDiscardDialog = ref(false)

// Computed properties
const showRefundInfo = computed(() => {
  return selectedReason.value === 'user_request' || selectedReason.value === 'other'
})

// Methods - Fixed navigation to correct admin path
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
    // Navigate to the correct admin reservation path
    router.push('/admin/reservation')
  }
}

const confirmCancellation = async () => {
  showValidation.value = true

  if (!selectedReason.value) {
    // Scroll to the reason field
    document.querySelector('select')?.focus()
    return
  }

  isProcessing.value = true

  try {
    const reservationId = route.params.id
    
    // Build cancellation reason text
    let cancellationReason = selectedReason.value.replace(/_/g, ' ')
    cancellationReason = cancellationReason.charAt(0).toUpperCase() + cancellationReason.slice(1)
    
    if (notes.value) {
      cancellationReason += `: ${notes.value}`
    }

    // Call the actual API
    const { reservationService } = await import('@/services/reservationService')
    await reservationService.cancelReservation(reservationId, cancellationReason)

    // Redirect with success state
    router.push({ 
      path: '/admin/reservation',
      state: { successMessage: 'Reservation cancelled successfully!' }
    })
  } catch (error) {
    console.error('Cancellation failed:', error)
    alert(error.response?.data?.message || 'Failed to cancel reservation. Please try again.')
  } finally {
    isProcessing.value = false
  }
}

// Load reservation data on mount
onMounted(async () => {
  try {
    const reservationId = route.params.id

    // Fetch real data from API
    const { reservationService } = await import('@/services/reservationService')
    const response = await reservationService.getReservation(reservationId)
    
    const data = response.data
    
    // Format date
    const formattedDate = data.date ? 
      new Date(data.date).toLocaleDateString('en-GB', { day: '2-digit', month: '2-digit', year: 'numeric' }) : '-'
    
    // Format time (handles time-only strings like "14:00")
    const formatTime = (timeString) => {
      if (!timeString) return '-'
      if (timeString.match(/^\d{2}:\d{2}(:\d{2})?$/)) {
        const [hours, minutes] = timeString.split(':')
        const hour = parseInt(hours)
        const ampm = hour >= 12 ? 'PM' : 'AM'
        const displayHour = hour % 12 || 12
        return `${displayHour}:${minutes} ${ampm}`
      }
      return timeString
    }
    
    const formattedStartTime = formatTime(data.start_time)
    const formattedEndTime = formatTime(data.end_time)
    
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
  } catch (error) {
    console.error('Failed to load reservation:', error)
    alert('Failed to load reservation data')
    router.push('/admin/reservation')
  }
})
</script>
