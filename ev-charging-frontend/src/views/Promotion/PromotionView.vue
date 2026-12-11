<template>
  <div>
    <!-- Header -->
    <header class="mb-8">
      <h1 class="text-3xl font-bold text-gray-900">
        Promotion Management
      </h1>
    </header>

    <!-- Tabs Navigation -->
    <MembershipTabs :tabs="allTabs" v-model:activeTab="activeTab" class="mb-8" />

    <!-- Dynamic Component Rendering -->
    <div class="min-h-[400px]">
      <component v-if="activeTabComponent" :is="activeTabComponent" />

      <!-- Fallback State: Shown when the tab component is null (not yet implemented) -->
      <div v-else
        class="flex flex-col items-center justify-center h-64 bg-gray-50 rounded-lg border-2 border-dashed border-gray-300 text-gray-500">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10 mb-2 text-gray-400" fill="none" viewBox="0 0 24 24"
          stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
            d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
        </svg>
        <p class="text-lg font-medium">Coming Soon</p>
        <p class="text-sm">The {{ activeTab }} module is under development.</p>
      </div>
    </div>

  </div>
</template>

<script setup>
import { ref, computed, markRaw, onMounted, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import MembershipTabs from '@/components/Membership/MembershipTabs.vue';

// --- Import Tab Components ---
import VouchersTab from '@/components/Promotion/VouchersTab.vue';
import TemplatesTab from '@/components/Promotion/TemplatesTab.vue';
import ProgramsTab from '@/components/Promotion/ProgramsTab.vue';
import ClaimHistoryTab from '@/components/Promotion/ClaimHistoryTab.vue';
import ProgramTrackerTab from '@/components/Promotion/ProgramTrackerTab.vue';

// --- Core Hooks ---
const route = useRoute();
const router = useRouter();

// --- Tabs Configuration ---
const allTabs = [
  { name: 'Template', component: markRaw(TemplatesTab) },
  { name: 'Voucher', component: markRaw(VouchersTab) },
  { name: 'Claim History', component: markRaw(ClaimHistoryTab) },
  { name: 'Program', component: markRaw(ProgramsTab) },
  { name: 'Program Tracker', component: markRaw(ProgramTrackerTab) }
];

// --- State ---
const activeTab = ref('Template'); // Default selection

// --- Computed Properties ---
const activeTabComponent = computed(() => {
  const currentTab = allTabs.find(tab => tab.name === activeTab.value);
  return currentTab ? currentTab.component : null;
});

// --- Lifecycle & Watchers ---

/**
 * Syncs the active tab with the URL query parameter on load.
 */
onMounted(() => {
  const tabQuery = route.query.tab;
  if (tabQuery && allTabs.some(t => t.name === tabQuery)) {
    activeTab.value = tabQuery;
  }
});

/**
 * Updates the URL query parameter whenever the active tab changes.
 * This allows for bookmarking specific tabs and using the browser back button.
 */
watch(activeTab, (newTab) => {
  router.replace({ query: { ...route.query, tab: newTab } });
});
</script>