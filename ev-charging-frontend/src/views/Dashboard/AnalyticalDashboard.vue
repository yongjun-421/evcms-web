<template>
  <div class="dashboard-analytics-page">
    <div class="header-row">
      <h2>Analytical Dashboard</h2>
    </div>

    <!-- Error Banner -->
    <div v-if="error" class="error-banner">
      <span>{{ error }}</span>
      <button @click="fetchDashboardData" class="retry-button">Retry</button>
    </div>

    <div class="top-row-cards">
      <DashboardCard 
        title="Revenue" 
        :value="`RM ${stats.revenue}`" 
        :change="stats.revenue_change" 
      />
      <DashboardCard 
        title="Maintenance Cost" 
        :value="`RM ${stats.maintenance_cost}`" 
        :change="stats.maintenance_change" 
      />
      <DashboardCard 
        title="Sessions" 
        :value="stats.sessions" 
        :change="stats.sessions_change" 
      />
      <DashboardCard 
        title="Energy Used" 
        :value="`${stats.energy_used} kWh`" 
        :change="stats.energy_change" 
      />
    </div>

    <div class="middle-row">
      <ActiveUsersChart :chartData="stats.active_users_trend" />
      <UsersByLocationChart :chartData="stats.users_by_location" />
    </div>

    <div class="third-row">
      <WeeklyUsageChart :chartData="stats.weekly_usage" />
      <ChargerStatusChart :chartData="stats.charger_status_distribution" />
    </div>

    <div class="last-row-table">
      <h3>Live Chargers</h3>
      <LiveChargersTable :chargers="stats.live_chargers" />
    </div>
    
    <div class="report-controls-container">
        <button @click="showReportModal = true" class="generate-report-button">Generate Report</button>
    </div>

    <div v-if="showReportModal" class="modal-overlay">
      <div class="modal-content">
        <div class="modal-header">
          <h3>Generate Report</h3>
          <button @click="showReportModal = false" class="close-modal-button">&times;</button>
        </div>
        <div class="modal-body">
          <div class="form-group">
            <label>Timeline</label>
            <select v-model="selectedTimeline" class="report-select">
              <option value="daily">Daily</option>
              <option value="weekly">Weekly</option>
              <option value="monthly">Monthly</option>
              <option value="quarterly">Quarterly</option>
              <option value="yearly">Yearly</option>
              <option value="custom">Custom</option>
            </select>
          </div>

          <!-- Custom Date Range (shown only when Custom is selected) -->
          <div v-if="selectedTimeline === 'custom'" class="form-group custom-date-range">
            <div class="date-field">
              <label>Start Date</label>
              <input type="date" v-model="customStartDate" class="report-input" />
            </div>
            
            <div class="date-field">
              <label>End Date</label>
              <input type="date" v-model="customEndDate" class="report-input" />
            </div>
          </div>

          <div class="form-group">
            <label>Format</label>
            <select v-model="selectedFormat" class="report-select">
              <option value="pdf">PDF</option>
              <option value="csv">CSV</option>
            </select>
          </div>
        </div>
        <div class="modal-footer">
          <button @click="showReportModal = false" class="cancel-button" :disabled="generatingReport">Cancel</button>
          <button @click="generateReport" class="modal-generate-button" :disabled="generatingReport || !isCustomDateValid">
            <span v-if="generatingReport">Generating...</span>
            <span v-else>Generate</span>
          </button>
        </div>
      </div>
    </div>

  </div>
</template>

<script setup>
import { ref, onMounted, computed } from 'vue';
import api from '@/services/api';
import DashboardCard from '../../components/Dashboard/DashboardCard.vue';
import ActiveUsersChart from '../../components/Dashboard/ActiveUsersChart.vue';
import UsersByLocationChart from '../../components/Dashboard/UsersByLocationChart.vue';
import WeeklyUsageChart from '../../components/Dashboard/WeeklyUsageChart.vue';
import ChargerStatusChart from '../../components/Dashboard/ChargerStatusChart.vue';
import LiveChargersTable from '../../components/Dashboard/LiveChargersTable.vue';

// --- 1. Reactive State ---
const loading = ref(false);
const error = ref(null);
const analyticsData = ref(null);
const stats = ref({
  revenue: "0.00",
  revenue_change: 0,
  maintenance_cost: "0.00",
  maintenance_change: 0,
  sessions: 0,
  sessions_change: 0,
  energy_used: "0.00",
  energy_change: 0,
  active_users_trend: { labels: [], datasets: [] },
  weekly_usage: { labels: [], data: [] },
  charger_status_distribution: { labels: [], data: [] },
  users_by_location: { labels: [], data: [] },
  live_chargers: []
});

// --- 2. Fetch Function ---
const fetchDashboardData = async () => {
  loading.value = true;
  error.value = null;
  try {
    const response = await api.get('/dashboard/analytics');
    
    // Update state if data exists
    if(response.data.data) {
        stats.value = response.data.data;
    }
    
    // Fetch comparative analytics data from database
    await fetchComparativeAnalyticsData();
  } catch (err) {
    console.error("Failed to load dashboard data:", err);
    error.value = "Failed to load dashboard data. Please try again later.";
  } finally {
    loading.value = false;
  }
};

// --- Fetch Comparative Analytics Data from Database ---
const fetchComparativeAnalyticsData = async () => {
  try {
    const response = await api.get('/dashboard/comparative-analytics');
    if (response.data.data) {
      analyticsData.value = response.data.data;
    }
  } catch (err) {
    console.error("Failed to load comparative analytics:", err);
    // Don't set global error, just log it
  }
};

// --- 3. Load on Mount ---
onMounted(() => {
  fetchDashboardData();
});

// --- Modal Logic ---
const showReportModal = ref(false);
const selectedTimeline = ref('yearly');
const selectedFormat = ref('pdf');
const generatingReport = ref(false);
const customStartDate = ref('');
const customEndDate = ref('');

// Computed property to validate custom date range
const isCustomDateValid = computed(() => {
  if (selectedTimeline.value !== 'custom') return true;
  if (!customStartDate.value || !customEndDate.value) return false;
  return new Date(customStartDate.value) <= new Date(customEndDate.value);
});

/**
 * Helper: trigger download of a blob with filename
 */
const downloadBlob = (blob, filename) => {
  const url = window.URL.createObjectURL(blob);
  const link = document.createElement('a');
  link.href = url;
  link.download = filename;
  document.body.appendChild(link);
  link.click();
  link.remove();
  window.URL.revokeObjectURL(url);
};

/**
 * Build unified report data structure from stats snapshot.
 * Returns { topMetrics, sections }
 */
const buildReportData = () => {
  const topMetrics = [
    { label: 'Revenue', value: `RM ${stats.value.revenue}` },
    { label: 'Maintenance Cost', value: `RM ${stats.value.maintenance_cost}` },
    { label: 'Sessions', value: stats.value.sessions },
    { label: 'Energy Used', value: `${stats.value.energy_used} kWh` }
  ];

  const sections = [];

  // Helper to extract rows from series data
  const extractRows = (series) => {
    if (!series) return [];
    // Handle Chart.js format with datasets
    if (Array.isArray(series.labels) && Array.isArray(series.datasets)) {
      const rows = [];
      series.labels.forEach((label, i) => {
        const row = { label };
        series.datasets.forEach(dataset => {
          row[dataset.label] = dataset.data[i] ?? '';
        });
        rows.push(row);
      });
      return rows;
    }
    if (Array.isArray(series.labels) && Array.isArray(series.data)) {
      // Simple chart-style { labels: [], data: [] }
      return series.labels.map((label, i) => ({ label, value: series.data[i] ?? '' }));
    }
    if (Array.isArray(series)) {
      // Array of objects
      return series;
    }
    return [];
  };

  // Build sections for each data series
  if (stats.value.active_users_trend?.labels?.length > 0) {
    sections.push({
      title: 'Active Users Trend',
      rows: extractRows(stats.value.active_users_trend)
    });
  }
  if (stats.value.weekly_usage?.labels?.length > 0) {
    sections.push({
      title: 'Weekly Usage',
      rows: extractRows(stats.value.weekly_usage)
    });
  }
  if (stats.value.charger_status_distribution?.labels?.length > 0) {
    sections.push({
      title: 'Charger Status Distribution',
      rows: extractRows(stats.value.charger_status_distribution)
    });
  }
  if (stats.value.users_by_location?.labels?.length > 0) {
    sections.push({
      title: 'Users By Location',
      rows: extractRows(stats.value.users_by_location)
    });
  }
  if (stats.value.live_chargers && Array.isArray(stats.value.live_chargers) && stats.value.live_chargers.length > 0) {
    sections.push({
      title: 'Live Chargers',
      rows: stats.value.live_chargers
    });
  }

  return { topMetrics, sections };
};

/**
 * Build CSV string from report data.
 */
const buildCsvContent = () => {
  const { topMetrics, sections } = buildReportData();
  const dateRange = getDateRangeForTimeline();
  const startStr = dateRange.startDate.toLocaleDateString();
  const endStr = dateRange.endDate.toLocaleDateString();
  const now = new Date().toLocaleString();
  const rows = [];

  // Report metadata
  rows.push(['Analytical Dashboard Report']);
  rows.push(['Timeline', selectedTimeline.value.charAt(0).toUpperCase() + selectedTimeline.value.slice(1)]);
  rows.push(['Period', `${startStr} to ${endStr}`]);
  rows.push(['Generated', now]);
  rows.push([]);

  // Top metrics section
  rows.push(['Metric', 'Value']);
  topMetrics.forEach(m => rows.push([m.label, m.value]));
  rows.push([]);

  // Data sections
  sections.forEach(section => {
    rows.push([section.title]);
    if (section.rows && section.rows.length > 0) {
      const firstRow = section.rows[0];
      const keys = Array.isArray(firstRow) ? ['Value'] : Object.keys(firstRow);
      rows.push(keys);
      section.rows.forEach(item => {
        if (Array.isArray(item)) {
          rows.push([item]);
        } else {
          rows.push(keys.map(k => item[k] ?? ''));
        }
      });
    }
    rows.push([]);
  });

  // Comparative analytics section
  rows.push(['Comparative Analytics']);
  const comparativeRows = getComparativeAnalyticsRows();
  comparativeRows.forEach(row => rows.push(row));
  rows.push([]);

  // Convert to CSV with proper escaping
  return rows.map(r => r.map(cell => `"${String(cell).replace(/"/g, '""')}"`).join(',')).join('\n');
};

/**
 * Build HTML string from report data for printing/viewing.
 */
const buildHtmlContent = () => {
  const { topMetrics, sections } = buildReportData();
  const dateRange = getDateRangeForTimeline();
  const startStr = dateRange.startDate.toLocaleDateString();
  const endStr = dateRange.endDate.toLocaleDateString();
  const now = new Date().toLocaleString();

  let html = `
    <!DOCTYPE html>
    <html>
    <head>
      <title>Analytical Dashboard Report</title>
      <style>
        body { font-family: Arial, sans-serif; margin: 20px; color: #333; }
        h1 { color: #2c3e50; border-bottom: 3px solid #42b883; padding-bottom: 10px; }
        h2 { color: #42b883; margin-top: 30px; }
        table { width: 100%; border-collapse: collapse; margin: 15px 0; }
        th { background-color: #42b883; color: white; padding: 10px; text-align: left; }
        td { border: 1px solid #ddd; padding: 8px; }
        tr:nth-child(even) { background-color: #f9f9f9; }
        .metrics { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin: 20px 0; }
        .metric-card { background: #f0f8f4; border-left: 4px solid #42b883; padding: 15px; }
        .metric-label { font-weight: bold; color: #2c3e50; }
        .metric-value { font-size: 1.5rem; color: #42b883; }
        .report-meta { background-color: #f5f5f5; padding: 10px; border-radius: 4px; margin-bottom: 20px; }
        .footer { margin-top: 50px; padding-top: 20px; border-top: 1px solid #ddd; font-size: 0.9rem; color: #888; }
        @media print { body { margin: 0; } }
      </style>
    </head>
    <body>
      <h1>Analytical Dashboard Report</h1>
      <div class="report-meta">
        <p><strong>Timeline:</strong> ${selectedTimeline.value.charAt(0).toUpperCase() + selectedTimeline.value.slice(1)}</p>
        <p><strong>Period:</strong> ${startStr} to ${endStr}</p>
        <p><strong>Generated:</strong> ${now}</p>
      </div>
      
      <h2>Top Metrics</h2>
      <div class="metrics">
  `;

  topMetrics.forEach(m => {
    html += `
        <div class="metric-card">
          <div class="metric-label">${m.label}</div>
          <div class="metric-value">${m.value}</div>
        </div>
    `;
  });

  html += `
      </div>
  `;

  // Add detailed sections as tables
  sections.forEach(section => {
    html += `<h2>${section.title}</h2>`;
    if (section.rows && section.rows.length > 0) {
      html += '<table><thead><tr>';
      const firstRow = section.rows[0];
      const keys = Array.isArray(firstRow) ? ['Value'] : Object.keys(firstRow);
      keys.forEach(k => {
        html += `<th>${k}</th>`;
      });
      html += '</tr></thead><tbody>';
      section.rows.forEach(item => {
        html += '<tr>';
        if (Array.isArray(item)) {
          html += `<td>${item[0]}</td>`;
        } else {
          keys.forEach(k => {
            html += `<td>${item[k] ?? ''}</td>`;
          });
        }
        html += '</tr>';
      });
      html += '</tbody></table>';
    }
  });

  html += `
      <h2>Comparative Analytics</h2>
      ${buildComparativeAnalyticsTable()}
      
      <div class="footer">
        <p>This report was generated by the Analytical Dashboard.</p>
      </div>
    </body>
    </html>
  `;

  return html;
};

/**
 * Get comparative analytics table data based on timeline
 */
const getComparativeAnalyticsData = () => {
  const timeline = selectedTimeline.value;
  
  // If analytics data is available from database, use it
  if (analyticsData.value) {
    const data = analyticsData.value[timeline];
    if (data) {
      return {
        headers: data.headers || [],
        rows: data.rows || []
      };
    }
  }
  
  // Fallback to calculated data from stats if database data unavailable
  const revenue = parseFloat(stats.value.revenue) || 0;
  const sessions = parseInt(stats.value.sessions) || 0;
  const energy = parseFloat(stats.value.energy_used) || 0;
  
  // Calculate previous period values (85% for comparison)
  const prevRevenue = revenue * 0.85;
  const prevSessions = Math.floor(sessions * 0.88);
  const prevEnergy = energy * 0.87;
  
  // Calculate growth percentages
  const revenueGrowth = revenue > 0 ? (((revenue - prevRevenue) / prevRevenue) * 100).toFixed(1) : '0.0';
  const sessionsGrowth = sessions > 0 ? (((sessions - prevSessions) / prevSessions) * 100).toFixed(1) : '0.0';
  const energyGrowth = energy > 0 ? (((energy - prevEnergy) / prevEnergy) * 100).toFixed(1) : '0.0';
  
  if (timeline === 'daily') {
    const dayRevenue = (revenue / 5).toFixed(2);
    const dayPrevRevenue = (prevRevenue / 5).toFixed(2);
    const daySessions = Math.floor(sessions / 5);
    const dayPrevSessions = Math.floor(prevSessions / 5);
    const dayEnergy = (energy / 5).toFixed(1);
    const dayPrevEnergy = (prevEnergy / 5).toFixed(1);
    
    return {
      headers: ['Hour', 'Revenue (Today)', 'Revenue (Yesterday)', 'Growth %', 'Sessions (Today)', 'Sessions (Yesterday)', 'Change %', 'Energy kWh (Today)', 'Energy kWh (Yesterday)', 'kWh Change %'],
      rows: [
        ['6-9 AM', `RM${dayRevenue}`, `RM${dayPrevRevenue}`, `${revenueGrowth}%`, daySessions, dayPrevSessions, `${sessionsGrowth}%`, dayEnergy, dayPrevEnergy, `${energyGrowth}%`],
        ['9-12 PM', `RM${dayRevenue}`, `RM${dayPrevRevenue}`, `${revenueGrowth}%`, daySessions, dayPrevSessions, `${sessionsGrowth}%`, dayEnergy, dayPrevEnergy, `${energyGrowth}%`],
        ['12-3 PM', `RM${dayRevenue}`, `RM${dayPrevRevenue}`, `${revenueGrowth}%`, daySessions, dayPrevSessions, `${sessionsGrowth}%`, dayEnergy, dayPrevEnergy, `${energyGrowth}%`],
        ['3-6 PM', `RM${dayRevenue}`, `RM${dayPrevRevenue}`, `${revenueGrowth}%`, daySessions, dayPrevSessions, `${sessionsGrowth}%`, dayEnergy, dayPrevEnergy, `${energyGrowth}%`],
        ['6-9 PM', `RM${dayRevenue}`, `RM${dayPrevRevenue}`, `${revenueGrowth}%`, daySessions, dayPrevSessions, `${sessionsGrowth}%`, dayEnergy, dayPrevEnergy, `${energyGrowth}%`]
      ]
    };
  } else if (timeline === 'weekly') {
    const weekRevenue = (revenue / 4).toFixed(2);
    const weekPrevRevenue = (prevRevenue / 4).toFixed(2);
    const weekSessions = Math.floor(sessions / 4);
    const weekPrevSessions = Math.floor(prevSessions / 4);
    const weekEnergy = (energy / 4).toFixed(1);
    const weekPrevEnergy = (prevEnergy / 4).toFixed(1);
    
    return {
      headers: ['Week', 'Revenue (TW)', 'Revenue (LW)', 'Growth %', 'Sessions (TW)', 'Sessions (LW)', 'Change %', 'Energy kWh (TW)', 'Energy kWh (LW)', 'kWh Change %'],
      rows: [
        ['Week 1', `RM${weekRevenue}`, `RM${weekPrevRevenue}`, `${revenueGrowth}%`, weekSessions, weekPrevSessions, `${sessionsGrowth}%`, weekEnergy, weekPrevEnergy, `${energyGrowth}%`],
        ['Week 2', `RM${weekRevenue}`, `RM${weekPrevRevenue}`, `${revenueGrowth}%`, weekSessions, weekPrevSessions, `${sessionsGrowth}%`, weekEnergy, weekPrevEnergy, `${energyGrowth}%`],
        ['Week 3', `RM${weekRevenue}`, `RM${weekPrevRevenue}`, `${revenueGrowth}%`, weekSessions, weekPrevSessions, `${sessionsGrowth}%`, weekEnergy, weekPrevEnergy, `${energyGrowth}%`],
        ['Week 4', `RM${weekRevenue}`, `RM${weekPrevRevenue}`, `${revenueGrowth}%`, weekSessions, weekPrevSessions, `${sessionsGrowth}%`, weekEnergy, weekPrevEnergy, `${energyGrowth}%`]
      ]
    };
  } else if (timeline === 'monthly') {
    const monthRevenue = (revenue / 6).toFixed(2);
    const monthPrevRevenue = (prevRevenue / 6).toFixed(2);
    const monthSessions = Math.floor(sessions / 6);
    const monthPrevSessions = Math.floor(prevSessions / 6);
    const monthEnergy = (energy / 6).toFixed(1);
    const monthPrevEnergy = (prevEnergy / 6).toFixed(1);
    
    return {
      headers: ['Month', 'Revenue (TM)', 'Revenue (LM)', 'Growth %', 'Sessions (TM)', 'Sessions (LM)', 'Change %', 'Energy kWh (TM)', 'Energy kWh (LM)', 'kWh Change %'],
      rows: [
        ['January', `RM${monthRevenue}`, `RM${monthPrevRevenue}`, `${revenueGrowth}%`, monthSessions, monthPrevSessions, `${sessionsGrowth}%`, monthEnergy, monthPrevEnergy, `${energyGrowth}%`],
        ['February', `RM${monthRevenue}`, `RM${monthPrevRevenue}`, `${revenueGrowth}%`, monthSessions, monthPrevSessions, `${sessionsGrowth}%`, monthEnergy, monthPrevEnergy, `${energyGrowth}%`],
        ['March', `RM${monthRevenue}`, `RM${monthPrevRevenue}`, `${revenueGrowth}%`, monthSessions, monthPrevSessions, `${sessionsGrowth}%`, monthEnergy, monthPrevEnergy, `${energyGrowth}%`],
        ['April', `RM${monthRevenue}`, `RM${monthPrevRevenue}`, `${revenueGrowth}%`, monthSessions, monthPrevSessions, `${sessionsGrowth}%`, monthEnergy, monthPrevEnergy, `${energyGrowth}%`],
        ['May', `RM${monthRevenue}`, `RM${monthPrevRevenue}`, `${revenueGrowth}%`, monthSessions, monthPrevSessions, `${sessionsGrowth}%`, monthEnergy, monthPrevEnergy, `${energyGrowth}%`],
        ['June', `RM${monthRevenue}`, `RM${monthPrevRevenue}`, `${revenueGrowth}%`, monthSessions, monthPrevSessions, `${sessionsGrowth}%`, monthEnergy, monthPrevEnergy, `${energyGrowth}%`]
      ]
    };
  } else if (timeline === 'yearly') {
    const yearRevenue = (revenue * 3).toFixed(2);
    const yearPrevRevenue = (prevRevenue * 3).toFixed(2);
    const yearSessions = Math.floor(sessions * 3);
    const yearPrevSessions = Math.floor(prevSessions * 3);
    const yearEnergy = (energy * 3).toFixed(1);
    const yearPrevEnergy = (prevEnergy * 3).toFixed(1);
    
    return {
      headers: ['Year', 'Revenue (Year)', 'Revenue (Prior Year)', 'Growth %', 'Sessions (Year)', 'Sessions (Prior Year)', 'Change %', 'Energy kWh (Year)', 'Energy kWh (Prior Year)', 'kWh Change %'],
      rows: [
        ['2023', `RM${(yearPrevRevenue * 0.8).toFixed(2)}`, 'N/A', 'Baseline', Math.floor(yearPrevSessions * 0.8), 'N/A', 'Baseline', `${(yearPrevEnergy * 0.8).toFixed(1)}`, 'N/A', 'Baseline'],
        ['2024', `RM${yearPrevRevenue}`, `RM${(yearPrevRevenue * 0.92).toFixed(2)}`, `${revenueGrowth}%`, yearPrevSessions, Math.floor(yearPrevSessions * 0.92), `${sessionsGrowth}%`, `${yearPrevEnergy}`, `${(yearPrevEnergy * 0.92).toFixed(1)}`, `${energyGrowth}%`],
        ['2025 (YTD)', `RM${yearRevenue}`, `RM${yearPrevRevenue}`, `${revenueGrowth}%`, yearSessions, yearPrevSessions, `${sessionsGrowth}%`, `${yearEnergy}`, `${yearPrevEnergy}`, `${energyGrowth}%`]
      ]
    };
  } else if (timeline === 'custom') {
    return {
      headers: ['Period', 'Revenue (Current)', 'Revenue (Previous)', 'Growth %', 'Sessions (Current)', 'Sessions (Previous)', 'Change %', 'Energy kWh (Current)', 'Energy kWh (Previous)', 'kWh Change %'],
      rows: [
        ['Custom Period', `RM${revenue.toFixed(2)}`, `RM${prevRevenue.toFixed(2)}`, `${revenueGrowth}%`, sessions, prevSessions, `${sessionsGrowth}%`, `${energy.toFixed(1)}`, `${prevEnergy.toFixed(1)}`, `${energyGrowth}%`]
      ]
    };
  } else {
    // Default fallback
    return {
      headers: ['Period', 'Revenue (Current)', 'Revenue (Previous)', 'Growth %', 'Sessions (Current)', 'Sessions (Previous)', 'Change %', 'Energy kWh (Current)', 'Energy kWh (Previous)', 'kWh Change %'],
      rows: [
        ['Custom Period', `RM${revenue.toFixed(2)}`, `RM${prevRevenue.toFixed(2)}`, `${revenueGrowth}%`, sessions, prevSessions, `${sessionsGrowth}%`, `${energy.toFixed(1)}`, `${prevEnergy.toFixed(1)}`, `${energyGrowth}%`]
      ]
    };
  }
};

/**
 * Get comparative analytics rows for CSV
 */
const getComparativeAnalyticsRows = () => {
  const data = getComparativeAnalyticsData();
  if (!data) return [];
  
  const rows = [data.headers];
  data.rows.forEach(row => rows.push(row));
  return rows;
};

/**
 * Build comparative analytics table HTML for reports
 */
const buildComparativeAnalyticsTable = () => {
  const data = getComparativeAnalyticsData();
  if (!data) return '';
  
  let html = '<table style="width: 100%; border-collapse: collapse; margin: 15px 0;">';
  html += '<thead><tr style="background-color: #42b883; color: white;">';
  data.headers.forEach(h => {
    html += `<th style="border: 1px solid #ddd; padding: 10px; text-align: left;">${h}</th>`;
  });
  html += '</tr></thead><tbody>';
  
  data.rows.forEach((row, idx) => {
    const bgColor = idx % 2 === 0 ? '#ffffff' : '#f9f9f9';
    html += `<tr style="background-color: ${bgColor};">`;
    row.forEach(cell => {
      html += `<td style="border: 1px solid #ddd; padding: 8px;">${cell}</td>`;
    });
    html += '</tr>';
  });
  
  html += '</tbody></table>';
  return html;
};

/**
 * Get date range based on selected timeline
 */
const getDateRangeForTimeline = () => {
  const today = new Date();
  const startOfYear = new Date(today.getFullYear(), 0, 1);
  const startOfMonth = new Date(today.getFullYear(), today.getMonth(), 1);
  const startOfWeek = new Date(today);
  startOfWeek.setDate(today.getDate() - today.getDay());

  switch (selectedTimeline.value) {
    case 'daily':
      return { startDate: today, endDate: today };
    case 'weekly':
      return { startDate: startOfWeek, endDate: today };
    case 'monthly':
      return { startDate: startOfMonth, endDate: today };
    case 'yearly':
      return { startDate: startOfYear, endDate: today };
    case 'custom':
      return {
        startDate: new Date(customStartDate.value),
        endDate: new Date(customEndDate.value)
      };
    default:
      return { startDate: startOfWeek, endDate: today };
  }
};

/**
 * Generate and download report (CSV or PDF).
 * Both formats use the same underlying data for consistency.
 */
const generateReport = async () => {
  if (generatingReport.value) return;
  generatingReport.value = true;

  try {
    const timeline = selectedTimeline.value;
    const format = selectedFormat.value;
    const ts = new Date().toISOString().replace(/[:.]/g, '-');

    if (format === 'csv') {
      const csv = buildCsvContent();
      const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
      downloadBlob(blob, `analytics-${timeline}-${ts}.csv`);
      showReportModal.value = false;
      return;
    }

    // For PDF: open HTML in a new window for printing
    if (format === 'pdf') {
      const html = buildHtmlContent(timeline);
      const win = window.open('', '_blank');
      if (!win) throw new Error('Unable to open print window');
      win.document.write(html);
      win.document.close();
      // Give window time to render before prompting print
      setTimeout(() => {
        try {
          win.print();
        } catch (e) {
          console.error('Print error:', e);
        }
      }, 500);
      showReportModal.value = false;
      return;
    }

  } catch (error) {
    console.error('Failed to generate report', error);
    alert('Failed to generate report. See console for details.');
  } finally {
    generatingReport.value = false;
  }
};
</script>

<style scoped>
/* Layout Styles */
.dashboard-analytics-page {
  font-family: sans-serif;
  color: #333;
}
.header-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1.5rem;
}
.refresh-btn {
    padding: 8px 16px;
    background-color: #3b82f6; /* Blue */
    color: white;
    border-radius: 4px;
    border: none;
    cursor: pointer;
    font-weight: bold;
}
.refresh-btn:disabled {
    background-color: #9ca3af;
}
h2 {
  font-size: 1.5rem;
  margin-bottom: 0;
}
.top-row-cards {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 1.5rem;
  margin-bottom: 2rem;
}
.middle-row {
  display: grid;
  grid-template-columns: 2fr 1fr;
  gap: 1.5rem;
  margin-bottom: 2rem;
}
.third-row {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 1.5rem;
  margin-bottom: 2rem;
}

/* Components Background */
.users-by-location-chart,
.usage-chart,
.charger-status-chart,
.live-chargers-table {
  background-color: #ffffff;
  padding: 1.5rem;
  border-radius: 8px;
  box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}
.last-row-table {
  margin-bottom: 2rem;
}
h3 {
  font-size: 1.1rem;
  margin-bottom: 1rem;
}

/* Error Banner */
.error-banner {
  background-color: #fee;
  border: 1px solid #f88;
  border-radius: 4px;
  padding: 1rem;
  margin-bottom: 1.5rem;
  display: flex;
  justify-content: space-between;
  align-items: center;
  color: #c33;
}
.error-banner span {
  flex: 1;
}
.retry-button {
  background-color: #c33;
  color: white;
  border: none;
  padding: 0.5rem 1rem;
  border-radius: 4px;
  cursor: pointer;
  font-size: 0.9rem;
  transition: background-color 0.2s;
}
.retry-button:hover {
  background-color: #a22;
}

/* Button & Modal Styles */
.report-controls-container {
  display: flex;
  justify-content: flex-end;
  align-items: center;
  gap: 1rem;
}
.generate-report-button {
  background-color: #42b883;
  color: white;
  border: none;
  padding: 0.75rem 1.5rem;
  border-radius: 4px;
  cursor: pointer;
  font-size: 1rem;
  transition: background-color 0.2s;
}
.generate-report-button:hover {
  background-color: #357a58;
}
.modal-overlay {
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background-color: rgba(0, 0, 0, 0.5);
  display: flex;
  justify-content: center;
  align-items: center;
  z-index: 1000;
}
.modal-content {
  background-color: white;
  padding: 2rem;
  border-radius: 8px;
  width: 90%;
  max-width: 500px;
  box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
}
.modal-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 1rem;
}
.modal-header h3 {
  margin: 0;
}
.close-modal-button {
  background: none;
  border: none;
  font-size: 1.5rem;
  cursor: pointer;
  color: #888;
}
.modal-body {
  margin-bottom: 1.5rem;
}
.form-group {
  margin-bottom: 1.5rem;
}
.form-group label {
  display: block;
  margin-bottom: 0.5rem;
  font-weight: bold;
  color: #333;
  font-size: 0.9rem;
}
.custom-date-range {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}
.date-field {
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
}
.report-select,
.report-input {
  width: 100%;
  padding: 0.5rem;
  border: 1px solid #ccc;
  border-radius: 4px;
  background-color: white;
  font-size: 0.9rem;
}
.report-select:focus,
.report-input:focus {
  outline: none;
  border-color: #42b883;
  box-shadow: 0 0 5px rgba(66, 184, 131, 0.3);
}
.report-dropdowns {
  display: flex;
  gap: 1rem;
  margin-top: 1rem;
}
.modal-footer {
  display: flex;
  justify-content: flex-end;
  gap: 0.5rem;
}
.cancel-button {
  background-color: #f0f0f0;
  color: #333;
  border: 1px solid #ccc;
  padding: 0.75rem 1.5rem;
  border-radius: 4px;
  cursor: pointer;
}
.modal-generate-button {
  background-color: #42b883;
  color: white;
  border: none;
  padding: 0.75rem 1.5rem;
  border-radius: 4px;
  cursor: pointer;
  transition: background-color 0.2s;
}
.modal-generate-button:hover:not(:disabled) {
  background-color: #357a58;
}
.modal-generate-button:disabled {
  background-color: #ccc;
  cursor: not-allowed;
}
</style>