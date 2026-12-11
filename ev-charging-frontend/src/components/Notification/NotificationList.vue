<template>
  <div class="overflow-x-auto">
    <table class="min-w-full divide-y divide-gray-200">
      <thead class="bg-gray-50">
        <tr>
          <!-- Checkbox Header -->
          <th class="pl-4 pr-2 py-3">
            <input type="checkbox" :checked="isAllSelected" @change="toggleSelectAll"
              class="h-4 w-4 rounded border-gray-300 text-green-600 focus:ring-green-500 accent-green-600" />
          </th>
          <th v-for="header in headers" :key="header.key"
            :class="[
              'px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider',
              header.sortable !== false ? 'cursor-pointer hover:bg-gray-100' : ''
            ]"
            @click="header.sortable !== false ? $emit('sort', header.key) : null">
            <div class="flex items-center space-x-1">
              <span>{{ header.label }}</span>
              <!-- Sort Icon (only show for sortable columns) -->
              <svg v-if="header.sortable !== false && sortBy === header.key" class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none"
                viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round"
                  :d="sortOrder === 'asc' ? 'M5 15l7-7 7 7' : 'M19 9l-7 7-7-7'" />
              </svg>
            </div>
          </th>
          <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
        </tr>
      </thead>
      <tbody class="bg-white divide-y divide-gray-200">
        <tr v-if="paginatedNotifications.length === 0">
          <td :colspan="headers.length + 2" class="px-6 py-4 text-center text-gray-500">No notifications found.</td>
        </tr>
        <tr v-for="notification in paginatedNotifications" :key="notification.id" class="hover:bg-gray-50"
          :class="{ 'bg-green-50': selectedNotifications.includes(notification.id) }">

          <!-- Checkbox cell -->
          <td class="pl-4 pr-2 py-4">
            <input type="checkbox" :value="notification.id" v-model="selectedNotificationModels"
              class="h-4 w-4 rounded border-gray-300 text-green-600 focus:ring-green-500 accent-green-600" />
          </td>

          <!-- Dynamic Data Cells -->
          <td v-for="header in headers" :key="header.key" class="px-4 py-4 whitespace-nowrap text-sm text-gray-500">

            <!-- Special case for the "Status" badge -->
            <span v-if="header.key === 'status'" :class="getStatusClass(notification.status)"
              class="px-2.5 py-1 text-xs font-semibold rounded-full inline-flex items-center gap-1">
              <!-- Spinner icon for Sending status -->
              <svg v-if="notification.status === 'Sending'" class="animate-spin h-3 w-3" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
              </svg>
              <!-- Checkmark icon for Sent status -->
              <svg v-if="notification.status === 'Sent'" class="h-3 w-3" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" />
              </svg>
              {{ notification.status }}
            </span>

            <!-- Make the Title column bold -->
            <span v-else-if="header.key === 'title'" class="font-medium text-gray-900">
              {{ notification[header.key] }}
            </span>

            <!-- Default display for all other columns -->
            <span v-else>
              {{ notification[header.key] }}
            </span>

          </td>
          <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
            <div class="flex items-center space-x-3">
              <!-- View action (available for all statuses) -->
              <button @click="$emit('view', notification)" class="text-gray-400 hover:text-blue-600" title="View Notification">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                  stroke="currentColor" stroke-width="2">
                  <path stroke-linecap="round" stroke-linejoin="round"
                    d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                  <path stroke-linecap="round" stroke-linejoin="round"
                    d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                </svg>
              </button>

              <!-- Edit action (only for Draft and Scheduled) -->
              <button v-if="notification.status !== 'Sent'" @click="$emit('edit', notification)" 
                class="text-gray-400 hover:text-green-600" title="Edit Notification">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                  stroke="currentColor" stroke-width="2">
                  <path stroke-linecap="round" stroke-linejoin="round"
                    d="M11 5H6a2 2 0 0 0-2 2v11a2 2 0 0 0 2 2h11a2 2 0 0 0 2-2v-5m-1.414-9.414a2 2 0 1 1 2.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                </svg>
              </button>

              <!-- Delete action (only for Draft and Scheduled) -->
              <button v-if="notification.status !== 'Sent'" @click="$emit('delete', notification)" 
                class="text-gray-400 hover:text-red-600" title="Delete Notification">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                  stroke="currentColor" stroke-width="2">
                  <path stroke-linecap="round" stroke-linejoin="round"
                    d="M19 7l-.867 12.142A2 2 0 0 1 16.138 21H7.862a2 2 0 0 1-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v3M4 7h16" />
                </svg>
              </button>

              <!-- Send action (only for Draft and Scheduled) -->
              <button v-if="notification.status !== 'Sent'" @click="$emit('send', notification)" 
                class="text-gray-400 hover:text-blue-600" title="Send Notification">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                  stroke="currentColor" stroke-width="2">
                  <path stroke-linecap="round" stroke-linejoin="round"
                    d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5" />
                </svg>
              </button>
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
        Showing data {{ (currentPage - 1) * itemsPerPage + 1 }} to {{ Math.min(currentPage * itemsPerPage, props.totalItems)
        }} of {{ props.totalItems }} entries
      </div>
      <!-- Pagination controls -->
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

const props = defineProps({
  notifications: Array,
  totalItems: Number, // Total from API
  currentPage: Number,
  itemsPerPage: Number,
  sortBy: String,
  sortOrder: String,
  selectedNotifications: Array,
  headers: {
    type: Array,
    required: true
  }
});

const emit = defineEmits(['view', 'edit', 'delete', 'send', 'page-change', 'sort', 'update:selectedNotifications']);

const getStatusClass = (status) => {
  switch (status) {
    case 'Sent':
      return 'bg-green-100 text-green-700';
    case 'Scheduled':
      return 'bg-yellow-100 text-yellow-700';
    case 'Sending':
      return 'bg-blue-100 text-blue-700';
    case 'Draft':
      return 'bg-purple-100 text-purple-700';
    case 'Cancelled':
      return 'bg-red-100 text-red-700';
    default:
      return 'bg-gray-100 text-gray-700';
  }
};

// Server-side pagination - no client-side filtering/sorting
const paginatedNotifications = computed(() => {
  return props.notifications || [];
});

const totalPages = computed(() => Math.ceil((props.totalItems || 0) / props.itemsPerPage));

const visiblePages = computed(() => {
  const pages = [];
  let startPage = Math.max(1, props.currentPage - 1);
  let endPage = Math.min(totalPages.value, startPage + 2);
  if (endPage - startPage < 2 && totalPages.value > 2) {
    startPage = Math.max(1, endPage - 2);
  }

  for (let i = startPage; i <= endPage; i++) {
    pages.push(i);
  }
  return pages;
});

const selectedNotificationModels = computed({
  get: () => props.selectedNotifications,
  set: (value) => emit('update:selectedNotifications', value),
});

const isAllSelected = computed(() => {
  // Is all selected IF there are notifications AND every notification on the current page is in the selectedNotifications array
  const currentPageIds = paginatedNotifications.value.map(n => n.id);
  return currentPageIds.length > 0 && currentPageIds.every(id => props.selectedNotifications.includes(id));
});

function toggleSelectAll() {
  const currentPageIds = paginatedNotifications.value.map(n => n.id);
  if (isAllSelected.value) {
    // If all are selected, unselect them
    const newSelection = props.selectedNotifications.filter(id => !currentPageIds.includes(id));
    emit('update:selectedNotifications', newSelection);
  } else {
    // If not all are selected, select them all (without creating duplicates)
    const newSelection = [...new Set([...props.selectedNotifications, ...currentPageIds])];
    emit('update:selectedNotifications', newSelection);
  }
}
</script> 