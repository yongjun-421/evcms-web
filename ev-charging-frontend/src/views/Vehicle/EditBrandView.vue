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
        Edit Vehicle Brand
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
      <div v-if="isLoading" class="text-center p-8 text-gray-600">Loading brand details...</div>

      <!-- Form -->
      <form v-else @submit.prevent="handleSave" class="space-y-8">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
          <!-- Brand Name Field -->
          <div class="space-y-2">
            <label for="name" class="block text-sm font-semibold text-gray-800">Brand Name *</label>
            <input id="name" type="text" v-model="formData.name" placeholder="e.g., Tesla"
              class="mt-1 block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm"
              :class="{ 'border-red-500 focus:ring-red-500': formErrors.name.length > 0 }">
            <!-- Error Message Display -->
            <div v-if="formErrors.name.length > 0" class="mt-1 text-sm text-red-600">
              <p v-for="error in formErrors.name" :key="error">{{ error }}</p>
            </div>
          </div>

          <!-- Logo Display/Preview -->
          <div class="space-y-2">
            <label class="block text-sm font-semibold text-gray-800">Logo Preview</label>
            <div class="flex items-center space-x-4">
              <div class="w-24 h-24 border-2 border-gray-300 rounded-lg flex items-center justify-center bg-gray-50">
                <img v-if="previewUrl" :src="previewUrl" alt="Logo preview" class="max-w-full max-h-full object-contain rounded">
                <span v-else class="text-gray-400 text-xs text-center px-2">No logo</span>
              </div>
            </div>
          </div>
        </div>

        <!-- Logo Upload Section -->
        <div class="space-y-4">
          <label class="block text-sm font-semibold text-gray-800">Brand Logo</label>
          
          <!-- File Upload Option -->
          <div class="border-2 border-dashed border-gray-300 rounded-lg p-6">
            <div class="text-center">
              <svg class="mx-auto h-12 w-12 text-gray-400" stroke="currentColor" fill="none" viewBox="0 0 48 48">
                <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
              </svg>
              <div class="mt-4">
                <label for="logo-file" class="cursor-pointer">
                  <span class="mt-2 block text-sm font-medium text-gray-900">
                    {{ formData.logoFile ? 'Logo file selected' : 'Upload new logo file' }}
                  </span>
                  <input id="logo-file" type="file" accept="image/*" @change="handleFileChange" class="hidden">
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
import ConfirmDialog from '@/components/shared/ConfirmDialog.vue'

const router = useRouter()
const route = useRoute()
const notificationStore = useNotificationStore()

// Props (optional, can use route params as fallback)
const props = defineProps({
  id: { type: String, required: false }
})

// State
const isLoading = ref(true)
const isSubmitting = ref(false)
const previewUrl = ref('')
const originalData = ref(null)
const showDiscardDialog = ref(false)

const formData = reactive({
  name: '',
  logoFile: null
})

const formErrors = ref({
  name: []
})

// Get ID from props or route params
const brandId = computed(() => props.id || route.params.id)

// Lifecycle
onMounted(async () => {
  if (!brandId.value) {
    notificationStore.showNotification('Brand ID is required', 'error')
    router.push({ name: 'admin-vehicle-management', query: { tab: 'Brands' } })
    return
  }

  try {
    const response = await vehicleService.getBrand(brandId.value)
    const brand = response.data

    if (brand) {
      formData.name = brand.name
      previewUrl.value = brand.logo_url || ''

      originalData.value = JSON.parse(JSON.stringify({
        name: brand.name,
        logo_url: brand.logo_url
      }))
    }
  } catch (error) {
    console.error(error)
    notificationStore.showNotification('Failed to load brand details', 'error')
    router.push({ name: 'admin-vehicle-management', query: { tab: 'Brands' } })
  } finally {
    isLoading.value = false
  }
})

// Methods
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
    formData.logoFile = file
    previewUrl.value = URL.createObjectURL(file)
  }
}

const validateForm = () => {
  formErrors.value = { name: [] }
  let isValid = true

  if (!formData.name.trim()) {
    formErrors.value.name.push('Brand name is required.')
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
    payload.append('name', formData.name.trim())

    if (formData.logoFile) {
      payload.append('logo', formData.logoFile)
    }

    console.log('Updating brand with ID:', brandId.value)
    console.log('Payload name:', formData.name)
    await vehicleService.updateBrand(brandId.value, payload)
    notificationStore.showNotification('Brand updated successfully', 'success')
    router.push({ name: 'admin-vehicle-management', query: { tab: 'Brands' } })
  } catch (error) {
    if (error.response && error.response.status === 422) {
      formErrors.value = { ...formErrors.value, ...error.response.data.errors }
      notificationStore.showNotification('Validation failed.', 'error')
    } else {
      const errorMessage = error.response?.data?.message || 'Failed to update brand.'
      notificationStore.showNotification(errorMessage, 'error')
    }
  } finally {
    isSubmitting.value = false
  }
}

const handleReset = () => {
  if (originalData.value) {
    formData.name = originalData.value.name
    formData.logoFile = null
    previewUrl.value = originalData.value.logo_url || ''
  }
  formErrors.value = { name: [] }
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
</script>

