<template>
  <div>
    <!-- Header of the page -->
    <header class="flex justify-between items-center mb-8 border-b border-gray-300 pb-5">
      <h1 class="text-3xl font-bold text-gray-900">
        Report & Analysis
      </h1>
    </header>

    <!-- Metric Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
      <ReportMetricCard 
        v-for="(metric, key) in metrics" 
        :key="key" 
        :title="metric.title" 
        :value="metric.value"
        :trend="metric.trend" 
        :trendDirection="metric.trendDirection" 
        :color="metric.color" 
      />
    </div>

    <!-- Navigation Tabs -->
    <div class="mb-6">
      <nav class="flex space-x-8">
        <button
          v-for="tab in tabs"
          :key="tab.id"
          @click="activeTab = tab.id"
          :class="[
            'py-2 px-1 border-b-2 font-medium text-sm transition-colors',
            activeTab === tab.id
              ? 'border-green-500 text-green-600'
              : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'
          ]"
        >
          {{ tab.name }}
        </button>
      </nav>
    </div>

    <!-- Main Report Content -->
    <div class="bg-white rounded-lg shadow-md">
      <!-- Filters Section -->
      <div class="p-6 border-b border-gray-200">
        <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center space-y-4 lg:space-y-0">
          <div class="flex flex-col sm:flex-row space-y-2 sm:space-y-0 sm:space-x-4">
            <!-- User ID Filter -->
            <div class="flex items-center space-x-2">
              <label class="text-sm font-medium text-gray-700">User ID:</label>
              <select 
                v-model="filters.userId"
                class="border border-gray-300 rounded-md px-3 py-1 text-sm focus:ring-2 focus:ring-green-500 focus:border-transparent"
              >
                <option value="">Any</option>
                <option value="U0001">U0001</option>
                <option value="U0002">U0002</option>
                <option value="U0003">U0003</option>
              </select>
            </div>

            <!-- Charger Type Filter -->
            <div class="flex items-center space-x-2">
              <label class="text-sm font-medium text-gray-700">Charger Type:</label>
              <select 
                v-model="filters.chargerType"
                class="border border-gray-300 rounded-md px-3 py-1 text-sm focus:ring-2 focus:ring-green-500 focus:border-transparent"
              >
                <option value="">Any</option>
                <option value="Charger A">Charger A</option>
                <option value="Charger B">Charger B</option>
                <option value="Charger C">Charger C</option>
              </select>
            </div>

            <!-- Date Range Filter -->
            <div class="flex items-center space-x-2">
              <label class="text-sm font-medium text-gray-700">Date Range:</label>
              <select 
                v-model="filters.dateRange"
                class="border border-gray-300 rounded-md px-3 py-1 text-sm focus:ring-2 focus:ring-green-500 focus:border-transparent"
              >
                <option value="last7days">Last 7 Days</option>
                <option value="last30days">Last 30 Days</option>
                <option value="last3months">Last 3 Months</option>
                <option value="custom">Custom Range</option>
              </select>
            </div>
          </div>

          <!-- Download Button -->
          <button
            @click="downloadReport"
            class="bg-green-600 text-white px-4 py-2 rounded-md text-sm font-medium hover:bg-green-700 focus:ring-2 focus:ring-green-500 focus:ring-offset-2 transition-colors flex items-center"
          >
            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
            </svg>
            Download
          </button>
        </div>
      </div>

      <!-- Chart Section -->
      <div class="p-6 border-b border-gray-200">
        <h3 class="text-lg font-medium text-gray-900 mb-4">Reservation Trends</h3>
        <div class="w-full h-80">
          <!-- Enhanced Line Chart -->
          <svg class="w-full h-full" viewBox="0 0 1000 300" preserveAspectRatio="xMidYMid meet">
            <!-- Grid lines -->
            <defs>
              <pattern id="grid" width="166.67" height="60" patternUnits="userSpaceOnUse">
                <path d="M 166.67 0 L 0 0 0 60" fill="none" stroke="#F3F4F6" stroke-width="1"/>
              </pattern>
            </defs>
            <rect width="100%" height="100%" fill="url(#grid)" />
            
            <!-- Chart line with gradient -->
            <defs>
              <linearGradient id="lineGradient" x1="0%" y1="0%" x2="0%" y2="100%">
                <stop offset="0%" style="stop-color:#10B981;stop-opacity:1" />
                <stop offset="100%" style="stop-color:#059669;stop-opacity:1" />
              </linearGradient>
            </defs>
            
            <!-- Chart line -->
            <path 
              d="M 83.33 200 L 250 180 L 416.67 220 L 583.33 140 L 750 160 L 916.67 100" 
              stroke="url(#lineGradient)" 
              stroke-width="3" 
              fill="none"
              stroke-linecap="round"
              stroke-linejoin="round"
            />
            
            <!-- Data points with glow effect -->
            <circle cx="83.33" cy="200" r="5" fill="#10B981" stroke="#ffffff" stroke-width="2"/>
            <circle cx="250" cy="180" r="5" fill="#10B981" stroke="#ffffff" stroke-width="2"/>
            <circle cx="416.67" cy="220" r="5" fill="#10B981" stroke="#ffffff" stroke-width="2"/>
            <circle cx="583.33" cy="140" r="5" fill="#10B981" stroke="#ffffff" stroke-width="2"/>
            <circle cx="750" cy="160" r="5" fill="#10B981" stroke="#ffffff" stroke-width="2"/>
            <circle cx="916.67" cy="100" r="5" fill="#10B981" stroke="#ffffff" stroke-width="2"/>
            
            <!-- X-axis labels -->
            <text x="83.33" y="280" text-anchor="middle" class="text-sm fill-gray-500 font-medium">Jan</text>
            <text x="250" y="280" text-anchor="middle" class="text-sm fill-gray-500 font-medium">Feb</text>
            <text x="416.67" y="280" text-anchor="middle" class="text-sm fill-gray-500 font-medium">Mar</text>
            <text x="583.33" y="280" text-anchor="middle" class="text-sm fill-gray-500 font-medium">Apr</text>
            <text x="750" y="280" text-anchor="middle" class="text-sm fill-gray-500 font-medium">May</text>
            <text x="916.67" y="280" text-anchor="middle" class="text-sm fill-gray-500 font-medium">Jun</text>
          </svg>
        </div>
      </div>

      <!-- Data Table Section -->
      <div class="p-6">
        <!-- Search -->
        <div class="mb-4">
          <div class="relative">
            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
              <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
              </svg>
            </div>
            <input
              v-model="searchQuery"
              type="text"
              placeholder="Search"
              class="pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent w-full max-w-md"
            >
          </div>
        </div>

        <!-- Table -->
        <div class="overflow-x-auto">
          <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
              <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Reservation ID
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  User ID
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Charger Type
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Date
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Start Time
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  End Time
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Status
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Actions
                </th>
              </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
              <tr v-for="reservation in paginatedReservations" :key="reservation.id" class="hover:bg-gray-50">
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                  {{ reservation.id }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                  {{ reservation.userId }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                  {{ reservation.chargerType }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                  {{ reservation.date }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                  {{ reservation.startTime }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                  {{ reservation.endTime }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <span :class="getStatusClass(reservation.status)" class="px-2 py-1 text-xs font-medium rounded-full">
                    {{ reservation.status }}
                  </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                  <div class="flex items-center space-x-2">
                    <button 
                      class="text-blue-600 hover:text-blue-900 p-1 rounded hover:bg-blue-50" 
                      @click="handleEdit(reservation.id)"
                      title="Edit reservation"
                    >
                      <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                      </svg>
                    </button>
                    <button 
                      class="text-red-600 hover:text-red-900 p-1 rounded hover:bg-red-50" 
                      @click="handleDelete(reservation.id)"
                      title="Delete reservation"
                    >
                      <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                      </svg>
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Pagination -->
        <div class="mt-6 flex items-center justify-between">
          <div class="text-sm text-gray-700">
            Showing data {{ (currentPage - 1) * itemsPerPage + 1 }} to {{ Math.min(currentPage * itemsPerPage, totalItems) }} of {{ totalItems }} entries
          </div>
          <div class="flex items-center space-x-2">
            <button 
              @click="currentPage = Math.max(1, currentPage - 1)" 
              :disabled="currentPage === 1"
              class="px-3 py-1 border border-gray-300 rounded-md text-sm disabled:opacity-50 disabled:cursor-not-allowed hover:bg-gray-50"
            >
              Previous
            </button>
            <button 
              v-for="page in visiblePages" 
              :key="page"
              @click="currentPage = page"
              :class="[
                'px-3 py-1 border rounded-md text-sm',
                currentPage === page 
                  ? 'bg-green-500 text-white border-green-500' 
                  : 'border-gray-300 hover:bg-gray-50'
              ]"
            >
              {{ page }}
            </button>
            <button 
              @click="currentPage = Math.min(totalPages, currentPage + 1)" 
              :disabled="currentPage === totalPages"
              class="px-3 py-1 border border-gray-300 rounded-md text-sm disabled:opacity-50 disabled:cursor-not-allowed hover:bg-gray-50"
            >
              Next
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useNotificationStore } from '@/stores/notification'
import ReportMetricCard from '@/components/Report/ReportMetricCard.vue'

const router = useRouter()
const notificationStore = useNotificationStore()

// Reactive data
const activeTab = ref('reservation-usage')
const searchQuery = ref('')
const currentPage = ref(1)
const itemsPerPage = ref(8)

// Filters
const filters = ref({
  userId: '',
  chargerType: 'Charger A',
  dateRange: 'last30days'
})

// Navigation tabs
const tabs = [
  { id: 'reservation-usage', name: 'Reservation and Usage Report' },
  { id: 'charger-revenue', name: 'Charger Revenue Report' },
  { id: 'membership-revenue', name: 'Membership Plan Revenue Report' },
  { id: 'session-report', name: 'Session Report' }
]

// Metrics data
const metrics = ref({
  totalReservations: {
    title: 'Total Reservations This Month',
    value: 2420,
    trend: '+40% vs last month',
    trendDirection: 'up',
    color: 'green'
  },
  totalRevenue: {
    title: 'Total Revenue Generated',
    value: 1210,
    trend: '10% vs last month',
    trendDirection: 'down',
    color: 'red'
  },
  avgSessionDuration: {
    title: 'Average Session Duration',
    value: '1.2 hr',
    trend: '+20% vs last month',
    trendDirection: 'up',
    color: 'green'
  },
  chargerUtilization: {
    title: 'Charger Utilization',
    value: '46%',
    trend: '10% vs last month',
    trendDirection: 'down',
    color: 'red'
  }
})

// Mock reservation data
const reservations = ref([
  {
    id: 'R0001',
    userId: 'U0001',
    chargerType: 'Charger A',
    date: '23/06/2025',
    startTime: '04:00 PM',
    endTime: '04:00 PM',
    status: 'Completed'
  },
  {
    id: 'R0002',
    userId: 'U0002',
    chargerType: 'Charger A',
    date: '20/06/2025',
    startTime: '04:00 PM',
    endTime: '04:00 PM',
    status: 'Cancelled'
  },
  {
    id: 'R0003',
    userId: 'U0003',
    chargerType: 'Charger A',
    date: '19/06/2025',
    startTime: '04:00 PM',
    endTime: '04:00 PM',
    status: 'Confirmed'
  },
  {
    id: 'R0004',
    userId: 'U0004',
    chargerType: 'Charger A',
    date: '25/06/2025',
    startTime: '04:00 PM',
    endTime: '04:00 PM',
    status: 'Confirmed'
  },
  {
    id: 'R0005',
    userId: 'U0005',
    chargerType: 'Charger A',
    date: '23/05/2025',
    startTime: '04:00 PM',
    endTime: '04:00 PM',
    status: 'Pending'
  },
  {
    id: 'R0006',
    userId: 'U0006',
    chargerType: 'Charger A',
    date: '10/04/2025',
    startTime: '04:00 PM',
    endTime: '04:00 PM',
    status: 'Pending'
  },
  {
    id: 'R0007',
    userId: 'U0007',
    chargerType: 'Charger A',
    date: '12/06/2025',
    startTime: '04:00 PM',
    endTime: '04:00 PM',
    status: 'Completed'
  },
  {
    id: 'R0008',
    userId: 'U0008',
    chargerType: 'Charger A',
    date: '24/03/2025',
    startTime: '04:00 PM',
    endTime: '04:00 PM',
    status: 'Cancelled'
  }
])

// Computed properties
const filteredReservations = computed(() => {
  let filtered = reservations.value

  // Apply search filter
  if (searchQuery.value) {
    filtered = filtered.filter(reservation =>
      reservation.id.toLowerCase().includes(searchQuery.value.toLowerCase()) ||
      reservation.userId.toLowerCase().includes(searchQuery.value.toLowerCase()) ||
      reservation.chargerType.toLowerCase().includes(searchQuery.value.toLowerCase())
    )
  }

  // Apply filters
  if (filters.value.userId) {
    filtered = filtered.filter(reservation => reservation.userId === filters.value.userId)
  }

  if (filters.value.chargerType) {
    filtered = filtered.filter(reservation => reservation.chargerType === filters.value.chargerType)
  }

  return filtered
})

const paginatedReservations = computed(() => {
  const start = (currentPage.value - 1) * itemsPerPage.value
  const end = start + itemsPerPage.value
  return filteredReservations.value.slice(start, end)
})

const totalItems = computed(() => filteredReservations.value.length)
const totalPages = computed(() => Math.ceil(totalItems.value / itemsPerPage.value))

const visiblePages = computed(() => {
  const pages = []
  const start = Math.max(1, currentPage.value - 2)
  const end = Math.min(totalPages.value, currentPage.value + 2)
  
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
    case 'confirmed':
      return 'bg-orange-100 text-orange-800'
    case 'pending':
      return 'bg-purple-100 text-purple-800'
    default:
      return 'bg-gray-100 text-gray-800'
  }
}



const handleEdit = (id) => {
  router.push(`/admin/reservation/edit/${id}`)
}

const handleDelete = async (id) => {
  if (confirm(`Are you sure you want to delete reservation ${id}?`)) {
    try {
      const index = reservations.value.findIndex(r => r.id === id)
      if (index !== -1) {
        reservations.value.splice(index, 1)
      }
      notificationStore.showNotification(`Reservation ${id} deleted successfully`, 'success')
    } catch (error) {
      notificationStore.showNotification(`Failed to delete reservation ${id}`, 'error')
    }
  }
}

const downloadReport = () => {
  notificationStore.showNotification('Report download started...', 'info')
  // Here you would implement actual report download logic
}

// Load data on mount
onMounted(() => {
  // In a real app, you would fetch data from API here
  console.log('Report & Analysis page loaded')
})
</script>