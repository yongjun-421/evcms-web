<template>
  <div class="chart-container">
    <h3>Total Active Users</h3>
    <div class="chart-canvas-wrapper">
      <Line v-if="hasData" :data="computedChartData" :options="chartOptions" />
      <div v-else class="loading-placeholder">No Data Available</div>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import { Line } from 'vue-chartjs';
import { Chart as ChartJS, Title, Tooltip, Legend, LineElement, CategoryScale, LinearScale, PointElement } from 'chart.js';

ChartJS.register(Title, Tooltip, Legend, LineElement, CategoryScale, LinearScale, PointElement);

// 1. Accept Data Prop
const props = defineProps({
  chartData: {
    type: Object,
    default: () => ({ labels: [], datasets: [] })
  }
});

// Check if data exists
const hasData = computed(() => props.chartData && props.chartData.labels && props.chartData.labels.length > 0);

// 2. Map Backend Data
const computedChartData = computed(() => {
  // Use data from props, or fallback to empty arrays
  const datasets = props.chartData.datasets || [];
  
  return {
    labels: props.chartData.labels,
    datasets: [
      {
        label: 'This Year',
        backgroundColor: '#42b883', 
        borderColor: '#42b883',
        // Backend sends data in index 0 for current year
        data: datasets[0] ? datasets[0].data : [], 
        tension: 0.4,
      },
      {
        label: 'Last Year',
        backgroundColor: '#90EE90', 
        borderColor: '#90EE90',     
        // Backend sends data in index 1 for last year
        data: datasets[1] ? datasets[1].data : [],
        tension: 0.4,
      }
    ]
  };
});

const chartOptions = {
  responsive: true,
  maintainAspectRatio: false,
  plugins: {
    legend: { position: 'top', align: 'end' }
  },
  scales: {
    y: { beginAtZero: true, grid: { color: '#f0f0f0' } },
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
.chart-canvas-wrapper { flex: 1; position: relative; min-height: 0; }
.loading-placeholder { height: 100%; display: flex; align-items: center; justify-content: center; color: #888; }
</style>