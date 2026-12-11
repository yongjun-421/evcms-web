<template>
  <div class="bg-white rounded-lg shadow-md">
    <!-- Vehicle Details Modal -->
    <Transition name="modal">
      <div v-if="showDetailsModal" class="fixed inset-0 z-50 flex items-center justify-center" style="background-color: rgba(0, 0, 0, 0.5);" @click.self="closeDetailsModal">
        <div class="relative bg-white rounded-lg shadow-xl max-w-2xl w-full mx-4 max-h-[90vh] overflow-y-auto">
          <!-- Modal Header -->
          <div class="sticky top-0 bg-white border-b border-gray-200 px-6 py-4 flex justify-between items-center">
            <h3 class="text-xl font-semibold text-gray-900">Vehicle Details</h3>
            <button @click="closeDetailsModal" class="text-gray-400 hover:text-gray-600">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
              </svg>
            </button>
          </div>

          <!-- Modal Content -->
          <div v-if="selectedVehicle" class="p-6">
            <div class="space-y-6">
              <!-- Vehicle Information Section -->
              <div>
                <h4 class="text-lg font-semibold text-gray-900 mb-4">Vehicle Information</h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                  <div>
                    <label class="text-sm font-medium text-gray-500">License Plate</label>
                    <p class="mt-1 text-sm text-gray-900">{{ selectedVehicle.license_plate }}</p>
                  </div>
                  <div>
                    <label class="text-sm font-medium text-gray-500">Default Vehicle</label>
                    <p class="mt-1 text-sm text-gray-900">{{ selectedVehicle.is_default ? 'Yes' : 'No' }}</p>
                  </div>
                  <div>
                    <label class="text-sm font-medium text-gray-500">Registered Date</label>
                    <p class="mt-1 text-sm text-gray-900">{{ formatDate(selectedVehicle.created_at) }}</p>
                  </div>
                </div>
              </div>

              <!-- Model Information Section -->
              <div v-if="selectedVehicle.model">
                <h4 class="text-lg font-semibold text-gray-900 mb-4">Model Information</h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                  <div>
                    <label class="text-sm font-medium text-gray-500">Brand</label>
                    <p class="mt-1 text-sm text-gray-900">{{ selectedVehicle.model.brand?.name || 'N/A' }}</p>
                  </div>
                  <div>
                    <label class="text-sm font-medium text-gray-500">Model Name</label>
                    <p class="mt-1 text-sm text-gray-900">{{ selectedVehicle.model.name || 'N/A' }}</p>
                  </div>
                  <div>
                    <label class="text-sm font-medium text-gray-500">Year</label>
                    <p class="mt-1 text-sm text-gray-900">{{ selectedVehicle.model.year || 'N/A' }}</p>
                  </div>
                  <div>
                    <label class="text-sm font-medium text-gray-500">Connector Type</label>
                    <p class="mt-1 text-sm text-gray-900">{{ selectedVehicle.model.connector_type || 'N/A' }}</p>
                  </div>
                  <div>
                    <label class="text-sm font-medium text-gray-500">Battery Capacity</label>
                    <p class="mt-1 text-sm text-gray-900">{{ selectedVehicle.model.battery_capacity ? `${selectedVehicle.model.battery_capacity} kWh` : 'N/A' }}</p>
                  </div>
                  <div v-if="selectedVehicle.model.image_url">
                    <label class="text-sm font-medium text-gray-500">Model Image</label>
                    <div class="mt-1">
                      <img :src="selectedVehicle.model.image_url" :alt="selectedVehicle.model.name" class="h-24 w-24 object-contain rounded border border-gray-300">
                    </div>
                  </div>
                </div>
              </div>

              <!-- Owner Information Section -->
              <div v-if="selectedVehicle.member">
                <h4 class="text-lg font-semibold text-gray-900 mb-4">Owner Information</h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                  <div>
                    <label class="text-sm font-medium text-gray-500">Full Name</label>
                    <p class="mt-1 text-sm text-gray-900">{{ selectedVehicle.member.full_name || 'N/A' }}</p>
                  </div>
                  <div>
                    <label class="text-sm font-medium text-gray-500">Email</label>
                    <p class="mt-1 text-sm text-gray-900">{{ selectedVehicle.member.email || 'N/A' }}</p>
                  </div>
                  <div v-if="selectedVehicle.member.phone_no">
                    <label class="text-sm font-medium text-gray-500">Phone Number</label>
                    <p class="mt-1 text-sm text-gray-900">{{ selectedVehicle.member.phone_no }}</p>
                  </div>
                  <div>
                    <label class="text-sm font-medium text-gray-500">Member ID</label>
                    <p class="mt-1 text-sm text-gray-900">{{ selectedVehicle.member.id || 'N/A' }}</p>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Loading State -->
          <div v-else class="p-6 text-center text-gray-600">
            Loading vehicle details...
          </div>

          <!-- Modal Footer -->
          <div class="sticky bottom-0 bg-gray-50 border-t border-gray-200 px-6 py-4 flex justify-end">
            <button @click="closeDetailsModal" class="px-4 py-2 bg-gray-200 text-gray-800 rounded-md hover:bg-gray-300 focus:outline-none">
              Close
            </button>
          </div>
        </div>
      </div>
    </Transition>
    <!-- Table Header: Contains all the controls -->
    <div class="p-6 border-b border-gray-200">
      <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <!-- Search Input -->
        <div class="relative w-full md:w-auto">
          <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
            <svg class="h-5 w-5 text-gray-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
              stroke-width="1.5" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round"
                d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
            </svg>
          </div>
          <input v-model="searchQuery" type="text" placeholder="Search by license plate, member, model, or brand..."
            class="w-full md:w-64 pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-600 focus:border-transparent">
        </div>

        <!-- Filters and Actions Group -->
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 w-full md:w-auto">
          <label class="text-sm font-medium text-gray-700 flex-shrink-0">
            Filter by:
          </label>
          <div>
            <CustomDropdown v-model="brandFilter" :options="brandFilterOptions" size="sm" width="auto" />
          </div>
        </div>
      </div>
    </div>

    <!-- Loading State -->
    <div v-if="loading" class="p-8 text-center text-gray-600">
      Loading vehicles...
    </div>

    <!-- Empty State -->
    <div v-else-if="vehicles.length === 0" class="p-8 text-center text-gray-500">
      No vehicles found.
    </div>

    <!-- Table -->
    <div v-else class="overflow-x-auto">
      <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
          <tr>
            <th
              class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer hover:bg-gray-100"
              @click="handleSort('license_plate')">
              <div class="flex items-center space-x-1">
                <span>License Plate</span>
                <svg v-if="sortBy === 'license_plate'" class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none"
                  viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round"
                    :d="sortOrder === 'asc' ? 'M5 15l7-7 7 7' : 'M19 9l-7 7-7-7'" />
                </svg>
              </div>
            </th>
            <th
              class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer hover:bg-gray-100"
              @click="handleSort('owner')">
              <div class="flex items-center space-x-1">
                <span>Owner</span>
                <svg v-if="sortBy === 'owner'" class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none"
                  viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round"
                    :d="sortOrder === 'asc' ? 'M5 15l7-7 7 7' : 'M19 9l-7 7-7-7'" />
                </svg>
              </div>
            </th>
            <th
              class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer hover:bg-gray-100"
              @click="handleSort('brand')">
              <div class="flex items-center space-x-1">
                <span>Brand</span>
                <svg v-if="sortBy === 'brand'" class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none"
                  viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round"
                    :d="sortOrder === 'asc' ? 'M5 15l7-7 7 7' : 'M19 9l-7 7-7-7'" />
                </svg>
              </div>
            </th>
            <th
              class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer hover:bg-gray-100"
              @click="handleSort('model')">
              <div class="flex items-center space-x-1">
                <span>Model</span>
                <svg v-if="sortBy === 'model'" class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none"
                  viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round"
                    :d="sortOrder === 'asc' ? 'M5 15l7-7 7 7' : 'M19 9l-7 7-7-7'" />
                </svg>
              </div>
            </th>
            <th
              class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer hover:bg-gray-100"
              @click="handleSort('year')">
              <div class="flex items-center space-x-1">
                <span>Year</span>
                <svg v-if="sortBy === 'year'" class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none"
                  viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round"
                    :d="sortOrder === 'asc' ? 'M5 15l7-7 7 7' : 'M19 9l-7 7-7-7'" />
                </svg>
              </div>
            </th>
            <th
              class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer hover:bg-gray-100"
              @click="handleSort('battery')">
              <div class="flex items-center space-x-1">
                <span>Battery (kWh)</span>
                <svg v-if="sortBy === 'battery'" class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none"
                  viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round"
                    :d="sortOrder === 'asc' ? 'M5 15l7-7 7 7' : 'M19 9l-7 7-7-7'" />
                </svg>
              </div>
            </th>
            <th
              class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer hover:bg-gray-100"
              @click="handleSort('created_at')">
              <div class="flex items-center space-x-1">
                <span>Registered</span>
                <svg v-if="sortBy === 'created_at'" class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none"
                  viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round"
                    :d="sortOrder === 'asc' ? 'M5 15l7-7 7 7' : 'M19 9l-7 7-7-7'" />
                </svg>
              </div>
            </th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
          </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
          <tr v-for="vehicle in vehicles" :key="vehicle.id" class="hover:bg-gray-50">
            <td class="px-6 py-4 whitespace-nowrap">
              <div class="text-sm font-medium text-gray-900">{{ vehicle.license_plate }}</div>
              <div v-if="vehicle.is_default" class="text-xs text-green-600">Default</div>
            </td>
            <td class="px-6 py-4 whitespace-nowrap">
              <div class="text-sm font-medium text-gray-900">{{ vehicle.member?.full_name || 'N/A' }}</div>
              <div class="text-sm text-gray-500">{{ vehicle.member?.email || '' }}</div>
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
              {{ vehicle.model?.brand?.name || 'N/A' }}
            </td>
            <td class="px-6 py-4 whitespace-nowrap">
              <div class="text-sm font-medium text-gray-900">{{ vehicle.model?.name || 'N/A' }}</div>
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
              {{ vehicle.model?.year || 'N/A' }}
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
              {{ vehicle.model?.battery_capacity ? `${vehicle.model.battery_capacity} kWh` : 'N/A' }}
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
              {{ formatDate(vehicle.created_at) }}
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
              <div class="flex items-center space-x-3">
                <button @click="handleView(vehicle)" class="text-gray-400 hover:text-green-600" title="View Details">
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                      d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round"
                      d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                  </svg>
                </button>
                <button @click="handleViewMember(vehicle.member?.id)"
                  v-if="vehicle.member?.id" class="text-gray-400 hover:text-blue-600" title="View Owner Profile">
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                      d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                  </svg>
                </button>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Pagination -->
    <div v-if="pagination?.total > 0" class="bg-white px-6 py-4 border-t border-gray-200">
      <div class="flex items-center justify-between">
        <div class="text-sm text-gray-700">
          Showing data {{ (pagination.current_page - 1) * itemsPerPage + 1 }} to {{ Math.min(pagination.current_page * itemsPerPage, pagination.total) }} of {{ pagination.total }} entries
        </div>
        <div class="flex items-center space-x-1">
          <button
            @click="loadVehicles(pagination.current_page - 1)"
            :disabled="pagination.current_page === 1"
            class="p-2 rounded-md hover:bg-gray-100 disabled:opacity-50 disabled:cursor-not-allowed">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
              <path fill-rule="evenodd"
                d="M12.707 5.293a1 1 0 0 1 0 1.414L9.414 10l3.293 3.293a1 1 0 0 1-1.414 1.414l-4-4a1 1 0 0 1 0-1.414l4-4a1 1 0 0 1 1.414 0Z"
                clip-rule="evenodd" />
            </svg>
          </button>
          <button
            v-for="page in visiblePages"
            :key="page"
            @click="loadVehicles(page)"
            :class="[
              'px-3 py-1 rounded-md text-sm',
              pagination.current_page === page
                ? 'bg-green-500 text-white font-bold'
                : 'hover:bg-gray-100'
            ]">
            {{ page }}
          </button>
          <button
            @click="loadVehicles(pagination.current_page + 1)"
            :disabled="pagination.current_page === (pagination.last_page || 1)"
            class="p-2 rounded-md hover:bg-gray-100 disabled:opacity-50 disabled:cursor-not-allowed">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
              <path fill-rule="evenodd"
                d="M7.293 14.707a1 1 0 0 1 0-1.414L10.586 10 7.293 6.707a1 1 0 0 1 1.414-1.414l4 4a1 1 0 0 1 0 1.414l-4 4a1 1 0 0 1-1.414 0Z"
                clip-rule="evenodd" />
            </svg>
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import { useRouter } from 'vue-router'
import { useNotificationStore } from '@/stores/notification'
import vehicleService from '@/services/vehicleService'
import CustomDropdown from '@/components/Shared/CustomDropdown.vue'
import { debounce } from 'lodash'

const router = useRouter()
const notificationStore = useNotificationStore()

// State
const vehicles = ref([])
const brands = ref([])
const loading = ref(false)
const searchQuery = ref('')
const brandFilter = ref('')
const sortBy = ref('id')
const sortOrder = ref('desc')
const pagination = ref({
  current_page: 1,
  last_page: 1,
  from: 0,
  to: 0,
  total: 0
})
const selectedVehicle = ref(null)
const showDetailsModal = ref(false)

const itemsPerPage = ref(15)

// Computed
const brandFilterOptions = computed(() => {
  const options = [{ value: '', label: 'All Brands' }]
  if (!Array.isArray(brands.value)) {
    return options
  }
  brands.value.forEach(brand => {
    options.push({ value: brand.id.toString(), label: brand.name })
  })
  return options
})

const visiblePages = computed(() => {
  if (!pagination.value) return []
  const pages = []
  const start = Math.max(1, pagination.value.current_page - 2)
  const end = Math.min(pagination.value.last_page, pagination.value.current_page + 2)
  
  for (let i = start; i <= end; i++) {
    pages.push(i)
  }
  
  return pages
})

// Methods
const loadBrands = async () => {
  try {
    const response = await vehicleService.getBrands({ perPage: 1000 })
    brands.value = response.data?.data || response.data || []
    if (!Array.isArray(brands.value)) {
      brands.value = []
    }
  } catch (error) {
    console.error('Error loading brands:', error)
    brands.value = []
  }
}

const loadVehicles = async (page = 1) => {
  loading.value = true
  try {
    const params = {
      page,
      perPage: itemsPerPage.value,
      search: searchQuery.value,
      brand_id: brandFilter.value || undefined,
      sortBy: sortBy.value,
      sortDirection: sortOrder.value
    }
    const response = await vehicleService.getVehicles(params)
    vehicles.value = response.data?.data || response.data || []
    pagination.value = {
      current_page: response.data?.current_page || response.current_page || page,
      last_page: response.data?.last_page || response.last_page || 1,
      from: response.data?.from || response.from || 0,
      to: response.data?.to || response.to || 0,
      total: response.data?.total || response.total || 0
    }
  } catch (error) {
    console.error('Error loading vehicles:', error)
    notificationStore.showNotification('Failed to load vehicles', 'error')
  } finally {
    loading.value = false
  }
}

const handleSort = (key) => {
  if (sortBy.value === key) {
    sortOrder.value = sortOrder.value === 'asc' ? 'desc' : 'asc'
  } else {
    sortBy.value = key
    sortOrder.value = 'asc'
  }
}

const handleView = (vehicle) => {
  // Use the existing vehicle data from the table - no API call needed
  selectedVehicle.value = vehicle
  showDetailsModal.value = true
}

const closeDetailsModal = () => {
  showDetailsModal.value = false
  selectedVehicle.value = null
}

const handleViewMember = (memberId) => {
  if (memberId) {
    router.push({ name: 'admin-view-member', params: { id: memberId } })
  }
}

const formatDate = (dateString) => {
  if (!dateString) return 'N/A'
  const date = new Date(dateString)
  return date.toLocaleDateString('en-US', {
    year: 'numeric',
    month: 'short',
    day: 'numeric'
  })
}

// Watchers
watch(searchQuery, debounce(() => {
  loadVehicles(1)
}, 300))

watch([brandFilter, sortBy, sortOrder], () => {
  loadVehicles(pagination.value?.current_page || 1)
})

// Lifecycle
onMounted(() => {
  loadBrands()
  loadVehicles()
})
</script>

<style scoped>
.modal-enter-active,
.modal-leave-active {
  transition: opacity 0.3s ease;
}

.modal-enter-from,
.modal-leave-to {
  opacity: 0;
}

.modal-enter-active .relative,
.modal-leave-active .relative {
  transition: transform 0.3s ease;
}

.modal-enter-from .relative,
.modal-leave-to .relative {
  transform: scale(0.9);
}
</style>

