<template>


  <!-- 1. Summary Cards Section -->
  <!-- Grid Layout: 1 col on mobile, 2 on tablet, 4 on desktop -->
  <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6  mb-7">

    <!-- Card 1: Total Members (Standard Card) -->
    <SummaryCard title="Total Tier Members" :value="stats.total_members" icon-name="userGroup" color="blue"
      subtitle="Currently Active" />

    <!-- Card 2: Recent Upgrades (Standard Card) -->
    <SummaryCard title="New Upgrades" :value="stats.recent_activity" icon-name="trendingUp" color="green"
      subtitle="This Month" />

    <!-- Card 3: Tier Distribution (Custom Card) -->
    <div class="col-span-2">
      <TierDistributionCard :distribution="stats.distribution" />
    </div>

  </div>

  <div class="bg-white rounded-lg shadow-md">
    <!-- Header Controls -->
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
          <input v-model="searchQuery" type="text" placeholder="Search by Member Name or ID..."
            class="w-full md:w-80 pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-600 focus:border-transparent">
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
        <span class="text-gray-600">Loading history...</span>
      </div>
    </div>

    <!-- List Component -->
    <MembershipList v-else :headers="headers" :items="tierRecords" :is-history="true" :show-actions="false"
      :currentPage="tierRecordsPagination.currentPage" :itemsPerPage="tierRecordsPagination.perPage"
      :totalItems="tierRecordsPagination.totalItems" :sortBy="sortBy" :sortOrder="sortOrder" @sort="handleSort"
      @page-change="handlePageChange" />
  </div>
</template>

<script setup>
import { ref, onMounted, watch } from 'vue';
import { useMembershipStore } from '@/stores/membership';
import { storeToRefs } from 'pinia';
import { debounce } from 'lodash';
import MembershipList from '@/components/Membership/MembershipList.vue';

import api from '@/services/api';
import SummaryCard from '@/components/shared/SummaryCard.vue';
import TierDistributionCard from '@/components/shared/TierDistributionCard.vue'; 

const membershipStore = useMembershipStore();
const { tierRecords, tierRecordsPagination, isLoading } = storeToRefs(membershipStore);

const stats = ref({
  total_members: 0,
  recent_activity: 0,
  distribution: {} // Default empty object
});

const searchQuery = ref('');

const sortBy = ref('id'); // Default sort column
const sortOrder = ref('desc');    // Default sort direction

const headers = [
  { key: 'id', label: 'Record ID' },
  { key: 'tier_name', label: 'Tier Name' },
  { key: 'member_id', label: 'Member ID' },
  { key: 'username', label: 'Username' },
  { key: 'start_date', label: 'Start Date' },
  { key: 'end_date', label: 'End Date' }
];

const fetchStats = async () => {
  try {
    // Call the API we created in the backend step
    const res = await api.get('/membership-tier-records/stats');
    stats.value = res.data;
  } catch (e) {
    console.error('Failed to fetch tier stats:', e);
  }
};

const fetchData = () => {
  membershipStore.fetchTierRecords({
    page: tierRecordsPagination.value.currentPage,
    perPage: 10,
    search: searchQuery.value,
    sortBy: sortBy.value,
    sortDirection: sortOrder.value
  });

};

onMounted(() => {
  fetchStats();
  fetchData();
});

watch(searchQuery, debounce(() => {
  tierRecordsPagination.value.currentPage = 1;
  fetchData();
}, 300));

const handleSort = (key) => {
  if (sortBy.value === key) {
    // Toggle direction if clicking same header
    sortOrder.value = sortOrder.value === 'asc' ? 'desc' : 'asc';
  } else {
    // Reset to asc if clicking new header
    sortBy.value = key;
    sortOrder.value = 'asc';
  }
  // Re-fetch data with new sort
  fetchData();
};

const handlePageChange = (page) => {
  if (page > 0 && page <= tierRecordsPagination.value.totalPages) {
    tierRecordsPagination.value.currentPage = page;
    fetchData();
  }
};
</script>