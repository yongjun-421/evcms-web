<script setup>
import { ref, onMounted, watch, nextTick } from 'vue';
import { useRouter } from 'vue-router';
import StationList from '@/components/Station/StationList.vue';
import MetricCard from '@/components/Station/MetricCard.vue';
import StationService from '@/services/StationService';

const router = useRouter();
const stations = ref([]);
const searchQuery = ref('');
const sortBy = ref('name');
const sortOrder = ref('asc');
const loading = ref(false);
const error = ref(null);

// Flag to prevent watchers from firing on initial mount
const isMounted = ref(false);

// Pagination state
const currentPage = ref(1);
const perPage = ref(10);
const totalItems = ref(0);
const lastPage = ref(1);

// Mock data for metric cards (will be replaced with real data later)
const metrics = ref({
  totalSessionsToday: {
    value: '0',
    title: 'Total Sessions Today',
    trend: '',
    trendDirection: '',
    color: 'green'
  },
  totalActive: {
    value: '0',
    title: 'Total Active',
    trend: '',
    trendDirection: '',
    color: 'red'
  },
  totalStations: {
    value: '0',
    title: 'Total Stations',
    trend: '',
    trendDirection: '',
    color: 'blue'
  }
});

// Debounce timer for search
let searchDebounceTimer = null;

// Fetch stations from API
const fetchStations = async () => {
  loading.value = true;
  error.value = null;

  try {
    const filters = {
      page: currentPage.value,
      per_page: perPage.value,
      sort_by: sortBy.value,
      sort_order: sortOrder.value
    };

    // Add search query if present
    if (searchQuery.value.trim()) {
      filters.search = searchQuery.value.trim();
    }

    const response = await StationService.getStations(filters);

    // Update stations
    stations.value = response.data || [];

    // Update pagination metadata
    if (response.pagination) {
      // BaseApiService returns camelCase properties
      currentPage.value = response.pagination.currentPage;
      totalItems.value = response.pagination.total;
      lastPage.value = response.pagination.lastPage;
      perPage.value = response.pagination.perPage;
    }

    // Update metrics
    updateMetrics();
  } catch (err) {
    console.error('Error fetching stations:', err);
    error.value = err.message || 'Failed to load stations. Please try again.';
    stations.value = [];
  } finally {
    loading.value = false;
  }
};

// Update metrics based on fetched data
const updateMetrics = () => {
  const totalSessions = stations.value.reduce((sum, station) => sum + (station.sessionsToday || 0), 0);
  const activeStations = stations.value.filter(station => station.operationalStatus === 'active').length;

  metrics.value.totalSessionsToday.value = totalSessions.toString();
  metrics.value.totalActive.value = activeStations.toString();
  metrics.value.totalStations.value = totalItems.value.toString();
};

// Watch for search query changes with debounce
watch(searchQuery, (newValue) => {
  if (!isMounted.value) return; // Skip on initial mount
  
  // Clear existing timer
  if (searchDebounceTimer) {
    clearTimeout(searchDebounceTimer);
  }

  // Set new timer for 500ms delay
  searchDebounceTimer = setTimeout(() => {
    currentPage.value = 1; // Reset to first page on search
    fetchStations();
  }, 500);
});

// Watch for sort changes
watch([sortBy, sortOrder], () => {
  if (!isMounted.value) return; // Skip on initial mount
  
  currentPage.value = 1; // Reset to first page on sort change
  fetchStations();
});

// Watch for per page changes
watch(perPage, () => {
  if (!isMounted.value) return; // Skip on initial mount
  
  currentPage.value = 1; // Reset to first page on per page change
  fetchStations();
});

// Pagination methods
const goToPage = (page) => {
  if (page >= 1 && page <= lastPage.value) {
    currentPage.value = page;
    fetchStations();
  }
};

const previousPage = () => {
  if (currentPage.value > 1) {
    currentPage.value--;
    fetchStations();
  }
};

const nextPage = () => {
  if (currentPage.value < lastPage.value) {
    currentPage.value++;
    fetchStations();
  }
};

// Toggle sort order
const toggleSortOrder = () => {
  sortOrder.value = sortOrder.value === 'asc' ? 'desc' : 'asc';
};

onMounted(async () => {
  await fetchStations();
  // Use nextTick to ensure all reactive updates are complete before enabling watchers
  await nextTick();
  isMounted.value = true;
});

// Methods
const handleAddStation = () => {
  router.push('/admin/station/add');
};

const handleStationDeleted = (stationId) => {
  // Refresh the station list after deletion
  fetchStations();
};
</script>

<template>
  <div>
    <!-- Header of the page -->
    <header class="flex justify-between items-center mb-4 border-b border-gray-300 pb-5">
      <h1 class="text-3xl font-bold text-gray-900">
        Station Management
      </h1>
      <div class="flex gap-3">
        <button @click="router.push({ name: 'admin-maintenance-calendar' })"
          class="flex items-center justify-center px-4 py-2 rounded-md border border-gray-300 bg-white text-sm font-medium text-gray-700 shadow-sm hover:bg-gray-50 focus:outline-none">
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
            stroke="currentColor" class="h-4 w-4 mr-2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" />
          </svg>
          Maintenance Calendar
        </button>
      </div>
    </header>

    <!-- Main Content -->
    <div class="flex-1 flex flex-col overflow-hidden">
      <!-- Main Content Area -->
      <div class="flex-1 overflow-y-auto">

        <!-- Metric Cards -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
          <MetricCard v-for="(metric, key) in metrics" :key="key" :title="metric.title" :value="metric.value"
            :trend="metric.trend" :trendDirection="metric.trendDirection" :color="metric.color" />
        </div>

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

        <!-- Data Table Section -->
        <div class="bg-white rounded-lg shadow-md">
          <!-- Table Header with Search and Actions -->
          <div class="p-6 border-b border-gray-200">
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
              <!-- Search Bar -->
              <div class="relative flex-1 max-w-md">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                  <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                  </svg>
                </div>
                <input v-model="searchQuery" type="text" placeholder="Search by name, operator, or address"
                  class="block w-full pl-10 pr-3 py-2 border border-gray-300 rounded-md leading-5 bg-white placeholder-gray-500 focus:outline-none focus:placeholder-gray-400 focus:ring-1 focus:ring-green-500 focus:border-green-500" />
              </div>

              <!-- Sort Dropdown and Add Button -->
              <div class="flex items-center gap-4">
                <!-- Sort Dropdown -->
                <div class="flex items-center gap-2">
                  <select v-model="sortBy"
                    class="appearance-none bg-white border border-gray-300 rounded-md px-4 py-2 pr-8 leading-5 focus:outline-none focus:ring-1 focus:ring-green-500 focus:border-green-500">
                    <option value="name">Sort by: Name</option>
                    <option value="status">Sort by: Status</option>
                    <option value="location">Sort by: Location</option>
                    <option value="operator">Sort by: Operator</option>
                  </select>
                  <!-- Sort Order Toggle -->
                  <button @click="toggleSortOrder" 
                    class="p-2 border border-gray-300 rounded-md hover:bg-gray-50 transition-colors"
                    :title="sortOrder === 'asc' ? 'Ascending' : 'Descending'">
                    <svg v-if="sortOrder === 'asc'" class="h-5 w-5 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4h13M3 8h9m-9 4h6m4 0l4-4m0 0l4 4m-4-4v12" />
                    </svg>
                    <svg v-else class="h-5 w-5 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4h13M3 8h9m-9 4h9m5-4v12m0 0l-4-4m4 4l4-4" />
                    </svg>
                  </button>
                </div>

                <!-- Add Station Button -->
                <button
                  class="bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded-md flex items-center gap-2 transition-colors"
                  @click="handleAddStation">
                  <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                  </svg>
                  Add Station
                </button>
              </div>
            </div>
          </div>

          <!-- Loading State -->
          <div v-if="loading" class="p-8 text-center">
            <div class="inline-flex items-center">
              <svg class="animate-spin -ml-1 mr-3 h-5 w-5 text-green-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
              </svg>
              <span class="text-gray-600">Loading stations...</span>
            </div>
          </div>

          <!-- Table -->
          <StationList v-else-if="!loading" :stations="stations" @stationDeleted="handleStationDeleted" />

          <!-- Pagination -->
          <div class="px-6 py-4 border-t border-gray-200">
            <div class="flex flex-col sm:flex-row justify-between items-center gap-4">
              <div class="flex items-center gap-4">
                <div class="text-sm text-gray-700">
                  Showing {{ stations.length > 0 ? ((currentPage - 1) * perPage + 1) : 0 }} to {{ Math.min(currentPage * perPage, totalItems) }} of {{ totalItems }} entries
                </div>
                <!-- Per Page Selector -->
                <select v-model.number="perPage"
                  class="text-sm border border-gray-300 rounded-md px-2 py-1 focus:outline-none focus:ring-1 focus:ring-green-500 focus:border-green-500">
                  <option :value="10">10 per page</option>
                  <option :value="15">15 per page</option>
                  <option :value="20">20 per page</option>
                  <option :value="50">50 per page</option>
                  <option :value="100">100 per page</option>
                </select>
              </div>
              <div class="flex items-center gap-2">
                <!-- Previous Button -->
                <button @click="previousPage" 
                  :disabled="currentPage === 1"
                  class="px-3 py-1 text-gray-500 hover:text-gray-700 disabled:opacity-50 disabled:cursor-not-allowed">
                  <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                  </svg>
                </button>
                
                <!-- Page Numbers -->
                <template v-if="lastPage <= 7">
                  <!-- Show all pages if 7 or fewer -->
                  <button v-for="page in lastPage" :key="page"
                    @click="goToPage(page)"
                    :class="[
                      'px-3 py-1 rounded-md',
                      page === currentPage 
                        ? 'bg-green-500 text-white' 
                        : 'text-gray-700 hover:bg-gray-100'
                    ]">
                    {{ page }}
                  </button>
                </template>
                <template v-else>
                  <!-- Show first page -->
                  <button @click="goToPage(1)"
                    :class="[
                      'px-3 py-1 rounded-md',
                      currentPage === 1 
                        ? 'bg-green-500 text-white' 
                        : 'text-gray-700 hover:bg-gray-100'
                    ]">
                    1
                  </button>
                  
                  <!-- Show ellipsis if needed -->
                  <span v-if="currentPage > 3" class="px-2 text-gray-500">...</span>
                  
                  <!-- Show pages around current page -->
                  <template v-for="page in lastPage" :key="page">
                    <button v-if="page > 1 && page < lastPage && Math.abs(page - currentPage) <= 1"
                      @click="goToPage(page)"
                      :class="[
                        'px-3 py-1 rounded-md',
                        page === currentPage 
                          ? 'bg-green-500 text-white' 
                          : 'text-gray-700 hover:bg-gray-100'
                      ]">
                      {{ page }}
                    </button>
                  </template>
                  
                  <!-- Show ellipsis if needed -->
                  <span v-if="currentPage < lastPage - 2" class="px-2 text-gray-500">...</span>
                  
                  <!-- Show last page -->
                  <button @click="goToPage(lastPage)"
                    :class="[
                      'px-3 py-1 rounded-md',
                      currentPage === lastPage 
                        ? 'bg-green-500 text-white' 
                        : 'text-gray-700 hover:bg-gray-100'
                    ]">
                    {{ lastPage }}
                  </button>
                </template>

                <!-- Next Button -->
                <button @click="nextPage"
                  :disabled="currentPage === lastPage"
                  class="px-3 py-1 text-gray-500 hover:text-gray-700 disabled:opacity-50 disabled:cursor-not-allowed">
                  <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                  </svg>
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>