<template>

  <!-- 1. Summary Cards Section -->
  <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-7">
    <SummaryCard title="Total Revenue (RM)" :value="stats.total_revenue" icon-name="banknotes" color="green"
      subtitle="Lifetime Earnings" />
    <SummaryCard title="Active Plans" :value="stats.active_subscriptions" icon-name="userGroup" color="blue"
      subtitle="Current Subscribers" />
    <SummaryCard title="New Today" :value="stats.new_today" icon-name="trendingUp" color="purple"
      subtitle="Growth Momentum" />
    <SummaryCard title="Expiring Soon" :value="stats.expiring_soon" icon-name="clock" color="red" subtitle="Next 7 Days"
      subtitleColor="text-red-500" />
  </div>

  <div class="bg-white rounded-lg shadow-md">
    <div class="p-6 border-b border-gray-200">
      <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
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

    <MembershipList v-else :headers="headers" :items="planRecords" :is-history="true" :show-actions="true"
      :currentPage="planRecordsPagination.currentPage" :itemsPerPage="planRecordsPagination.perPage"
      :totalItems="planRecordsPagination.totalItems" :sortBy="sortBy" :sortOrder="sortOrder" @view="handleView"
      @sort="handleSort" @page-change="handlePageChange" />
  </div>
</template>

<script setup>
import { ref, onMounted, watch } from 'vue';
import { useRouter } from 'vue-router';
import { useMembershipStore } from '@/stores/membership';
import { storeToRefs } from 'pinia';
import { debounce } from 'lodash';
import MembershipList from '@/components/Membership/MembershipList.vue';
import SummaryCard from '@/components/shared/SummaryCard.vue';
import api from '@/services/api';

const stats = ref({
  total_revenue: 0,
  active_subscriptions: 0,
  new_today: 0,
  expiring_soon: 0
});

// Fetch Stats
const fetchStats = async () => {
  try {
    const res = await api.get('/membership-plan-records/stats');
    stats.value = res.data;
  } catch (e) {
    console.error(e);
  }
};

const router = useRouter();
const membershipStore = useMembershipStore();
const { planRecords, planRecordsPagination, isLoading } = storeToRefs(membershipStore);

const searchQuery = ref('');

const sortBy = ref('id'); // Default sort column
const sortOrder = ref('desc');    // Default sort direction

const headers = [
  { key: 'id', label: 'Record ID' },
  { key: 'plan_name', label: 'Plan Name' },
  { key: 'member_id', label: 'Member ID' },
  { key: 'username', label: 'Username' },
  { key: 'price_paid', label: 'Price Paid' },
  { key: 'start_date', label: 'Start Date' },
  { key: 'end_date', label: 'End Date' }
];

const fetchData = () => {
  membershipStore.fetchPlanRecords({
    page: planRecordsPagination.value.currentPage,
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
  planRecordsPagination.value.currentPage = 1;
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
  if (page > 0 && page <= planRecordsPagination.value.totalPages) {
    planRecordsPagination.value.currentPage = page;
    fetchData();
  }
};

const handleView = (item) => {
  // Navigate to the detailed view page
  router.push({ name: 'admin-view-plan-history', params: { id: item.id } });
};
</script>