<template>
  <div class="bg-white rounded-lg shadow-md">
    <!-- Table Header Controls (Search, Filter, Add Button) -->
    <div class="p-6 border-b border-gray-200">
      <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">

        <!-- Search -->
        <div class="relative w-full md:w-auto">
          <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
            <svg class="h-5 w-5 text-gray-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
              stroke-width="1.5" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round"
                d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
            </svg>
          </div>
          <input v-model="searchQuery" type="text" placeholder="Search Plans..."
            class="w-full md:w-64 pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-600 focus:border-transparent">
        </div>

        <!-- Actions -->
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 w-full md:w-auto">
          <label class="text-sm font-medium text-gray-700 flex-shrink-0">Filter by:</label>
          <CustomDropdown v-model="statusFilter" :options="statusFilterOptions" size="sm" width="auto" />

          <div class="flex items-center justify-end space-x-3">
            <button @click="handleBatchDelete" :disabled="selectedItems.length === 0"
              class="flex items-center justify-center space-x-2 px-4 py-2 text-sm font-semibold text-white bg-red-500 rounded-lg shadow-md hover:bg-red-600 focus:outline-none disabled:bg-gray-400 disabled:cursor-not-allowed">
              <!-- Trash Icon -->
              <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round"
                  d="M19 7l-.867 12.142A2 2 0 0 1 16.138 21H7.862a2 2 0 0 1-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v3M4 7h16" />
              </svg>
              <span>Delete ({{ selectedItems.length }})</span>
            </button>
            <button @click="handleAddItem"
              class="flex items-center justify-center space-x-2 px-4 py-2 text-sm font-semibold text-white bg-green-500 rounded-lg shadow-md hover:bg-green-600 focus:outline-none flex-shrink-0">
              <!-- Plus Icon -->
              <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round"
                  d="M12 9v3m0 0v3m0-3h3m-3 0H9m12 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
              </svg>
              <span>Add Plan</span>
            </button>
          </div>
        </div>
      </div>
    </div>

    <div v-if="isLoading" class="p-8 text-center">
      <div class="inline-flex items-center">
        <svg class="animate-spin -ml-1 mr-3 h-5 w-5 text-green-500" xmlns="http://www.w3.org/2000/svg" fill="none"
          viewBox="0 0 24 24">
          <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
          <path class="opacity-75" fill="currentColor"
            d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
          </path>
        </svg>
        <span class="text-gray-600">Loading plans...</span>
      </div>
    </div>

    <MembershipList v-else :headers="planHeaders" :items="plans" :is-history="false" :show-actions="true"
      :currentPage="plansPagination.currentPage" :itemsPerPage="plansPagination.perPage"
      :totalItems="plansPagination.totalItems" :sortBy="sortBy" :sortOrder="sortOrder"
      v-model:selectedItems="selectedItems" @edit="handleEdit" @delete="handleDelete" @sort="handleSort"
      @page-change="handlePageChange" />
  </div>
</template>

<script setup>
import { ref, watch, onMounted } from 'vue';
import { useRouter } from 'vue-router';

// Pinia state management imports.
import { useMembershipStore } from '@/stores/membership';
import { storeToRefs } from 'pinia';

// Utility imports.
import { debounce } from 'lodash';

// Component imports.
import MembershipList from '@/components/Membership/MembershipList.vue';
import CustomDropdown from '@/components/Shared/CustomDropdown.vue';

/**
 * --- Store and Router Initialization ---
 */

// Initialize the Vue Router instance for programmatic navigation.
const router = useRouter();

// Initialize the Pinia membership store.
const membershipStore = useMembershipStore();

// Destructure reactive state properties from the store using storeToRefs.
// This ensures reactivity is maintained for 'plans', 'plansPagination', and 'isLoading'.
const { plans, plansPagination, isLoading } = storeToRefs(membershipStore);

/**
 * --- Local State Definitions ---
 */

// Reactive state for the user's search input.
const searchQuery = ref('');

// Reactive state for the selected status filter (e.g., 'active', 'inactive').
const statusFilter = ref('');

// Reactive state for the column key used for sorting. Defaults to 'id'.
const sortBy = ref('id');

// Reactive state for the sort direction. Defaults to 'asc' (ascending).
const sortOrder = ref('asc');

// Reactive state to store the IDs of selected items for batch operations.
const selectedItems = ref([]);

/**
 * --- Data and Configuration ---
 */

// Array defining options for the status filter dropdown.
const statusFilterOptions = [
  { value: '', label: 'All Status' },
  { value: 'active', label: 'Active' },
  { value: 'inactive', label: 'Inactive' }
];

// Array defining table headers, including the key used for data binding and sorting.
const planHeaders = [
  { key: 'id', label: 'Plan ID' },
  { key: 'name', label: 'Plan Name' },
  { key: 'duration_in_days', label: 'Duration' },
  { key: 'point_rate', label: 'Point Rate' },
  { key: 'extra_discount', label: 'Extra Discount (%)' },
  { key: 'price', label: 'Price' },
  { key: 'description', label: 'Description' },
  { key: 'status', label: 'Status' }
];

/**
 * --- Core Data Fetching Logic ---
 */

/**
 * Constructs the parameters object from the current component state (filters, sorting, pagination)
 * and calls the store action to fetch the plans.
 * @returns {void}
 */
const fetchData = () => {
  const params = {
    // Current page from pagination state.
    page: plansPagination.value.currentPage,
    // Fixed items per page for the list.
    perPage: 10,
    // Current search term.
    search: searchQuery.value,
    // Current status filter value.
    status: statusFilter.value,
    // Current sorting column key.
    sortBy: sortBy.value,
    // Current sort direction ('asc' or 'desc').
    sortDirection: sortOrder.value,
  };
  // Execute the store action to fetch the data.
  membershipStore.fetchPlans(params);
};

/**
 * --- Lifecycle Hooks ---
 */

// Hook executed after the component is mounted to the DOM.
// Initiates the first data fetch to populate the list.
onMounted(() => {
  fetchData();
});

/**
 * --- Watchers ---
 */

watch([searchQuery, statusFilter, sortBy, sortOrder], debounce(() => {
  if (plansPagination.value.currentPage !== 1) {
    // Logic to reset page to 1 on filter/sort change can be implemented here 
    // to ensure results are displayed from the start.
  }
  // Re-fetch data with the new filter/sort parameters.
  fetchData();
}, 300));

/**
 * --- Event Handlers ---
 */

/**
 * Handles the table header click event for sorting. Toggles sort order if the same column is clicked,
 * or resets to 'asc' if a new column is selected.
 * @param {string} key - The data key of the column to sort by.
 * @returns {void}
 */
const handleSort = (key) => {
  if (sortBy.value === key) {
    // Toggle between 'asc' and 'desc' if the same column is clicked.
    sortOrder.value = sortOrder.value === 'asc' ? 'desc' : 'asc';
  } else {
    // Set new sort key and reset order to 'asc'.
    sortBy.value = key;
    sortOrder.value = 'asc';
  }
};

/**
 * Handles the pagination change event.
 * @param {number} page - The new page number requested.
 * @returns {void}
 */
const handlePageChange = (page) => {
  // Validate the requested page number against total pages.
  if (page > 0 && page <= plansPagination.value.totalPages) {
    const params = {
      // Use the requested page number.
      page: page,
      perPage: 10,
      search: searchQuery.value,
      status: statusFilter.value,
      sortBy: sortBy.value,
      sortDirection: sortOrder.value,
    };
    membershipStore.fetchPlans(params);
  }
};

/**
 * Navigates the user to the "Add Plan" route.
 * @returns {void}
 */
const handleAddItem = () => {
  router.push({ name: 'admin-add-plan' });
};

/**
 * Navigates the user to the "Edit Plan" route, including the plan ID as a route parameter.
 * @param {object} item - The plan object to be edited.
 * @returns {void}
 */
const handleEdit = (item) => {
  console.log('Clicking Edit for ID:', item.id); 
  router.push({ name: 'admin-edit-plan', params: { id: item.id } });
};

/**
 * Handles the deletion of a single plan after a user confirmation.
 * @param {object} item - The plan object to be deleted.
 * @returns {void}
 */
const handleDelete = (item) => {
  if (confirm(`Are you sure you want to delete plan "${item.name}"?`)) {
    // Call the store action to delete the specific plan.
    membershipStore.deletePlan(item.id);
  }
};

/**
 * Handles the deletion of multiple selected plans after user confirmation.
 * @returns {void}
 */
const handleBatchDelete = () => {
  // Prevent execution if no items are selected.
  if (selectedItems.value.length === 0) return;

  if (confirm(`Delete ${selectedItems.value.length} plans?`)) {
    // Call the store action for bulk deletion.
    membershipStore.bulkDeletePlans(selectedItems.value)
      .then(() => {
        // Clear the selected items array upon successful deletion.
        selectedItems.value = [];
      });
  }
};
</script>