<template>
  <div>
    <!-- Header -->
    <header class="mb-8">
      <h1 class="text-3xl font-bold text-gray-900">
        User Management
      </h1>
    </header>

    <!-- Tabs Navigation (Reuse MembershipTabs component) -->
    <MembershipTabs :tabs="visibleTabs" v-model:activeTab="activeTab" class="mb-8" />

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
import { useRoute, useRouter } from 'vue-router';
import { useAuthStore } from '@/stores/auth';
import MembershipTabs from '@/components/Membership/MembershipTabs.vue'; 
import AdminsTab from '@/components/User/AdminsTab.vue';
import MembersTab from '@/components/User/MembersTab.vue';

const route = useRoute();
const router = useRouter();
const authStore = useAuthStore();

// --- Tabs Configuration ---
const allTabs = [
  { name: 'Member', component: markRaw(MembersTab) },
  { name: 'Admin', component: markRaw(AdminsTab) },
];// Default tab

const visibleTabs = computed(() => {
  const userRole = authStore.admin?.role;

  return allTabs.filter(tab => {
    if (tab.name === 'Admin') {
      // Only allow access if role is root or super_admin
      return ['root', 'super_admin'].includes(userRole);
    }
    return true;
  });
});

const activeTab = ref('Member');

// Use visibleTabs instead of allTabs for component lookup
const activeTabComponent = computed(() => {
  const currentTab = visibleTabs.value.find(tab => tab.name === activeTab.value);
  return currentTab ? currentTab.component : null;
});

onMounted(() => {
  const tabQuery = route.query.tab;
  // Check against visibleTabs to ensure don't navigate to a forbidden tab via URL
  if (tabQuery && visibleTabs.value.some(t => t.name === tabQuery)) {
    activeTab.value = tabQuery;
  }
});

watch(activeTab, (newTab) => {
  router.replace({ query: { ...route.query, tab: newTab } });
});
</script>