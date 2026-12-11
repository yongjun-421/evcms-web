<template>
  <div>
    <!-- Header of the page -->
    <header class="flex justify-between items-center mb-4 border-b border-gray-300 pb-5">
      <h1 class="text-3xl font-bold text-gray-900">
        Notifications
      </h1>
    </header>

    <!-- Main Content -->
    <div class="flex-1 flex flex-col overflow-hidden">
      <!-- Main Content Area -->
      <div class="flex-1 overflow-y-auto">

        <!-- Metric Cards -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
          <NotificationMetricCard 
            v-for="(metric, key) in metrics" 
            :key="key" 
            :title="metric.title" 
            :value="metric.value"
            :trend="metric.trend" 
            :trendDirection="metric.trendDirection" 
            :color="metric.color"
            :icon="metric.icon" 
          />
        </div>

        <!-- Data Table Section -->
        <div class="bg-white rounded-lg shadow-md">
          <!-- Table Header with Search and Actions -->
          <div class="p-6 border-b border-gray-200">
            <!-- Error Message -->
            <div v-if="error" class="mb-4 p-4 bg-red-50 border border-red-200 rounded-md">
              <p class="text-sm text-red-600">{{ error }}</p>
            </div>

            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
              <!-- Search Bar -->
              <div class="relative flex-1 max-w-md">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                  <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                  </svg>
                </div>
                <input v-model="searchQuery" type="text" placeholder="Search notifications..."
                  :disabled="isLoading"
                  class="block w-full pl-10 pr-3 py-2 border border-gray-300 rounded-md leading-5 bg-white placeholder-gray-500 focus:outline-none focus:placeholder-gray-400 focus:ring-1 focus:ring-green-500 focus:border-green-500 disabled:bg-gray-100 disabled:cursor-not-allowed" />
              </div>

              <!-- Filters and Actions -->
              <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 w-full md:w-auto">
                <label class="text-sm font-medium text-gray-700 flex-shrink-0">Filter by:</label>
                
                <!-- Status Filter -->
                <CustomDropdown 
                  v-model="statusFilter" 
                  :options="statusOptions" 
                  size="sm" 
                  width="auto"
                  :disabled="isLoading"
                  @update:modelValue="handleFilterChange('status', statusFilter)"
                />

                <!-- Type Filter -->
                <CustomDropdown 
                  v-model="typeFilter" 
                  :options="typeOptions" 
                  size="sm" 
                  width="auto"
                  :disabled="isLoading"
                  @update:modelValue="handleFilterChange('type', typeFilter)"
                />

                <!-- Priority Filter -->
                <CustomDropdown 
                  v-model="priorityFilter" 
                  :options="priorityOptions" 
                  size="sm" 
                  width="auto"
                  :disabled="isLoading"
                  @update:modelValue="handleFilterChange('priority', priorityFilter)"
                />

                <!-- Action Buttons -->
                <div class="flex items-center justify-end space-x-3">
                  <!-- Batch Actions (only show when items are selected) -->
                  <button
                    v-if="selectedNotifications.length > 0"
                    @click="handleBatchSend"
                    :disabled="isLoading"
                    class="flex items-center justify-center space-x-2 px-4 py-2 text-sm font-semibold text-white bg-blue-500 rounded-lg shadow-md hover:bg-blue-600 focus:outline-none disabled:bg-gray-400 disabled:cursor-not-allowed">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5" />
                    </svg>
                    <span>Send ({{ selectedNotifications.length }})</span>
                  </button>
                  
                  <button
                    v-if="selectedNotifications.length > 0"
                    @click="handleBatchDelete"
                    :disabled="isLoading"
                    class="flex items-center justify-center space-x-2 px-4 py-2 text-sm font-semibold text-white bg-red-500 rounded-lg shadow-md hover:bg-red-600 focus:outline-none disabled:bg-gray-400 disabled:cursor-not-allowed">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                    <span>Delete ({{ selectedNotifications.length }})</span>
                  </button>

                  <!-- Add Notification Button -->
                  <button
                    @click="handleAddNotification"
                    :disabled="isLoading"
                    class="flex items-center justify-center space-x-2 px-4 py-2 text-sm font-semibold text-white bg-green-500 rounded-lg shadow-md hover:bg-green-600 focus:outline-none disabled:bg-gray-400 disabled:cursor-not-allowed flex-shrink-0">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3m0 0v3m0-3h3m-3 0H9m12 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                    <span>Add Notification</span>
                  </button>
                </div>
              </div>
            </div>
          </div>

          <!-- Loading State -->
          <div v-if="isLoading" class="p-8 text-center">
            <div class="inline-flex items-center">
              <svg class="animate-spin -ml-1 mr-3 h-5 w-5 text-green-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
              </svg>
              <span class="text-gray-600">Loading notifications...</span>
            </div>
          </div>

          <!-- Table -->
          <NotificationList 
            v-else-if="!isLoading"
            :notifications="notifications"
            :total-items="totalItems"
            :current-page="currentPage"
            :items-per-page="itemsPerPage"
            :sort-by="sortBy"
            :sort-order="sortOrder"
            :selected-notifications="selectedNotifications"
            :headers="headers"
            @view="handleView"
            @edit="handleEdit"
            @delete="handleDelete"
            @send="handleSend"
            @page-change="handlePageChange"
            @sort="handleSort"
            @update:selected-notifications="selectedNotifications = $event"
          />
        </div>
      </div>
    </div>

    <!-- Confirmation Dialogs -->
    <ConfirmDialog
      :show="showDeleteDialog"
      title="Delete Notification?"
      :message="deleteDialogMessage"
      confirmText="Delete"
      cancelText="Cancel"
      type="danger"
      @confirm="confirmDelete"
      @cancel="showDeleteDialog = false"
    />

    <ConfirmDialog
      :show="showSendDialog"
      title="Send Notification?"
      :message="sendDialogMessage"
      sub-message="This action cannot be undone."
      confirmText="Send Now"
      cancelText="Cancel"
      type="warning"
      confirm-button-class="px-6 py-2 text-sm font-medium text-white rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 transition-colors min-w-[100px] bg-blue-500 hover:bg-blue-600 focus:ring-blue-500"
      @confirm="confirmSend"
      @cancel="showSendDialog = false"
    />

    <ConfirmDialog
      :show="showBatchDeleteDialog"
      title="Delete Selected Notifications?"
      :message="batchDeleteDialogMessage"
      sub-message="This action cannot be undone."
      confirmText="Delete All"
      cancelText="Cancel"
      type="danger"
      @confirm="confirmBatchDelete"
      @cancel="showBatchDeleteDialog = false"
    />

    <ConfirmDialog
      :show="showBatchSendDialog"
      title="Send Selected Notifications?"
      :message="batchSendDialogMessage"
      sub-message="This action cannot be undone."
      confirmText="Send All"
      cancelText="Cancel"
      type="warning"
      confirm-button-class="px-6 py-2 text-sm font-medium text-white rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 transition-colors min-w-[100px] bg-blue-500 hover:bg-blue-600 focus:ring-blue-500"
      @confirm="confirmBatchSend"
      @cancel="showBatchSendDialog = false"
    />
  </div>
</template>

<script setup>
import { ref, onMounted, watch } from 'vue';
import { useRouter } from 'vue-router';
import { useNotificationStore } from '@/stores/notification';
import NotificationList from '@/components/Notification/NotificationList.vue';
import NotificationMetricCard from '@/components/Notification/NotificationMetricCard.vue';
import ConfirmDialog from '@/components/shared/ConfirmDialog.vue';
import CustomDropdown from '@/components/Shared/CustomDropdown.vue';
import notificationService from '@/services/notificationService';
import { handleApiError } from '@/utils/errorHandler';
import { formatDate } from '@/utils/dateFormatter';

const router = useRouter();
const notificationStore = useNotificationStore();

// State
const notifications = ref([]);
const isLoading = ref(false);
const error = ref(null);
const searchQuery = ref('');
const statusFilter = ref('');
const typeFilter = ref('');
const priorityFilter = ref('');
const sortBy = ref('created_at');
const sortOrder = ref('desc');
const currentPage = ref(1);
const itemsPerPage = ref(10);
const totalItems = ref(0);
const selectedNotifications = ref([]);

// Dialog state
const showDeleteDialog = ref(false);
const showSendDialog = ref(false);
const showBatchDeleteDialog = ref(false);
const showBatchSendDialog = ref(false);
const deleteDialogMessage = ref('');
const sendDialogMessage = ref('');
const batchDeleteDialogMessage = ref('');
const batchSendDialogMessage = ref('');
const pendingAction = ref(null);

// Metrics
const metrics = ref({
  totalNotificationsToday: {
    value: '0',
    title: 'Total Notifications Today',
    trend: '',
    trendDirection: 'up',
    color: 'green',
    icon: 'bell'
  },
  totalScheduled: {
    value: '0',
    title: 'Total Scheduled',
    trend: '',
    trendDirection: 'up',
    color: 'blue',
    icon: 'paper-airplane'
  },
  totalDrafts: {
    value: '0',
    title: 'Total Drafts',
    trend: '',
    trendDirection: 'up',
    color: 'purple',
    icon: 'pen'
  }
});

// Table headers
// Note: Only columns with sortable: true can be sorted (backend limitation)
// Backend supports sorting by: created_at, scheduled_at, priority, status, type
const headers = ref([
  { key: 'title', label: 'Title', sortable: false },
  { key: 'targetAudience', label: 'Target Audience', sortable: false },
  { key: 'scheduledTime', label: 'Scheduled Time', sortable: true },
  { key: 'status', label: 'Status', sortable: true }
]);

// Dropdown options
const statusOptions = [
  { value: '', label: 'All Status' },
  { value: 'Draft', label: 'Draft' },
  { value: 'Scheduled', label: 'Scheduled' },
  { value: 'Sent', label: 'Sent' }
];

const typeOptions = [
  { value: '', label: 'All Types' },
  { value: 'manual', label: 'Manual' },
  { value: 'promotional', label: 'Promotional' },
  { value: 'automated', label: 'Automated' },
  { value: 'personal', label: 'Personal' }
];

const priorityOptions = [
  { value: '', label: 'All Priorities' },
  { value: 'high', label: 'High' },
  { value: 'medium', label: 'Medium' },
  { value: 'low', label: 'Low' }
];

// Debounce timer for search
let searchDebounceTimer = null;

// Fetch notifications from API
const fetchNotifications = async () => {
  isLoading.value = true;
  error.value = null;

  try {
    const filters = {
      page: currentPage.value,
      per_page: itemsPerPage.value,
      sort_by: sortBy.value,
      sort_order: sortOrder.value
    };

    // Add optional filters
    if (searchQuery.value) filters.search = searchQuery.value;
    if (statusFilter.value) filters.status = statusFilter.value;
    if (typeFilter.value) filters.type = typeFilter.value;
    if (priorityFilter.value) filters.priority = priorityFilter.value;

    const response = await notificationService.fetchNotifications(filters);

    // Transform API data to match component format
    notifications.value = response.data.map(notification => ({
      id: notification.id,
      title: notification.data.title,
      targetAudience: notification.roles.map(r => r.role_name).join(', ') || 'All Users',
      scheduledTime: notification.scheduled_at ? formatDate(notification.scheduled_at) : '-',
      status: notification.status,
      rawData: notification // Keep original data for actions
    }));

    // Update pagination
    if (response.pagination) {
      totalItems.value = response.pagination.total;
    }

    // Calculate metrics
    calculateMetrics();
  } catch (err) {
    const errorInfo = handleApiError(err);
    error.value = errorInfo.message;
    notificationStore.showNotification(errorInfo.message, 'error');
  } finally {
    isLoading.value = false;
  }
};

// Calculate metrics from notification data
const calculateMetrics = () => {
  const today = new Date();
  today.setHours(0, 0, 0, 0);

  let todayCount = 0;
  let scheduledCount = 0;
  let draftCount = 0;

  notifications.value.forEach(notification => {
    const rawData = notification.rawData;
    
    // Count today's notifications (sent today)
    if (rawData.status === 'Sent' && rawData.created_at) {
      const createdDate = new Date(rawData.created_at);
      createdDate.setHours(0, 0, 0, 0);
      if (createdDate.getTime() === today.getTime()) {
        todayCount++;
      }
    }

    // Count scheduled notifications
    if (rawData.status === 'Scheduled') {
      scheduledCount++;
    }

    // Count draft notifications
    if (rawData.status === 'Draft') {
      draftCount++;
    }
  });

  metrics.value.totalNotificationsToday.value = String(todayCount);
  metrics.value.totalScheduled.value = String(scheduledCount);
  metrics.value.totalDrafts.value = String(draftCount);
};

// Handle filter changes
const handleFilterChange = (filterType, value) => {
  switch (filterType) {
    case 'status':
      statusFilter.value = value;
      break;
    case 'type':
      typeFilter.value = value;
      break;
    case 'priority':
      priorityFilter.value = value;
      break;
  }
  currentPage.value = 1; // Reset to first page
  fetchNotifications();
};

// Handle sort changes
const handleSort = (field) => {
  // Map display field names to API field names
  // Backend only supports: created_at, scheduled_at, priority, status, type
  const fieldMap = {
    'scheduledTime': 'scheduled_at',
    'status': 'status'
  };

  const apiField = fieldMap[field] || field;

  if (sortBy.value === apiField) {
    sortOrder.value = sortOrder.value === 'asc' ? 'desc' : 'asc';
  } else {
    sortBy.value = apiField;
    sortOrder.value = 'asc';
  }
  fetchNotifications();
};

// Handle page changes
const handlePageChange = (page) => {
  currentPage.value = page;
  fetchNotifications();
};

// Watch search query with debounce
watch(searchQuery, (newValue) => {
  if (searchDebounceTimer) {
    clearTimeout(searchDebounceTimer);
  }

  searchDebounceTimer = setTimeout(() => {
    currentPage.value = 1; // Reset to first page
    fetchNotifications();
  }, 300);
});

// Methods
const handleAddNotification = () => {
  router.push('/admin/notification/add');
};

const handleView = (notification) => {
  router.push(`/admin/notification/${notification.id}/detail`);
};

const handleEdit = (notification) => {
  router.push(`/admin/notification/edit/${notification.id}`);
};

const handleDelete = (notification) => {
  pendingAction.value = { type: 'delete', notification };
  deleteDialogMessage.value = `Are you sure you want to delete "${notification.title}"?`;
  showDeleteDialog.value = true;
};

const confirmDelete = async () => {
  showDeleteDialog.value = false;
  const notification = pendingAction.value.notification;

  try {
    await notificationService.deleteNotification(notification.id);
    notificationStore.showNotification('Notification deleted successfully.', 'success');
    fetchNotifications(); // Refresh list
  } catch (err) {
    const errorInfo = handleApiError(err);
    notificationStore.showNotification(errorInfo.message, 'error');
  }
};

const handleSend = (notification) => {
  const rawData = notification.rawData;
  const roleNames = rawData.roles.map(r => r.role_name).join(', ');
  
  pendingAction.value = { type: 'send', notification };
  sendDialogMessage.value = `This will send "${notification.title}" to ${roleNames}.`;
  showSendDialog.value = true;
};

const confirmSend = async () => {
  showSendDialog.value = false;
  const notification = pendingAction.value.notification;

  try {
    const response = await notificationService.sendNotification(notification.id);
    
    // Check if async (processing) or sync (immediate results)
    if (response.data.status === 'processing') {
      notificationStore.showNotification('Notification is being sent in the background.', 'success');
      // Navigate to detail page to show progress
      router.push(`/admin/notification/${notification.id}/detail`);
    } else {
      // Sync response with results
      const { success_count, failure_count } = response.data;
      notificationStore.showNotification(
        `Notification sent! Success: ${success_count}, Failed: ${failure_count}`,
        'success'
      );
      fetchNotifications(); // Refresh list
    }
  } catch (err) {
    const errorInfo = handleApiError(err);
    notificationStore.showNotification(errorInfo.message, 'error');
  }
};

const handleBatchDelete = () => {
  if (selectedNotifications.value.length === 0) {
    notificationStore.showNotification('Please select notifications to delete.', 'error');
    return;
  }

  batchDeleteDialogMessage.value = `Are you sure you want to delete ${selectedNotifications.value.length} selected notification(s)?`;
  showBatchDeleteDialog.value = true;
};

const confirmBatchDelete = async () => {
  showBatchDeleteDialog.value = false;

  let successCount = 0;
  let failureCount = 0;

  for (const notificationId of selectedNotifications.value) {
    try {
      await notificationService.deleteNotification(notificationId);
      successCount++;
    } catch (err) {
      failureCount++;
    }
  }

  notificationStore.showNotification(
    `Batch delete complete. Success: ${successCount}, Failed: ${failureCount}`,
    successCount > 0 ? 'success' : 'error'
  );

  selectedNotifications.value = [];
  fetchNotifications(); // Refresh list
};

const handleBatchSend = () => {
  if (selectedNotifications.value.length === 0) {
    notificationStore.showNotification('Please select notifications to send.', 'error');
    return;
  }

  // Calculate total recipients
  const selectedNotifs = notifications.value.filter(n => selectedNotifications.value.includes(n.id));
  const totalRecipients = selectedNotifs.reduce((sum, n) => {
    return sum + (n.rawData?.roles?.length || 0);
  }, 0);

  batchSendDialogMessage.value = `This will send ${selectedNotifications.value.length} notification(s) to approximately ${totalRecipients} role group(s).`;
  showBatchSendDialog.value = true;
};

const confirmBatchSend = async () => {
  showBatchSendDialog.value = false;

  let successCount = 0;
  let failureCount = 0;
  let processingCount = 0;

  for (const notificationId of selectedNotifications.value) {
    try {
      const response = await notificationService.sendNotification(notificationId);
      if (response.data.status === 'processing') {
        processingCount++;
      } else {
        successCount++;
      }
    } catch (err) {
      failureCount++;
    }
  }

  let message = `Batch send complete. Success: ${successCount}`;
  if (processingCount > 0) message += `, Processing: ${processingCount}`;
  if (failureCount > 0) message += `, Failed: ${failureCount}`;

  notificationStore.showNotification(message, successCount > 0 || processingCount > 0 ? 'success' : 'error');

  selectedNotifications.value = [];
  fetchNotifications(); // Refresh list
};

// Fetch notifications on mount
onMounted(() => {
  fetchNotifications();
});
</script>