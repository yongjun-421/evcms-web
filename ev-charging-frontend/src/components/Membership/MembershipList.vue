<template>
  <div class="overflow-x-auto">
    <table class="min-w-full divide-y divide-gray-200">
      <thead class="bg-gray-50">
        <tr>
          <!-- Checkbox Header -->
          <th v-if="!isHistory" class="w-12 px-4 py-3">
            <input type="checkbox" :checked="isAllSelected" @change="toggleSelectAll"
              class="h-4 w-4 rounded border-gray-300 text-green-600 focus:ring-green-500 accent-green-600" />
          </th>
          <!-- Dynamic Headers -->
          <th v-for="header in headers" :key="header.key"
            class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer hover:bg-gray-100"
            @click="$emit('sort', header.key)">
            <div class="flex items-center space-x-1">
              <span>{{ header.label }}</span>
              <svg v-if="sortBy === header.key" class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none"
                viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round"
                  :d="sortOrder === 'asc' ? 'M5 15l7-7 7 7' : 'M19 9l-7 7-7-7'" />
              </svg>
            </div>
          </th>
          <th v-if="showActions" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
            Actions</th>
        </tr>
      </thead>

      <tbody class="bg-white divide-y divide-gray-200">
        <tr v-if="!items || items.length === 0">
          <td :colspan="headers.length + 2" class="px-6 py-4 text-center text-gray-500">No items found.</td>
        </tr>

        <tr v-for="item in items" :key="getUniqueKey(item)" class="hover:bg-gray-50"
          :class="{ 'bg-green-50': selectedItems.includes(getUniqueKey(item)) }">

          <td v-if="!isHistory" class="w-12 px-4 py-4">
            <input type="checkbox" :value="getUniqueKey(item)" v-model="selectedItemModels"
              class="h-4 w-4 rounded border-gray-300 text-green-600 focus:ring-green-500 accent-green-600" />
          </td>

          <!-- Dynamic Data Cells -->
          <td v-for="header in headers" :key="header.key" class="px-4 py-4 whitespace-nowrap text-sm text-gray-500">
            <span v-if="header.key === 'status'" :class="getStatusClass(item.status)"
              class="px-2.5 py-1 text-xs font-semibold rounded-full capitalize">
              {{ item.status }}
            </span>

            <span v-else-if="header.key === 'start_point'">
              {{ item.start_point ?? '-' }}
            </span>

            <span v-else-if="header.key === 'end_point'">
              {{ item.end_point === null ? '∞' : item.end_point }}
            </span>

            <span
              v-else-if="['id', 'name', 'tierName', 'tier_name', 'planName', 'plan_name', 'recordId'].includes(header.key)"
              class="font-medium text-gray-900">
              {{ item[header.key] }}
            </span>

            <span v-else-if="header.key === 'duration_in_days'">
              {{ item.duration_value }} {{ item.duration_unit }}
            </span>

            <span v-else-if="header.key.includes('date')">
              {{ formatDateSimple(item[header.key]) }}
            </span>
            
            <!-- Default Case -->
            <span v-else>
              {{ item[header.key] }}
            </span>
          </td>

          <!-- Actions Cell -->
          <td v-if="showActions" class="px-6 py-4 whitespace-nowrap text-sm font-medium">
            <div class="flex items-center space-x-3">
              <div v-if="isHistory">
                <button @click="$emit('view', item)" class="text-gray-400 hover:text-green-600" title="View Details">
                  <!-- Eye Icon -->
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round"
                      d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                  </svg>
                </button>
              </div>
              <div v-else class="flex items-center space-x-3">
                <button @click="$emit('edit', item)" class="text-gray-400 hover:text-green-600" title="Edit Item">
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                      d="M11 5H6a2 2 0 0 0-2 2v11a2 2 0 0 0 2 2h11a2 2 0 0 0 2-2v-5m-1.414-9.414a2 2 0 1 1 2.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                  </svg>
                </button>
                <button @click="$emit('delete', item)" class="text-gray-400 hover:text-red-600" title="Delete Item">
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                      d="M19 7l-.867 12.142A2 2 0 0 1 16.138 21H7.862a2 2 0 0 1-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v3M4 7h16" />
                  </svg>
                </button>
              </div>
            </div>
          </td>
        </tr>
      </tbody>
    </table>
  </div>

  <!-- Pagination -->
  <div v-if="props.totalItems > 0" class="bg-white px-6 py-4 border-t border-gray-200">
    <div class="flex items-center justify-between">
      <div class="text-sm text-gray-700">
        Showing data {{ (currentPage - 1) * itemsPerPage + 1 }} to {{ Math.min(currentPage * itemsPerPage,
        props.totalItems) }} of {{ props.totalItems }} entries
      </div>
      <div class="flex items-center space-x-1">
        <button @click="$emit('page-change', currentPage - 1)" :disabled="currentPage === 1"
          class="p-2 rounded-md hover:bg-gray-100 disabled:opacity-50 disabled:cursor-not-allowed">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
            <path fill-rule="evenodd"
              d="M12.707 5.293a1 1 0 0 1 0 1.414L9.414 10l3.293 3.293a1 1 0 0 1-1.414 1.414l-4-4a1 1 0 0 1 0-1.414l4-4a1 1 0 0 1 1.414 0Z"
              clip-rule="evenodd" />
          </svg>
        </button>
        <button v-for="page in visiblePages" :key="page" @click="$emit('page-change', page)"
          :class="['px-3 py-1 rounded-md text-sm', currentPage === page ? 'bg-green-500 text-white font-bold' : 'hover:bg-gray-100']">
          {{ page }}
        </button>
        <button @click="$emit('page-change', currentPage + 1)" :disabled="currentPage === totalPages"
          class="p-2 rounded-md hover:bg-gray-100 disabled:opacity-50 disabled:cursor-not-allowed">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
            <path fill-rule="evenodd"
              d="M7.293 14.707a1 1 0 0 1 0-1.414L10.586 10 7.293 6.707a1 1 0 0 1 1.414-1.414l4 4a1 1 0 0 1 0 1.414l-4 4a1 1 0 0 1-1.414 0Z"
              clip-rule="evenodd" />
          </svg>
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import { formatDateSimple } from '@/utils/dateFormatter';


const props = defineProps({
  items: { type: Array, default: () => [] },
  headers: { type: Array, required: true },
  isHistory: { type: Boolean, default: false },
  showActions: { type: Boolean, default: true },
  searchQuery: String,
  statusFilter: String,
  currentPage: Number,
  itemsPerPage: Number,
  totalItems: Number, 
  sortBy: String,
  sortOrder: String,
  selectedItems: {
    type: Array,
    default: () => [] 
  },
});

const emit = defineEmits(['edit', 'delete', 'view', 'page-change', 'sort', 'update:selectedItems']);

const getUniqueKey = (item) => item.id || item.record_id; // Fallback just in case

const getStatusClass = (status) => {
  if (status === 'active') return 'bg-green-100 text-green-700';
  if (status === 'inactive') return 'bg-red-100 text-red-700';
  return 'bg-gray-100 text-gray-700';
};

// --- PAGINATION COMPUTED PROPERTIES ---

const totalPages = computed(() => {
  if (!props.totalItems || !props.itemsPerPage) return 0;
  return Math.ceil(props.totalItems / props.itemsPerPage);
});

const visiblePages = computed(() => {
  const pages = [];
  const total = totalPages.value;
  const current = props.currentPage;

  // Logic to show a window of pages (e.g., 1, 2, 3, 4, 5)
  let startPage = Math.max(1, current - 1);
  let endPage = Math.min(total, startPage + 2);

  if (endPage - startPage < 2 && total > 2) {
    startPage = Math.max(1, endPage - 2);
  }

  for (let i = startPage; i <= endPage; i++) {
    pages.push(i);
  }
  return pages;
});

// --- SELECTION LOGIC ---
// Handles the v-model binding for the selection checkboxes
const selectedItemModels = computed({
  get: () => props.selectedItems,
  set: (value) => emit('update:selectedItems', value),
});

// Determines if the "select all" checkbox should be checked
const isAllSelected = computed(() => {
  const currentIds = props.items.map(item => getUniqueKey(item));
  return currentIds.length > 0 && currentIds.every(id => props.selectedItems.includes(id));
});

// Handles the logic for the "select all" checkbox click event
function toggleSelectAll() {
  const currentIds = props.items.map(item => item.id || item.record_id);
  if (isAllSelected.value) {
    // Unselect all items on the current page
    const newSelection = props.selectedItems.filter(id => !currentIds.includes(id));
    emit('update:selectedItems', newSelection);
  } else {
    // Select all items on the current page
    const newSelection = [...new Set([...props.selectedItems, ...currentIds])];
    emit('update:selectedItems', newSelection);
  }
}
</script>