<template>
  <div class="overflow-x-auto">
    <table class="min-w-full divide-y divide-gray-200">
      <thead class="bg-gray-50">
        <tr>
          <!-- Checkbox Header: Only show if NOT read-only -->
          <th class="w-12 px-4 py-3">
            <input v-if="!readOnly" type="checkbox" :checked="isAllSelected" @change="toggleSelectAll"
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
          <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
            Actions
          </th>
        </tr>
      </thead>

      <tbody class="bg-white divide-y divide-gray-200">
        <tr v-if="!items || items.length === 0">
          <td :colspan="headers.length + 2" class="px-6 py-4 text-center text-gray-500">No users found.</td>
        </tr>

        <tr v-for="item in items" :key="item.id" class="hover:bg-gray-50"
          :class="{ 'bg-green-50': selectedItems.includes(item.id) }">
          <!-- Checkbox Cell: Only show if NOT read-only -->
          <td class="w-12 px-4 py-4">
            <input v-if="!readOnly" type="checkbox" :value="item.id" v-model="selectedItemModels"
              class="h-4 w-4 rounded border-gray-300 text-green-600 focus:ring-green-500 accent-green-600" />
          </td>

          <!-- Data Cells -->
          <td v-for="header in headers" :key="header.key" class="px-4 py-4 whitespace-nowrap text-sm text-gray-500">

            <!-- Case 1: Name (With Optional Avatar) -->
            <div v-if="header.key === 'full_name'" class="flex items-center">

              <!-- Only show this image block if showAvatar is true -->
              <div v-if="showAvatar" class="h-10 w-10 flex-shrink-0 mr-4">
                <img class="h-10 w-10 rounded-full object-cover bg-gray-200"
                  :src="item.avatar_url || `https://ui-avatars.com/api/?name=${item.full_name}&background=random`"
                  alt="" />
              </div>

              <!-- Name Text -->
              <div>
                <div class="font-medium text-gray-900">{{ item.full_name }}</div>
              </div>
            </div>

            <!-- Case 2: Status Badge -->
            <span v-else-if="header.key === 'status'" :class="getStatusClass(item.status)"
              class="px-2.5 py-1 text-xs font-semibold rounded-full capitalize">
              {{ item.status }}
            </span>

            <!-- Case 3: Role Badge -->
            <span v-else-if="header.key === 'role'"
              class="inline-flex items-center px-2.5 py-0.5 rounded text-xs font-medium bg-blue-100 text-blue-800 capitalize">
              {{ formatRole(item.role) }}
            </span>

            <!-- Case 4: Important Metrics (Points, Tier, Plan) - Bold them -->
            <span v-else-if="['tier_name', 'accumulated_points', 'plan_name'].includes(header.key)"
              class="font-medium text-gray-900">
              {{ item[header.key] }}
            </span>

            <!-- Default Case -->
            <span v-else>
              {{ item[header.key] }}
            </span>
          </td>

          <!-- Actions Cell -->
          <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">

            <!-- SCENARIO 1: Self (Admin Tab Only) -->
            <div v-if="currentUserId && item.id === currentUserId" class="flex items-center space-x-3">
              <button @click="$emit('view-profile')" class="text-gray-400 hover:text-blue-600" title="My Profile">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                  stroke-width="1.5" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round"
                    d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                </svg>
              </button>
            </div>

            <!-- SCENARIO 2: Read Only Mode (e.g., WL Admin viewing Members) -->
            <div v-else-if="readOnly" class="flex items-center space-x-3">
              <!-- View Details Button (Eye Icon) -->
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

            <!-- SCENARIO 3: Full Access (Edit/Delete) -->
            <div v-else class="flex items-center space-x-3">
              <!-- Edit -->
              <button @click="$emit('edit', item)" :disabled="item.role === 'root'"
                :class="item.role === 'root' ? 'text-gray-300 cursor-not-allowed' : 'text-gray-400 hover:text-green-600'"
                :title="item.role === 'root' ? 'Root user cannot be edited' : 'Edit User'">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                  stroke="currentColor" stroke-width="2">
                  <path stroke-linecap="round" stroke-linejoin="round"
                    d="M11 5H6a2 2 0 0 0-2 2v11a2 2 0 0 0 2 2h11a2 2 0 0 0 2-2v-5m-1.414-9.414a2 2 0 1 1 2.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                </svg>
              </button>

              <!-- Delete -->
              <button @click="$emit('delete', item)" :disabled="item.role === 'root'"
                :class="item.role === 'root' ? 'text-gray-300 cursor-not-allowed' : 'text-gray-400 hover:text-red-600'"
                :title="item.role === 'root' ? 'Root user cannot be deleted' : 'Delete User'">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                  stroke="currentColor" stroke-width="2">
                  <path stroke-linecap="round" stroke-linejoin="round"
                    d="M19 7l-.867 12.142A2 2 0 0 1 16.138 21H7.862a2 2 0 0 1-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v3M4 7h16" />
                </svg>
              </button>
            </div>
          </td>
        </tr>
      </tbody>
    </table>
    <!-- Pagination (Unchanged) -->
    <div v-if="totalItems > 0" class="bg-white px-6 py-4 border-t border-gray-200">
      <div class="flex items-center justify-between">
        <div class="text-sm text-gray-700">
          Showing data {{ (currentPage - 1) * itemsPerPage + 1 }} to {{ Math.min(currentPage * itemsPerPage, totalItems)
          }} of {{ totalItems }} entries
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
            :class="['px-3 py-1 rounded-md text-sm', currentPage === page ? 'bg-green-500 text-white font-bold' : 'hover:bg-gray-100']">{{
            page }}</button>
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
  </div>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
  items: { type: Array, default: () => [] },
  headers: { type: Array, required: true },
  currentPage: Number,
  itemsPerPage: Number,
  totalItems: Number,
  sortBy: String,
  sortOrder: String,
  selectedItems: { type: Array, default: () => [] },
  currentUserId: { type: Number, default: null },
  readOnly: { type: Boolean, default: false },
  showAvatar: { type: Boolean, default: true }
});

const emit = defineEmits(['edit', 'delete', 'view', 'reset-password', 'page-change', 'sort', 'update:selectedItems', 'view-profile']);

const getStatusClass = (status) => {
  if (status === 'active') return 'bg-green-100 text-green-700';
  if (status === 'inactive') return 'bg-red-100 text-red-700';
  return 'bg-gray-100 text-gray-700';
};

const formatRole = (role) => {
  if (!role) return '';
  return role.replace(/_/g, ' ');
};

// --- Pagination Logic ---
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
  if (endPage - startPage < 2 && total > 2) startPage = Math.max(1, endPage - 2);
  for (let i = startPage; i <= endPage; i++) pages.push(i);
  return pages;
});

// --- Selection Logic ---
const selectedItemModels = computed({
  get: () => props.selectedItems,
  set: (value) => emit('update:selectedItems', value),
});

const isAllSelected = computed(() => {
  const currentIds = props.items.map(item => item.id);
  return currentIds.length > 0 && currentIds.every(id => props.selectedItems.includes(id));
});

function toggleSelectAll() {
  const currentIds = props.items.map(item => item.id);
  if (isAllSelected.value) {
    const newSelection = props.selectedItems.filter(id => !currentIds.includes(id));
    emit('update:selectedItems', newSelection);
  } else {
    const newSelection = [...new Set([...props.selectedItems, ...currentIds])];
    emit('update:selectedItems', newSelection);
  }
}
</script>