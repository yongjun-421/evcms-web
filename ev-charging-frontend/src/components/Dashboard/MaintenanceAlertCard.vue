<template>
  <div class="maintenance-summary-cards">
    <div class="summary-card needed-card">
      <div class="card-title">Maintenance Needed</div>
      <div class="card-value">{{ maintenanceNeededCount }}</div>
    </div>

    <div class="summary-card good-card">
      <div class="card-title">Good Condition</div>
      <div class="card-value">{{ goodConditionCount }}</div>
    </div>
  </div>
</template>

<script setup>

defineProps({
  maintenanceNeededCount: {
    type: Number,
    required: true,
    default: 0
  },
  goodConditionCount: {
    type: Number,
    required: true,
    default: 0
  }
});
</script>

<style scoped>
.maintenance-summary-cards {
  display: flex;
  flex-direction: column; 
  gap: 1rem;
  height: 100%; 
}

.summary-card {
  padding: 1.25rem 1rem;
  border-radius: 8px;
  box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
  display: flex;
  flex-direction: column;
  justify-content: center;
  align-items: center;
  text-align: center;
  flex-grow: 1; 
}

.needed-card {
  background-color: #fce8e8; 
  color: #dc3545; 
}

.good-card {
  background-color: #e6ffe6; 
  color: #28a745;
}

.card-title {
  font-size: 0.9rem;
  font-weight: 500;
  margin-bottom: 0.5rem;
}

.card-value {
  font-size: 2.5rem;
  font-weight: bold;
}
</style>