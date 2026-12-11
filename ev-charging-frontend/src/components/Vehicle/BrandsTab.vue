<template>
  <div class="bg-white rounded-lg shadow-md">
    <!-- Confirm Delete Dialog (Single) -->
    <ConfirmDialog
      :show="showDeleteDialog"
      title="Delete Brand?"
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
      title="Delete Brands?"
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
          <input v-model="searchQuery" type="text" placeholder="Search by name..."
            class="w-full md:w-64 pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-600 focus:border-transparent">
        </div>

        <!-- Actions Group -->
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
            <span>Add Brand</span>
          </button>
        </div>
      </div>
    </div>

    <!-- Loading State -->
    <div v-if="loading" class="p-8 text-center text-gray-600">
      Loading brands...
    </div>

    <!-- Empty State -->
    <div v-else-if="brands.length === 0" class="p-8 text-center text-gray-500">
      No brands found.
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
                <span>Brand</span>
                <svg v-if="sortBy === 'name'" class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none"
                  viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round"
                    :d="sortOrder === 'asc' ? 'M5 15l7-7 7 7' : 'M19 9l-7 7-7-7'" />
                </svg>
              </div>
            </th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Logo</th>
            <th
              class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer hover:bg-gray-100"
              @click="handleSort('models_count')">
              <div class="flex items-center space-x-1">
                <span>Models</span>
                <svg v-if="sortBy === 'models_count'" class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none"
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
                <span>Created At</span>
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
          <tr v-for="brand in brands" :key="brand.id" class="hover:bg-gray-50"
            :class="{ 'bg-green-50': selectedItems.includes(brand.id) }">
            <td class="w-12 px-6 py-4">
              <input type="checkbox" :value="brand.id" v-model="selectedItems"
                class="h-4 w-4 rounded border-gray-300 text-green-600 focus:ring-green-500 accent-green-600" />
            </td>
            <td class="px-6 py-4 whitespace-nowrap">
              <div class="text-sm font-medium text-gray-900">{{ brand.name }}</div>
            </td>
            <td class="px-6 py-4 whitespace-nowrap">
              <img v-if="brand.logo_url" :src="brand.logo_url" :alt="brand.name"
                class="h-10 w-10 object-contain rounded"
                @error="handleImageError($event)"
                @load="handleImageLoad($event)">
              <span v-else class="text-gray-400 text-sm">No logo</span>
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
              {{ brand.models_count || 0 }}
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
              {{ formatDate(brand.created_at) }}
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
              <div class="flex items-center space-x-3">
                <button @click="handleEdit(brand)" class="text-gray-400 hover:text-green-600" title="Edit Brand">
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                      d="M11 5H6a2 2 0 0 0-2 2v11a2 2 0 0 0 2 2h11a2 2 0 0 0 2-2v-5m-1.414-9.414a2 2 0 1 1 2.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                  </svg>
                </button>
                <button @click="handleDelete(brand)" class="text-gray-400 hover:text-red-600" title="Delete Brand">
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
            @click="loadBrands(pagination.current_page - 1)"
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
            @click="loadBrands(page)"
            :class="[
              'px-3 py-1 rounded-md text-sm',
              pagination.current_page === page
                ? 'bg-green-500 text-white font-bold'
                : 'hover:bg-gray-100'
            ]">
            {{ page }}
          </button>
          <button
            @click="loadBrands(pagination.current_page + 1)"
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
import { debounce } from 'lodash'
import ConfirmDialog from '@/components/shared/ConfirmDialog.vue'

const router = useRouter()
const notificationStore = useNotificationStore()

// State
const brands = ref([])
const loading = ref(false)
const searchQuery = ref('')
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
const brandToDelete = ref(null)

// Computed
const isAllSelected = computed(() => {
  if (brands.value.length === 0) return false
  return brands.value.every(brand => selectedItems.value.includes(brand.id))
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
  if (!brandToDelete.value) return ''
  return `Are you sure you want to delete brand "${brandToDelete.value.name}"?`
})

const batchDeleteMessage = computed(() => {
  return `Are you sure you want to delete ${selectedItems.value.length} selected brand(s)?`
})

// Methods
const loadBrands = async (page = 1) => {
  loading.value = true
  try {
    const params = {
      page,
      perPage: itemsPerPage.value,
      search: searchQuery.value,
      sortBy: sortBy.value,
      sortDirection: sortOrder.value
    }
    const response = await vehicleService.getBrands(params)
    brands.value = response.data?.data || response.data || []
    pagination.value = {
      current_page: response.data?.current_page || response.current_page || page,
      last_page: response.data?.last_page || response.last_page || 1,
      from: response.data?.from || response.from || 0,
      to: response.data?.to || response.to || 0,
      total: response.data?.total || response.total || 0
    }
  } catch (error) {
    console.error('Error loading brands:', error)
    notificationStore.showNotification('Failed to load brands', 'error')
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
    selectedItems.value = brands.value.map(brand => brand.id)
  }
}

const handleAddItem = () => {
  router.push({ name: 'admin-add-vehicle-brand' })
}

const handleEdit = (brand) => {
  router.push({ name: 'admin-edit-vehicle-brand', params: { id: brand.id } })
}

const handleDelete = (brand) => {
  brandToDelete.value = brand
  showDeleteDialog.value = true
}

const confirmDelete = async () => {
  if (!brandToDelete.value) return

  try {
    await vehicleService.deleteBrand(brandToDelete.value.id)
    notificationStore.showNotification('Brand deleted successfully', 'success')
    loadBrands(pagination.value?.current_page || 1)
    selectedItems.value = selectedItems.value.filter(id => id !== brandToDelete.value.id)
  } catch (error) {
    console.error('Error deleting brand:', error)
    const message = error.response?.data?.message || 'Failed to delete brand'
    notificationStore.showNotification(message, 'error')
  } finally {
    showDeleteDialog.value = false
    brandToDelete.value = null
  }
}

const cancelDelete = () => {
  showDeleteDialog.value = false
  brandToDelete.value = null
}

const handleBatchDelete = () => {
  if (selectedItems.value.length === 0) return
  showBatchDeleteDialog.value = true
}

const confirmBatchDelete = async () => {
  try {
    await vehicleService.bulkDeleteBrands(selectedItems.value)
    notificationStore.showNotification('Brands deleted successfully', 'success')
    selectedItems.value = []
    loadBrands(pagination.value?.current_page || 1)
  } catch (error) {
    console.error('Error deleting brands:', error)
    const message = error.response?.data?.message || 'Failed to delete brands'
    notificationStore.showNotification(message, 'error')
  } finally {
    showBatchDeleteDialog.value = false
  }
}

const cancelBatchDelete = () => {
  showBatchDeleteDialog.value = false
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

const handleImageError = (event) => {
  const imgSrc = event.target.src
  console.error('Failed to load logo image:', imgSrc)
  
  // Try to fix the URL if it's a relative path
  if (imgSrc.startsWith('/storage/')) {
    // If relative path failed, try absolute URL as fallback
    const absoluteUrl = `http://localhost:8000${imgSrc}`
    console.log('Trying absolute URL as fallback:', absoluteUrl)
    event.target.src = absoluteUrl
    // Don't hide yet, let it try the absolute URL
    return
  }
  
  // If absolute URL also fails, hide the image
  event.target.style.display = 'none'
  event.target.alt = 'Logo not available'
}

const handleImageLoad = (event) => {
  console.log('Logo image loaded successfully:', event.target.src)
}

// Watchers
watch(searchQuery, debounce(() => {
  loadBrands(1)
}, 300))

watch([sortBy, sortOrder], () => {
  loadBrands(pagination.value?.current_page || 1)
})

// Lifecycle
onMounted(() => {
  loadBrands()
})
</script>

