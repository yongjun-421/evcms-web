<template>
  <div class="chart-container peak-usage-chart">
    <h3>Peak Usage by Location (kWh)</h3>
    
    <div class="chart-scroll-wrapper">
        <div class="chart-content-area" :style="{ width: chartWidth }">
        <Bar v-if="loaded" :data="chartData" :options="chartOptions" />
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, computed } from 'vue';
import api from '@/services/api';
import { Bar } from 'vue-chartjs';
import { Chart as ChartJS, Title, Tooltip, Legend, BarElement, CategoryScale, LinearScale } from 'chart.js';

ChartJS.register(Title, Tooltip, Legend, BarElement, CategoryScale, LinearScale);

const loaded = ref(false);
const chartData = ref({ labels: [], datasets: [] });
const dataCount = ref(0); 

const chartOptions = ref({
  responsive: true,
  maintainAspectRatio: false,
  plugins: { legend: { display: false } }
});


const chartWidth = computed(() => {
  const minWidthPerBar = 80;
  const totalWidth = Math.max(0, dataCount.value * minWidthPerBar);
  const minWidth = 450;
  return `${Math.max(totalWidth, minWidth)}px`;
});

const fetchData = async () => {
  try {
    const response = await api.get('/dashboard/usage-analysis/peak-locations');
    
    const sortedData = response.data.sort((a, b) => b.total_kwh - a.total_kwh);

    const labels = sortedData.map(item => item.location);
    const data = sortedData.map(item => item.total_kwh);
    
    dataCount.value = labels.length;

    chartData.value = {
      labels: labels,
      datasets: [{
        label: 'Energy (kWh)',
        backgroundColor: '#9370DB',
        data: data,
        borderRadius: 5,
        barThickness: 40, 
      }]
    };
    loaded.value = true;
  } catch (e) { console.error(e); }
};

onMounted(fetchData);
</script>

<style scoped>
.chart-container {
  width: 48%; 
  min-width: 450px;
  padding: 1.5rem; 
  background: #fff; 
  border-radius: 8px; 
  box-shadow: 0 2px 4px rgba(0,0,0,0.1); 
  height: 350px;
  display: flex;
  flex-direction: column;
}

h3 {
  margin: 0 0 1rem 0;
}

.chart-scroll-wrapper {
  flex-grow: 1;
  width: 100%;
  overflow-x: auto; 
  overflow-y: hidden;
  margin-top: auto; 
  scrollbar-width: thin; 
  scrollbar-color: #ccc #f1f1f1;
}

.chart-scroll-wrapper::-webkit-scrollbar {
  height: 8px;
}
.chart-scroll-wrapper::-webkit-scrollbar-track {
  background: #f1f1f1;
  border-radius: 4px;
}
.chart-scroll-wrapper::-webkit-scrollbar-thumb {
  background: #ccc;
  border-radius: 4px;
}
.chart-scroll-wrapper::-webkit-scrollbar-thumb:hover {
  background: #bbb;
}

.chart-content-area {
  height: 240px; 
  position: relative;
  display: inline-block;
  box-sizing: border-box;
}
</style>