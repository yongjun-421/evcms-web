<template>
  <div class="dashboard-card" :style="{ backgroundColor: cardColor }">
    <div class="card-header">
      <span class="card-title">{{ title }}</span>
    </div>
    <div class="card-content">
      <div class="card-value">
        {{ value }}
      </div>
      <span :class="['change-indicator', change > 0 ? 'positive' : 'negative']">
        {{ change > 0 ? '+' : '' }}{{ change }}%
      </span>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
  title: String,
  value: [String, Number],
  change: Number,
  backgroundColor: {
    type: String,
    default: '#ffffff'
  }
});

const cardColor = computed(() => props.backgroundColor);
</script>

<style scoped>
.dashboard-card {
  padding: 1.5rem;
  border-radius: 8px;
  box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
  color: #333;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
}

.card-header {
  margin-bottom: 0.5rem;
}

.card-title {
  font-size: 0.9rem;
  color: rgba(0, 0, 0, 0.7);
}

.card-content {
  display: flex;
  justify-content: space-between;
  align-items: flex-end;
  flex-grow: 1; 
}

.card-value {
  font-size: 1.8rem;
  font-weight: bold;
}

.card-value {
  min-width: 0; 
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.change-indicator {
  font-size: 0.8rem;
  font-weight: 600;
  padding: 3px 6px;
  border-radius: 4px;
}

.change-indicator {
  white-space: nowrap;
}

.change-indicator.positive {
  background-color: #e6ffe6;
  color: #28a745;
}

.change-indicator.negative {
  background-color: #ffe6e6;
  color: #dc3545;
}
</style>