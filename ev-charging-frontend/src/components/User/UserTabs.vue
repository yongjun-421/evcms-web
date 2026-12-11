<template>
  <div class="border-b border-gray-200">
    <nav class="-mb-px flex space-x-8" aria-label="Tabs">
      <button v-for="tab in tabs" :key="tab.name" @click="$emit('update:activeTab', tab.name)" :class="[
        tab.name === activeTab
          ? 'border-green-500 text-green-600'
          : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300',
        'whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm'
      ]">
        {{ tab.name }}
      </button>
    </nav>
  </div>
</template>

<script setup>
defineProps({
  tabs: {
    type: Array,
    required: true,
  },
  activeTab: {
    type: String,
    required: true,
  }
});

// Defines the event that this component can send to its parent
defineEmits(['update:activeTab']);
</script>