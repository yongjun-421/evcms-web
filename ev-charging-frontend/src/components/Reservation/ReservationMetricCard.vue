<script setup>
defineProps({
  title: {
    type: String,
    required: true
  },
  value: {
    type: [String, Number],
    required: true
  },
  trend: {
    type: String,
    default: ''
  },
  trendDirection: {
    type: String,
    default: ''
  },
  color: {
    type: String,
    default: 'blue'
  },
  icon: {
    type: String,
    default: 'chart'
  }
});
</script>

<template>
  <div class="bg-white rounded-lg shadow-md p-6 relative">
    <div class="flex justify-between items-start">
      <div class="flex-1">
        <h3 class="text-sm font-medium text-gray-600">{{ title }}</h3>
        <p class="text-3xl font-bold text-gray-900 mt-2">{{ typeof value === 'number' ? value.toLocaleString() : value }}</p>
      </div>
      <!-- Icon Badge -->
      <div 
        :class="[
          'w-12 h-12 rounded-lg flex items-center justify-center',
          title === 'Completed' ? 'bg-green-100' :
          color === 'green' ? 'bg-green-100' :
          color === 'blue' ? 'bg-blue-100' :
          color === 'red' ? 'bg-red-100' :
          'bg-gray-100'
        ]"
      >
        <!-- Check Icon for Completed -->
        <svg 
          v-if="title === 'Completed'" 
          class="w-6 h-6 text-green-600" 
          fill="none" 
          stroke="currentColor" 
          viewBox="0 0 24 24"
        >
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        <!-- Clock Icon for Upcoming -->
        <svg 
          v-else-if="color === 'blue'" 
          class="w-6 h-6 text-blue-600" 
          fill="none" 
          stroke="currentColor" 
          viewBox="0 0 24 24"
        >
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        <!-- X Icon for Cancelled -->
        <svg 
          v-else-if="color === 'red'" 
          class="w-6 h-6 text-red-600" 
          fill="none" 
          stroke="currentColor" 
          viewBox="0 0 24 24"
        >
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        <!-- Calendar Icon for Total (default green) -->
        <svg 
          v-else
          class="w-6 h-6 text-green-600" 
          fill="none" 
          stroke="currentColor" 
          viewBox="0 0 24 24"
        >
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
        </svg>
      </div>
    </div>
  </div>
</template> 