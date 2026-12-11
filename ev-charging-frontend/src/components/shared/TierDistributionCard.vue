<template>
  <!-- A special card that spans height to fit content -->
  <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-100 h-full flex flex-col justify-center">

    <!-- Header -->
    <div class="flex justify-between items-center mb-5">
      <div>
        <p class="text-sm font-medium text-gray-500 uppercase tracking-wider">Current Distribution</p>
        <!-- Calculate total users dynamically -->
        <h3 class="mt-1 text-2xl font-bold text-gray-900">
          {{ totalUsers }} <span class="text-sm font-normal text-gray-400">Total Members</span>
        </h3>
      </div>
      <!-- Chart Icon -->
      <div class="p-2 bg-indigo-50 rounded-lg">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-indigo-600" fill="none" viewBox="0 0 24 24"
          stroke-width="1.5" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6a7.5 7.5 0 1 0 7.5 7.5h-7.5V6Z" />
          <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 10.5H21A7.5 7.5 0 0 0 13.5 3v7.5Z" />
        </svg>
      </div>
    </div>

    <!-- The Micro Charts List -->
    <div class="space-y-4">
      <!-- Loop through each tier in the distribution object -->
      <div v-for="(count, tierName) in distribution" :key="tierName" class="group">

        <!-- Label Row -->
        <div class="flex justify-between text-xs mb-1.5">
          <span class="font-semibold text-gray-700">{{ tierName }}</span>
          <span class="text-gray-500 font-medium">{{ count }} ({{ calculatePercentage(count) }}%)</span>
        </div>

        <!-- Progress Bar Track -->
        <div class="w-full bg-gray-100 rounded-full h-2.5 overflow-hidden">
          <!-- Actual Progress Bar with dynamic width and color -->
          <div class="h-full rounded-full transition-all duration-1000 ease-out" :class="getBarColor(tierName)"
            :style="{ width: calculatePercentage(count) + '%' }"></div>
        </div>
      </div>

      <!-- Empty State -->
      <div v-if="Object.keys(distribution).length === 0" class="text-center text-sm text-gray-400 py-2">
        No distribution data available.
      </div>
    </div>

  </div>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
  // Expected format: { 'Gold': 10, 'Silver': 50, 'Bronze': 100 }
  distribution: {
    type: Object,
    default: () => ({})
  }
});

// 1. Compute Total Users
const totalUsers = computed(() => {
  return Object.values(props.distribution).reduce((sum, count) => sum + count, 0);
});

// 2. Calculate Percentage Helper
const calculatePercentage = (count) => {
  if (totalUsers.value === 0) return 0;
  return Math.round((count / totalUsers.value) * 100);
};

// 3. Dynamic Color Helper
const getBarColor = (name) => {
  const n = name.toLowerCase();
  if (n.includes('gold')) return 'bg-yellow-400';
  if (n.includes('silver')) return 'bg-gray-400';
  if (n.includes('bronze')) return 'bg-orange-400'; // or 'bg-amber-600'
  if (n.includes('platinum')) return 'bg-slate-800';
  return 'bg-indigo-500'; // Fallback color
};
</script>