<template>
  <div>
    <!-- Header -->
    <header class="mb-8">
      <h1 class="text-3xl font-bold text-gray-900">
        Vehicle Management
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
import { ref, computed, markRaw, onMounted, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import MembershipTabs from '@/components/Membership/MembershipTabs.vue'
import BrandsTab from '@/components/Vehicle/BrandsTab.vue'
import ModelsTab from '@/components/Vehicle/ModelsTab.vue'
import VehiclesTab from '@/components/Vehicle/VehiclesTab.vue'

const route = useRoute()
const router = useRouter()

// Tabs Configuration
const allTabs = [
  { name: 'Brands', component: markRaw(BrandsTab) },
  { name: 'Models', component: markRaw(ModelsTab) },
  { name: 'Vehicles', component: markRaw(VehiclesTab) },
]

// State
const activeTab = ref('Brands')

// Computed
const activeTabComponent = computed(() => {
  const tab = allTabs.find(t => t.name === activeTab.value)
  return tab ? tab.component : null
})

// Watch for route changes to set active tab
onMounted(() => {
  const tabQuery = route.query.tab
  if (tabQuery && allTabs.some(t => t.name === tabQuery)) {
    activeTab.value = tabQuery
  }
})

// Watch activeTab changes to update URL (optional, for bookmarking)
watch(activeTab, (newTab) => {
  router.replace({ query: { ...route.query, tab: newTab } })
})
</script>

