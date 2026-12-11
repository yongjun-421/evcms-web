<template>
  <div class="chart-container">
    <h3>Charger status</h3>
    <div class="chart-wrapper">
      <div class="chart-content" v-if="hasData">
        <Doughnut :data="computedChartData" :options="chartOptions" />
      </div>
      <div class="custom-legend" v-if="hasData">
        <div v-for="(item, index) in computedChartData.labels" :key="index" class="legend-item">
          <span
            class="legend-color-box"
            :style="{ backgroundColor: computedChartData.datasets[0].backgroundColor[index] }"
          ></span>
          <span class="legend-text">{{ item }}</span>
          <span class="legend-percentage">
            ({{ calculatePercentage(computedChartData.datasets[0].data[index]).toFixed(1) }}%)
          </span>
        </div>
      </div>
      <div v-else class="loading-placeholder">No Data Available</div>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import { Doughnut } from 'vue-chartjs';
import { Chart as ChartJS, Title, Tooltip, ArcElement } from 'chart.js';

ChartJS.register(Title, Tooltip, ArcElement);

const props = defineProps({
  chartData: { type: Object, default: () => ({ labels: [], data: [] }) }
});

const hasData = computed(() => props.chartData && props.chartData.data && props.chartData.data.length > 0);

const computedChartData = computed(() => ({
  labels: props.chartData.labels, // ['Available', 'Busy', 'Offline']
  datasets: [
    {
      backgroundColor: ['#9F9FF8', '#92BFFF', '#94E9B8', '#AEC7ED'],
      data: props.chartData.data,
      cutout: '70%',
      borderRadius: 10,
    }
  ]
}));

const calculatePercentage = (value) => {
  if (!hasData.value) return 0;
  const total = computedChartData.value.datasets[0].data.reduce((sum, current) => sum + current, 0);
  return total > 0 ? (value / total) * 100 : 0;
};

const chartOptions = {
  responsive: true,
  maintainAspectRatio: false,
  plugins: { legend: { display: false } }
};
</script>

<style scoped>
.chart-container {
  padding: 1.5rem;
  background-color: #ffffff;
  border-radius: 8px;
  box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
  height: 350px;
}
h3 { margin-bottom: 1rem; font-size: 1.1rem; }
.chart-wrapper { display: flex; justify-content: center; align-items: center; gap: 3rem; height: calc(100% - 2rem); }
.chart-content { width: 160px; height: 160px; position: relative; }
.custom-legend { display: flex; flex-direction: column; gap: 0.8rem; }
.legend-item { display: flex; align-items: center; gap: 0.5rem; font-size: 0.9rem; color: #555; }
.legend-color-box { width: 12px; height: 12px; border-radius: 3px; }
.legend-percentage { color: #888; font-size: 0.85rem; margin-left: auto; }
.loading-placeholder { color: #888; }
</style>