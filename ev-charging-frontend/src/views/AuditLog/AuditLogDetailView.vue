<template>
  <div>
    <!-- Header with Back Button -->
    <header class="flex justify-between items-center mb-4 border-b border-gray-300 pb-5">
      <div class="flex items-center gap-4">
        <button @click="handleBack" class="text-gray-600 hover:text-gray-900" title="Back to list">
          <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
          </svg>
        </button>
        <h1 class="text-3xl font-bold text-gray-900">
          Audit Log Details
        </h1>
      </div>
    </header>

    <!-- Loading State -->
    <div v-if="isLoading" class="p-8 text-center">
      <div class="inline-flex items-center">
        <svg class="animate-spin -ml-1 mr-3 h-5 w-5 text-green-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
          <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
          <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
        </svg>
        <span class="text-gray-600">Loading audit log details...</span>
      </div>
    </div>

    <!-- Error State -->
    <div v-else-if="error" class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-md flex items-center justify-between">
      <div class="flex items-center">
        <svg class="h-5 w-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        <span>{{ error }}</span>
      </div>
    </div>

    <!-- Content -->
    <div v-else-if="auditLog" class="space-y-6">
      <!-- Basic Information Card -->
      <div class="bg-white rounded-lg shadow-md p-6">
        <h2 class="text-xl font-semibold text-gray-900 mb-4">Basic Information</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
          <div>
            <label class="text-sm font-medium text-gray-500">Audit Log ID</label>
            <p class="mt-1 text-sm text-gray-900">{{ auditLog.id }}</p>
          </div>
          <div>
            <label class="text-sm font-medium text-gray-500">Date/Time</label>
            <p class="mt-1 text-sm text-gray-900">{{ formatDateTime(auditLog.created_at) }}</p>
          </div>
          <div>
            <label class="text-sm font-medium text-gray-500">Admin</label>
            <p class="mt-1 text-sm text-gray-900">{{ adminName }}</p>
          </div>
        </div>
      </div>

      <!-- HTTP Context Card -->
      <div class="bg-white rounded-lg shadow-md p-6">
        <h2 class="text-xl font-semibold text-gray-900 mb-4">HTTP Context</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div>
            <label class="text-sm font-medium text-gray-500">HTTP Method</label>
            <p class="mt-1 text-sm text-gray-900 font-mono font-semibold">{{ auditLog.http_method }}</p>
          </div>
          <div>
            <label class="text-sm font-medium text-gray-500">Status Code</label>
            <p class="mt-1">
              <span :class="[getStatusCodeBadgeClass(auditLog.status_code), 'px-2 py-1 rounded-full text-xs font-medium']">
                {{ auditLog.status_code }}
              </span>
              <span v-if="isErrorStatus" class="ml-2 text-xs text-red-600">(Error)</span>
            </p>
          </div>
          <div class="md:col-span-2">
            <label class="text-sm font-medium text-gray-500">Endpoint Path</label>
            <p class="mt-1 text-sm text-gray-900 font-mono break-all">{{ auditLog.endpoint_path }}</p>
          </div>
          <div>
            <label class="text-sm font-medium text-gray-500">IP Address</label>
            <p class="mt-1 text-sm text-gray-900 font-mono">{{ auditLog.ip_address }}</p>
          </div>
          <div>
            <label class="text-sm font-medium text-gray-500">User Agent</label>
            <p class="mt-1 text-sm text-gray-900 break-all">{{ auditLog.user_agent }}</p>
          </div>
        </div>
      </div>

      <!-- Entity Information Card -->
      <div class="bg-white rounded-lg shadow-md p-6">
        <h2 class="text-xl font-semibold text-gray-900 mb-4">Entity Information</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
          <div>
            <label class="text-sm font-medium text-gray-500">Entity Type</label>
            <p class="mt-1 text-sm text-gray-900">{{ entityTypeDisplay }}</p>
          </div>
          <div>
            <label class="text-sm font-medium text-gray-500">Entity ID</label>
            <p class="mt-1 text-sm text-gray-900">{{ auditLog.entity_id || 'N/A' }}</p>
          </div>
          <div>
            <label class="text-sm font-medium text-gray-500">Action</label>
            <p class="mt-1">
              <span :class="[getActionBadgeClass(auditLog.action), 'px-2 py-1 rounded-full text-xs font-medium']">
                {{ auditLog.action }}
              </span>
            </p>
          </div>
        </div>
      </div>

      <!-- Data Changes Card -->
      <div v-if="hasDataChanges" class="bg-white rounded-lg shadow-md p-6">
        <h2 class="text-xl font-semibold text-gray-900 mb-4">Data Changes</h2>
        
        <!-- Use JsonDiffViewer for side-by-side comparison with highlighting -->
        <JsonDiffViewer :oldData="auditLog.old_data" :newData="auditLog.new_data" />
      </div>

      <!-- No Data Changes -->
      <div v-else class="bg-white rounded-lg shadow-md p-6">
        <h2 class="text-xl font-semibold text-gray-900 mb-4">Data Changes</h2>
        <p class="text-sm text-gray-500">No data changes recorded for this audit log.</p>
      </div>

      <!-- Admin Details Card -->
      <div v-if="auditLog.admin" class="bg-white rounded-lg shadow-md p-6">
        <h2 class="text-xl font-semibold text-gray-900 mb-4">Admin Details</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
          <div>
            <label class="text-sm font-medium text-gray-500">Full Name</label>
            <p class="mt-1 text-sm text-gray-900">{{ auditLog.admin.full_name }}</p>
          </div>
          <div>
            <label class="text-sm font-medium text-gray-500">Email</label>
            <p class="mt-1 text-sm text-gray-900">{{ auditLog.admin.email }}</p>
          </div>
          <div>
            <label class="text-sm font-medium text-gray-500">Role</label>
            <p class="mt-1 text-sm text-gray-900 capitalize">{{ auditLog.admin.role.replace('_', ' ') }}</p>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { useRouter, useRoute } from 'vue-router';
import auditLogService from '@/services/auditLogService';
import { useNotificationStore } from '@/stores/notification';
import JsonDiffViewer from '@/components/AuditLog/JsonDiffViewer.vue';

const router = useRouter();
const route = useRoute();
const notificationStore = useNotificationStore();

// Reactive state
const auditLog = ref(null);
const isLoading = ref(false);
const error = ref(null);

// Computed properties
const adminName = computed(() => {
  if (!auditLog.value?.admin) return 'System';
  return auditLog.value.admin.full_name;
});

const isErrorStatus = computed(() => {
  const code = auditLog.value?.status_code;
  return code >= 400;
});

const entityTypeDisplay = computed(() => {
  const type = auditLog.value?.entity_type;
  if (!type) return 'N/A';
  const parts = type.split('\\');
  return parts[parts.length - 1];
});

const hasOldData = computed(() => auditLog.value?.old_data !== null && auditLog.value?.old_data !== undefined);
const hasNewData = computed(() => auditLog.value?.new_data !== null && auditLog.value?.new_data !== undefined);
const hasDataChanges = computed(() => hasOldData.value || hasNewData.value);

// Fetch audit log details
const fetchAuditLog = async (id) => {
  isLoading.value = true;
  error.value = null;

  try {
    const response = await auditLogService.getAuditLog(id);
    auditLog.value = response.data;
  } catch (err) {
    console.error('Error fetching audit log:', err);
    
    // Handle specific error codes
    if (err.response?.status === 404) {
      error.value = 'Audit log not found.';
    } else if (err.response?.status === 403) {
      error.value = 'You do not have permission to view this audit log.';
    } else {
      error.value = err.response?.data?.message || 'Failed to load audit log details. Please try again.';
    }
    
    // Show error toast
    if (notificationStore && notificationStore.showNotification) {
      notificationStore.showNotification(error.value, 'error');
    }
  } finally {
    isLoading.value = false;
  }
};

// Format date/time for display
const formatDateTime = (dateString) => {
  if (!dateString) return 'N/A';
  const date = new Date(dateString);
  return date.toLocaleString('en-US', {
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
    hour: '2-digit',
    minute: '2-digit',
    second: '2-digit'
  });
};

// Format JSON for display
const formatJSON = (data) => {
  if (!data) return 'N/A';
  try {
    return JSON.stringify(data, null, 2);
  } catch (e) {
    return String(data);
  }
};

// Get action badge class
const getActionBadgeClass = (action) => {
  switch (action) {
    case 'created':
      return 'bg-green-100 text-green-700';
    case 'updated':
      return 'bg-blue-100 text-blue-700';
    case 'deleted':
      return 'bg-red-100 text-red-700';
    default:
      return 'bg-gray-100 text-gray-700';
  }
};

// Get status code badge class
const getStatusCodeBadgeClass = (code) => {
  if (code >= 200 && code < 300) return 'bg-green-100 text-green-700';
  if (code >= 300 && code < 400) return 'bg-blue-100 text-blue-700';
  if (code >= 400 && code < 500) return 'bg-yellow-100 text-yellow-700';
  if (code >= 500) return 'bg-red-100 text-red-700';
  return 'bg-gray-100 text-gray-700';
};

// Handle back navigation
const handleBack = () => {
  router.push('/admin/audit-log');
};

// Lifecycle hooks
onMounted(() => {
  const id = route.params.id;
  if (id) {
    fetchAuditLog(id);
  } else {
    error.value = 'No audit log ID provided.';
  }
});
</script>
