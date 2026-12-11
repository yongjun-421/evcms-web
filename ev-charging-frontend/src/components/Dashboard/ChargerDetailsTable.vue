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
          placeholder="Search station or ID..."
          class="search-input"
        />
      </div>
    </div>

    <div class="table-scroll-wrapper">
      <table class="charger-details-table">
        <thead>
          <tr>
            <th>Charger</th>
            <th>Daily Usage</th>
            <th>Total Usage</th>
            <th>Peak Hours</th>
            <th class="status-column-header">Status</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="charger in paginatedChargers" :key="charger.id">
            <td>
              <div class="charger-info">
                <div>
                  <span class="label">Station:</span>
                  <strong>{{ charger.station_name }}</strong>
                </div>
                <div class="sub-info">
                  <span class="label">ID:</span>
                  <strong>{{ charger.charger_id }}</strong>
                </div>
                <div class="address-subtext" :title="charger.full_address">
                   {{ charger.full_address }}
                </div>
              </div>
            </td>

            <td>{{ charger.daily_usage }} Sessions</td>
            <td>{{ charger.total_usage }} Sessions</td>
            <td>{{ charger.peak_hours }}</td>
            
            <td>
              <span :class="['status-badge', getStatusClass(charger.status)]">
                {{ charger.status }}
              </span>
            </td>
          </tr>
          <tr v-if="filteredChargers.length === 0">
            <td colspan="5" class="no-data">No data available.</td>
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
        <h3>Choose Region</h3>
        <div class="location-list">
          <label v-for="location in computedAvailableLocations" :key="location" class="location-item">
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
import { ref, onMounted, computed } from 'vue';
import api from '@/services/api';

// --- State ---
const allChargers = ref([]);
const activeLocation = ref('All');
const searchTerm = ref('');

// Tab State
const selectedLocations = ref([]); 
const showPopup = ref(false);
const tempSelectedLocations = ref([]);

// --- API ---
const fetchChargers = async () => {
  try {
    const response = await api.get('/dashboard/usage-analysis/details');
    allChargers.value = response.data;
  } catch (e) {
    console.error(e);
  }
};

const computedAvailableLocations = computed(() => {
  // Collect unique STATES/CITIES (from the new 'location' field)
  const locs = new Set(allChargers.value.map(c => c.location || 'Unknown'));
  return [...locs].sort();
});

const filteredChargers = computed(() => {
  let list = allChargers.value;

  // Filter by State/City
  if (activeLocation.value !== 'All') {
    list = list.filter(c => c.location === activeLocation.value);
  }

  // Filter by Search
  if (searchTerm.value) {
    const term = searchTerm.value.toLowerCase();
    list = list.filter(c => 
      c.station_name.toLowerCase().includes(term) || 
      c.charger_id.toString().includes(term) ||
      c.full_address.toLowerCase().includes(term)
    );
  }
  return list;
});

// --- Pagination ---
const currentPage = ref(1);
const itemsPerPage = 5;

const totalPages = computed(() => Math.ceil(filteredChargers.value.length / itemsPerPage) || 1);

const paginatedChargers = computed(() => {
  const start = (currentPage.value - 1) * itemsPerPage;
  const end = start + itemsPerPage;
  return filteredChargers.value.slice(start, end);
});

const startIndex = computed(() => (currentPage.value - 1) * itemsPerPage);
const endIndex = computed(() => Math.min(startIndex.value + itemsPerPage, filteredChargers.value.length));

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

// --- Actions ---
const filterByLocation = (loc) => {
  activeLocation.value = loc;
  currentPage.value = 1;
};

const removeLocation = (loc) => {
  selectedLocations.value = selectedLocations.value.filter(l => l !== loc);
  if (activeLocation.value === loc) activeLocation.value = 'All';
};

const openPopup = () => {
  tempSelectedLocations.value = [...selectedLocations.value];
  showPopup.value = true;
};

const saveLocations = () => {
  selectedLocations.value = [...tempSelectedLocations.value];
  if (activeLocation.value !== 'All' && !selectedLocations.value.includes(activeLocation.value)) {
    activeLocation.value = 'All';
  }
  showPopup.value = false;
};

const getStatusClass = (status) => {
  if (status === 'Normal') return 'status-green';
  if (status === 'Underused') return 'status-yellow';
  if (status === 'Overused') return 'status-red';
  if (status === 'Out of Order') return 'status-red';
  return 'status-grey';
};

onMounted(fetchChargers);
</script>

<style scoped>
.table-container { background: #fff; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); min-height: 500px; display: flex; flex-direction: column; justify-content: space-between; }
.table-header-options { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; }
.tabs { display: flex; gap: 5px; align-items: center; flex-wrap: wrap; }
.tab-button { background-color: #f0f2f5; color: #555; border: 1px solid #ddd; padding: 0.5rem 1rem; border-radius: 5px; cursor: pointer; transition: 0.2s; }
.tab-button.active { background-color: #4CAF50; color: white; border-color: #81C784; }
.location-tab { display: flex; align-items: center; border: 1px solid #81C784; border-radius: 5px; overflow: hidden; }
.location-tab .tab-button { border: none; border-radius: 0; background-color: #81C784; color: white; padding-right: 25px; }
.tab-close-button { margin-left: -20px; background: none; border: none; color: #fff; cursor: pointer; font-size: 1rem; z-index: 2; padding: 0 5px; }
.add-location-button { background-color: #e0e0e0; border: 1px solid #ccc; padding: 0.5rem 1rem; border-radius: 5px; cursor: pointer; }
.search-bar .search-input { padding: 0.5rem 1rem; border: 1px solid #ddd; border-radius: 5px; width: 200px; }
.table-scroll-wrapper { flex-grow: 1; overflow-y: auto; }
.charger-details-table { width: 100%; border-collapse: separate; border-spacing: 0 8px; }
.charger-details-table th { text-align: left; padding: 12px 15px; background-color: #f7f7f7; font-weight: 600; color: #555; }
.charger-details-table td { padding: 12px 15px; border-bottom: 1px solid #eee; vertical-align: middle; background: #fff; }

.charger-info { display: flex; flex-direction: column; gap: 2px; }
.label { color: #888; font-size: 0.8rem; margin-right: 5px; }
.sub-info { font-size: 0.9rem; color: #555; }
.address-subtext { font-size: 0.75rem; color: #999; margin-top: 4px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 250px; }

.status-badge { padding: 4px 8px; border-radius: 12px; font-size: 0.8rem; font-weight: bold; color: white; display: inline-block; width: auto; min-width: 80px; text-align: center; }
.status-green { background-color: #28a745; }
.status-yellow { background-color: #ffc107; color: #333; }
.status-red { background-color: #dc3545; }
.status-grey { background-color: #999; }

.no-data { text-align: center; padding: 20px; color: #777; font-style: italic; }
.table-footer { display: flex; justify-content: space-between; margin-top: 1rem; color: #666; font-size: 0.9rem; }
.pagination { display: flex; gap: 5px; }
.page-button { background: #fff; border: 1px solid #ddd; padding: 0.5rem 0.8rem; border-radius: 4px; cursor: pointer; }
.page-button.active { background-color: #007bff; color: white; border-color: #007bff; }
.page-button:disabled { opacity: 0.6; cursor: not-allowed; }

.modal-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); display: flex; justify-content: center; align-items: center; z-index: 1000; }
.modal-content { background: #fff; padding: 2rem; border-radius: 8px; width: 90%; max-width: 400px; text-align: center; }
.location-list { display: flex; flex-direction: column; gap: 10px; margin-bottom: 1.5rem; text-align: left; max-height: 200px; overflow-y: auto; }
.location-item { display: flex; gap: 10px; cursor: pointer; }
.modal-actions { display: flex; justify-content: center; gap: 1rem; }
.close-modal-button { background-color: #007bff; color: white; border: none; padding: 0.75rem 1.5rem; border-radius: 5px; cursor: pointer; }
.cancel-modal-button { background-color: #ccc; color: white; border: none; padding: 0.75rem 1.5rem; border-radius: 5px; cursor: pointer; }
</style>