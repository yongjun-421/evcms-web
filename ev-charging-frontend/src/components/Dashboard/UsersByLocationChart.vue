<template>
  <div class="chart-container">
    <h3>Users by Location</h3>
    <div class="chart-canvas-wrapper">
      <Bar v-if="hasData" :data="computedChartData" :options="chartOptions" :plugins="[ChartDataLabels]" />
      <div v-else class="loading-placeholder">No Data Available</div>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import { Bar } from 'vue-chartjs';
import { Chart as ChartJS, Title, Tooltip, Legend, BarElement, CategoryScale, LinearScale } from 'chart.js';
import ChartDataLabels from 'chartjs-plugin-datalabels';

ChartJS.register(Title, Tooltip, Legend, BarElement, CategoryScale, LinearScale);

const props = defineProps({
  chartData: { type: Object, default: () => ({ labels: [], data: [] }) }
});

const hasData = computed(() => props.chartData && props.chartData.labels && props.chartData.labels.length > 0);

const computedChartData = computed(() => ({
  labels: props.chartData.labels,
  datasets: [
    {
      label: 'Users',
      backgroundColor: '#4CAF50',
      data: props.chartData.data,
      barThickness: 10,
      borderRadius: 5,
    }
  ]
}));

const chartOptions = {
  indexAxis: 'y',
  responsive: true,
  maintainAspectRatio: false,
  scales: {
    x: { display: false, grid: { display: false }, afterFit: (scale) => { scale.paddingRight = 50; } },
    y: { grid: { display: false }, border: { display: false } }
  },
  plugins: {
    legend: { display: false },
    datalabels: { anchor: 'end', align: 'end', offset: 4, color: '#333', font: { weight: 'bold' } }
  }
};
</script>

<style scoped>
.chart-container {
  padding: 1.5rem;
  background-color: #ffffff;
  border-radius: 8px;
  box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
  height: 100%; /* Important for layout */
  display: flex;
  flex-direction: column;
}
h3 { margin-bottom: 1rem; font-size: 1.1rem; }
.chart-canvas-wrapper { flex: 1; position: relative; min-height: 200px; }
.loading-placeholder { height: 100%; display: flex; align-items: center; justify-content: center; color: #888; }
</style>