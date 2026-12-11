<template>
  <div class="usage-card" :class="color">
    <div class="card-title">{{ title }}</div>
    <div class="card-value">{{ value }}</div>
  </div>
</template>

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
  color: {
    type: String,
    default: 'default' 
  }
});
</script>

<style scoped>
.usage-card {
  padding: 1rem;
  border-radius: 8px;
  box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  text-align: left;
  min-height: 100px;
}

.card-title {
  font-size: 0.9rem;
  color: #fff;
  margin-bottom: 0.5rem;
}

.card-value {
  font-size: 1.8rem;
  font-weight: bold;
  color: #fff;
}


.green-total { background-color: #5cb85c; }
.green-in-use { background-color: #42b983; }
.orange-not-in-use { background-color: #f0ad4e; }
.red-not-operational { background-color: #d9534f; }
.default { background-color: #999; }
</style>