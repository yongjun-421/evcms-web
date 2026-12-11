<script setup>
import { computed } from 'vue'
import { useRouter } from 'vue-router'

const router = useRouter()

const props = defineProps({
  reservations: {
    type: Array,
    required: true
  },
  searchQuery: {
    type: String,
    default: ''
  },
  statusFilter: {
    type: String,
    default: ''
  },
  currentPage: {
    type: Number,
    default: 1
  },
  itemsPerPage: {
    type: Number,
    default: 8
  },
  totalPages: {
    type: Number,
    default: 1
  },
  totalItems: {
    type: Number,
    default: 0
  },
  sortBy: {
    type: String,
    default: 'id'
  },
  sortOrder: {
    type: String,
    default: 'asc'
  }
})

const emit = defineEmits(['edit', 'delete', 'view', 'sort', 'page-change'])

// Helper function to format date
const formatDate = (dateString) => {
  if (!dateString) return '-'
  const date = new Date(dateString)
  return date.toLocaleDateString('en-GB', { day: '2-digit', month: '2-digit', year: 'numeric' })
}

// Helper function to format time (handles both datetime strings and time-only strings)
const formatTime = (timeString) => {
  if (!timeString) return '-'
  
  // If it's a time-only string (HH:MM or HH:MM:SS), just format it
  if (timeString.match(/^\d{2}:\d{2}(:\d{2})?$/)) {
    const [hours, minutes] = timeString.split(':')
    const hour = parseInt(hours)
    const ampm = hour >= 12 ? 'PM' : 'AM'
    const displayHour = hour % 12 || 12
    return `${displayHour}:${minutes} ${ampm}`
  }
  
  // Otherwise treat it as a full datetime
  const date = new Date(timeString)
  return date.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', hour12: true })
}

// Since API handles filtering/sorting/pagination, we just display what we receive
const displayReservations = computed(() => props.reservations)

const visiblePages = computed(() => {
  const pages = []
  const start = Math.max(1, props.currentPage - 2)
  const end = Math.min(props.totalPages, props.currentPage + 2)
  
  for (let i = start; i <= end; i++) {
    pages.push(i)
  }
  
  return pages
})

// Methods
const getStatusClass = (status) => {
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
  switch (status) {
    case 'ongoing':
      return 'Ongoing'
    case 'upcoming':
      return 'Upcoming'
    default:
      return status.charAt(0).toUpperCase() + status.slice(1)
  }
}

const canCancel = (reservation) => {
  const status = reservation.status.toLowerCase()
  return status === 'upcoming' || status === 'ongoing'
}

const handleSort = (key) => {
  emit('sort', key)
}

const handleEdit = (id) => {
  emit('edit', id)
}

const handleDelete = (id) => {
  emit('delete', id)
}

const handleCancel = (reservation) => {
  // Navigate to cancel page with correct admin path
  router.push(`/admin/reservation/cancel/${reservation.id}`)
}

const handleView = (id) => {
  emit('view', id)
}
</script>

<template>
  <div class="overflow-x-auto">
    <table class="min-w-full divide-y divide-gray-200">
      <thead class="bg-gray-50">
        <tr>
          <th 
            class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer hover:bg-gray-100"
            @click="handleSort('id')"
          >
            <div class="flex items-center space-x-1">
              <span>ID</span>
              <svg v-if="sortBy === 'id'" class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none"
                viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round"
                  :d="sortOrder === 'asc' ? 'M5 15l7-7 7 7' : 'M19 9l-7 7-7-7'" />
              </svg>
            </div>
          </th>
          <th 
            class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer hover:bg-gray-100"
            @click="handleSort('member_name')"
          >
            <div class="flex items-center space-x-1">
              <span>Member</span>
              <svg v-if="sortBy === 'member_name'" class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none"
                viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round"
                  :d="sortOrder === 'asc' ? 'M5 15l7-7 7 7' : 'M19 9l-7 7-7-7'" />
              </svg>
            </div>
          </th>
          <th 
            class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer hover:bg-gray-100"
            @click="handleSort('station_name')"
          >
            <div class="flex items-center space-x-1">
              <span>Station</span>
              <svg v-if="sortBy === 'station_name'" class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none"
                viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round"
                  :d="sortOrder === 'asc' ? 'M5 15l7-7 7 7' : 'M19 9l-7 7-7-7'" />
              </svg>
            </div>
          </th>
          <th 
            class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer hover:bg-gray-100"
            @click="handleSort('charger_type')"
          >
            <div class="flex items-center space-x-1">
              <span>Charger</span>
              <svg v-if="sortBy === 'charger_type'" class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none"
                viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round"
                  :d="sortOrder === 'asc' ? 'M5 15l7-7 7 7' : 'M19 9l-7 7-7-7'" />
              </svg>
            </div>
          </th>
          <th 
            class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer hover:bg-gray-100"
            @click="handleSort('start_time')"
          >
            <div class="flex items-center space-x-1">
              <span>Date & Time</span>
              <svg v-if="sortBy === 'start_time'" class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none"
                viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round"
                  :d="sortOrder === 'asc' ? 'M5 15l7-7 7 7' : 'M19 9l-7 7-7-7'" />
              </svg>
            </div>
          </th>
          <th 
            class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer hover:bg-gray-100"
            @click="handleSort('status')"
          >
            <div class="flex items-center space-x-1">
              <span>Status</span>
              <svg v-if="sortBy === 'status'" class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none"
                viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round"
                  :d="sortOrder === 'asc' ? 'M5 15l7-7 7 7' : 'M19 9l-7 7-7-7'" />
              </svg>
            </div>
          </th>
          <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
            Actions
          </th>
        </tr>
      </thead>
      <tbody class="bg-white divide-y divide-gray-200">
        <tr v-if="displayReservations.length === 0" class="hover:bg-gray-50">
          <td colspan="9" class="px-6 py-4 text-center text-gray-500">
            No reservations found
          </td>
        </tr>
        <tr v-for="reservation in displayReservations" :key="reservation.id" class="hover:bg-gray-50">
          <!-- ID Column -->
          <td class="px-4 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
            {{ reservation.formatted_id || 'R' + String(reservation.id).padStart(4, '0') }}
          </td>
          
          <!-- Member Column -->
          <td class="px-4 py-4 text-sm text-gray-900">
            <div class="font-medium">{{ reservation.member?.full_name || '-' }}</div>
            <div class="text-xs text-gray-500">{{ reservation.member?.email || '-' }}</div>
          </td>
          
          <!-- Station Column -->
          <td class="px-4 py-4 text-sm text-gray-900">
            {{ reservation.station?.name || '-' }}
          </td>
          
          <!-- Charger Column -->
          <td class="px-4 py-4 text-sm text-gray-500">
            {{ reservation.charger?.connector_type || '-' }}
          </td>
          
          <!-- Date & Time Column -->
          <td class="px-4 py-4 text-sm text-gray-900">
            <div class="font-medium">{{ formatDate(reservation.date) }}</div>
            <div class="text-xs text-gray-500">
              {{ formatTime(reservation.start_time) }} - {{ formatTime(reservation.end_time) }}
            </div>
          </td>
          
          <!-- Status Column -->
          <td class="px-4 py-4 whitespace-nowrap">
            <span :class="getStatusClass(reservation.status)" class="px-2 py-1 text-xs font-medium rounded-full">
              {{ getStatusLabel(reservation.status) }}
            </span>
          </td>
          <!-- Actions Column -->
          <td class="px-4 py-4 whitespace-nowrap text-sm font-medium">
            <div class="flex items-center space-x-3">
              <!-- View Button -->
              <button 
                class="text-gray-400 hover:text-blue-600" 
                @click="handleView(reservation.id)"
                title="View reservation details"
              >
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                  <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7Z" />
                </svg>
              </button>
              
              <!-- Edit Button -->
              <button 
                class="text-gray-400 hover:text-green-600" 
                @click="handleEdit(reservation.id)"
                title="Edit reservation"
              >
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 0 0-2 2v11a2 2 0 0 0 2 2h11a2 2 0 0 0 2-2v-5m-1.414-9.414a2 2 0 1 1 2.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                </svg>
              </button>
              
              <!-- Cancel Button - Only show for upcoming/ongoing reservations -->
              <button 
                v-if="canCancel(reservation)"
                class="text-gray-400 hover:text-orange-600" 
                @click="handleCancel(reservation)"
                title="Cancel reservation"
              >
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 0 0 5.636 5.636m12.728 12.728L5.636 5.636m12.728 12.728L18.364 5.636M5.636 18.364l12.728-12.728" />
                </svg>
              </button>
              
              <!-- Delete Button -->
              <button 
                class="text-gray-400 hover:text-red-600" 
                @click="handleDelete(reservation.id)"
                title="Delete reservation"
              >
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0 1 16.138 21H7.862a2 2 0 0 1-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v3M4 7h16" />
                </svg>
              </button>
            </div>
          </td>
        </tr>
      </tbody>
    </table>
  </div>

  <!-- Pagination -->
  <div v-if="totalItems > 0" class="bg-white px-6 py-4 border-t border-gray-200">
    <div class="flex items-center justify-between">
      <div class="text-sm text-gray-700">
        Showing data {{ (currentPage - 1) * itemsPerPage + 1 }} to {{ Math.min(currentPage * itemsPerPage, totalItems) }} of {{ totalItems }} entries
      </div>
      <div class="flex items-center space-x-1">
        <button 
          @click="$emit('page-change', currentPage - 1)" 
          :disabled="currentPage === 1"
          class="p-2 rounded-md hover:bg-gray-100 disabled:opacity-50 disabled:cursor-not-allowed"
        >
          <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
            <path fill-rule="evenodd"
              d="M12.707 5.293a1 1 0 0 1 0 1.414L9.414 10l3.293 3.293a1 1 0 0 1-1.414 1.414l-4-4a1 1 0 0 1 0-1.414l4-4a1 1 0 0 1 1.414 0Z"
              clip-rule="evenodd" />
          </svg>
        </button>
        <button 
          v-for="page in visiblePages" 
          :key="page"
          @click="$emit('page-change', page)"
          :class="[
            'px-3 py-1 rounded-md text-sm',
            currentPage === page 
              ? 'bg-green-500 text-white font-bold' 
              : 'hover:bg-gray-100'
          ]"
        >
          {{ page }}
        </button>
        <button 
          @click="$emit('page-change', currentPage + 1)" 
          :disabled="currentPage === totalPages"
          class="p-2 rounded-md hover:bg-gray-100 disabled:opacity-50 disabled:cursor-not-allowed"
        >
          <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
            <path fill-rule="evenodd"
              d="M7.293 14.707a1 1 0 0 1 0-1.414L10.586 10 7.293 6.707a1 1 0 0 1 1.414-1.414l4 4a1 1 0 0 1 0 1.414l-4 4a1 1 0 0 1-1.414 0Z"
              clip-rule="evenodd" />
          </svg>
        </button>
      </div>
    </div>
  </div>
</template>