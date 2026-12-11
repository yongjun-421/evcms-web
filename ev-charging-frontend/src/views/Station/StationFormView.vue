<template>
  <div class="min-h-screen bg-gray-50">
    <!-- Header -->
    <header class="flex justify-between items-center mb-8 border-b border-gray-300 pb-5">
      <h1 class="text-3xl font-bold text-gray-900">
        {{ pageTitle }}
      </h1>
      <div v-if="!isViewMode">
        <button
          @click="handleDiscard"
          class="flex items-center justify-center px-4 py-2 rounded-md border border-transparent bg-red-500 text-sm font-medium text-white shadow-sm hover:bg-red-600 focus:outline-none"
        >
          <svg
            xmlns="http://www.w3.org/2000/svg"
            fill="none"
            viewBox="0 0 24 24"
            stroke-width="1.5"
            stroke="currentColor"
            class="h-4 w-4 mr-2"
          >
            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" />
          </svg>
          Discard
        </button>
      </div>
      <div v-else>
        <button
          @click="handleBack"
          class="flex items-center justify-center px-4 py-2 rounded-md border border-gray-300 bg-white text-sm font-medium text-gray-700 shadow-sm hover:bg-gray-50 focus:outline-none"
        >
          <svg
            xmlns="http://www.w3.org/2000/svg"
            fill="none"
            viewBox="0 0 24 24"
            stroke-width="1.5"
            stroke="currentColor"
            class="h-4 w-4 mr-2"
          >
            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" />
          </svg>
          Back
        </button>
      </div>
    </header>

    <!-- Loading State -->
    <div v-if="isLoading" class="flex justify-center items-center py-12">
      <div class="animate-spin h-12 w-12 border-4 border-green-500 border-t-transparent rounded-full"></div>
    </div>

    <!-- Main Content -->
    <div v-else class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
      <form @submit.prevent="handleSave" class="space-y-8">
        <!-- Station Information -->
        <div class="bg-white rounded-lg shadow-md p-6">
          <h2 class="text-lg font-semibold text-gray-900 mb-4">Station Information</h2>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Station Name -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">
                Station Name <span v-if="!isViewMode" class="text-red-500">*</span>
              </label>
              <input
                v-model="formData.name"
                type="text"
                placeholder="Enter station name"
                :class="inputClasses('name')"
                :disabled="isViewMode"
                required
              />
              <p v-if="showFieldError('name')" class="text-red-500 text-xs mt-1">
                Station name is required
              </p>
            </div>

            <!-- Operator -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">
                Operator <span v-if="!isViewMode" class="text-red-500">*</span>
              </label>
              <input
                v-model="formData.operator"
                type="text"
                placeholder="Enter operator name"
                :class="inputClasses('operator')"
                :disabled="isViewMode"
                required
              />
              <p v-if="showFieldError('operator')" class="text-red-500 text-xs mt-1">
                Operator is required
              </p>
            </div>

            <!-- Location (Address) -->
            <div class="md:col-span-2">
              <label class="block text-sm font-medium text-gray-700 mb-1">
                Location <span v-if="!isViewMode" class="text-red-500">*</span>
              </label>
              <input
                v-model="formData.location"
                type="text"
                placeholder="Enter station address"
                :class="inputClasses('location')"
                :disabled="isViewMode"
                required
              />
              <p v-if="showFieldError('location')" class="text-red-500 text-xs mt-1">
                Location is required
              </p>
              <p v-if="!isViewMode" class="text-xs text-gray-500 mt-1">
                Address will be geocoded automatically by the backend
              </p>
            </div>

            <!-- Operating Hours -->
            <div class="md:col-span-2">
              <label class="block text-sm font-medium text-gray-700 mb-1">
                Operating Hours
              </label>
              <input
                v-model="formData.operatingHours"
                type="text"
                placeholder="e.g., Mon-Fri: 8AM-6PM, Sat-Sun: 9AM-5PM"
                :class="inputClasses('operatingHours')"
                :disabled="isViewMode"
              />
            </div>
          </div>

          <!-- Picture Upload -->
          <div class="mt-6">
            <label class="block text-sm font-medium text-gray-700 mb-1">
              Station Picture <span v-if="!isViewMode && !isEditMode" class="text-red-500">*</span>
            </label>

            <!-- Picture Preview -->
            <div v-if="picturePreview || formData.picture" class="mb-4">
              <img
                :src="picturePreview || formData.picture"
                alt="Station preview"
                class="w-full max-w-md h-48 object-cover rounded-lg border border-gray-300"
              />
            </div>

            <!-- File Upload (only in create/edit mode) -->
            <div v-if="!isViewMode">
              <div
                @drop.prevent="handleFileDrop"
                @dragover.prevent="isDragging = true"
                @dragleave.prevent="isDragging = false"
                :class="[
                  'border-2 border-dashed rounded-lg p-6 text-center cursor-pointer transition-colors',
                  isDragging ? 'border-green-500 bg-green-50' : 'border-gray-300 hover:border-green-400'
                ]"
                @click="$refs.fileInput.click()"
              >
                <input
                  ref="fileInput"
                  type="file"
                  accept="image/jpeg,image/png,image/gif,image/webp"
                  @change="handleFileSelect"
                  class="hidden"
                />
                <svg
                  class="mx-auto h-12 w-12 text-gray-400"
                  fill="none"
                  stroke="currentColor"
                  viewBox="0 0 24 24"
                >
                  <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"
                  />
                </svg>
                <p class="mt-2 text-sm text-gray-600">
                  <span class="font-medium text-green-600">Click to upload</span> or drag and drop
                </p>
                <p class="text-xs text-gray-500 mt-1">JPEG, PNG, GIF, WebP up to 5MB</p>
              </div>
              <p v-if="fileError" class="text-red-500 text-xs mt-1">{{ fileError }}</p>
              <p v-if="uploadProgress > 0 && uploadProgress < 100" class="text-sm text-gray-600 mt-2">
                Uploading: {{ uploadProgress }}%
              </p>
            </div>
          </div>
        </div>

        <!-- Charger Units Section (View/Edit Mode Only) -->
        <div v-if="isViewMode || isEditMode" class="bg-white rounded-lg shadow-md p-6">
          <div class="flex justify-between items-center mb-4">
            <h2 class="text-lg font-semibold text-gray-900">Charger Units</h2>
            <button
              v-if="!isViewMode"
              @click="showAttachChargerModal = true"
              type="button"
              class="flex items-center px-4 py-2 bg-green-600 text-white text-sm font-medium rounded-md hover:bg-green-700 focus:outline-none"
            >
              <svg class="h-4 w-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
              </svg>
              Attach Charger
            </button>
          </div>

          <div v-if="formData.chargers && formData.chargers.length === 0" class="text-center py-8 text-gray-500">
            <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
              />
            </svg>
            <p class="mt-2">No charger units attached yet</p>
            <p class="text-sm text-gray-600">
              Chargers are automatically created via OCPP. Use "Attach Charger" to assign them to this station.
            </p>
          </div>

          <!-- Charger Units Table -->
          <div v-else class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
              <thead class="bg-gray-50">
                <tr>
                  <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                    Charge Point ID
                  </th>
                  <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                    Type
                  </th>
                  <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                    Power
                  </th>
                  <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                    Fee
                  </th>
                  <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                    Operational Status
                  </th>
                  <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                    Status
                  </th>
                  <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                    Model
                  </th>
                  <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                    Vendor
                  </th>
                  <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                    Actions
                  </th>
                </tr>
              </thead>
              <tbody class="bg-white divide-y divide-gray-200">
                <tr v-for="charger in formData.chargers" :key="charger.id" class="hover:bg-gray-50">
                  <td class="px-4 py-3 whitespace-nowrap text-sm font-medium text-gray-900">
                    {{ charger.chargePointId || 'N/A' }}
                  </td>
                  <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-900">
                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                      {{ charger.type || 'N/A' }}
                    </span>
                  </td>
                  <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-900">
                    {{ charger.powerRating || 0 }} kW
                  </td>
                  <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-900">
                    ${{ charger.fee || 0 }}
                  </td>
                  <td class="px-4 py-3 whitespace-nowrap text-sm">
                    <span
                      :class="[
                        'inline-flex items-center px-2 py-1 rounded-full text-xs font-medium',
                        charger.operationalStatus === 'Operational'
                          ? 'bg-green-100 text-green-800'
                          : charger.operationalStatus === 'Under Maintenance'
                          ? 'bg-yellow-100 text-yellow-800'
                          : 'bg-red-100 text-red-800'
                      ]"
                    >
                      {{ charger.operationalStatus || 'Unknown' }}
                    </span>
                  </td>
                  <td class="px-4 py-3 whitespace-nowrap text-sm">
                    <span
                      :class="[
                        'inline-flex items-center px-2 py-1 rounded-full text-xs font-medium',
                        charger.status === 'Available'
                          ? 'bg-blue-100 text-blue-800'
                          : charger.status === 'Occupied'
                          ? 'bg-purple-100 text-purple-800'
                          : charger.status === 'Charging'
                          ? 'bg-green-100 text-green-800'
                          : charger.status === 'Faulted'
                          ? 'bg-red-100 text-red-800'
                          : 'bg-gray-100 text-gray-800'
                      ]"
                    >
                      {{ charger.status || 'Unknown' }}
                    </span>
                  </td>
                  <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-900">
                    {{ charger.model || 'N/A' }}
                  </td>
                  <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-900">
                    {{ charger.vendor || 'N/A' }}
                  </td>
                  <td class="px-4 py-3 whitespace-nowrap text-sm font-medium">
                    <div class="flex gap-2">
                      <button
                        @click="handleViewEditCharger(charger)"
                        type="button"
                        class="text-green-600 hover:text-green-800 font-medium"
                      >
                        View/Edit
                      </button>
                      <button
                        v-if="!isViewMode"
                        @click="handleDetachCharger(charger.id)"
                        type="button"
                        class="text-red-600 hover:text-red-800 font-medium"
                      >
                        Detach
                      </button>
                    </div>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Save Button -->
        <div v-if="!isViewMode" class="flex justify-center gap-4">
          <button
            type="button"
            @click="handleDiscard"
            class="inline-flex items-center px-8 py-3 border border-gray-300 text-base font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 focus:outline-none"
          >
            Cancel
          </button>
          <button
            type="submit"
            :disabled="isProcessing"
            class="inline-flex items-center px-8 py-3 border border-transparent text-base font-medium rounded-md text-white bg-green-600 hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500 disabled:opacity-50 disabled:cursor-not-allowed"
          >
            <svg
              v-if="isProcessing"
              class="animate-spin -ml-1 mr-3 h-5 w-5 text-white"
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
            <svg v-else class="h-5 w-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
            </svg>
            {{ isProcessing ? 'Saving...' : 'Save Station' }}
          </button>
        </div>
        <div v-else class="flex justify-center">
          <button
            type="button"
            @click="handleEdit"
            class="inline-flex items-center px-8 py-3 border border-transparent text-base font-medium rounded-md text-white bg-green-600 hover:bg-green-700 focus:outline-none"
          >
            <svg class="h-5 w-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"
              />
            </svg>
            Edit Station
          </button>
        </div>
      </form>
    </div>

    <!-- Attach Charger Modal -->
    <div
      v-if="showAttachChargerModal"
      class="fixed inset-0 bg-gray-500 bg-opacity-75 flex items-center justify-center z-50"
      @click.self="showAttachChargerModal = false"
    >
      <div class="bg-white rounded-lg shadow-xl max-w-2xl w-full mx-4 max-h-[80vh] overflow-y-auto">
        <div class="p-6">
          <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-semibold text-gray-900">Attach Charger</h3>
            <button @click="showAttachChargerModal = false" class="text-gray-400 hover:text-gray-600">
              <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
              </svg>
            </button>
          </div>

          <div v-if="loadingUnattachedChargers" class="text-center py-8">
            <div class="animate-spin h-8 w-8 border-4 border-green-500 border-t-transparent rounded-full mx-auto"></div>
            <p class="mt-2 text-gray-600">Loading available chargers...</p>
          </div>

          <div v-else-if="unattachedChargers.length === 0" class="text-center py-8 text-gray-500">
            <p>No unattached chargers available</p>
          </div>

          <div v-else class="space-y-3">
            <div
              v-for="charger in unattachedChargers"
              :key="charger.id"
              class="border border-gray-200 rounded-lg p-4 hover:border-green-500 cursor-pointer transition-colors"
              @click="handleAttachCharger(charger.id)"
            >
              <div class="flex justify-between items-start">
                <div>
                  <h4 class="font-medium text-gray-900">{{ charger.chargePointId || `Charger ${charger.id}` }}</h4>
                  <div class="grid grid-cols-2 gap-2 mt-2 text-sm text-gray-600">
                    <div><span class="font-medium">Type:</span> {{ charger.type }}</div>
                    <div><span class="font-medium">Power:</span> {{ charger.powerRating }} kW</div>
                  </div>
                </div>
                <button
                  type="button"
                  class="px-3 py-1 bg-green-600 text-white text-sm rounded-md hover:bg-green-700"
                >
                  Attach
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Charger Details Modal -->
    <ChargerDetailsModal
      :show="showChargerDetailsModal"
      :charger="selectedCharger"
      :saving="savingCharger"
      :deleting="deletingCharger"
      @close="handleCloseChargerDetails"
      @save="handleSaveCharger"
      @delete="handleDeleteCharger"
    />

    <!-- Toast Notification -->
    <div
      v-if="toast.show"
      :class="[
        'fixed top-4 right-4 px-6 py-4 rounded-lg shadow-lg z-50 transition-all',
        toast.type === 'success' ? 'bg-green-600 text-white' : 'bg-red-600 text-white'
      ]"
    >
      <div class="flex items-center">
        <svg v-if="toast.type === 'success'" class="h-5 w-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
        </svg>
        <svg v-else class="h-5 w-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
        </svg>
        <span>{{ toast.message }}</span>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import StationService from '@/services/StationService'
import ChargerService from '@/services/ChargerService'
import ChargerDetailsModal from '@/components/Station/ChargerDetailsModal.vue'

const router = useRouter()
const route = useRoute()

// Mode detection
const isEditMode = computed(() => route.params.id !== undefined && !route.path.includes('/view/'))
const isViewMode = computed(() => route.params.id !== undefined && route.path.includes('/view/'))

// Page title
const pageTitle = computed(() => {
  if (isViewMode.value) return 'View Station'
  if (isEditMode.value) return 'Edit Station'
  return 'Add Station'
})

// State
const isLoading = ref(false)
const isProcessing = ref(false)
const showValidation = ref(false)
const isDragging = ref(false)
const fileError = ref('')
const uploadProgress = ref(0)
const picturePreview = ref(null)
const pictureFile = ref(null)
const showAttachChargerModal = ref(false)
const loadingUnattachedChargers = ref(false)
const unattachedChargers = ref([])
const showChargerDetailsModal = ref(false)
const selectedCharger = ref(null)
const savingCharger = ref(false)
const deletingCharger = ref(false)

// Toast notification
const toast = ref({
  show: false,
  message: '',
  type: 'success' // 'success' or 'error'
})

// Form data - aligned with backend requirements
const formData = ref({
  name: '',
  operator: '',
  location: '', // Maps to 'address' in backend
  operatingHours: '', // Maps to 'operating_hours' in backend
  picture: null, // URL or File
  chargers: [] // Only populated in view/edit mode
})

// Original data for tracking changes
const originalData = ref({})

// Input classes helper
const inputClasses = (fieldName) => {
  const baseClasses =
    'mt-1 block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm'
  const errorClasses = 'border-red-300'
  const viewModeClasses = 'bg-gray-50 cursor-not-allowed'

  let classes = baseClasses

  if (isViewMode.value) {
    classes += ` ${viewModeClasses}`
  }

  if (showFieldError(fieldName)) {
    classes += ` ${errorClasses}`
  }

  return classes
}

// Field error checking
const showFieldError = (fieldName) => {
  if (isViewMode.value) return false

  switch (fieldName) {
    case 'name':
      return !formData.value.name && showValidation.value
    case 'operator':
      return !formData.value.operator && showValidation.value
    case 'location':
      return !formData.value.location && showValidation.value
    default:
      return false
  }
}

// Show toast notification
const showToast = (message, type = 'success') => {
  toast.value = { show: true, message, type }
  setTimeout(() => {
    toast.value.show = false
  }, 3000)
}

// File handling
const validateFile = (file) => {
  const validTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp']
  const maxSize = 5 * 1024 * 1024 // 5MB

  if (!validTypes.includes(file.type)) {
    fileError.value = 'Invalid file type. Please upload JPEG, PNG, GIF, or WebP.'
    return false
  }

  if (file.size > maxSize) {
    fileError.value = 'File size exceeds 5MB limit.'
    return false
  }

  fileError.value = ''
  return true
}

const handleFileSelect = (event) => {
  const file = event.target.files[0]
  if (file && validateFile(file)) {
    pictureFile.value = file
    // Create preview
    const reader = new FileReader()
    reader.onload = (e) => {
      picturePreview.value = e.target.result
    }
    reader.readAsDataURL(file)
  }
}

const handleFileDrop = (event) => {
  isDragging.value = false
  const file = event.dataTransfer.files[0]
  if (file && validateFile(file)) {
    pictureFile.value = file
    // Create preview
    const reader = new FileReader()
    reader.onload = (e) => {
      picturePreview.value = e.target.result
    }
    reader.readAsDataURL(file)
  }
}

// Load station data (for edit/view mode)
const loadStationData = async () => {
  if (!route.params.id) return

  isLoading.value = true
  try {
    const response = await StationService.getStation(route.params.id)
    if (response.success && response.data) {
      formData.value = {
        name: response.data.name || '',
        operator: response.data.operator || '',
        location: response.data.location || '',
        operatingHours: response.data.operatingHours || '',
        picture: response.data.picture || null,
        chargers: response.data.chargers || []
      }
      // Store original data for comparison
      originalData.value = JSON.parse(JSON.stringify(formData.value))
    }
  } catch (error) {
    console.error('Error loading station:', error)
    showToast('Failed to load station data', 'error')
  } finally {
    isLoading.value = false
  }
}

// Load unattached chargers
const loadUnattachedChargers = async () => {
  loadingUnattachedChargers.value = true
  try {
    const response = await ChargerService.getUnattachedChargers()
    if (response.success && response.data) {
      unattachedChargers.value = response.data
    }
  } catch (error) {
    console.error('Error loading unattached chargers:', error)
    showToast('Failed to load available chargers', 'error')
  } finally {
    loadingUnattachedChargers.value = false
  }
}

// Watch for modal opening to load unattached chargers
watch(showAttachChargerModal, (newValue) => {
  if (newValue) {
    loadUnattachedChargers()
  }
})

// Handle attach charger
const handleAttachCharger = async (chargerId) => {
  try {
    const response = await ChargerService.attachChargerToStation(chargerId, route.params.id)
    if (response.success) {
      showToast('Charger attached successfully')
      showAttachChargerModal.value = false
      // Reload station data to show updated chargers
      await loadStationData()
    }
  } catch (error) {
    console.error('Error attaching charger:', error)
    showToast('Failed to attach charger', 'error')
  }
}

// Handle detach charger
const handleDetachCharger = async (chargerId) => {
  if (!confirm('Are you sure you want to detach this charger?')) return

  try {
    const response = await ChargerService.detachChargerFromStation(chargerId)
    if (response.success) {
      showToast('Charger detached successfully')
      // Reload station data to show updated chargers
      await loadStationData()
    }
  } catch (error) {
    console.error('Error detaching charger:', error)
    showToast('Failed to detach charger', 'error')
  }
}

// Handle view/edit charger
const handleViewEditCharger = (charger) => {
  selectedCharger.value = charger
  showChargerDetailsModal.value = true
}

// Handle save charger from modal
const handleSaveCharger = async (data) => {
  savingCharger.value = true
  try {
    // Update fee if changed
    if (data.fee !== selectedCharger.value.fee) {
      await ChargerService.updateCharger(data.chargerId, { fee: data.fee })
    }

    // Handle station assignment changes
    if (data.stationId !== data.originalStationId) {
      if (data.stationId === null) {
        // Detach from station
        await ChargerService.detachChargerFromStation(data.chargerId)
      } else {
        // Attach to new station
        await ChargerService.attachChargerToStation(data.chargerId, data.stationId)
      }
    }

    showToast('Charger updated successfully')
    showChargerDetailsModal.value = false
    // Reload station data to show updated chargers
    await loadStationData()
  } catch (error) {
    console.error('Error saving charger:', error)
    showToast('Failed to save charger changes', 'error')
  } finally {
    savingCharger.value = false
  }
}

// Handle delete charger from modal
const handleDeleteCharger = async (chargerId) => {
  deletingCharger.value = true
  try {
    const response = await ChargerService.deleteCharger(chargerId)
    if (response.success) {
      showToast('Charger deleted successfully')
      showChargerDetailsModal.value = false
      // Reload station data to show updated chargers
      await loadStationData()
    }
  } catch (error) {
    console.error('Error deleting charger:', error)
    showToast('Failed to delete charger', 'error')
  } finally {
    deletingCharger.value = false
  }
}

// Handle close charger details modal
const handleCloseChargerDetails = () => {
  showChargerDetailsModal.value = false
  selectedCharger.value = null
}

// Get changed fields only (for edit mode)
const getChangedFields = () => {
  const changes = {}

  if (formData.value.name !== originalData.value.name) {
    changes.name = formData.value.name
  }
  if (formData.value.operator !== originalData.value.operator) {
    changes.operator = formData.value.operator
  }
  if (formData.value.location !== originalData.value.location) {
    changes.location = formData.value.location
  }
  if (formData.value.operatingHours !== originalData.value.operatingHours) {
    changes.operatingHours = formData.value.operatingHours
  }
  if (pictureFile.value) {
    changes.picture = pictureFile.value
  }

  return changes
}

// Handle save
const handleSave = async () => {
  showValidation.value = true

  // Validate required fields
  if (!formData.value.name || !formData.value.operator || !formData.value.location) {
    showToast('Please fill in all required fields', 'error')
    return
  }

  // Validate picture for create mode
  if (!isEditMode.value && !pictureFile.value) {
    fileError.value = 'Station picture is required'
    showToast('Please upload a station picture', 'error')
    return
  }

  isProcessing.value = true

  try {
    if (isEditMode.value) {
      // Edit mode - send only changed fields
      const changes = getChangedFields()

      if (Object.keys(changes).length === 0) {
        showToast('No changes to save', 'error')
        isProcessing.value = false
        return
      }

      const response = await StationService.updateStation(route.params.id, changes)

      if (response.success) {
        showToast('Station updated successfully')
        setTimeout(() => {
          router.push('/admin/station')
        }, 1000)
      }
    } else {
      // Create mode - send all fields
      const stationData = {
        name: formData.value.name,
        operator: formData.value.operator,
        location: formData.value.location,
        operatingHours: formData.value.operatingHours,
        picture: pictureFile.value
      }

      const response = await StationService.createStation(stationData)

      if (response.success) {
        showToast('Station created successfully')
        setTimeout(() => {
          router.push('/admin/station')
        }, 1000)
      }
    }
  } catch (error) {
    console.error('Error saving station:', error)

    // Handle specific error types
    if (error.response?.data?.errors) {
      // Validation errors
      const errors = error.response.data.errors
      const errorMessages = Object.values(errors).flat()
      showToast(errorMessages[0] || 'Validation error', 'error')
    } else if (error.response?.data?.message) {
      // Backend error message (e.g., geocoding error)
      showToast(error.response.data.message, 'error')
    } else {
      showToast('Failed to save station', 'error')
    }
  } finally {
    isProcessing.value = false
  }
}

// Handle discard
const handleDiscard = () => {
  if (confirm('Are you sure you want to discard changes?')) {
    router.push('/admin/station')
  }
}

// Handle back
const handleBack = () => {
  router.push('/admin/station')
}

// Handle edit (from view mode)
const handleEdit = () => {
  router.push(`/admin/station/edit/${route.params.id}`)
}

// Load data on mount
onMounted(() => {
  if (isEditMode.value || isViewMode.value) {
    loadStationData()
  }
})
</script>

<style scoped>
/* Add any component-specific styles here */
</style>
