<template>
  <div class="chart-container">
    <h3>Usage over the week</h3>
    <div class="chart-canvas-wrapper">
      <Bar v-if="hasData" :data="computedChartData" :options="chartOptions" />
      <div v-else class="loading-placeholder">No Data Available</div>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import { Bar } from 'vue-chartjs';
import { Chart as ChartJS, Title, Tooltip, Legend, BarElement, CategoryScale, LinearScale } from 'chart.js';

ChartJS.register(Title, Tooltip, Legend, BarElement, CategoryScale, LinearScale);

const props = defineProps({
  chartData: { type: Object, default: () => ({ labels: [], data: [] }) }
});

const hasData = computed(() => props.chartData && props.chartData.labels && props.chartData.labels.length > 0);

const computedChartData = computed(() => ({
  labels: props.chartData.labels,
  datasets: [
    {
      label: 'Usage',
      backgroundColor: ['#9F9FF8', '#92BFFF', '#94E9B8', '#AEC7ED', '#9F9FF8', '#92BFFF', '#94E9B8'],
      data: props.chartData.data,
      barPercentage: 0.6,
      borderRadius: 10,
    }
  ]
}));

const chartOptions = {
  responsive: true,
  maintainAspectRatio: false,
  plugins: { legend: { display: false } },
  scales: {
    y: { beginAtZero: true, grid: { borderDash: [2, 2] } },
    x: { grid: { display: false } }
  }
};
</script>

<style scoped>
.chart-container {
  padding: 1.5rem;
  background-color: #ffffff;
  border-radius: 8px;
  box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
  height: 350px;
  display: flex;
  flex-direction: column;
}
h3 { margin-bottom: 1rem; font-size: 1.1rem; }
.chart-canvas-wrapper { flex: 1; position: relative; }
.loading-placeholder { height: 100%; display: flex; align-items: center; justify-content: center; color: #888; }
</style>