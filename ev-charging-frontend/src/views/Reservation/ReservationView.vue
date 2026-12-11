<template>
  <div>
    <!-- Confirm Delete Dialog -->
    <ConfirmDialog
      :show="showDeleteDialog"
      title="Delete Reservation?"
      message="Are you sure you want to permanently delete this reservation?"
      sub-message="This action cannot be undone."
      confirm-text="Ok"
      cancel-text="Cancel"
      type="danger"
      @confirm="confirmDelete"
      @cancel="cancelDelete"
    />

    <!-- Header of the page -->
    <header class="flex justify-between items-center mb-8 border-b border-gray-300 pb-5">
      <h1 class="text-3xl font-bold text-gray-900">
        Reservation
      </h1>
    </header>

    <!-- Main Content -->
    <div class="flex-1 flex flex-col overflow-hidden">
      <!-- Main Content Area -->
      <div class="flex-1 overflow-y-auto">

        <!-- Metric Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
          <ReservationMetricCard 
            v-for="(metric, key) in metrics" 
            :key="key" 
            :title="metric.title" 
            :value="metric.value"
            :trend="metric.trend" 
            :trendDirection="metric.trendDirection" 
            :color="metric.color" 
          />
        </div>

        <!-- Data Table Section -->
        <div class="bg-white rounded-lg shadow-md">
          <!-- Table Header with Search and Filter -->
          <div class="p-6 border-b border-gray-200">
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center space-y-4 sm:space-y-0">
              <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                  <!-- Show spinner when loading, search icon otherwise -->
                  <svg v-if="loading" class="animate-spin h-5 w-5 text-green-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                  </svg>
                  <svg v-else class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                  </svg>
                </div>
                <input
                  v-model="searchQuery"
                  type="text"
                  placeholder="Search..."
                  class="pl-10 pr-10 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent w-96"
                >
                <!-- Clear button -->
                <button
                  v-if="searchQuery && !loading"
                  @click="searchQuery = ''"
                  class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600"
                >
                  <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                  </svg>
                </button>
              </div>
              <div class="flex items-center space-x-3">
                <label class="text-sm font-medium text-gray-700">Filter by:</label>
                <CustomDropdown 
                  v-model="statusFilter" 
                  :options="statusFilterOptions" 
                  size="sm" 
                  width="auto" 
                />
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
              <span class="text-gray-600">Loading reservations...</span>
            </div>
          </div>

          <!-- Table -->
          <ReservationList 
            v-else
            :reservations="reservations"
            :searchQuery="searchQuery"
            :statusFilter="statusFilter"
            :currentPage="currentPage"
            :itemsPerPage="itemsPerPage"
            :totalPages="totalPages"
            :totalItems="totalItems"
            :sortBy="sortBy"
            :sortOrder="sortOrder"
            @view="handleView"
            @edit="handleEdit"
            @delete="handleDelete"
            @sort="handleSort"
            @page-change="handlePageChange"
          />
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, computed, watch } from 'vue';
import { useRouter } from 'vue-router';
import ReservationList from '@/components/Reservation/ReservationList.vue';
import ReservationMetricCard from '@/components/Reservation/ReservationMetricCard.vue';
import CustomDropdown from '@/components/shared/CustomDropdown.vue';
import ConfirmDialog from '@/components/shared/ConfirmDialog.vue';
import { useNotificationStore } from '@/stores/notification';
import { reservationService } from '@/services/reservationService';

const router = useRouter();
const notificationStore = useNotificationStore();

// Reactive data
const reservations = ref([]);
const overview = ref({});
const searchQuery = ref('');
const statusFilter = ref('');
const currentPage = ref(1);
const itemsPerPage = ref(15);
const sortBy = ref('start_time');
const sortOrder = ref('desc');
const loading = ref(false);
const totalPages = ref(1);
const totalItems = ref(0);

// Confirm dialog state
const showDeleteDialog = ref(false);
const reservationToDelete = ref(null);

// Filter options for CustomDropdown
const statusFilterOptions = [
  { label: 'All Status', value: '' },
  { label: 'Upcoming', value: 'upcoming' },
  { label: 'Ongoing', value: 'ongoing' },
  { label: 'Completed', value: 'completed' },
  { label: 'Cancelled', value: 'cancelled' }
];

// Computed metrics from API overview
const metrics = computed(() => {
  return {
    totalReservations: {
      value: overview.value.total_reservations || 0,
      title: 'Total Reservations',
      trend: '',
      trendDirection: 'up',
      color: 'green'
    },
    upcoming: {
      value: overview.value.upcoming || 0,
      title: 'Upcoming',
      trend: '',
      trendDirection: 'up',
      color: 'blue'
    },
    completed: {
      value: overview.value.completed || 0,
      title: 'Completed',
      trend: '',
      trendDirection: 'up',
      color: 'green'
    },
    cancelled: {
      value: overview.value.cancelled || 0,
      title: 'Cancelled',
      trend: '',
      trendDirection: 'down',
      color: 'red'
    }
  };
});

// Fetch data from API
const fetchOverview = async () => {
  try {
    const response = await reservationService.getOverview();
    overview.value = response.data;
  } catch (error) {
    console.error('Error fetching overview:', error);
    notificationStore.showNotification('Failed to load reservation overview', 'error');
  }
};

const fetchReservations = async () => {
  try {
    loading.value = true;
    const params = {
      page: currentPage.value,
      per_page: itemsPerPage.value,
      sort_by: sortBy.value,
      sort_order: sortOrder.value,
    };

    if (searchQuery.value) params.search = searchQuery.value;
    if (statusFilter.value) params.status = statusFilter.value;

    const response = await reservationService.getReservations(params);
    console.log('API Response:', response);
    console.log('Reservations data:', response.data);
    reservations.value = response.data.data;
    totalPages.value = response.data.last_page;
    totalItems.value = response.data.total;
    currentPage.value = response.data.current_page;
  } catch (error) {
    console.error('Error fetching reservations:', error);
    notificationStore.showNotification('Failed to load reservations', 'error');
  } finally {
    loading.value = false;
  }
};

// Debounce timer for search
let searchDebounceTimer = null;

// Watch for search query changes with debounce
watch(searchQuery, (newValue) => {
  clearTimeout(searchDebounceTimer);
  
  // If searching by ID (R0001 or just numbers), search immediately
  if (/^R?\d+$/i.test(newValue) || newValue === '') {
    currentPage.value = 1;
    fetchReservations();
  } else {
    // For text search, debounce to avoid too many API calls
    searchDebounceTimer = setTimeout(() => {
      currentPage.value = 1;
      fetchReservations();
    }, 300); // Reduced from 500ms to 300ms
  }
});

// Watch for status filter changes (immediate)
watch(statusFilter, () => {
  currentPage.value = 1;
  fetchReservations();
});

// Methods
const handleSort = (key) => {
  if (sortBy.value === key) {
    // Toggle sort order if clicking same column
    sortOrder.value = sortOrder.value === 'asc' ? 'desc' : 'asc';
  } else {
    // New column, default to ascending
    sortBy.value = key;
    sortOrder.value = 'asc';
  }
  // Fetch with new sort
  fetchReservations();
};

const handleView = (id) => {
  router.push(`/admin/reservation/view/${id}`);
};

const handleEdit = (id) => {
  // Navigate to edit page with correct admin path
  router.push(`/admin/reservation/edit/${id}`);
};

const handleDelete = (id) => {
  reservationToDelete.value = id;
  showDeleteDialog.value = true;
};

const confirmDelete = async () => {
  try {
    await reservationService.deleteReservation(reservationToDelete.value);
    notificationStore.showNotification('Reservation deleted successfully', 'success');
    showDeleteDialog.value = false;
    reservationToDelete.value = null;
    fetchReservations();
    fetchOverview();
  } catch (error) {
    console.error('Error deleting reservation:', error);
    notificationStore.showNotification(
      error.response?.data?.message || 'Failed to delete reservation',
      'error'
    );
    showDeleteDialog.value = false;
  }
};

const cancelDelete = () => {
  showDeleteDialog.value = false;
  reservationToDelete.value = null;
};

const handlePageChange = (page) => {
  currentPage.value = page;
  fetchReservations();
};

// Load data on mount
onMounted(() => {
  fetchOverview();
  fetchReservations();
  
  // Check for success message from router state
  if (history.state && history.state.successMessage) {
    notificationStore.showNotification(history.state.successMessage, 'success');
    // Clear the state to prevent showing again on refresh
    window.history.replaceState({}, document.title);
  }
});
</script>