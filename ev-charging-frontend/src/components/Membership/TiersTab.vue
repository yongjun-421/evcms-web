<template>
  <div class="bg-white rounded-lg shadow-md">

    <div class="p-6 border-b border-gray-200">
      <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4">

        <!-- Search Input -->
        <!-- Full width on mobile, auto width on large screens -->
        <div class="relative w-full lg:w-auto">
          <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
            <svg class="h-5 w-5 text-gray-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
              stroke-width="1.5" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round"
                d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
            </svg>
          </div>
          <input v-model="searchQuery" type="text" placeholder="Search by Name"
            class="w-full lg:w-64 pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-600 focus:border-transparent">
        </div>

        <!-- Filters and Actions Group -->
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-4 w-full lg:w-auto">

          <!-- Filter Section -->
          <div class="flex items-center gap-2">
            <label class="text-sm font-medium text-gray-700 whitespace-nowrap flex-shrink-0">
              Filter by:
            </label>

            <CustomDropdown v-model="statusFilter" :options="statusFilterOptions" size="sm" width="auto" />

          </div>

          <!-- Action Buttons -->
          <div class="grid grid-cols-1 sm:flex sm:items-center gap-3">

            <!-- Adjust Structure -->
            <button @click="handleAdjustStructure"
              class="flex items-center justify-center space-x-2 px-4 py-2 text-sm font-semibold text-blue-700 bg-blue-50 border border-blue-200 rounded-lg shadow-sm hover:bg-blue-100 hover:border-blue-300 focus:outline-none transition-colors duration-200">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round"
                  d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
              </svg>
              <span class="whitespace-nowrap">Adjust Structure</span>
            </button>

            <!-- Delete Button -->
            <button @click="handleBatchDelete" :disabled="selectedItems.length === 0"
              class="flex items-center justify-center space-x-2 px-4 py-2 text-sm font-semibold text-white bg-red-500 rounded-lg shadow-md hover:bg-red-600 focus:outline-none disabled:bg-gray-400 disabled:cursor-not-allowed">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round"
                  d="M19 7l-.867 12.142A2 2 0 0 1 16.138 21H7.862a2 2 0 0 1-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v3M4 7h16" />
              </svg>
              <span class="whitespace-nowrap">Delete ({{ selectedItems.length }})</span>
            </button>

            <!-- Add Button -->
            <button @click="handleAddItem"
              class="flex items-center justify-center space-x-2 px-4 py-2 text-sm font-semibold text-white bg-green-500 rounded-lg shadow-md hover:bg-green-600 focus:outline-none flex-shrink-0">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round"
                  d="M12 9v3m0 0v3m0-3h3m-3 0H9m12 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
              </svg>
              <span class="whitespace-nowrap">Add Tier</span>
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
        <span class="text-gray-600">Loading tiers...</span>
      </div>
    </div>

    <!-- Table Component -->
    <MembershipList v-else :headers="tierHeaders" :items="tiers" :is-history="false" :show-actions="true"
      :currentPage="pagination.currentPage" :itemsPerPage="pagination.perPage" :totalItems="pagination.totalItems"
      :sortBy="sortBy" :sortOrder="sortOrder" v-model:selectedItems="selectedItems" @edit="handleEdit"
      @delete="handleDelete" @sort="handleSort" @page-change="handlePageChange" />
  </div>
</template>

<script setup>
import { ref, watch, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import { useMembershipStore } from '@/stores/membership';
import { storeToRefs } from 'pinia';
import { debounce } from 'lodash'; 

import MembershipList from '@/components/Membership/MembershipList.vue';
import CustomDropdown from '@/components/Shared/CustomDropdown.vue';

const router = useRouter();
const membershipStore = useMembershipStore();
const { tiers, pagination, isLoading } = storeToRefs(membershipStore);

const searchQuery = ref('');
const statusFilter = ref('');
const sortBy = ref('id');
const sortOrder = ref('asc');
const selectedItems = ref([]);

const statusFilterOptions = [
  { value: '', label: 'All Status' },
  { value: 'active', label: 'Active' },
  { value: 'inactive', label: 'Inactive' }
];

const tierHeaders = [
  { key: 'id', label: 'Tier ID' }, { key: 'name', label: 'Tier Name' },
  { key: 'start_point', label: 'Start Point' }, { key: 'end_point', label: 'End Point' },
  { key: 'discount_rate', label: 'Discount (%)' }, { key: 'description', label: 'Description' },
  { key: 'status', label: 'Status' }
];

const fetchData = () => {
  const params = {
    page: pagination.value.currentPage,
    perPage: 10,
    search: searchQuery.value,
    status: statusFilter.value,
    sortBy: sortBy.value,
    sortDirection: sortOrder.value,
  };
  membershipStore.fetchTiers(params);
};

onMounted(() => {
  fetchData();
});

watch([searchQuery, statusFilter, sortBy, sortOrder], debounce(() => {
  if (pagination.value.currentPage !== 1) {
    pagination.value.currentPage = 1;
  }
  fetchData();
}, 300));

const handleSort = (key) => {
  if (sortBy.value === key) {
    sortOrder.value = sortOrder.value === 'asc' ? 'desc' : 'asc';
  } else {
    sortBy.value = key;
    sortOrder.value = 'asc';
  }
};

const handlePageChange = (page) => {
  if (page > 0 && page <= pagination.value.totalPages) {
    pagination.value.currentPage = page;
    fetchData();
  }
};

const handleAddItem = () => {
  router.push({ name: 'admin-add-tier' });
};

const handleEdit = (item) => {
  router.push({ name: 'admin-edit-tier', params: { id: item.id } });
};

const handleDelete = (item) => {
  if (confirm(`Are you sure you want to delete tier "${item.name}"?`)) {
    membershipStore.deleteTier(item.id);
  }
};


const handleBatchDelete = () => {
  if (selectedItems.value.length === 0) return;

  if (confirm(`Are you sure you want to delete ${selectedItems.value.length} selected tiers?`)) {
    membershipStore.bulkDeleteTiers(selectedItems.value).then(() => {
      selectedItems.value = [];
    });
  }
};

const handleAdjustStructure = () => {
  router.push({ name: 'admin-adjust-tier-ranges' });
};
</script>