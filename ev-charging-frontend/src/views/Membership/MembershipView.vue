<template>
  <div>
    <!-- Header -->
    <header class="mb-8">
      <h1 class="text-3xl font-bold text-gray-900">
        Membership Management
      </h1>
    </header>

    <!-- Tabs Navigation -->
    <MembershipTabs :tabs="allTabs" v-model:activeTab="activeTab" class="mb-8" />

    <!-- Dynamic Component Rendering -->
    <div class="min-h-[400px]">
      <component v-if="activeTabComponent" :is="activeTabComponent"></component>
      <div v-else
        class="flex flex-col items-center justify-center h-64 bg-gray-50 rounded-lg border-2 border-dashed border-gray-300 text-gray-500">
        <p class="text-lg font-medium">Coming Soon</p>
        <p class="text-sm">The {{ activeTab }} module is under development.</p>
      </div>
    </div>

  </div>
</template>

<script setup>
import { ref, computed, markRaw, onMounted, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router'; // Import router hooks
import MembershipTabs from '@/components/Membership/MembershipTabs.vue';
import PlansTab from '@/components/Membership/PlansTab.vue';
import TiersTab from '@/components/Membership/TiersTab.vue';
import TierHistoryTab from '@/components/Membership/TierHistoryTab.vue';
import PlanHistoryTab from '@/components/Membership/PlanHistoryTab.vue';

const route = useRoute();
const router = useRouter();

// --- TABS CONFIGURATION ---
const allTabs = [
  { name: 'Tiers', component: markRaw(TiersTab) },
  { name: 'Plans', component: markRaw(PlansTab) }, // Placeholder for now
  { name: 'Tier History', component: markRaw(TierHistoryTab) },
  { name: 'Plan History', component: markRaw(PlanHistoryTab) },
];

// --- STATE ---
const activeTab = ref('Tiers');

// --- COMPUTED ---
// Finds the component based on the activeTab string
const activeTabComponent = computed(() => {
  const currentTab = allTabs.find(tab => tab.name === activeTab.value);
  return currentTab ? currentTab.component : null;
});

// --- LIFECYCLE & WATCHERS ---

onMounted(() => {
  const tabQuery = route.query.tab;
  if (tabQuery && allTabs.some(t => t.name === tabQuery)) {
    activeTab.value = tabQuery;
  }
});

watch(activeTab, (newTab) => {
  router.replace({ query: { ...route.query, tab: newTab } });
});
</script>