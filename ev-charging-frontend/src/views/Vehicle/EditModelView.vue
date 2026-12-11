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

    <!-- Header -->
    <header class="flex justify-between items-center mb-8 border-b border-gray-300 pb-5">
      <h1 class="text-3xl font-bold text-gray-900">
        Edit Vehicle Model
      </h1>
      <div>
        <button @click="handleDiscard"
          class="flex items-center justify-center px-4 py-2 rounded-md border border-transparent bg-red-500 text-sm font-medium text-white shadow-sm hover:bg-red-600 focus:outline-none">
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
            stroke="currentColor" class="h-4 w-4 mr-2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" />
          </svg>
          Discard
        </button>
      </div>
    </header>

    <!-- Main Content Card -->
    <div class="bg-white rounded-lg shadow-md p-8">
      <!-- Loading State -->
      <div v-if="isLoading" class="text-center p-8 text-gray-600">Loading model details...</div>

      <!-- Form -->
      <form v-else @submit.prevent="handleSave" class="space-y-8">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
          <!-- Brand Selection -->
          <div class="space-y-2">
            <label for="brand" class="block text-sm font-semibold text-gray-800">Brand *</label>
            <CustomDropdown
              v-model="formData.vehicle_brand_id"
              :options="brandOptions"
              placeholder="Select a brand"
              :disabled="loadingBrands"
            />
            <!-- Error Message Display -->
            <div v-if="formErrors.vehicle_brand_id && formErrors.vehicle_brand_id.length > 0" class="mt-1 text-sm text-red-600">
              <p v-for="error in formErrors.vehicle_brand_id" :key="error">{{ error }}</p>
            </div>
          </div>

          <!-- Model Name Field -->
          <div class="space-y-2">
            <label for="name" class="block text-sm font-semibold text-gray-800">Model Name *</label>
            <input id="name" type="text" v-model="formData.name" placeholder="e.g., Model 3"
              class="mt-1 block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm"
              :class="{ 'border-red-500 focus:ring-red-500': formErrors.name && formErrors.name.length > 0 }">
            <!-- Error Message Display -->
            <div v-if="formErrors.name && formErrors.name.length > 0" class="mt-1 text-sm text-red-600">
              <p v-for="error in formErrors.name" :key="error">{{ error }}</p>
            </div>
          </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
          <!-- Year Field -->
          <div class="space-y-2">
            <label for="year" class="block text-sm font-semibold text-gray-800">Year *</label>
            <input id="year" type="number" v-model.number="formData.year" :min="1900" :max="currentYear + 1"
              placeholder="e.g., 2023"
              class="mt-1 block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm"
              :class="{ 'border-red-500 focus:ring-red-500': formErrors.year && formErrors.year.length > 0 }">
            <!-- Error Message Display -->
            <div v-if="formErrors.year && formErrors.year.length > 0" class="mt-1 text-sm text-red-600">
              <p v-for="error in formErrors.year" :key="error">{{ error }}</p>
            </div>
          </div>

          <!-- Connector Type Field -->
          <div class="space-y-2">
            <label for="connector_type" class="block text-sm font-semibold text-gray-800">Connector Type *</label>
            <input id="connector_type" type="text" v-model="formData.connector_type" placeholder="e.g., Type 2, CCS"
              class="mt-1 block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm"
              :class="{ 'border-red-500 focus:ring-red-500': formErrors.connector_type && formErrors.connector_type.length > 0 }">
            <!-- Error Message Display -->
            <div v-if="formErrors.connector_type && formErrors.connector_type.length > 0" class="mt-1 text-sm text-red-600">
              <p v-for="error in formErrors.connector_type" :key="error">{{ error }}</p>
            </div>
          </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
          <!-- Battery Capacity Field -->
          <div class="space-y-2">
            <label for="battery_capacity" class="block text-sm font-semibold text-gray-800">Battery Capacity (kWh) *</label>
            <input id="battery_capacity" type="number" step="0.01" v-model.number="formData.battery_capacity" min="0" max="1000"
              placeholder="e.g., 75.0"
              class="mt-1 block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm"
              :class="{ 'border-red-500 focus:ring-red-500': formErrors.battery_capacity && formErrors.battery_capacity.length > 0 }">
            <!-- Error Message Display -->
            <div v-if="formErrors.battery_capacity && formErrors.battery_capacity.length > 0" class="mt-1 text-sm text-red-600">
              <p v-for="error in formErrors.battery_capacity" :key="error">{{ error }}</p>
            </div>
          </div>

          <!-- Image Preview -->
          <div class="space-y-2">
            <label class="block text-sm font-semibold text-gray-800">Image Preview</label>
            <div class="flex items-center space-x-4">
              <div class="w-32 h-32 border-2 border-gray-300 rounded-lg flex items-center justify-center bg-gray-50">
                <img v-if="previewUrl" :src="previewUrl" alt="Image preview" class="max-w-full max-h-full object-contain rounded">
                <span v-else class="text-gray-400 text-xs text-center px-2">No image</span>
              </div>
            </div>
          </div>
        </div>

        <!-- Image Upload Section -->
        <div class="space-y-4">
          <label class="block text-sm font-semibold text-gray-800">Model Image</label>
          
          <!-- File Upload Option -->
          <div class="border-2 border-dashed border-gray-300 rounded-lg p-6">
            <div class="text-center">
              <svg class="mx-auto h-12 w-12 text-gray-400" stroke="currentColor" fill="none" viewBox="0 0 48 48">
                <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
              </svg>
              <div class="mt-4">
                <label for="image-file" class="cursor-pointer">
                  <span class="mt-2 block text-sm font-medium text-gray-900">
                    {{ formData.imageFile ? 'Image file selected' : 'Upload new image file' }}
                  </span>
                  <input id="image-file" type="file" accept="image/*" @change="handleFileChange" class="hidden">
                  <span class="mt-1 text-sm text-gray-500">PNG, JPG, GIF up to 2MB</span>
                </label>
              </div>
            </div>
          </div>

        </div>

        <!-- Bottom Actions -->
        <div class="flex justify-center space-x-4 pt-4">
          <button type="submit" :disabled="isSubmitting"
            class="px-8 py-2 rounded-md border border-transparent bg-green-500 text-sm font-medium text-white shadow-sm hover:bg-green-600 focus:outline-none disabled:opacity-50">
            {{ isSubmitting ? 'Saving...' : 'Save Changes' }}
          </button>
          <button type="button" @click="handleReset"
            class="px-8 py-2 rounded-md border border-gray-300 bg-gray-200 text-sm font-medium text-gray-800 hover:bg-gray-300 focus:outline-none">
            Reset
          </button>
        </div>
      </form>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { useNotificationStore } from '@/stores/notification'
import vehicleService from '@/services/vehicleService'
import CustomDropdown from '@/components/Shared/CustomDropdown.vue'
import ConfirmDialog from '@/components/shared/ConfirmDialog.vue'

const router = useRouter()
const route = useRoute()
const notificationStore = useNotificationStore()

// Props (optional, can use route params as fallback)
const props = defineProps({
  id: { type: String, required: false }
})

// Get ID from props or route params
const modelId = computed(() => props.id || route.params.id)

// State
const isLoading = ref(true)
const isSubmitting = ref(false)
const loadingBrands = ref(false)
const previewUrl = ref('')
const brands = ref([])
const originalData = ref(null)
const showDiscardDialog = ref(false)

const formData = reactive({
  vehicle_brand_id: '',
  name: '',
  year: null,
  connector_type: '',
  battery_capacity: null,
  imageFile: null
})

const formErrors = ref({
  vehicle_brand_id: [],
  name: [],
  year: [],
  connector_type: [],
  battery_capacity: []
})

// Computed
const currentYear = computed(() => new Date().getFullYear())

const brandOptions = computed(() => {
  if (!Array.isArray(brands.value)) {
    return []
  }
  return brands.value.map(brand => ({
    value: brand.id.toString(),
    label: brand.name
  }))
})

// Methods
const loadBrands = async () => {
  loadingBrands.value = true
  try {
    const response = await vehicleService.getBrands({ perPage: 1000 })
    // Handle both paginated response (response.data.data) and direct array response (response.data)
    brands.value = response.data?.data || response.data || []
    // Ensure it's always an array
    if (!Array.isArray(brands.value)) {
      brands.value = []
    }
  } catch (error) {
    console.error('Error loading brands:', error)
    notificationStore.showNotification('Failed to load brands', 'error')
    brands.value = [] // Ensure it's always an array
  } finally {
    loadingBrands.value = false
  }
}

const handleFileChange = (event) => {
  const file = event.target.files[0]
  if (file) {
    if (!file.type.startsWith('image/')) {
      notificationStore.showNotification('Please select an image file', 'error')
      event.target.value = ''
      return
    }
    if (file.size > 2 * 1024 * 1024) {
      notificationStore.showNotification('File size must be less than 2MB', 'error')
      event.target.value = ''
      return
    }
    formData.imageFile = file
    previewUrl.value = URL.createObjectURL(file)
  }
}

const validateForm = () => {
  formErrors.value = {
    vehicle_brand_id: [],
    name: [],
    year: [],
    connector_type: [],
    battery_capacity: []
  }
  let isValid = true

  if (!formData.vehicle_brand_id) {
    formErrors.value.vehicle_brand_id.push('Brand is required.')
    isValid = false
  }

  if (!formData.name.trim()) {
    formErrors.value.name.push('Model name is required.')
    isValid = false
  }

  if (!formData.year) {
    formErrors.value.year.push('Year is required.')
    isValid = false
  } else if (formData.year < 1900 || formData.year > currentYear.value + 1) {
    formErrors.value.year.push(`Year must be between 1900 and ${currentYear.value + 1}.`)
    isValid = false
  }

  if (!formData.connector_type.trim()) {
    formErrors.value.connector_type.push('Connector type is required.')
    isValid = false
  }

  if (formData.battery_capacity === null || formData.battery_capacity === '') {
    formErrors.value.battery_capacity.push('Battery capacity is required.')
    isValid = false
  } else if (formData.battery_capacity < 0 || formData.battery_capacity > 1000) {
    formErrors.value.battery_capacity.push('Battery capacity must be between 0 and 1000 kWh.')
    isValid = false
  }

  return isValid
}

const handleSave = async () => {
  if (!validateForm()) {
    notificationStore.showNotification('Please check the form for errors.', 'error')
    return
  }

  isSubmitting.value = true

  try {
    const payload = new FormData()
    payload.append('vehicle_brand_id', formData.vehicle_brand_id)
    payload.append('name', formData.name)
    payload.append('year', formData.year)
    payload.append('connector_type', formData.connector_type)
    payload.append('battery_capacity', formData.battery_capacity)

    // Only append image if a new file is uploaded
    if (formData.imageFile) {
      payload.append('image', formData.imageFile)
    }

    await vehicleService.updateModel(modelId.value, payload)
    notificationStore.showNotification('Model updated successfully', 'success')
    router.push({ name: 'admin-vehicle-management', query: { tab: 'Models' } })
  } catch (error) {
    if (error.response && error.response.status === 422) {
      formErrors.value = { ...formErrors.value, ...error.response.data.errors }
      notificationStore.showNotification('Validation failed.', 'error')
    } else {
      const errorMessage = error.response?.data?.message || 'Failed to update model.'
      notificationStore.showNotification(errorMessage, 'error')
    }
  } finally {
    isSubmitting.value = false
  }
}

const handleReset = () => {
  if (originalData.value) {
    formData.vehicle_brand_id = originalData.value.vehicle_brand_id.toString()
    formData.name = originalData.value.name
    formData.year = originalData.value.year
    formData.connector_type = originalData.value.connector_type
    formData.battery_capacity = originalData.value.battery_capacity
    formData.imageFile = null
    previewUrl.value = originalData.value.image_url || ''
  }
  formErrors.value = {
    vehicle_brand_id: [],
    name: [],
    year: [],
    connector_type: [],
    battery_capacity: []
  }
  notificationStore.showNotification('Form has been reset to original values.', 'info')
}

const handleDiscard = () => {
  showDiscardDialog.value = true
}

const confirmDiscard = () => {
  showDiscardDialog.value = false
  router.back()
}

const cancelDiscard = () => {
  showDiscardDialog.value = false
}

// Lifecycle
onMounted(async () => {
  if (!modelId.value) {
    notificationStore.showNotification('Model ID is required', 'error')
    router.push({ name: 'admin-vehicle-management', query: { tab: 'Models' } })
    return
  }

  await loadBrands()
  
  try {
    const response = await vehicleService.getModel(modelId.value)
    const model = response.data

    if (model) {
      formData.vehicle_brand_id = model.vehicle_brand_id.toString()
      formData.name = model.name
      formData.year = model.year
      formData.connector_type = model.connector_type
      formData.battery_capacity = parseFloat(model.battery_capacity)
      previewUrl.value = model.image_url || ''

      originalData.value = JSON.parse(JSON.stringify({
        vehicle_brand_id: model.vehicle_brand_id,
        name: model.name,
        year: model.year,
        connector_type: model.connector_type,
        battery_capacity: parseFloat(model.battery_capacity),
        image_url: model.image_url
      }))
    }
  } catch (error) {
    console.error(error)
    notificationStore.showNotification('Failed to load model details', 'error')
    router.push({ name: 'admin-vehicle-management', query: { tab: 'Models' } })
  } finally {
    isLoading.value = false
  }
})
</script>

