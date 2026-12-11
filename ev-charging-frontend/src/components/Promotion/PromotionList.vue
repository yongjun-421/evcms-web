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
            class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider" :class="[

              // By default (if undefined), columns are sortable.
              header.sortable !== false ? 'cursor-pointer hover:bg-gray-100' : ''
            ]" @click="header.sortable !== false && $emit('sort', header.key)">
            <div class="flex items-center space-x-1">
              <span>{{ header.label }}</span>

              <!-- Sort Icon: Only show if sortable AND currently sorted by this key -->
              <svg v-if="header.sortable !== false && sortBy === header.key" class="w-4 h-4"
                xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2"
                stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round"
                  :d="sortOrder === 'asc' ? 'M5 15l7-7 7 7' : 'M19 9l-7 7-7-7'" />
              </svg>
            </div>
          </th>
          <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
        </tr>
      </thead>

      <tbody class="bg-white divide-y divide-gray-200">
        <!-- Empty State -->
        <tr v-if="!items || items.length === 0">
          <td :colspan="headers.length + 2" class="px-6 py-4 text-center text-gray-500">No items found.</td>
        </tr>
        <tr v-for="item in items" :key="getUniqueKey(item)" class="hover:bg-gray-50"
          :class="{ 'bg-green-50': selectedItems.includes(getUniqueKey(item)) }">

          <!-- Checkbox Cell -->
          <td v-if="!isHistory" class="w-12 px-4 py-4">
            <input type="checkbox" :value="getUniqueKey(item)" v-model="selectedItemModels"
              class="h-4 w-4 rounded border-gray-300 text-green-600 focus:ring-green-500 accent-green-600" />
          </td>

          <!-- Dynamic Data Cells -->
          <td v-for="header in headers" :key="header.key" class="px-4 py-4 whitespace-nowrap text-sm text-gray-500">

            <!-- 1. Handle the virtual 'discount' column -->
            <span v-if="header.key === 'discount'">
              <span v-if="item.discount_type === 'fixed'">RM {{ parseFloat(item.discount_value).toFixed(2) }}</span>
              <span v-else-if="item.discount_type === 'percentage'">{{ parseFloat(item.discount_value) }}%</span>
              <span v-else>-</span>
            </span>

            <!-- 2. Handle the virtual 'stock' column -->
            <span v-else-if="header.key === 'stock' || header.key === 'stock_display'">
              {{ item.stock_display || 'Unlimited' }}
            </span>

            <!-- 3. Format the date columns (Using helper) -->
            <span
              v-else-if="['start_date', 'end_date', 'claim_date', 'redeemed_date', 'expiry_date', 'event_timestamp'].includes(header.key)">
              {{ formatDateSimple(item[header.key]) }}
            </span>

            <span v-else-if="['updated_at'].includes(header.key)">
              {{ formatDate(item[header.key]) }}
            </span>

            <!-- 4. Handle Tier/Plan columns (Vertical Display) -->
            <span v-else-if="header.key === 'tier_display' || header.key === 'plan_display'">
              <!-- Check if value exists and is not just a hyphen -->
              <div v-if="item[header.key] && item[header.key] !== '-'">
                <div v-for="(part, index) in item[header.key].split(', ')" :key="index"
                  class="whitespace-nowrap text-xs text-gray-600 leading-relaxed">
                  {{ part }}
                </div>
              </div>
              <span v-else>-</span>
            </span>


            <!-- 5. Handle Reward column (Program) with Warning Tooltip -->
            <span v-else-if="header.key === 'reward'">
              <div class="flex items-center">
                <!-- Display Voucher Name -->
                <span v-if="item.reward_voucher_name" class="text-sm">
                  <span class="font-semibold text-gray-800">{{ item.reward_voucher_name }}</span>
                </span>
                <span v-else>-</span>

                <!-- WARNING ICON & TOOLTIP -->
                <!-- Only render if backend sent a warning message -->
                <div v-if="item.voucher_warning" class="ml-2 relative group">
                  <!-- Icon: Yellow Exclamation -->
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-yellow-500 cursor-help"
                    viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd"
                      d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z"
                      clip-rule="evenodd" />
                  </svg>

                  <!-- Tooltip: Hidden by default, Block on group-hover -->
                  <div
                    class="absolute bottom-full left-1/2 transform -translate-x-1/2 mb-2 hidden group-hover:block z-50 w-40">
                    <div class="bg-gray-900 text-white text-xs rounded py-1 px-2 shadow-lg text-center">
                      {{ item.voucher_warning }}
                      <div
                        class="absolute top-full left-1/2 transform -translate-x-1/2 border-4 border-transparent border-t-gray-900">
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </span>



            <!-- 6. Handle Status -->
            <span v-else-if="header.key === 'status'" :class="getStatusClass(item.status)"
              class="px-2.5 py-1 text-xs font-semibold rounded-full leading-tight capitalize">
              {{ item.status }}
            </span>


            <!-- 7. Bold Keys -->
            <span
              v-else-if="['id', 'name', 'voucher_name', 'template_name', 'program_name', 'claim_id'].includes(header.key)"
              class="font-medium text-gray-900">
              {{ item[header.key] }}
            </span>

            <!-- 8. Fallback -->
            <span v-else>
              {{ item[header.key] || '-' }}
            </span>
          </td>

          <!-- Actions Cell -->
          <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
            <div class="flex items-center space-x-3">
              <!-- History/Read-only View -->
              <div v-if="isHistory">
                <button @click="$emit('view', item)" class="flex items-center text-gray-400 hover:text-green-600"
                  title="View Details">
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-1" viewBox="0 0 20 20" fill="currentColor">
                    <path d="M10 12a2 2 0 1 0 0-4 2 2 0 0 0 0 4Z" />
                    <path fill-rule="evenodd"
                      d="M.458 10C1.732 5.943 5.522 3 10 3s8.268 2.943 9.542 7c-1.274 4.057-5.022 7-9.542 7S1.732 14.057.458 10ZM14 10a4 4 0 1 1-8 0 4 4 0 0 1 8 0Z"
                      clip-rule="evenodd" />
                  </svg>
                </button>
              </div>

              <!-- Default View (Edit/Delete) -->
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
import { formatDateSimple, formatDate } from '@/utils/dateFormatter';

const props = defineProps({
  items: { type: Array, default: () => [] }, // Raw server data
  headers: { type: Array, required: true },
  isHistory: { type: Boolean, default: false },
  searchQuery: String,
  statusFilter: String,
  currentPage: Number,
  itemsPerPage: Number,
  totalItems: Number,
  sortBy: String,
  sortOrder: String,
  selectedItems: { type: Array, default: () => [] },
});

const emit = defineEmits(['view', 'edit', 'delete', 'page-change', 'sort', 'update:selectedItems']);

const getUniqueKey = (item) => item.id || item.claim_id || item.progress_id;

const getStatusClass = (status) => {
  const s = String(status).toLowerCase();
  switch (s) {
    case 'active':
    case 'completed':
    case 'redeemed':
      return 'bg-green-100 text-green-700';
    case 'inactive':
    case 'expired':
      return 'bg-red-100 text-red-700';
    case 'claimed':
      return 'bg-blue-100 text-blue-700';
    case 'draft':
      return 'bg-gray-100 text-gray-700';
    case 'in_progress':
      return 'bg-yellow-100 text-yellow-700';
    case 'rewarded':
      return 'bg-blue-100 text-blue-700';
    default:
      return 'bg-gray-100 text-gray-700';
  }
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

const selectedItemModels = computed({
  get: () => props.selectedItems,
  set: (value) => emit('update:selectedItems', value),
});

const isAllSelected = computed(() => {
  const currentIds = props.items.map(item => getUniqueKey(item));
  return currentIds.length > 0 && currentIds.every(id => props.selectedItems.includes(id));
});

function toggleSelectAll() {
  const currentIds = props.items.map(item => getUniqueKey(item));
  if (isAllSelected.value) {
    const newSelection = props.selectedItems.filter(id => !currentIds.includes(id));
    emit('update:selectedItems', newSelection);
  } else {
    const newSelection = [...new Set([...props.selectedItems, ...currentIds])];
    emit('update:selectedItems', newSelection);
  }
}
</script>