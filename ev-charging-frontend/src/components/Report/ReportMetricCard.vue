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
      <div>
        <h3 class="text-sm font-medium text-gray-600">{{ title }}</h3>
        <p class="text-2xl font-bold text-gray-900 mt-2">{{ typeof value === 'number' ? value.toLocaleString() : value }}</p>
        <div v-if="trend" class="flex items-center mt-2">
          <svg 
            v-if="trendDirection === 'up'" 
            class="w-4 h-4 text-green-500 mr-1" 
            fill="none" 
            stroke="currentColor" 
            viewBox="0 0 24 24"
          >
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 10l7-7m0 0l7 7m-7-7v18" />
          </svg>
          <svg 
            v-else-if="trendDirection === 'down'" 
            class="w-4 h-4 text-red-500 mr-1" 
            fill="none" 
            stroke="currentColor" 
            viewBox="0 0 24 24"
          >
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3" />
          </svg>
          <span 
            :class="[
              'text-sm',
              trendDirection === 'up' ? 'text-green-600' : 
              trendDirection === 'down' ? 'text-red-600' : 'text-gray-600'
            ]"
          >
            {{ trend }}
          </span>
        </div>
      </div>
      <div class="flex items-center space-x-2">
        <!-- Mini Chart -->
        <div class="w-16 h-8">
          <svg viewBox="0 0 64 32" class="w-full h-full">
            <path 
              v-if="trendDirection === 'up' || color === 'green'"
              d="M0 16 Q8 8 16 16 T32 16 T48 16 T64 16" 
              stroke="#22C55E" 
              stroke-width="2" 
              fill="none" 
              stroke-linecap="round"
            />
            <path 
              v-else-if="trendDirection === 'down' || color === 'red'"
              d="M0 24 Q8 16 16 24 T32 24 T48 24 T64 24" 
              stroke="#EF4444" 
              stroke-width="2" 
              fill="none" 
              stroke-linecap="round"
            />
            <path 
              v-else
              d="M0 16 Q8 16 16 16 T32 16 T48 16 T64 16" 
              stroke="#6B7280" 
              stroke-width="2" 
              fill="none" 
              stroke-linecap="round"
            />
          </svg>
        </div>
        <!-- Action Menu -->
        <button class="p-1 hover:bg-gray-100 rounded">
          <svg class="w-4 h-4 text-gray-400" fill="currentColor" viewBox="0 0 20 20">
            <path d="M10 6a2 2 0 110-4 2 2 0 010 4zM10 12a2 2 0 110-4 2 2 0 010 4zM10 18a2 2 0 110-4 2 2 0 010 4z"></path>
          </svg>
        </button>
      </div>
    </div>
  </div>
</template> 