<template>
  <div class="predictive-maintenance-page">
    <h2>Predictive Maintenance Dashboard</h2>

    <div v-if="loading" class="loading-container">
      <div class="spinner"></div>
      <p>Running AI Diagnostics...</p>
    </div>

    <div v-else class="dashboard-grid">
      
      <div class="grid-item maintenance-alerts-section">
        <MaintenanceAlertCard 
          :maintenanceNeededCount="stats.high" 
          :goodConditionCount="stats.low" 
        />
      </div>
      
      <div class="grid-item maintenance-list-section">
        <MaintenanceList :alerts="alertItems" />
      </div>

      <div class="grid-item charger-health-table-section card-background">
        <h3>Charger Health Diagnostics</h3>
        <ChargerHealthTable :chargers="chargers" />
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, computed } from 'vue';
import MaintenanceAlertCard from '../../components/Dashboard/MaintenanceAlertCard.vue';
import MaintenanceList from '../../components/Dashboard/MaintenanceList.vue';
import ChargerHealthTable from '../../components/Dashboard/ChargerHealthTable.vue';
import api from '@/services/api';

// --- STATE ---
const chargers = ref([]);
const loading = ref(true);

// --- COMPUTED STATS ---
const stats = computed(() => {
  // Count 'High' for Maintenance Needed
  const highCount = chargers.value.filter(c => c.risk_level === 'High').length;
  
  // Count 'Low' for Good Condition
  const lowCount = chargers.value.filter(c => c.risk_level === 'Low').length;
  
  return { high: highCount, low: lowCount };
});

// --- COMPUTED ALERT LIST ---
const alertItems = computed(() => {
  // Only show chargers marked as 'High' risk in the alert box
  return chargers.value
    .filter(c => c.risk_level === 'High')
    .map(c => ({
      id: c.id,
      charger: c.name,
      problem: c.root_cause || 'Anomaly Detected', 
      date: new Date().toLocaleDateString(),
      risk: c.risk_level 
    }));
});

// --- API FETCH ---
const fetchData = async () => {
  try {
    const response = await api.get('/dashboard/predictive-maintenance');
    const json = response.data;
    if (json.status === 'success') {
      chargers.value = json.data;
    }
  } catch (error) {
    console.error("Failed to fetch data:", error);
  } finally {
    loading.value = false;
  }
};

onMounted(() => {
  fetchData();
});
</script>

<style scoped>
.predictive-maintenance-page {
  min-height: calc(100vh - 60px);
}

h2 {
  font-size: 1.5rem;
  margin-bottom: 1.5rem;
  color: #333;
}

.loading-container {
  text-align: center;
  padding: 4rem;
  color: #666;
  font-size: 1.2rem;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 1rem;
}

.spinner {
  border: 4px solid #f3f3f3;
  border-top: 4px solid #3498db;
  border-radius: 50%;
  width: 40px;
  height: 40px;
  animation: spin 1s linear infinite;
}

@keyframes spin {
  0% { transform: rotate(0deg); }
  100% { transform: rotate(360deg); }
}

.dashboard-grid {
  display: grid;
  grid-template-columns: 1fr;
  gap: 1.5rem;
}

@media (min-width: 768px) {
  .dashboard-grid {
    grid-template-columns: 0.5fr 1.5fr; 
    grid-template-rows: auto auto;
  }
  
  /* Top Left: Stats Cards */
  .maintenance-alerts-section {
    grid-column: 1 / 2;
  }
  
  .maintenance-list-section {
    grid-column: 2 / 3;
  }
  
  .charger-health-table-section {
    grid-column: 1 / 3;
  }
}

.card-background {
  background: #fff;
  padding: 1.5rem;
  border-radius: 8px;
  box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

h3 {
  margin-top: 0;
  margin-bottom: 1rem;
  font-size: 1.1rem;
  color: #444;
}
</style>