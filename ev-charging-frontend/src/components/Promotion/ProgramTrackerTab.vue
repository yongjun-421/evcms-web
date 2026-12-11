<template>

  <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-7">
    <SummaryCard title="Active Users" :value="stats.active_participants" icon-name="clock" color="yellow"
      subtitle="In Progress" />
    <SummaryCard title="Completed" :value="stats.completed_count" icon-name="bolt" color="green"
      subtitle="Objectives Met" />
    <SummaryCard title="Completion Rate" :value="stats.completion_rate" suffix="%" icon-name="trendingUp" color="purple"
      subtitle="Success Rate" />
    <SummaryCard :title="stats.extra_metric_title" :value="stats.extra_metric_value" icon-name="userGroup" color="blue"
      subtitle="Overview" />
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
          <input v-model="searchQuery" type="text" placeholder="Search Member or Program..."
            class="w-full md:w-64 pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-600 focus:border-transparent">
        </div>

        <!-- Filter -->
        <div class="flex items-center gap-3">
          <label class="text-sm font-medium text-gray-700">Filter by:</label>
          <CustomDropdown v-model="programFilter" :options="programOptions" placeholder="All Programs" size="lg"
            width="w-48" />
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
        <span class="text-gray-600">Loading trackers...</span>
      </div>
    </div>

    <!-- List -->
    <PromotionList v-else :headers="headers" :items="trackers" :is-history="true" :show-actions="true"
      :currentPage="trackersPagination.currentPage" :itemsPerPage="trackersPagination.perPage"
      :totalItems="trackersPagination.totalItems" :sortBy="sortBy" :sortOrder="sortOrder" @view="handleView"
      @sort="handleSort" @page-change="handlePageChange" />
  </div>
</template>

<script setup>
import { ref, onMounted, watch, computed } from 'vue';
import { useRouter } from 'vue-router';
import { usePromotionStore } from '@/stores/promotion';
import { storeToRefs } from 'pinia';
import { debounce } from 'lodash';
import PromotionList from '@/components/Promotion/PromotionList.vue';
import CustomDropdown from '@/components/Shared/CustomDropdown.vue';
import SummaryCard from '@/components/shared/SummaryCard.vue';
import api from '@/services/api';

const router = useRouter();
const store = usePromotionStore();
const { trackers, trackersPagination, isLoading, programs } = storeToRefs(store);

const programFilter = ref(null);
const searchQuery = ref('');
const statusFilter = ref('');
const sortBy = ref('updated_at');
const sortOrder = ref('desc');

const stats = ref({
  active_participants: 0,
  completed_count: 0,
  completion_rate: 0,
  extra_metric_title: 'Top Program', // Default
  extra_metric_value: '-'
});

const programOptions = computed(() => {
  const opts = programs.value.map(p => ({ label: p.name, value: p.id }));
  return [{ label: 'All Programs', value: null }, ...opts];
});

const statusOptions = [
  { value: '', label: 'All Status' },
  { value: 'in_progress', label: 'In Progress' },
  { value: 'completed', label: 'Completed' },
  { value: 'rewarded', label: 'Rewarded' },
];

// Headers (Matches ProgramTrackerResource)
const headers = [
  { key: 'id', label: 'ID' }, // Virtual ID alias from resource
  { key: 'member_name', label: 'Member', sortable: true },
  { key: 'program_name', label: 'Program', sortable: true },
  { key: 'progress_count', label: 'Progress', sortable: true }, // Logic: 2/5
  { key: 'target_count', label: 'Target' },
  { key: 'updated_at', label: 'Last Updated', sortable: true },
  { key: 'status', label: 'Status' },
];

const fetchStats = async () => {
  try {
    const params = {};
    if (programFilter.value) params.program_id = programFilter.value; // Pass ID

    const res = await api.get('/promotions/program-trackers/stats', { params });
    stats.value = res.data;
  }
  catch (e) { console.error(e); }
};


const fetchTrackers = () => {
  store.fetchTrackers({
    page: trackersPagination.value.currentPage,
    perPage: 10,
    search: searchQuery.value,
    status: statusFilter.value,
    program_id: programFilter.value, 
    sortBy: sortBy.value,
    sortDirection: sortOrder.value
  });
};

onMounted(() => {
  store.fetchPrograms({ perPage: 100 });
  fetchStats();
  fetchTrackers();
});

watch(programFilter, () => {
  fetchStats();    // Refresh Cards
  fetchTrackers(); // Refresh List
});

watch([searchQuery, statusFilter, sortBy, sortOrder], debounce(() => {
  if (trackersPagination.value.currentPage !== 1) trackersPagination.value.currentPage = 1;
  fetchTrackers();
}, 300));

const handleSort = (key) => {
  if (sortBy.value === key) sortOrder.value = sortOrder.value === 'asc' ? 'desc' : 'asc';
  else { sortBy.value = key; sortOrder.value = 'asc'; }
};

const handlePageChange = (p) => {
  trackersPagination.value.currentPage = p;
  fetchTrackers();
};

const handleView = (item) => {
  router.push({ name: 'admin-view-tracker', params: { id: item.id } });
};
</script>