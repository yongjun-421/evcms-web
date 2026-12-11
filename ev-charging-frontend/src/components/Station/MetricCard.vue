<script setup>
defineProps({
  title: {
    type: String,
    required: true
  },
  value: {
    type: String,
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
  }
});
</script>

<template>
  <div class="bg-white rounded-lg shadow-md p-6">
    <div class="flex items-center justify-between">
      <div class="flex-1">
        <h3 class="text-sm font-medium text-gray-600 mb-2">{{ title }}</h3>
        <div class="flex items-center gap-2">
          <span class="text-2xl font-bold text-gray-900">{{ value }}</span>
          <div v-if="trend" class="flex items-center gap-1">
            <svg 
              v-if="trendDirection === 'up'" 
              class="h-4 w-4 text-green-500" 
              fill="none" 
              stroke="currentColor" 
              viewBox="0 0 24 24"
            >
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 10l7-7m0 0l7 7m-7-7v18" />
            </svg>
            <svg 
              v-else-if="trendDirection === 'down'" 
              class="h-4 w-4 text-red-500" 
              fill="none" 
              stroke="currentColor" 
              viewBox="0 0 24 24"
            >
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3" />
            </svg>
            <span 
              :class="[
                'text-sm',
                trendDirection === 'up' ? 'text-green-500' : 
                trendDirection === 'down' ? 'text-red-500' : 'text-gray-500'
              ]"
            >
              {{ trend }}
            </span>
          </div>
        </div>
      </div>
      <div class="flex-shrink-0">
        <div 
          :class="[
            'w-12 h-12 rounded-full flex items-center justify-center',
            color === 'green' ? 'bg-green-100' :
            color === 'red' ? 'bg-red-100' :
            color === 'blue' ? 'bg-blue-100' : 'bg-gray-100'
          ]"
        >
          <svg class="w-6 h-6 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
          </svg>
        </div>
      </div>
    </div>
  </div>
</template> 