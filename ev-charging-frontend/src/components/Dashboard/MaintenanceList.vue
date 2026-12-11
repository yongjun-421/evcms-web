<template>
  <div class="maintenance-list-container">
    <div class="table-header">
      <div class="table-title">Alert List</div>
    </div>
    <div class="table-wrapper">
      <table class="maintenance-alert-table">
        <thead>
          <tr>
            <th></th> 
            <th>Chargers</th>
            <th>Problem Found</th>
            <th>Date</th>
            <th>Risk Level</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="alert in alerts" :key="alert.id">
            <td><i class="alert-icon">⚠️</i></td>
            <td>
              <div class="charger-info">
                <div class="charger-name">{{ alert.charger }}</div>
                <div class="charger-id">ID: <strong>{{ alert.id }}</strong></div>
              </div>
            </td>
            
            <td class="problem-text">{{ alert.problem }}</td>
            <td>{{ formatDate(alert.date) }}</td>
            <td>
              <span :class="['alert-status-badge', getBadgeClass(alert.risk)]">
                {{ alert.risk }}
              </span>
            </td>
          </tr>
          
          <tr v-if="alerts.length === 0">
            <td colspan="5" class="no-alerts-message">No pending alerts. Systems nominal.</td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

<script setup>
defineProps({
  alerts: {
    type: Array,
    default: () => []
  }
});

// --- Date Formatter (Day/Month/Year) ---
const formatDate = (dateString) => {
  if (!dateString) return 'N/A';
  
  return new Date(dateString).toLocaleDateString('en-GB');
};

const getBadgeClass = (risk) => {
  if (!risk) return 'pending';  
  if (risk === 'High') return 'critical';
  
  return 'pending';
};
</script>

<style scoped>
.maintenance-list-container {
  background: #fff;
  border-radius: 8px;
  box-shadow: 0 2px 4px rgba(0,0,0,0.1);
  display: flex;
  flex-direction: column;
  height: 100%;
  overflow: hidden;
}

.table-header {
  padding: 15px;
  border-bottom: 1px solid #eee;
  background-color: #fff;
}

.table-title {
  font-size: 1.1rem;
  font-weight: bold;
  color: #333;
}

.table-wrapper {
  flex-grow: 1;
  overflow-y: auto;
  height: 144px; 
}

.maintenance-alert-table {
  width: 100%;
  border-collapse: collapse;
}

.maintenance-alert-table thead th {
  position: sticky;
  top: 0;
  text-align: left;
  padding: 10px 12px;
  background-color: #d4edda;
  font-weight: 600;
  color: #2f854a;
  border-bottom: 1px solid #c3e6cb;
  z-index: 10;
}

.maintenance-alert-table thead th:first-child {
  width: 30px;
  text-align: center;
}

.maintenance-alert-table tbody tr {
  background-color: #ffffff;
  border-bottom: 1px solid #eee;
}

.maintenance-alert-table tbody tr:last-child {
  border-bottom: none;
}

.maintenance-alert-table tbody td {
  text-align: left;
  padding: 10px 12px;
  color: #555;
  vertical-align: middle;
}

.maintenance-alert-table tbody td:first-child {
  text-align: center;
}

.alert-icon {
  font-size: 1.2rem;
}

.problem-text {
  color: #d9534f;
  font-weight: 500;
}

.no-alerts-message {
  text-align: center;
  padding: 20px;
  color: #999;
  font-style: italic;
}

.alert-status-badge {
  padding: 4px 8px;
  border-radius: 4px;
  font-size: 0.85rem;
  font-weight: 600;
}

.alert-status-badge.critical {
  background-color: #f8d7da;
  color: #721c24;
}

.alert-status-badge.pending {
  background-color: #e2e3e5;
  color: #383d41;
}

.charger-info {
  display: flex;
  flex-direction: column;
  gap: 2px;
}
.charger-name {
  font-weight: 600;
  color: #333;
}
.charger-id {
  font-size: 0.85em;
  color: #777;
}
</style>