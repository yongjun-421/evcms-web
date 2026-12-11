<template>
  <div class="chart-container usage-period-chart">
    <div class="chart-header">
      <h3>Usage Period</h3>
      <div class="dropdowns">
        <select class="dropdown" v-model="selectedPeriod" @change="handlePeriodChange">
          <option v-for="period in periodOptions" :key="period" :value="period">{{ period }}</option>
        </select>

        <select class="dropdown" v-model="selectedYear" @change="fetchData">
          <option v-for="year in yearOptions" :key="year" :value="year">{{ year }}</option>
        </select>

        <select 
          v-if="selectedPeriod !== 'Month'" 
          class="dropdown" 
          v-model="selectedMonth" 
          @change="fetchData"
        >
          <option v-for="(month, index) in monthNames" :key="index" :value="index + 1">
            {{ month }}
          </option>
        </select>
      </div>
    </div>
    <div class="chart-canvas-wrapper">
      <Line v-if="loaded" :data="chartData" :options="chartOptions" />
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'; 
import api from '@/services/api';
import { Line } from 'vue-chartjs';
import { Chart as ChartJS, CategoryScale, LinearScale, PointElement, LineElement, Title, Tooltip, Legend } from 'chart.js';

ChartJS.register(CategoryScale, LinearScale, PointElement, LineElement, Title, Tooltip, Legend);

// State
const selectedPeriod = ref('Month');
const selectedYear = ref(new Date().getFullYear());
const selectedMonth = ref(new Date().getMonth() + 1);

const periodOptions = ['Month', 'Week', 'Day'];
const yearOptions = ref([]);
const monthNames = ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"];

const loaded = ref(false);
const chartData = ref({});

const chartOptions = ref({
  responsive: true,
  maintainAspectRatio: false,
  plugins: { legend: { display: false } },
  scales: {
    y: { beginAtZero: true, grid: { color: '#f0f0f0' } },
    x: { grid: { display: false } }
  }
});

// --- API Calls ---

const fetchYears = async () => {
  try {
    const response = await api.get('/dashboard/usage-analysis/years');
    yearOptions.value = response.data;
    if (yearOptions.value.length > 0) selectedYear.value = yearOptions.value[0];
    fetchData();
  } catch (e) {
    console.error("Error fetching years:", e);
    fetchData();
  }
};

const fetchData = async () => {
  loaded.value = false;
  try {
    const response = await api.get('/dashboard/usage-analysis/period-chart', {
      params: {
        period: selectedPeriod.value,
        year: selectedYear.value,
        month: selectedPeriod.value !== 'Month' ? selectedMonth.value : null
      }
    });

    const rawLabels = response.data.map(item => item.label);
    const values = response.data.map(item => item.value);
    
    let formattedLabels = rawLabels;

    if (selectedPeriod.value === 'Month') {
      formattedLabels = rawLabels.map(l => monthNames[parseInt(l) - 1] || l);
    } else if (selectedPeriod.value === 'Week') {
      formattedLabels = rawLabels.map(l => `Week ${l}`);
    } else if (selectedPeriod.value === 'Day') {
      formattedLabels = rawLabels.map(l => `${l}${getGetOrdinal(l)}`);
    }

    chartData.value = {
      labels: formattedLabels,
      datasets: [{
        label: 'Sessions',
        borderColor: '#4CAF50',
        backgroundColor: 'rgba(76, 175, 80, 0.2)',
        data: values,
        fill: true,
        tension: 0.4,
        pointBackgroundColor: '#fff',
        pointBorderColor: '#4CAF50',
        pointBorderWidth: 2
      }]
    };
    loaded.value = true;
  } catch (e) { console.error(e); }
};

const getGetOrdinal = (n) => {
  const s = ["th", "st", "nd", "rd"];
  const v = n % 100;
  return s[(v - 20) % 10] || s[v] || s[0];
}

const handlePeriodChange = () => {
  if (!selectedMonth.value) {
    selectedMonth.value = 1;
  }
  fetchData();
};

onMounted(() => {
  fetchYears();
});
</script>

<style scoped>
.chart-container { 
  padding: 1.5rem; 
  background: #fff; 
  border-radius: 8px; 
  height: 400px;
  box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}
.chart-header { display: flex; justify-content: space-between; margin-bottom: 1rem; }
.dropdowns { display: flex; gap: 10px; }
.dropdown { padding: 5px; border-radius: 4px; border: 1px solid #ddd; cursor: pointer; }
.chart-canvas-wrapper { height: 300px; }
</style>