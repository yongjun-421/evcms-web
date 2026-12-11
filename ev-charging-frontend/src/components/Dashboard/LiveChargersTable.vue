<template>
  <div class="table-container">
    <table class="live-chargers-table">
      <thead>
        <tr>
          <th style="width: 10%;">ID</th>
          <th style="width: 30%;">Station</th>
          <th style="width: 30%;">Location</th>
          <th style="width: 15%;">Type</th>
          <th style="width: 15%;">Status</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="charger in paginatedChargers" :key="charger.id">
          <td>#{{ charger.id }}</td>
          <td>{{ charger.name }}</td>
          <td>{{ charger.location }}</td>
          <td>{{ charger.type }}</td>
          <td class="status-cell">
            <span :class="['status-badge', getStatusClass(charger.status)]">
              {{ charger.status }}
            </span>
          </td>
        </tr>
        <tr v-if="chargers.length === 0">
          <td colspan="5" style="text-align:center; padding: 20px; color: #888;">No active chargers found.</td>
        </tr>
      </tbody>
    </table>
    
    <div class="table-footer" v-if="chargers.length > 0">
      <span>Showing {{ startEntry }} to {{ endEntry }} of {{ chargers.length }} entries</span>
      <div class="pagination">
        <button @click="currentPage--" :disabled="currentPage === 1" class="pagination-button">&lt;</button>
        <button v-for="page in totalPages" :key="page" @click="currentPage = page" :class="['pagination-button', { 'active': currentPage === page }]">{{ page }}</button>
        <button @click="currentPage++" :disabled="currentPage === totalPages" class="pagination-button">&gt;</button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue';

const props = defineProps({
  chargers: {
    type: Array,
    default: () => []
  }
});

const currentPage = ref(1);
const itemsPerPage = 5;

const totalPages = computed(() => Math.ceil(props.chargers.length / itemsPerPage));

const paginatedChargers = computed(() => {
  const start = (currentPage.value - 1) * itemsPerPage;
  const end = start + itemsPerPage;
  return props.chargers.slice(start, end);
});

const startEntry = computed(() => ((currentPage.value - 1) * itemsPerPage) + 1);
const endEntry = computed(() => Math.min(currentPage.value * itemsPerPage, props.chargers.length));

const getStatusClass = (status) => {
  if (!status) return '';
  const s = status.toLowerCase();
  if (s === 'available') return 'available'; 
  if (s === 'charging' || s === 'occupied') return 'in-use';
  if (s === 'offline') return 'not-operational';
  return 'under-maintenance';
};
</script>

<style scoped>
.table-container {
  padding: 1.5rem;
  background-color: #ffffff;
  border-radius: 8px;
  box-shadow: 0 2px 4px rgba(0,0,0,0.1);
  margin-bottom: 1rem;
}
.live-chargers-table { width: 100%; border-collapse: collapse; margin-bottom: 1rem; table-layout: fixed; }
.live-chargers-table th, .live-chargers-table td { text-align: left; padding: 12px 15px; border-bottom: 1px solid #e0e0e0; word-wrap: break-word; }
.live-chargers-table th { background-color: #f7f7f7; font-weight: 600; color: #555; }
.status-cell { text-align: center; }
.status-badge { padding: 4px 8px; border-radius: 12px; font-size: 0.8rem; font-weight: bold; color: white; display: inline-block; min-width: 90px;}

.status-badge.available { background-color: #4CAF50; }
.status-badge.in-use { background-color: #3e95cd; }
.status-badge.under-maintenance { background-color: #ff9800; }
.status-badge.not-operational { background-color: #f44336; }

.table-footer { display: flex; justify-content: space-between; align-items: center; color: #666; font-size: 0.9rem; }
.pagination { display: flex; gap: 5px; }
.pagination-button { padding: 5px 10px; border: 1px solid #ddd; background-color: white; cursor: pointer; border-radius: 4px; }
.pagination-button.active { background-color: #3b82f6; color: white; border-color: #3b82f6; }
.pagination-button:disabled { color: #ccc; cursor: not-allowed; }
</style>