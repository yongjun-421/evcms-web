<template>
  <!-- 1. Summary Cards -->
  <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-7">
    <SummaryCard title="Total Claims" :value="stats.total_claims" icon-name="userGroup" color="blue"
      subtitle="Vouchers Issued" />
    <SummaryCard title="Redeemed" :value="stats.redeemed_count" icon-name="ticket" color="green"
      subtitle="Successfully Used" />
    <SummaryCard title="Conversion Rate" :value="stats.conversion_rate" suffix="%" icon-name="trendingUp" color="purple"
      subtitle="Usage Efficiency" />
    <SummaryCard title="Total Discount Cost" :value="stats.total_cost" icon-name="banknotes" color="orange"
      subtitle="Redemption Value" />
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
          <input v-model="searchQuery" type="text" placeholder="Search Member or Code..."
            class="w-full md:w-64 pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-600 focus:border-transparent">
        </div>

        <!-- Filter -->
        <div class="flex items-center gap-3">
          <label class="text-sm font-medium text-gray-700">Filter by:</label>
          <CustomDropdown v-model="statusFilter" :options="statusOptions" size="sm" width="auto" />
        </div>
      </div>
    </div>

    <!-- Loading -->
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

    <!-- List -->
    <PromotionList v-else :headers="headers" :items="claims" :is-history="true" :show-actions="true"
      :currentPage="claimsPagination.currentPage" :itemsPerPage="claimsPagination.perPage"
      :totalItems="claimsPagination.totalItems" :sortBy="sortBy" :sortOrder="sortOrder" @view="handleView"
      @sort="handleSort" @page-change="handlePageChange" />
  </div>
</template>

<script setup>
import { ref, onMounted, watch } from 'vue';
import { useRouter } from 'vue-router';
import { usePromotionStore } from '@/stores/promotion';
import { storeToRefs } from 'pinia';
import { debounce }from 'lodash';
import PromotionList from '@/components/Promotion/PromotionList.vue';
import CustomDropdown from '@/components/Shared/CustomDropdown.vue';
import SummaryCard from '@/components/shared/SummaryCard.vue';
import api from '@/services/api';

const router = useRouter();
const store = usePromotionStore();
const { claims, claimsPagination, isLoading } = storeToRefs(store);

// State
const searchQuery = ref('');
const statusFilter = ref('');
const sortBy = ref('id');
const sortOrder = ref('desc');

const stats = ref({ total_claims: 0, redeemed_count: 0, conversion_rate: 0, total_cost: 0 });

// Options
const statusOptions = [
  { value: '', label: 'All Status' },
  { value: 'claimed', label: 'Claimed' },
  { value: 'redeemed', label: 'Redeemed' },
  { value: 'expired', label: 'Expired' },
];

// Headers (Matches VoucherClaimResource keys)
const headers = [
  { key: 'id', label: 'Claim ID' },
  { key: 'member_name', label: 'Member', sortable: true }, // Sorts by member_name in backend
  { key: 'voucher_title', label: 'Voucher Name', sortable: true },
  { key: 'voucher_code', label: 'Code' },
  { key: 'claim_date', label: 'Claim Date' },
  { key: 'redeemed_date', label: 'Redeem Date' },
  { key: 'status', label: 'Status' },
];

// Fetch Logic
const fetchStats = async () => {
  try { const res = await api.get('/promotions/voucher-claims/stats'); stats.value = res.data; }
  catch (e) { console.error(e); }
};

const fetchClaims = () => {
  store.fetchClaims({
    page: claimsPagination.value.currentPage,
    perPage: 10,
    search: searchQuery.value,
    status: statusFilter.value,
    sortBy: sortBy.value,
    sortDirection: sortOrder.value
  });
};

onMounted(() => {
  fetchStats();
  fetchClaims();
});

watch([searchQuery, statusFilter, sortBy, sortOrder], debounce(() => {
  if (claimsPagination.value.currentPage !== 1) claimsPagination.value.currentPage = 1;
  fetchClaims();
}, 300));

// Actions
const handleSort = (key) => {
  if (sortBy.value === key) sortOrder.value = sortOrder.value === 'asc' ? 'desc' : 'asc';
  else { sortBy.value = key; sortOrder.value = 'asc'; }
};

const handlePageChange = (p) => {
  claimsPagination.value.currentPage = p;
  fetchClaims();
};

const handleView = (item) => {
  router.push({ name: 'admin-view-claim', params: { id: item.claim_id } });
};
</script>