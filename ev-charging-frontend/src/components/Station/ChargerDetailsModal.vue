<!--
  ChargerDetailsModal Component
  
  A modal component for viewing and editing charger details.
  
  Props:
    - show (Boolean, required): Controls modal visibility
    - charger (Object): Charger data object with properties:
      - id, type, powerRating, status, operationalStatus, fee, endpoint,
        chargePointId, model, vendor, firmwareVersion, stationId
    - saving (Boolean): Shows loading state on save button
    - deleting (Boolean): Shows loading state on delete button
    - showDeleteButton (Boolean): Controls delete button visibility (default: true)
  
  Events:
    - close: Emitted when modal is closed
    - save: Emitted with { chargerId, fee, stationId, originalStationId }
    - delete: Emitted with chargerId
  
  Example Usage:
    <ChargerDetailsModal
      :show="showModal"
      :charger="selectedCharger"
      :saving="isSaving"
      :deleting="isDeleting"
      @close="showModal = false"
      @save="handleSaveCharger"
      @delete="handleDeleteCharger"
    />
-->
<template>
  <div
    v-if="show"
    class="fixed inset-0 bg-gray-500 bg-opacity-75 flex items-center justify-center z-50"
    @click.self="handleClose"
  >
    <div class="bg-white rounded-lg shadow-xl max-w-3xl w-full mx-4 max-h-[90vh] overflow-y-auto">
      <!-- Modal Header -->
      <div class="sticky top-0 bg-white border-b border-gray-200 px-6 py-4 flex justify-between items-center">
        <h3 class="text-xl font-semibold text-gray-900">Charger Details</h3>
        <button
          @click="handleClose"
          class="text-gray-400 hover:text-gray-600 transition-colors"
          type="button"
        >
          <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
          </svg>
        </button>
      </div>

      <!-- Modal Body -->
      <div class="p-6">
        <div v-if="!props.charger" class="text-center py-8 text-gray-500">
          <p>No charger data available</p>
        </div>

        <div v-else class="space-y-6">
          <!-- Read-only Charger Information -->
          <div class="bg-gray-50 rounded-lg p-4">
            <h4 class="text-sm font-semibold text-gray-700 mb-4">Hardware Information</h4>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <!-- Connector Type -->
              <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">Connector Type</label>
                <span
                  class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-blue-100 text-blue-800"
                >
                  {{ props.charger.type || 'N/A' }}
                </span>
              </div>

              <!-- Power Output -->
              <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">Power Output</label>
                <p class="text-sm font-medium text-gray-900">{{ props.charger.powerRating || 0 }} kW</p>
              </div>

              <!-- Endpoint -->
              <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">Endpoint</label>
                <p class="text-sm font-medium text-gray-900 break-all">
                  {{ props.charger.endpoint || 'N/A' }}
                </p>
              </div>

              <!-- Charge Point ID -->
              <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">Charge Point ID</label>
                <p class="text-sm font-medium text-gray-900">{{ props.charger.chargePointId || 'N/A' }}</p>
              </div>

              <!-- Model -->
              <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">Model</label>
                <p class="text-sm font-medium text-gray-900">{{ props.charger.model || 'N/A' }}</p>
              </div>

              <!-- Vendor -->
              <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">Vendor</label>
                <p class="text-sm font-medium text-gray-900">{{ props.charger.vendor || 'N/A' }}</p>
              </div>

              <!-- Firmware Version -->
              <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">Firmware Version</label>
                <p class="text-sm font-medium text-gray-900">{{ props.charger.firmwareVersion || 'N/A' }}</p>
              </div>
            </div>
          </div>

          <!-- Status Information -->
          <div class="bg-gray-50 rounded-lg p-4">
            <h4 class="text-sm font-semibold text-gray-700 mb-4">Status Information</h4>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <!-- Operational Status -->
              <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">Operational Status</label>
                <span
                  :class="[
                    'inline-flex items-center px-3 py-1 rounded-full text-sm font-medium',
                    getOperationalStatusClass(props.charger.operationalStatus)
                  ]"
                >
                  {{ props.charger.operationalStatus || 'Unknown' }}
                </span>
              </div>

              <!-- Status -->
              <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">Current Status</label>
                <span
                  :class="[
                    'inline-flex items-center px-3 py-1 rounded-full text-sm font-medium',
                    getStatusClass(props.charger.status)
                  ]"
                >
                  {{ props.charger.status || 'Unknown' }}
                </span>
              </div>
            </div>
          </div>

          <!-- Editable Fields -->
          <div class="bg-white border border-gray-200 rounded-lg p-4">
            <h4 class="text-sm font-semibold text-gray-700 mb-4">Editable Settings</h4>
            
            <div class="space-y-4">
              <!-- Fee Input -->
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">
                  Fee (per kWh or time unit) <span class="text-red-500">*</span>
                </label>
                <div class="relative">
                  <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-500">$</span>
                  <input
                    v-model.number="editableData.fee"
                    type="number"
                    step="0.01"
                    min="0"
                    placeholder="0.00"
                    class="block w-full pl-8 pr-4 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-green-500 focus:border-green-500 sm:text-sm"
                    :class="{ 'border-red-300': feeError }"
                  />
                </div>
                <p v-if="feeError" class="text-red-500 text-xs mt-1">{{ feeError }}</p>
              </div>

              <!-- Station Assignment Dropdown -->
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">
                  Station Assignment
                </label>
                <select
                  v-model="editableData.stationId"
                  class="block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-green-500 focus:border-green-500 sm:text-sm"
                >
                  <option :value="null">Unattached</option>
                  <option
                    v-for="station in stations"
                    :key="station.id"
                    :value="station.id"
                  >
                    {{ station.name }}
                  </option>
                </select>
                <p class="text-xs text-gray-500 mt-1">
                  {{ editableData.stationId ? 'Attached to a station' : 'Not attached to any station' }}
                </p>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Modal Footer -->
      <div class="sticky bottom-0 bg-gray-50 border-t border-gray-200 px-6 py-4 flex justify-between items-center">
        <!-- Delete Button (Left side) -->
        <button
          v-if="showDeleteButton"
          @click="handleDelete"
          type="button"
          class="inline-flex items-center px-4 py-2 border border-transparent rounded-md text-sm font-medium text-white bg-red-600 hover:bg-red-700 focus:outline-none disabled:opacity-50 disabled:cursor-not-allowed"
          :disabled="isSaving || isDeleting"
        >
          <svg
            v-if="isDeleting"
            class="animate-spin -ml-1 mr-2 h-4 w-4 text-white"
            xmlns="http://www.w3.org/2000/svg"
            fill="none"
            viewBox="0 0 24 24"
          >
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path
              class="opacity-75"
              fill="currentColor"
              d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
            ></path>
          </svg>
          <svg v-else class="h-4 w-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
          </svg>
          {{ isDeleting ? 'Deleting...' : 'Delete Charger' }}
        </button>
        <div v-else></div>

        <!-- Action Buttons (Right side) -->
        <div class="flex gap-3">
          <button
            @click="handleClose"
            type="button"
            class="px-4 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none"
            :disabled="isSaving || isDeleting"
          >
            Cancel
          </button>
          <button
            @click="handleSave"
            type="button"
            class="inline-flex items-center px-4 py-2 border border-transparent rounded-md text-sm font-medium text-white bg-green-600 hover:bg-green-700 focus:outline-none disabled:opacity-50 disabled:cursor-not-allowed"
            :disabled="isSaving || isDeleting"
          >
            <svg
              v-if="isSaving"
              class="animate-spin -ml-1 mr-2 h-4 w-4 text-white"
              xmlns="http://www.w3.org/2000/svg"
              fill="none"
              viewBox="0 0 24 24"
            >
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
              <path
                class="opacity-75"
                fill="currentColor"
                d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
              ></path>
            </svg>
            {{ isSaving ? 'Saving...' : 'Save Changes' }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, watch, onMounted } from 'vue'
import StationService from '@/services/StationService'

// Props
const props = defineProps({
  show: {
    type: Boolean,
    required: true,
    default: false
  },
  charger: {
    type: Object,
    default: null
  },
  saving: {
    type: Boolean,
    default: false
  },
  deleting: {
    type: Boolean,
    default: false
  },
  showDeleteButton: {
    type: Boolean,
    default: true
  }
})

// Emits
const emit = defineEmits(['close', 'save', 'delete'])

// State
const editableData = ref({
  fee: 0,
  stationId: null
})

const stations = ref([])
const loadingStations = ref(false)
const feeError = ref('')
const showDeleteConfirmation = ref(false)

// Computed properties for loading states (from parent props)
const isSaving = computed(() => props.saving)
const isDeleting = computed(() => props.deleting)

// Watch for charger prop changes to initialize editable data
watch(
  () => props.charger,
  (newCharger) => {
    if (newCharger) {
      editableData.value = {
        fee: newCharger.fee || 0,
        stationId: newCharger.stationId || null
      }
      feeError.value = ''
    }
  },
  { immediate: true }
)

// Watch for modal opening to fetch stations
watch(
  () => props.show,
  (isShowing) => {
    if (isShowing) {
      fetchStations()
    }
  }
)

// Fetch stations for dropdown
const fetchStations = async () => {
  loadingStations.value = true
  try {
    const response = await StationService.getStations({ per_page: 100 })
    if (response.success && response.data) {
      stations.value = response.data
    }
  } catch (error) {
    console.error('Error fetching stations:', error)
  } finally {
    loadingStations.value = false
  }
}

// Validate fee
const validateFee = () => {
  if (editableData.value.fee === null || editableData.value.fee === undefined || editableData.value.fee === '') {
    feeError.value = 'Fee is required'
    return false
  }
  
  if (editableData.value.fee < 0) {
    feeError.value = 'Fee must be a positive number'
    return false
  }
  
  feeError.value = ''
  return true
}

// Handle close
const handleClose = () => {
  feeError.value = ''
  emit('close')
}

// Handle save
const handleSave = async () => {
  if (!validateFee()) {
    return
  }
  
  // Emit save event with updated data
  // Parent component will handle the actual API calls
  emit('save', {
    chargerId: props.charger.id,
    fee: editableData.value.fee,
    stationId: editableData.value.stationId,
    originalStationId: props.charger.stationId
  })
}

// Handle delete
const handleDelete = () => {
  // Show confirmation dialog
  if (confirm(`Are you sure you want to permanently delete this charger (${props.charger.chargePointId || props.charger.id})? This action cannot be undone.`)) {
    // Emit delete event with charger ID
    // Parent component will handle the actual API call
    emit('delete', props.charger.id)
  }
}

// Helper function to get operational status badge class
const getOperationalStatusClass = (status) => {
  switch (status) {
    case 'Operational':
      return 'bg-green-100 text-green-800'
    case 'Under Maintenance':
      return 'bg-yellow-100 text-yellow-800'
    case 'Not Operational':
      return 'bg-red-100 text-red-800'
    default:
      return 'bg-gray-100 text-gray-800'
  }
}

// Helper function to get status badge class
const getStatusClass = (status) => {
  switch (status) {
    case 'Available':
      return 'bg-blue-100 text-blue-800'
    case 'Occupied':
      return 'bg-purple-100 text-purple-800'
    case 'Charging':
      return 'bg-green-100 text-green-800'
    case 'Faulted':
      return 'bg-red-100 text-red-800'
    case 'Unavailable':
      return 'bg-gray-100 text-gray-800'
    default:
      return 'bg-gray-100 text-gray-800'
  }
}
</script>

<style scoped>
/* Modal specific styles */
</style>
