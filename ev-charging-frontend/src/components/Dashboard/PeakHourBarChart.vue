<template>
  <div class="chart-container peak-hour-chart">
    <h3>Peak Hour</h3>
    <div class="chart-scroll-wrapper">
      <div class="chart-content-area">
        <Bar v-if="loaded" :data="chartData" :options="chartOptions" />
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import api from '@/services/api';
import { Bar } from 'vue-chartjs';
import { Chart as ChartJS, Title, Tooltip, Legend, BarElement, CategoryScale, LinearScale } from 'chart.js';

ChartJS.register(Title, Tooltip, Legend, BarElement, CategoryScale, LinearScale);

const loaded = ref(false);
const chartData = ref({ labels: [], datasets: [] });

const chartOptions = ref({
  responsive: true,
  maintainAspectRatio: false,
  plugins: { legend: { display: false } },
  scales: { x: { grid: { display: false } }, y: { beginAtZero: true } }
});

const fetchData = async () => {
  try {
    const response = await api.get('/dashboard/usage-analysis/peak-hours');
    
    chartData.value = {
      labels: response.data.labels, 
      datasets: [{
        label: 'Sessions',
        backgroundColor: '#66CDAA',
        data: response.data.data,
        borderRadius: 5,
      }]
    };
    loaded.value = true;
  } catch (e) {
    console.error(e);
  }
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

.chart-content-area { 
  margin-top: auto; 
  width: 100%;
  height: 240px; 
  position: relative; 
}
</style>