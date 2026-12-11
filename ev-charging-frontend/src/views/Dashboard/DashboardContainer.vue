<template>
  <div>
    <header class="flex justify-between items-center mb-8 border-b border-gray-300 pb-5">
      <h1 class="text-3xl font-bold text-gray-900">
        Dashboard
      </h1>
      <div>
      </div>
    </header>

    <div class="tabs-container mb-6">
      <button
        v-for="tab in tabs"
        :key="tab.name"
        @click="switchTab(tab)"
        :class="[
          'tab-button',
          { 'tab-active': currentTab === tab.name }
        ]"
      >
        {{ tab.name }}
      </button>
    </div>

    <div class="bg-white rounded-lg shadow-md p-8">
      <div class="dashboard-content">
        <component :is="currentView" />
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, markRaw } from 'vue';
import AnalyticalDashboard from './AnalyticalDashboard.vue';
import UsageAnalysis from './UsageAnalysis.vue';
import PredictiveMaintenance from './PredictiveMaintenance.vue';

const currentTab = ref('Analytical Dashboard');

const tabs = [
  { name: 'Analytical Dashboard', component: markRaw(AnalyticalDashboard) },
  { name: 'Usage Analysis', component: markRaw(UsageAnalysis) },
  { name: 'Predictive Maintenance', component: markRaw(PredictiveMaintenance) }
];

const currentView = ref(markRaw(AnalyticalDashboard));

const switchTab = (tab) => {
  currentTab.value = tab.name;
  currentView.value = tab.component;
};
</script>

<style scoped>
.tabs-container {
  display: flex;
  gap: 1rem;
  border-bottom: 2px solid #e5e7eb;
}

.tab-button {
  padding: 0.75rem 1rem;
  font-size: 1rem;
  font-weight: 500;
  color: #6b7280;
  cursor: pointer;
  border: none;
  background-color: transparent;
  transition: all 0.3s ease;
  border-bottom: 2px solid transparent;
  margin-bottom: -2px;
}

.tab-button:hover {
  color: #1f2937;
}

.tab-active {
  color: #10b981;
  border-bottom-color: #10b981;
  font-weight: 600;
}

.dashboard-content {
  padding-top: 1.5rem;
}
</style>
