<template>
  <div class="bg-white rounded-lg shadow-md">
    <!-- Confirm Delete Dialog (Single) -->
    <ConfirmDialog
      :show="showDeleteDialog"
      title="Delete Model?"
      :message="deleteMessage"
      sub-message="This action cannot be undone."
      confirm-text="Delete"
      cancel-text="Cancel"
      type="danger"
      @confirm="confirmDelete"
      @cancel="cancelDelete"
    />

    <!-- Confirm Batch Delete Dialog -->
    <ConfirmDialog
      :show="showBatchDeleteDialog"
      title="Delete Models?"
      :message="batchDeleteMessage"
      sub-message="This action cannot be undone."
      confirm-text="Delete"
      cancel-text="Cancel"
      type="danger"
      @confirm="confirmBatchDelete"
      @cancel="cancelBatchDelete"
    />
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
          <input v-model="searchQuery" type="text" placeholder="Search by name, connector type, or brand..."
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

          <!-- Action Buttons -->
          <div class="flex items-center justify-end space-x-3">
            <button @click="handleBatchDelete" :disabled="selectedItems.length === 0"
              class="flex items-center justify-center space-x-2 px-4 py-2 text-sm font-semibold text-white bg-red-500 rounded-lg shadow-md hover:bg-red-600 focus:outline-none disabled:bg-gray-400 disabled:cursor-not-allowed">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round"
                  d="M19 7l-.867 12.142A2 2 0 0 1 16.138 21H7.862a2 2 0 0 1-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v3M4 7h16" />
              </svg>
              <span>Delete ({{ selectedItems.length }})</span>
            </button>
            <button @click="handleAddItem"
              class="flex items-center justify-center space-x-2 px-4 py-2 text-sm font-semibold text-white bg-green-500 rounded-lg shadow-md hover:bg-green-600 focus:outline-none">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round"
                  d="M12 9v3m0 0v3m0-3h3m-3 0H9m12 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
              </svg>
              <span>Add Model</span>
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Loading State -->
    <div v-if="loading" class="p-8 text-center text-gray-600">
      Loading models...
    </div>

    <!-- Empty State -->
    <div v-else-if="models.length === 0" class="p-8 text-center text-gray-500">
      No models found.
    </div>

    <!-- Table -->
    <div v-else class="overflow-x-auto">
      <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
          <tr>
            <th class="w-12 px-6 py-3">
              <input type="checkbox" :checked="isAllSelected" @change="toggleSelectAll"
                class="h-4 w-4 rounded border-gray-300 text-green-600 focus:ring-green-500 accent-green-600" />
            </th>
            <th
              class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer hover:bg-gray-100"
              @click="handleSort('name')">
              <div class="flex items-center space-x-1">
                <span>Model</span>
                <svg v-if="sortBy === 'name'" class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none"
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
              @click="handleSort('connector_type')">
              <div class="flex items-center space-x-1">
                <span>Connector Type</span>
                <svg v-if="sortBy === 'connector_type'" class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none"
                  viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round"
                    :d="sortOrder === 'asc' ? 'M5 15l7-7 7 7' : 'M19 9l-7 7-7-7'" />
                </svg>
              </div>
            </th>
            <th
              class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer hover:bg-gray-100"
              @click="handleSort('battery_capacity')">
              <div class="flex items-center space-x-1">
                <span>Battery (kWh)</span>
                <svg v-if="sortBy === 'battery_capacity'" class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none"
                  viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round"
                    :d="sortOrder === 'asc' ? 'M5 15l7-7 7 7' : 'M19 9l-7 7-7-7'" />
                </svg>
              </div>
            </th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Image</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
          </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
          <tr v-for="model in models" :key="model.id" class="hover:bg-gray-50"
            :class="{ 'bg-green-50': selectedItems.includes(model.id) }">
            <td class="w-12 px-6 py-4">
              <input type="checkbox" :value="model.id" v-model="selectedItems"
                class="h-4 w-4 rounded border-gray-300 text-green-600 focus:ring-green-500 accent-green-600" />
            </td>
            <td class="px-6 py-4 whitespace-nowrap">
              <div class="text-sm font-medium text-gray-900">{{ model.name }}</div>
            </td>
            <td class="px-6 py-4 whitespace-nowrap">
              <div class="text-sm text-gray-900">{{ model.brand?.name || 'N/A' }}</div>
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
              {{ model.year }}
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
              {{ model.connector_type }}
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
              {{ model.battery_capacity }} kWh
            </td>
            <td class="px-6 py-4 whitespace-nowrap">
              <img v-if="model.image_url" :src="model.image_url" :alt="model.name"
                class="h-10 w-10 object-contain rounded">
              <span v-else class="text-gray-400 text-sm">No image</span>
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
              <div class="flex items-center space-x-3">
                <button @click="handleEdit(model)" class="text-gray-400 hover:text-green-600" title="Edit Model">
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                      d="M11 5H6a2 2 0 0 0-2 2v11a2 2 0 0 0 2 2h11a2 2 0 0 0 2-2v-5m-1.414-9.414a2 2 0 1 1 2.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                  </svg>
                </button>
                <button @click="handleDelete(model)" class="text-gray-400 hover:text-red-600" title="Delete Model">
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                      d="M19 7l-.867 12.142A2 2 0 0 1 16.138 21H7.862a2 2 0 0 1-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v3M4 7h16" />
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
            @click="loadModels(pagination.current_page - 1)"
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
            @click="loadModels(page)"
            :class="[
              'px-3 py-1 rounded-md text-sm',
              pagination.current_page === page
                ? 'bg-green-500 text-white font-bold'
                : 'hover:bg-gray-100'
            ]">
            {{ page }}
          </button>
          <button
            @click="loadModels(pagination.current_page + 1)"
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
import ConfirmDialog from '@/components/shared/ConfirmDialog.vue'
import { debounce } from 'lodash'

const router = useRouter()
const notificationStore = useNotificationStore()

// State
const models = ref([])
const brands = ref([])
const loading = ref(false)
const searchQuery = ref('')
const brandFilter = ref('')
const sortBy = ref('id')
const sortOrder = ref('asc')
const selectedItems = ref([])
const pagination = ref({
  current_page: 1,
  last_page: 1,
  from: 0,
  to: 0,
  total: 0
})

// Delete dialog state
const showDeleteDialog = ref(false)
const showBatchDeleteDialog = ref(false)
const modelToDelete = ref(null)

// Computed
const isAllSelected = computed(() => {
  if (models.value.length === 0) return false
  return models.value.every(model => selectedItems.value.includes(model.id))
})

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

const itemsPerPage = ref(10)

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

const deleteMessage = computed(() => {
  if (!modelToDelete.value) return ''
  return `Are you sure you want to delete model "${modelToDelete.value.name}"?`
})

const batchDeleteMessage = computed(() => {
  return `Are you sure you want to delete ${selectedItems.value.length} selected model(s)?`
})

// Methods
const loadBrands = async () => {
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
    brands.value = [] // Ensure it's always an array on error
  }
}

const loadModels = async (page = 1) => {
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
    const response = await vehicleService.getModels(params)
    models.value = response.data?.data || response.data || []
    pagination.value = {
      current_page: response.data?.current_page || response.current_page || page,
      last_page: response.data?.last_page || response.last_page || 1,
      from: response.data?.from || response.from || 0,
      to: response.data?.to || response.to || 0,
      total: response.data?.total || response.total || 0
    }
  } catch (error) {
    console.error('Error loading models:', error)
    notificationStore.showNotification('Failed to load models', 'error')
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

const toggleSelectAll = () => {
  if (isAllSelected.value) {
    selectedItems.value = []
  } else {
    selectedItems.value = models.value.map(model => model.id)
  }
}

const handleAddItem = () => {
  router.push({ name: 'admin-add-vehicle-model' })
}

const handleEdit = (model) => {
  router.push({ name: 'admin-edit-vehicle-model', params: { id: model.id } })
}

const handleDelete = (model) => {
  modelToDelete.value = model
  showDeleteDialog.value = true
}

const confirmDelete = async () => {
  if (!modelToDelete.value) return

  try {
    await vehicleService.deleteModel(modelToDelete.value.id)
    notificationStore.showNotification('Model deleted successfully', 'success')
    loadModels(pagination.value?.current_page || 1)
    selectedItems.value = selectedItems.value.filter(id => id !== modelToDelete.value.id)
  } catch (error) {
    console.error('Error deleting model:', error)
    const message = error.response?.data?.message || 'Failed to delete model'
    notificationStore.showNotification(message, 'error')
  } finally {
    showDeleteDialog.value = false
    modelToDelete.value = null
  }
}

const cancelDelete = () => {
  showDeleteDialog.value = false
  modelToDelete.value = null
}

const handleBatchDelete = () => {
  if (selectedItems.value.length === 0) return
  showBatchDeleteDialog.value = true
}

const confirmBatchDelete = async () => {
  try {
    await vehicleService.bulkDeleteModels(selectedItems.value)
    notificationStore.showNotification('Models deleted successfully', 'success')
    selectedItems.value = []
    loadModels(pagination.value?.current_page || 1)
  } catch (error) {
    console.error('Error deleting models:', error)
    const message = error.response?.data?.message || 'Failed to delete models'
    notificationStore.showNotification(message, 'error')
  } finally {
    showBatchDeleteDialog.value = false
  }
}

const cancelBatchDelete = () => {
  showBatchDeleteDialog.value = false
}

// Watchers
watch(searchQuery, debounce(() => {
  loadModels(1)
}, 300))

watch([brandFilter, sortBy, sortOrder], () => {
  loadModels(pagination.value?.current_page || 1)
})

// Lifecycle
onMounted(() => {
  loadBrands()
  loadModels()
})
</script>

