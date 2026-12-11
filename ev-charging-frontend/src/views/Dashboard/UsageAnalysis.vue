<template>
  <div class="usage-analysis-dashboard">
    <h2>Usage Analysis</h2>

    <div class="top-row-cards">
      <UsageCard title="Total EV Charger" :value="stats.total" color="green-total" />
      <UsageCard title="EV Charger in Use" :value="stats.in_use" color="green-in-use" />
      <UsageCard title="Not in use" :value="stats.not_in_use" color="orange-not-in-use" />
      <UsageCard title="Not Operational" :value="stats.not_operational" color="red-not-operational" />
    </div>

    <div class="chart-section usage-period-section">
      <UsagePeriodChart />
    </div>

    <div class="chart-row">
      <PeakHourBarChart />
      <PeakUsageBarChart />
    </div>

    <div class="table-section">
      <h3>Charger Details</h3>
      <ChargerDetailsTable />
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import api from '@/services/api';
import UsageCard from '../../components/Dashboard/UsageCard.vue';
import UsagePeriodChart from '../../components/Dashboard/UsagePeriodChart.vue';
import PeakHourBarChart from '../../components/Dashboard/PeakHourBarChart.vue';
import PeakUsageBarChart from '../../components/Dashboard/PeakUsageBarChart.vue';
import ChargerDetailsTable from '../../components/Dashboard/ChargerDetailsTable.vue';

const stats = ref({
  total: 0,
  in_use: 0,
  not_in_use: 0,
  not_operational: 0
});

const fetchStats = async () => {
  try {
    const response = await api.get('/dashboard/usage-analysis/stats');
    stats.value = response.data;
  } catch (error) {
    console.error("Error fetching dashboard stats:", error);
  }
};

onMounted(() => {
  fetchStats();
});
</script>

<style scoped>
.usage-analysis-dashboard { font-family: sans-serif; color: #333; }
h2 { font-size: 1.5rem; margin-bottom: 1.5rem; }
.top-row-cards { display: grid; grid-template-columns: repeat(4, 1fr); gap: 1.5rem; margin-bottom: 2rem; }
.chart-section { margin-bottom: 2rem; }
.chart-row { display: flex; gap: 1.5rem; margin-bottom: 2rem; }
.table-section { margin-top: 2rem; }
</style>