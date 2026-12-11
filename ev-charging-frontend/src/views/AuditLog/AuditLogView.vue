<template>
  <div>
    <!-- Header -->
    <header class="flex justify-between items-center mb-4 border-b border-gray-300 pb-5">
      <h1 class="text-3xl font-bold text-gray-900">Audit Logs</h1>
    </header>

    <!-- Error Message -->
    <div v-if="error" class="mb-4 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-md flex items-center justify-between">
      <div class="flex items-center">
        <svg class="h-5 w-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        <span>{{ error }}</span>
      </div>
      <button @click="error = null" class="text-red-700 hover:text-red-900">
        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
        </svg>
      </button>
    </div>

    <!-- Main Content -->
    <div class="bg-white rounded-lg shadow-md">
      <!-- Table Header with Search and Filters -->
      <div class="p-6 border-b border-gray-200">
        <!-- Row 1: Search Bar -->
        <div class="mb-4">
          <div class="relative max-w-md">
            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
              <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
              </svg>
            </div>
            <input 
              v-model="searchQuery" 
              type="text" 
              placeholder="Search by endpoint path..."
              :disabled="isLoading"
              class="block w-full pl-10 pr-3 py-2 border border-gray-300 rounded-md leading-5 bg-white placeholder-gray-500 focus:outline-none focus:placeholder-gray-400 focus:ring-1 focus:ring-green-500 focus:border-green-500 disabled:bg-gray-100 disabled:cursor-not-allowed" 
            />
          </div>
        </div>

        <!-- Row 2: Main Filters -->
        <div class="flex flex-wrap items-center gap-3 mb-4">
          <label class="text-sm font-medium text-gray-700 flex-shrink-0">Filter by:</label>
            
          <!-- Action Filter -->
          <CustomDropdown 
            v-model="actionFilter" 
            :options="actionOptions" 
            size="sm" 
            width="auto"
            :disabled="isLoading"
          />

          <!-- Entity Type Filter -->
          <CustomDropdown 
            v-model="entityTypeFilter" 
            :options="entityTypeOptions" 
            size="sm" 
            width="auto"
            :disabled="isLoading"
          />

          <!-- Status Code Filter -->
          <CustomDropdown 
            v-model="statusCodeFilter" 
            :options="statusCodeOptions" 
            size="sm" 
            width="auto"
            :disabled="isLoading"
          />

          <!-- HTTP Method Filter -->
          <CustomDropdown 
            v-model="httpMethodFilter" 
            :options="httpMethodOptions" 
            size="sm" 
            width="auto"
            :disabled="isLoading"
          />

          <!-- Admin Filter -->
          <CustomDropdown 
            v-model="adminFilter" 
            :options="adminOptions" 
            size="sm" 
            width="auto"
            :disabled="isLoading"
            placeholder="All Admins"
          />

          <!-- Clear Filters Button -->
          <button
            @click="clearFilters"
            :disabled="isLoading"
            class="flex items-center justify-center space-x-2 px-4 py-2 text-sm font-semibold text-gray-700 bg-white border border-gray-300 rounded-lg shadow-sm hover:bg-gray-50 focus:outline-none disabled:bg-gray-100 disabled:cursor-not-allowed ml-auto">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
            <span>Clear</span>
          </button>
        </div>

        <!-- Row 3: Date Range Filters -->
        <div class="flex flex-wrap items-center gap-3">
          <label class="text-sm font-medium text-gray-700 flex-shrink-0">Date range:</label>
          
          <!-- Date From -->
          <div class="flex items-center gap-2">
            <label class="text-sm text-gray-600">From:</label>
            <input 
              v-model="dateFrom" 
              type="date"
              :disabled="isLoading"
              class="px-3 py-1.5 text-sm border border-gray-300 rounded-md focus:outline-none focus:ring-1 focus:ring-green-500 focus:border-green-500 disabled:bg-gray-100 disabled:cursor-not-allowed"
            />
          </div>

          <!-- Date To -->
          <div class="flex items-center gap-2">
            <label class="text-sm text-gray-600">To:</label>
            <input 
              v-model="dateTo" 
              type="date"
              :disabled="isLoading"
              class="px-3 py-1.5 text-sm border border-gray-300 rounded-md focus:outline-none focus:ring-1 focus:ring-green-500 focus:border-green-500 disabled:bg-gray-100 disabled:cursor-not-allowed"
            />
          </div>
        </div>
      </div>

      <!-- Loading State -->
      <div v-if="isLoading" class="p-8 text-center">
        <div class="inline-flex items-center">
          <svg class="animate-spin -ml-1 mr-3 h-5 w-5 text-green-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
          </svg>
          <span class="text-gray-600">Loading audit logs...</span>
        </div>
      </div>

      <!-- Table -->
      <div v-else class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
          <thead class="bg-gray-50">
            <tr>
              <th 
                v-for="header in headers" 
                :key="header.key"
                :class="[
                  'px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider',
                  header.sortable !== false ? 'cursor-pointer hover:bg-gray-100' : ''
                ]"
                @click="header.sortable !== false ? handleSort(header.key) : null">
                <div class="flex items-center space-x-1">
                  <span>{{ header.label }}</span>
                  <!-- Sort Icon (only show for sortable columns) -->
                  <svg 
                    v-if="header.sortable !== false && sortBy === header.key" 
                    class="w-4 h-4" 
                    xmlns="http://www.w3.org/2000/svg" 
                    fill="none"
                    viewBox="0 0 24 24" 
                    stroke-width="2" 
                    stroke="currentColor">
                    <path 
                      stroke-linecap="round" 
                      stroke-linejoin="round"
                      :d="sortOrder === 'asc' ? 'M5 15l7-7 7 7' : 'M19 9l-7 7-7-7'" 
                    />
                  </svg>
                </div>
              </th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
            </tr>
          </thead>
          <tbody class="bg-white divide-y divide-gray-200">
            <tr v-if="auditLogs.length === 0">
              <td :colspan="headers.length + 1" class="px-6 py-4 text-center text-gray-500">
                No audit logs found.
              </td>
            </tr>
            <tr v-for="log in auditLogs" :key="log.id" class="hover:bg-gray-50">
              <!-- Date/Time -->
              <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-500">
                {{ formatDateTime(log.created_at) }}
              </td>
              <!-- Admin -->
              <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-500">
                {{ log.admin ? log.admin.full_name : 'System' }}
              </td>
              <!-- Action -->
              <td class="px-4 py-4 whitespace-nowrap text-sm">
                <span :class="getActionBadgeClass(log.action)" class="px-2 py-1 rounded-full text-xs font-medium">
                  {{ log.action }}
                </span>
              </td>
              <!-- Entity Type -->
              <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-500">
                {{ formatEntityType(log.entity_type) }}
              </td>
              <!-- Entity ID -->
              <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-500">
                {{ log.entity_id || 'N/A' }}
              </td>
              <!-- HTTP Method -->
              <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-500">
                <span class="font-mono font-semibold">{{ log.http_method }}</span>
              </td>
              <!-- Status Code -->
              <td class="px-4 py-4 whitespace-nowrap text-sm">
                <span :class="getStatusCodeBadgeClass(log.status_code)" class="px-2 py-1 rounded-full text-xs font-medium">
                  {{ log.status_code }}
                </span>
              </td>
              <!-- Actions -->
              <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                <button 
                  @click="handleViewLog(log)" 
                  class="text-green-600 hover:text-green-900" 
                  title="View Details">
                  <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                  </svg>
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Pagination -->
      <div class="px-6 py-4 border-t border-gray-200">
        <div class="flex flex-col sm:flex-row justify-between items-center gap-4">
          <div class="flex items-center gap-4">
            <div class="text-sm text-gray-700">
              Showing {{ auditLogs.length > 0 ? ((currentPage - 1) * perPage + 1) : 0 }} 
              to {{ Math.min(currentPage * perPage, totalItems) }} 
              of {{ totalItems }} entries
            </div>
            <select 
              v-model.number="perPage"
              class="appearance-none bg-white border border-gray-300 rounded-md px-3 py-1 text-sm focus:outline-none focus:ring-1 focus:ring-green-500 focus:border-green-500">
              <option :value="10">10 per page</option>
              <option :value="15">15 per page</option>
              <option :value="20">20 per page</option>
              <option :value="50">50 per page</option>
            </select>
          </div>

          <div class="flex items-center space-x-1">
            <!-- Previous Button -->
            <button 
              @click="previousPage"
              :disabled="isFirstPage"
              class="p-2 rounded-md hover:bg-gray-100 disabled:opacity-50 disabled:cursor-not-allowed">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd" />
              </svg>
            </button>

            <!-- Page Numbers -->
            <template v-if="lastPage <= 7">
              <button 
                v-for="page in lastPage" 
                :key="page"
                @click="goToPage(page)"
                :class="[
                  'px-3 py-1 rounded-md text-sm',
                  currentPage === page 
                    ? 'bg-green-500 text-white font-bold' 
                    : 'hover:bg-gray-100'
                ]">
                {{ page }}
              </button>
            </template>
            <template v-else>
              <!-- Show first page -->
              <button 
                @click="goToPage(1)"
                :class="[
                  'px-3 py-1 rounded-md text-sm',
                  currentPage === 1 
                    ? 'bg-green-500 text-white font-bold' 
                    : 'hover:bg-gray-100'
                ]">
                1
              </button>

              <!-- Show ellipsis if needed -->
              <span v-if="currentPage > 3" class="px-2">...</span>

              <!-- Show pages around current page -->
              <template v-for="page in lastPage" :key="page">
                <button 
                  v-if="page > 1 && page < lastPage && Math.abs(page - currentPage) <= 1"
                  @click="goToPage(page)"
                  :class="[
                    'px-3 py-1 rounded-md text-sm',
                    currentPage === page 
                      ? 'bg-green-500 text-white font-bold' 
                      : 'hover:bg-gray-100'
                  ]">
                  {{ page }}
                </button>
              </template>

              <!-- Show ellipsis if needed -->
              <span v-if="currentPage < lastPage - 2" class="px-2">...</span>

              <!-- Show last page -->
              <button 
                @click="goToPage(lastPage)"
                :class="[
                  'px-3 py-1 rounded-md text-sm',
                  currentPage === lastPage 
                    ? 'bg-green-500 text-white font-bold' 
                    : 'hover:bg-gray-100'
                ]">
                {{ lastPage }}
              </button>
            </template>

            <!-- Next Button -->
            <button 
              @click="nextPage"
              :disabled="isLastPage"
              class="p-2 rounded-md hover:bg-gray-100 disabled:opacity-50 disabled:cursor-not-allowed">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd" />
              </svg>
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, watch, nextTick } from 'vue';
import { useRouter } from 'vue-router';
import auditLogService from '@/services/auditLogService';
import { useNotificationStore } from '@/stores/notification';
import CustomDropdown from '@/components/Shared/CustomDropdown.vue';

const router = useRouter();
const notificationStore = useNotificationStore();

// Reactive state
const auditLogs = ref([]);
const isLoading = ref(false);
const error = ref(null);

// Filter states
const searchQuery = ref('');
const adminFilter = ref('');
const actionFilter = ref('');
const entityTypeFilter = ref('');
const statusCodeFilter = ref('');
const httpMethodFilter = ref('');
const dateFrom = ref('');
const dateTo = ref('');

// Sort states
const sortBy = ref('created_at');
const sortOrder = ref('desc');

// Pagination states
const currentPage = ref(1);
const perPage = ref(15);
const totalItems = ref(0);
const lastPage = ref(1);

// Flag to prevent fetching before mount
const isMounted = ref(false);

// Computed properties for pagination
const isFirstPage = computed(() => currentPage.value <= 1);
const isLastPage = computed(() => currentPage.value >= lastPage.value);

// Admin options (will be populated from API or can be hardcoded)
const adminOptions = ref([]);

// Filter options (CustomDropdown format uses 'label' property)
const actionOptions = [
  { value: '', label: 'All Actions' },
  { value: 'created', label: 'Created' },
  { value: 'updated', label: 'Updated' },
  { value: 'deleted', label: 'Deleted' }
];

const entityTypeOptions = [
  { value: '', label: 'All Entity Types' },
  { value: 'App\\Models\\Admin', label: 'Admin' },
  { value: 'App\\Models\\Charger', label: 'Charger' },
  { value: 'App\\Models\\Station', label: 'Station' },
  { value: 'App\\Models\\Member', label: 'Member' },
  { value: 'App\\Models\\Notification', label: 'Notification' },
  { value: 'App\\Models\\Promotion', label: 'Promotion' },
  { value: 'App\\Models\\Reservation', label: 'Reservation' },
  { value: 'App\\Models\\Vehicle', label: 'Vehicle' }
];

const statusCodeOptions = [
  { value: '', label: 'All Status Codes' },
  { value: '200', label: '200 - OK' },
  { value: '201', label: '201 - Created' },
  { value: '204', label: '204 - No Content' },
  { value: '400', label: '400 - Bad Request' },
  { value: '403', label: '403 - Forbidden' },
  { value: '404', label: '404 - Not Found' },
  { value: '422', label: '422 - Validation Error' },
  { value: '500', label: '500 - Server Error' }
];

const httpMethodOptions = [
  { value: '', label: 'All Methods' },
  { value: 'GET', label: 'GET' },
  { value: 'POST', label: 'POST' },
  { value: 'PUT', label: 'PUT' },
  { value: 'DELETE', label: 'DELETE' }
];

// Table headers
const headers = [
  { key: 'created_at', label: 'Date/Time', sortable: true },
  { key: 'admin', label: 'Admin', sortable: false },
  { key: 'action', label: 'Action', sortable: true },
  { key: 'entity_type', label: 'Entity Type', sortable: true },
  { key: 'entity_id', label: 'Entity ID', sortable: false },
  { key: 'http_method', label: 'Method', sortable: true },
  { key: 'status_code', label: 'Status', sortable: true }
];

// Debounce timer for search
let searchDebounceTimer = null;

// Fetch audit logs from API
const fetchAuditLogs = async () => {
  isLoading.value = true;
  error.value = null;

  try {
    const filters = {
      page: currentPage.value,
      per_page: perPage.value,
      sort_by: sortBy.value,
      sort_order: sortOrder.value
    };

    // Add filters only if they have values
    if (searchQuery.value.trim()) filters.search = searchQuery.value.trim();
    if (adminFilter.value) filters.admin_id = adminFilter.value;
    if (actionFilter.value) filters.action = actionFilter.value;
    if (entityTypeFilter.value) filters.entity_type = entityTypeFilter.value;
    if (statusCodeFilter.value) filters.status_code = statusCodeFilter.value;
    if (httpMethodFilter.value) filters.http_method = httpMethodFilter.value;
    if (dateFrom.value) filters.date_from = dateFrom.value;
    if (dateTo.value) filters.date_to = dateTo.value;

    const response = await auditLogService.fetchAuditLogs(filters);

    // Debug logging
    console.log('Audit Log API Response:', {
      dataCount: response.data?.length,
      pagination: response.pagination
    });

    // Update audit logs
    auditLogs.value = response.data || [];

    // Update pagination metadata
    if (response.pagination) {
      // BaseApiService returns camelCase properties
      currentPage.value = parseInt(response.pagination.currentPage) || 1;
      totalItems.value = parseInt(response.pagination.total) || 0;
      lastPage.value = parseInt(response.pagination.lastPage) || 1;
      perPage.value = parseInt(response.pagination.perPage) || 15;
      
      console.log('Pagination State:', {
        currentPage: currentPage.value,
        lastPage: lastPage.value,
        totalItems: totalItems.value,
        perPage: perPage.value,
        isDisabled: currentPage.value >= lastPage.value
      });
    }
  } catch (err) {
    console.error('Error fetching audit logs:', err);
    error.value = err.response?.data?.message || 'Failed to load audit logs. Please try again.';
    auditLogs.value = [];
    
    // Show error toast
    if (notificationStore && notificationStore.showNotification) {
      notificationStore.showNotification(error.value, 'error');
    }
  } finally {
    isLoading.value = false;
  }
};

// Format date/time for display
const formatDateTime = (dateString) => {
  if (!dateString) return 'N/A';
  const date = new Date(dateString);
  return date.toLocaleString('en-US', {
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
    hour: '2-digit',
    minute: '2-digit',
    second: '2-digit'
  });
};

// Format entity type (extract class name)
const formatEntityType = (entityType) => {
  if (!entityType) return 'N/A';
  const parts = entityType.split('\\');
  return parts[parts.length - 1];
};

// Get action badge class
const getActionBadgeClass = (action) => {
  switch (action) {
    case 'created':
      return 'bg-green-100 text-green-700';
    case 'updated':
      return 'bg-blue-100 text-blue-700';
    case 'deleted':
      return 'bg-red-100 text-red-700';
    default:
      return 'bg-gray-100 text-gray-700';
  }
};

// Get status code badge class
const getStatusCodeBadgeClass = (code) => {
  if (code >= 200 && code < 300) return 'bg-green-100 text-green-700';
  if (code >= 300 && code < 400) return 'bg-blue-100 text-blue-700';
  if (code >= 400 && code < 500) return 'bg-yellow-100 text-yellow-700';
  if (code >= 500) return 'bg-red-100 text-red-700';
  return 'bg-gray-100 text-gray-700';
};

// Handle view log
const handleViewLog = (log) => {
  router.push(`/admin/audit-log/view/${log.id}`);
};

// Clear all filters
const clearFilters = () => {
  searchQuery.value = '';
  adminFilter.value = '';
  actionFilter.value = '';
  entityTypeFilter.value = '';
  statusCodeFilter.value = '';
  httpMethodFilter.value = '';
  dateFrom.value = '';
  dateTo.value = '';
  currentPage.value = 1;
  fetchAuditLogs();
};

// Handle sorting
const handleSort = (field) => {
  if (sortBy.value === field) {
    sortOrder.value = sortOrder.value === 'asc' ? 'desc' : 'asc';
  } else {
    sortBy.value = field;
    sortOrder.value = 'asc';
  }
};

// Pagination methods
const goToPage = (page) => {
  if (page >= 1 && page <= lastPage.value) {
    currentPage.value = page;
  }
};

const previousPage = () => {
  if (currentPage.value > 1) {
    currentPage.value--;
  }
};

const nextPage = () => {
  if (currentPage.value < lastPage.value) {
    currentPage.value++;
  }
};

// Lifecycle hooks
onMounted(async () => {
  isMounted.value = true;
  await nextTick();
  await fetchAuditLogs();
});

// Watch for filter changes
watch([adminFilter, actionFilter, entityTypeFilter, statusCodeFilter, httpMethodFilter, dateFrom, dateTo], () => {
  if (!isMounted.value) return;
  currentPage.value = 1;
  fetchAuditLogs();
});

// Watch for sort changes
watch([sortBy, sortOrder], () => {
  if (!isMounted.value) return;
  fetchAuditLogs();
});

// Watch for per page changes
watch(perPage, () => {
  if (!isMounted.value) return;
  currentPage.value = 1;
  fetchAuditLogs();
});

// Watch for page changes
watch(currentPage, () => {
  if (!isMounted.value) return;
  fetchAuditLogs();
});

// Watch for search query with debounce
watch(searchQuery, (newValue) => {
  if (!isMounted.value) return;
  
  if (searchDebounceTimer) {
    clearTimeout(searchDebounceTimer);
  }
  
  searchDebounceTimer = setTimeout(() => {
    currentPage.value = 1;
    fetchAuditLogs();
  }, 500);
});
</script>
