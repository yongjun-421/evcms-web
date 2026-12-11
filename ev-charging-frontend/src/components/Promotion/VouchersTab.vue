<template>
  <div class="bg-white rounded-lg shadow-md">
    <!-- Header Controls (Search, Filter, Actions) -->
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
          <input v-model="searchQuery" type="text" placeholder="Search Title or Code..."
            class="w-full md:w-64 pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-600 focus:border-transparent">
        </div>

        <!-- Filters and Actions -->
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 w-full md:w-auto">
          <label class="text-sm font-medium text-gray-700 flex-shrink-0">Filter by:</label>
          <!-- Status Filter -->
          <CustomDropdown v-model="claimTypeFilter" :options="claimTypeOptions" size="sm" width="auto" />
          <CustomDropdown v-model="statusFilter" :options="statusOptions" size="sm" width="auto" />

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
              class="flex items-center justify-center space-x-2 px-4 py-2 text-sm font-semibold text-white bg-green-500 rounded-lg shadow-md hover:bg-green-600 focus:outline-none flex-shrink-0">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round"
                  d="M12 9v3m0 0v3m0-3h3m-3 0H9m12 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
              </svg>
              <span>Add Voucher</span>
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Loading State -->
    <div v-if="isLoading" class="p-8 text-center">
      <div class="inline-flex items-center">
        <svg class="animate-spin -ml-1 mr-3 h-5 w-5 text-green-500" xmlns="http://www.w3.org/2000/svg" fill="none"
          viewBox="0 0 24 24">
          <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
          <path class="opacity-75" fill="currentColor"
            d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
          </path>
        </svg>
        <span class="text-gray-600">Loading vouchers...</span>
      </div>
    </div>

    <!-- Promotion List Component (Reused) -->
    <PromotionList v-else :headers="headers" :items="vouchers" :is-history="false"
      :currentPage="voucherPagination.currentPage" :itemsPerPage="voucherPagination.perPage"
      :totalItems="voucherPagination.totalItems" :sortBy="sortBy" :sortOrder="sortOrder"
      v-model:selectedItems="selectedItems" @edit="handleEdit" @delete="handleDelete" @sort="handleSort"
      @page-change="handlePageChange" />
  </div>
</template>

<script setup>
import { ref, onMounted, watch } from 'vue';
import { useRouter } from 'vue-router';
import { usePromotionStore } from '@/stores/promotion';
import { storeToRefs } from 'pinia';
import { debounce } from 'lodash';
import PromotionList from '@/components/Promotion/PromotionList.vue';
import CustomDropdown from '@/components/Shared/CustomDropdown.vue';

const router = useRouter();
const promotionStore = usePromotionStore();
const { vouchers, voucherPagination, isLoading } = storeToRefs(promotionStore);

// --- Local State ---
const searchQuery = ref('');
const statusFilter = ref('');
const claimTypeFilter = ref('');
const sortBy = ref('created_at'); // Default sort
const sortOrder = ref('desc');
const selectedItems = ref([]);

const statusOptions = [
  { value: '', label: 'All Status' },
  { value: 'active', label: 'Active' },
  { value: 'inactive', label: 'Inactive' },
  { value: 'draft', label: 'Draft' },
  { value: 'expired', label: 'Expired' }
];

const claimTypeOptions = [
  { value: '', label: 'All Types' },
  { value: 'Free Claim', label: 'Free Claim' },
  { value: 'By Points', label: 'By Points' },
  { value: 'Automatic', label: 'Automatic' }
];


// HEADERS: Matching VoucherResource keys
const headers = [
  { key: 'id', label: 'ID' },
  { key: 'name', label: 'Title' },
  { key: 'code', label: 'Voucher Code' },
  { key: 'claim_type', label: 'Type' },
  { key: 'tier_display', label: 'Tier', sortable: false },
  { key: 'plan_display', label: 'Plan', sortable: false }, 
  { key: 'discount', label: 'Discount' }, // Virtual column, handled in PromotionList template
  { key: 'start_date', label: 'Start Date' },
  { key: 'end_date', label: 'Expired Date' },
  { key: 'stock', label: 'Left' },        // Virtual column
  { key: 'status', label: 'Status' }
];

// --- Fetch Logic ---
const fetchVouchers = () => {
  promotionStore.fetchVouchers({
    page: voucherPagination.value.currentPage,
    perPage: 10,
    search: searchQuery.value,
    status: statusFilter.value,
    claim_type: claimTypeFilter.value,
    sortBy: sortBy.value,
    sortDirection: sortOrder.value
  });
};

onMounted(() => {
  fetchVouchers();
});

watch([searchQuery, claimTypeFilter, statusFilter, sortBy, sortOrder], debounce(() => {
  if (voucherPagination.value.currentPage !== 1) {
    voucherPagination.value.currentPage = 1;
  }
  fetchVouchers();
}, 300));

// --- Actions ---
const handleSort = (key) => {
  if (sortBy.value === key) {
    sortOrder.value = sortOrder.value === 'asc' ? 'desc' : 'asc';
  } else {
    sortBy.value = key;
    sortOrder.value = 'asc';
  }
};

const handlePageChange = (page) => {
  if (page > 0 && page <= voucherPagination.value.totalPages) {
    voucherPagination.value.currentPage = page;
    fetchVouchers();
  }
};

const handleAddItem = () => {
  router.push({ name: 'admin-add-voucher' });
};

const handleEdit = (item) => {
  router.push({ name: 'admin-edit-voucher', params: { id: item.id } });
};

const handleDelete = (item) => {
  if (confirm(`Are you sure you want to delete voucher "${item.name}"?`)) {
    promotionStore.deleteVoucher(item.id);
  }
};

const handleBatchDelete = () => {
  if (selectedItems.value.length === 0) return;
  if (confirm(`Delete ${selectedItems.value.length} vouchers?`)) {
    promotionStore.bulkDeleteVouchers(selectedItems.value).then(() => {
      selectedItems.value = [];
    });
  }
};
</script>