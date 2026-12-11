<template>
  <div>
    <!-- Header of the page -->
    <header class="flex justify-between items-center mb-8 border-b border-gray-300 pb-5">
      <div class="flex items-center">
        <div class="w-10 h-10 bg-blue-500 rounded-lg flex items-center justify-center mr-3">
          <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7Z" />
          </svg>
        </div>
        <h1 class="text-3xl font-bold text-gray-900">View Reservation Details</h1>
      </div>
      <button
        @click="goBack"
        class="bg-gray-500 text-white px-4 py-2 rounded-md text-sm font-medium hover:bg-gray-600 focus:ring-2 focus:ring-gray-500 focus:ring-offset-2 transition-colors flex items-center"
      >
        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
        </svg>
        Back
      </button>
    </header>

    <!-- Loading State -->
    <div v-if="isLoading" class="bg-white rounded-lg shadow-md p-8">
      <div class="flex items-center justify-center">
        <svg class="animate-spin h-8 w-8 text-blue-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
          <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
          <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
        </svg>
        <span class="ml-3 text-gray-600">Loading reservation details...</span>
      </div>
    </div>

    <!-- Main Content -->
    <div v-else class="bg-white rounded-lg shadow-md p-8">
      <div class="space-y-6">
        <!-- Reservation ID -->
        <div class="grid grid-cols-3 gap-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Reservation ID</label>
            <div class="bg-gray-50 rounded-md px-3 py-2 text-gray-900 font-medium text-sm border border-gray-200">
              {{ reservation?.id || '-' }}
            </div>
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
            <div class="inline-flex">
              <span :class="getStatusClass(reservation?.status)" class="px-3 py-2 text-sm font-medium rounded-md">
                {{ getStatusLabel(reservation?.status) }}
              </span>
            </div>
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Created At</label>
            <div class="bg-gray-50 rounded-md px-3 py-2 text-gray-700 text-sm border border-gray-200">
              {{ formatDateTime(reservation?.createdAt) }}
            </div>
          </div>
        </div>

        <!-- Member Information -->
        <div class="border-t pt-6">
          <h2 class="text-lg font-semibold text-gray-900 mb-4">Member Information</h2>
          <div class="grid grid-cols-2 gap-4">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Member Name</label>
              <div class="bg-gray-50 rounded-md px-3 py-2 text-gray-700 text-sm border border-gray-200">
                {{ reservation?.userId || '-' }}
              </div>
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
              <div class="bg-gray-50 rounded-md px-3 py-2 text-gray-700 text-sm border border-gray-200">
                {{ reservation?.userEmail || '-' }}
              </div>
            </div>
          </div>
        </div>

        <!-- Station & Charger Information -->
        <div class="border-t pt-6">
          <h2 class="text-lg font-semibold text-gray-900 mb-4">Station & Charger Information</h2>
          <div class="grid grid-cols-2 gap-4">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Station Name</label>
              <div class="bg-gray-50 rounded-md px-3 py-2 text-gray-700 text-sm border border-gray-200">
                {{ reservation?.stationName || '-' }}
              </div>
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Charger Type</label>
              <div class="bg-gray-50 rounded-md px-3 py-2 text-gray-700 text-sm border border-gray-200">
                {{ reservation?.chargerType || '-' }}
              </div>
            </div>
          </div>
        </div>

        <!-- Reservation Schedule -->
        <div class="border-t pt-6">
          <h2 class="text-lg font-semibold text-gray-900 mb-4">Reservation Schedule</h2>
          <div class="grid grid-cols-3 gap-4">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Date</label>
              <div class="bg-gray-50 rounded-md px-3 py-2 text-gray-700 text-sm border border-gray-200">
                {{ reservation?.date || '-' }}
              </div>
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Start Time</label>
              <div class="bg-gray-50 rounded-md px-3 py-2 text-gray-700 text-sm border border-gray-200">
                {{ reservation?.startTime || '-' }}
              </div>
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">End Time</label>
              <div class="bg-gray-50 rounded-md px-3 py-2 text-gray-700 text-sm border border-gray-200">
                {{ reservation?.endTime || '-' }}
              </div>
            </div>
          </div>
        </div>



        <!-- Action Buttons -->
        <div class="flex justify-center space-x-4 pt-6 border-t">
          <button
            @click="handleEdit"
            class="bg-green-600 text-white px-8 py-2 rounded-md text-sm font-medium hover:bg-green-700 focus:ring-2 focus:ring-green-500 focus:ring-offset-2 min-w-[100px] transition-colors"
          >
            Edit
          </button>
          <button
            @click="goBack"
            class="bg-gray-500 text-white px-8 py-2 rounded-md text-sm font-medium hover:bg-gray-600 focus:ring-2 focus:ring-gray-500 focus:ring-offset-2 min-w-[100px] transition-colors"
          >
            Close
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'

const route = useRoute()
const router = useRouter()

const reservation = ref(null)
const isLoading = ref(true)

const goBack = () => {
  router.push('/admin/reservation')
}

const handleEdit = () => {
  router.push(`/admin/reservation/edit/${route.params.id}`)
}

const getStatusClass = (status) => {
  if (!status) return 'bg-gray-100 text-gray-800'
  switch (status.toLowerCase()) {
    case 'completed':
      return 'bg-green-100 text-green-800'
    case 'cancelled':
      return 'bg-red-100 text-red-800'
    case 'upcoming':
      return 'bg-blue-100 text-blue-800'
    case 'ongoing':
      return 'bg-yellow-100 text-yellow-800'
    default:
      return 'bg-gray-100 text-gray-800'
  }
}

const getStatusLabel = (status) => {
  if (!status) return '-'
  switch (status) {
    case 'ongoing':
      return 'Ongoing'
    case 'upcoming':
      return 'Upcoming'
    default:
      return status.charAt(0).toUpperCase() + status.slice(1)
  }
}

const formatDateTime = (dateString) => {
  if (!dateString) return '-'
  const date = new Date(dateString)
  return date.toLocaleString('en-GB', { 
    day: '2-digit', 
    month: '2-digit', 
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit'
  })
}

onMounted(async () => {
  try {
    isLoading.value = true
    
    const reservationId = route.params.id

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
    
    console.log('Loaded reservation data:', data) // Debug log
    
    reservation.value = {
      id: data.formatted_id || `R${String(data.id).padStart(4, '0')}`,
      userId: data.member?.full_name || '-',
      userEmail: data.member?.email || '-',
      stationName: data.charger?.station?.name || '-',
      chargerType: data.charger?.connector_type || '-',
      date: formattedDate,
      startTime: formattedStartTime,
      endTime: formattedEndTime,
      status: data.status || '',
      createdAt: data.created_at
    }
  } catch (error) {
    console.error('Failed to load reservation:', error)
    alert('Failed to load reservation data')
    router.push('/admin/reservation')
  } finally {
    isLoading.value = false
  }
})
</script>
