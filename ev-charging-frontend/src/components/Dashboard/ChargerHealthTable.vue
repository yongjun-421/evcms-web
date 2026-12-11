<template>
  <div class="table-container">
    <div class="table-header-options">
      <div class="tabs">
        <button
          class="tab-button"
          :class="{ active: activeLocation === 'All' }"
          @click="filterByLocation('All')"
        >
          All
        </button>
        <div v-for="location in selectedLocations" :key="location" class="location-tab">
          <button 
            class="tab-button"
            :class="{ active: activeLocation === location }"
            @click="filterByLocation(location)"
          >
            {{ location }}
          </button>
          <button class="tab-close-button" @click="removeLocation(location)">
            &times;
          </button>
        </div>
        
        <button class="add-location-button" @click="openPopup">
          + Add Location
        </button>
      </div>

      <div class="search-bar">
        <input
          type="text"
          v-model="searchTerm"
          placeholder="Search chargers/ID..."
          class="search-input"
        />
      </div>
    </div>
    
    <div class="table-scroll-wrapper">
      <table class="charger-details-table">
        <thead>
          <tr>
            <th>Chargers</th>
            <th>Last Maintenance</th>
            <th>Voltage Instability</th>
            <th>Temperature</th>
            <th>Risk Level</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="charger in paginatedChargers" :key="charger.id">
            <td>
              <div class="charger-info">
                <div>
                  <span class="label">Station:</span>
                  <strong>{{ charger.name }}</strong>
                </div>
                <div>
                  <span class="label">ID:</span>
                  <strong>{{ charger.id }}</strong>
                </div>
                <div class="location-subtext" :title="charger.full_address">
                  {{ charger.full_address }}
                </div>
              </div>
            </td>
            <td>{{ formatDate(charger.last_maintenance) }}</td>
            <td>{{ formatNumber(charger.voltage) }}</td>
            <td>{{ formatNumber(charger.temperature) }} °C</td>
            <td>
              <span :class="['status-badge', getBadgeClass(charger.risk_level)]">
                {{ charger.risk_level }}
              </span>
            </td>
          </tr>
          <tr v-if="filteredChargers.length === 0">
            <td colspan="5" class="no-data">No data available for selected criteria.</td>
          </tr>
        </tbody>
      </table>
    </div>

    <div class="table-footer">
      <span>Showing {{ startIndex + 1 }} to {{ endIndex }} of {{ filteredChargers.length }} entries</span>
      <div class="pagination">
        <button class="page-button" @click="goToPage(currentPage - 1)" :disabled="currentPage === 1">&lt;</button>
        <button
          v-for="page in displayedPages"
          :key="page"
          class="page-button"
          :class="{ active: currentPage === page }"
          @click="goToPage(page)"
        >
          {{ page }}
        </button>
        <button class="page-button" @click="goToPage(currentPage + 1)" :disabled="currentPage === totalPages">&gt;</button>
      </div>
    </div>

    <div v-if="showPopup" class="modal-overlay" @click.self="showPopup = false">
      <div class="modal-content">
        <h3>Choose Locations</h3>
        <div class="location-list">
          <label v-for="location in availableLocations" :key="location" class="location-item">
            <input
              type="checkbox"
              :value="location"
              v-model="tempSelectedLocations"
            />
            {{ location }}
          </label>
        </div>
        <div class="modal-actions">
          <button @click="showPopup = false" class="cancel-modal-button">Cancel</button>
          <button @click="saveLocations" class="close-modal-button">Done</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue';

const props = defineProps({
  chargers: {
    type: Array,
    default: () => []
  }
});

// --- Filtering Logic ---
const showPopup = ref(false);
const activeLocation = ref('All');
const searchTerm = ref('');
const selectedLocations = ref([]); 
const tempSelectedLocations = ref([]);
const availableLocations = computed(() => {
  const locations = new Set(props.chargers.map(charger => charger.location || 'Unknown'));
  return [...locations].sort();
});

const filteredChargers = computed(() => {
  let list = props.chargers;
  
  if (activeLocation.value !== 'All') {
    list = list.filter(charger => charger.location === activeLocation.value);
  }

  if (searchTerm.value) {
    const term = searchTerm.value.toLowerCase();
    list = list.filter(charger => 
      (charger.name && charger.name.toLowerCase().includes(term)) ||
      (charger.risk_level && charger.risk_level.toLowerCase().includes(term)) ||
      (charger.id && charger.id.toString().includes(term)) ||
      (charger.full_address && charger.full_address.toLowerCase().includes(term))
    );
  }
  
  return list;
});

// --- Formatting Helpers ---
const formatDate = (dateString) => {
  if (!dateString) return 'N/A';
  return new Date(dateString).toLocaleDateString('en-GB');
};

const formatNumber = (num) => {
  return num ? parseFloat(num).toFixed(2) : '0.00';
};

// --- BADGE LOGIC ---
const getBadgeClass = (risk) => {
  if (!risk) return 'low';
  return risk === 'High' ? 'high' : 'low';
};

// --- Tab & Popup Logic ---
const saveLocations = () => {
  selectedLocations.value = [...tempSelectedLocations.value];
  showPopup.value = false;
  activeLocation.value = selectedLocations.value.length > 0 ? selectedLocations.value[0] : 'All';
  currentPage.value = 1;
};

const filterByLocation = (location) => {
  activeLocation.value = location;
  currentPage.value = 1; 
  searchTerm.value = '';
};

const removeLocation = (locationToRemove) => {
  const index = selectedLocations.value.indexOf(locationToRemove);
  if (index > -1) selectedLocations.value.splice(index, 1);
  
  const tempIndex = tempSelectedLocations.value.indexOf(locationToRemove);
  if (tempIndex > -1) tempSelectedLocations.value.splice(tempIndex, 1);
  
  if (activeLocation.value === locationToRemove) {
    activeLocation.value = selectedLocations.value.length > 0 ? selectedLocations.value[0] : 'All';
  }
  currentPage.value = 1;
};

const openPopup = () => {
  tempSelectedLocations.value = [...selectedLocations.value];
  showPopup.value = true;
};

// --- Pagination Logic ---
const currentPage = ref(1);
const itemsPerPage = 5;

const totalPages = computed(() => Math.ceil(filteredChargers.value.length / itemsPerPage));

const paginatedChargers = computed(() => {
  const start = (currentPage.value - 1) * itemsPerPage;
  const end = start + itemsPerPage;
  return filteredChargers.value.slice(start, end);
});

const startIndex = computed(() => (currentPage.value - 1) * itemsPerPage);

const endIndex = computed(() => {
  const end = startIndex.value + paginatedChargers.value.length;
  return Math.min(end, filteredChargers.value.length);
});

const displayedPages = computed(() => {
  const pages = [];
  let startPage = Math.max(1, currentPage.value - 1);
  let endPage = Math.min(totalPages.value, startPage + 2);
  if (endPage - startPage < 2) startPage = Math.max(1, endPage - 2);
  for (let i = startPage; i <= endPage; i++) pages.push(i);
  return pages;
});

const goToPage = (page) => {
  if (page >= 1 && page <= totalPages.value) currentPage.value = page;
};
</script>

<style scoped>
.table-scroll-wrapper::-webkit-scrollbar { width: 8px; }
.table-scroll-wrapper::-webkit-scrollbar-track { background: #f1f1f1; border-radius: 10px; }
.table-scroll-wrapper::-webkit-scrollbar-thumb { background: #a8a8a8; border-radius: 10px; }
.table-scroll-wrapper::-webkit-scrollbar-thumb:hover { background: #888; }

.table-container {
  padding: 1rem;
  background-color: #ffffff;
  border-radius: 8px;
  box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
  min-height: 500px;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
}

.table-header-options {
  display: flex;
  justify-content: space-between; 
  align-items: center; 
  margin-bottom: 1.5rem;
  flex-wrap: wrap; 
}

.tabs { display: flex; gap: 5px; align-items: center; flex-wrap: wrap; }

.tab-button {
  background-color: #f0f2f5;
  color: #555;
  border: 1px solid #ddd;
  padding: 0.5rem 1rem;
  border-radius: 5px;
  cursor: pointer;
  font-size: 0.9rem;
  transition: background-color 0.2s, color 0.2s;
}
.tab-button:hover { background-color: #e0e0e0; }
.tab-button.active { background-color: #4CAF50; color: white; border-color: #81C784; }

.location-tab {
  display: flex;
  align-items: center;
  border: 1px solid #81C784;
  border-radius: 5px;
  position: relative;
  overflow: hidden;
}
.location-tab .tab-button {
  border: none; border-radius: 0; background-color: #81C784; color: white; padding: 0.5rem 1rem; padding-right: 25px; 
}
.location-tab .tab-button.active { background-color: #81C784; color: white; }

.tab-close-button {
  position: absolute; right: 0; top: 0; bottom: 0; background: none; color: #fff; border: none;
  padding: 0.5rem 0.75rem; cursor: pointer; font-size: 1rem; line-height: 1;
  display: flex; align-items: center; justify-content: center; transition: background-color 0.2s, color 0.2s;
}
.tab-close-button:hover { background-color: #b2e2b4; color: white; }

.add-location-button {
  background-color: #e0e0e0; border: 1px solid #ccc; padding: 0.5rem 1rem; border-radius: 5px;
  cursor: pointer; font-size: 0.9rem; color: #555; transition: background-color 0.2s;
}
.add-location-button:hover { background-color: #d0d0d0; }

.search-bar { display: flex; align-items: center; }
.search-input {
  padding: 0.5rem 1rem; border: 1px solid #ddd; border-radius: 5px; font-size: 0.9rem; width: 200px; transition: border-color 0.2s;
}
.search-input:focus { outline: none; border-color: #007bff; }

.table-scroll-wrapper { flex-grow: 1; overflow-y: auto; }

.charger-details-table { width: 100%; border-collapse: separate; border-spacing: 0 8px; }
.charger-details-table thead th {
  text-align: left; padding: 12px 15px; background-color: #f7f7f7; font-weight: 600;
  color: #555; border-bottom: 1px solid #e0e0e0; position: sticky; top: 0; z-index: 10;
}
.charger-details-table tbody tr { background-color: #ffffff; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05); border-radius: 8px; }
.charger-details-table tbody td { text-align: left; padding: 12px 15px; border-bottom: 1px solid #eee; vertical-align: middle; }
.charger-details-table tbody tr td:first-child { border-top-left-radius: 8px; border-bottom-left-radius: 8px; }
.charger-details-table tbody tr td:last-child { border-top-right-radius: 8px; border-bottom-right-radius: 8px; }

.charger-info {
  display: flex;
  flex-direction: column;
  gap: 3px;
}
.label {
  color: #777;
  font-size: 0.85rem;
  margin-right: 5px;
}
.location-subtext {
  font-size: 0.8em; 
  color: #999; 
  margin-top: 4px;
  line-height: 1.2;
}

.status-badge {
  padding: 4px 8px; border-radius: 12px; font-size: 0.8rem; font-weight: bold; color: white;
  display: inline-block; width: auto; min-width: 70px; text-align: center;
}
.status-badge.low { background-color: #4CAF50; }
.status-badge.high { background-color: #dc3545; }

.no-data { text-align: center; font-style: italic; padding: 20px; color: #777; }
.table-footer { display: flex; justify-content: space-between; align-items: center; font-size: 0.9rem; color: #666; margin-top: 1rem; }

.pagination { display: flex; gap: 5px; }
.page-button { background-color: #fff; border: 1px solid #ddd; padding: 0.5rem 0.8rem; border-radius: 4px; cursor: pointer; font-size: 0.9rem; color: #555; }
.page-button.active { background-color: #007bff; color: white; border-color: #007bff; }
.page-button:hover:not(.active) { background-color: #f0f0f0; }
.page-button:disabled { cursor: not-allowed; opacity: 0.6; }

.modal-overlay {
  position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0, 0, 0, 0.5);
  display: flex; justify-content: center; align-items: center; z-index: 1000;
}
.modal-content {
  background: #fff; padding: 2rem; border-radius: 8px; box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
  width: 90%; max-width: 400px; text-align: center;
}
.modal-content h3 { margin-top: 0; margin-bottom: 1.5rem; color: #333; }
.location-list { display: flex; flex-direction: column; gap: 10px; margin-bottom: 1.5rem; text-align: left; max-height: 200px; overflow-y: auto; }
.location-item { display: flex; align-items: center; gap: 10px; font-size: 1rem; }
.close-modal-button {
  background-color: #007bff; color: white; border: none; padding: 0.75rem 1.5rem;
  border-radius: 5px; cursor: pointer; font-size: 1rem; transition: background-color 0.2s;
}
.close-modal-button:hover { background-color: #0056b3; }
.cancel-modal-button {
  background-color: #ccc; color: white; border: none; padding: 0.75rem 1.5rem;
  border-radius: 5px; cursor: pointer; font-size: 1rem;
}
</style>