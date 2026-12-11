<template>
  <div class="min-h-screen bg-gray-50">
    <!-- Header -->
    <header class="flex justify-between items-center mb-8 border-b border-gray-300 pb-5">
      <h1 class="text-3xl font-bold text-gray-900">
        Notification Details
      </h1>
      <div class="flex items-center gap-3">
        <!-- Edit Button -->
        <button
          v-if="canEdit"
          @click="handleEdit"
          :disabled="isLoading"
          class="flex items-center justify-center px-4 py-2 rounded-md border border-gray-300 bg-white text-sm font-medium text-gray-700 shadow-sm hover:bg-gray-50 focus:outline-none disabled:opacity-50 disabled:cursor-not-allowed"
        >
          <svg class="h-4 w-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 0 0-2 2v11a2 2 0 0 0 2 2h11a2 2 0 0 0 2-2v-5m-1.414-9.414a2 2 0 1 1 2.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
          </svg>
          Edit
        </button>

        <!-- Delete Button -->
        <button
          v-if="canDelete"
          @click="handleDelete"
          :disabled="isLoading"
          class="flex items-center justify-center px-4 py-2 rounded-md border border-transparent bg-red-500 text-sm font-medium text-white shadow-sm hover:bg-red-600 focus:outline-none disabled:opacity-50 disabled:cursor-not-allowed"
        >
          <svg class="h-4 w-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
          </svg>
          Delete
        </button>

        <!-- Send Button -->
        <button
          v-if="canSend"
          @click="handleSend"
          :disabled="isLoading"
          class="flex items-center justify-center px-4 py-2 rounded-md border border-transparent bg-blue-500 text-sm font-medium text-white shadow-sm hover:bg-blue-600 focus:outline-none disabled:opacity-50 disabled:cursor-not-allowed"
        >
          <svg class="h-4 w-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5" />
          </svg>
          Send Now
        </button>

        <!-- Back Button -->
        <button
          @click="handleBack"
          class="flex items-center justify-center px-4 py-2 rounded-md border border-gray-300 bg-white text-sm font-medium text-gray-700 shadow-sm hover:bg-gray-50 focus:outline-none"
        >
          <svg class="h-4 w-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.75 19.5 8.25 12l7.5-7.5" />
          </svg>
          Back
        </button>
      </div>
    </header>

    <!-- Loading Spinner -->
    <div v-if="isLoading" class="flex justify-center items-center py-12">
      <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-green-500"></div>
    </div>

    <!-- Error Message -->
    <div v-if="error" class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 mb-4">
      <div class="bg-red-50 border border-red-200 rounded-md p-4">
        <p class="text-sm text-red-600">{{ error }}</p>
      </div>
    </div>

    <!-- Main Content -->
    <div v-if="!isLoading && notification" class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
      <!-- Header Section -->
      <div class="bg-white rounded-lg shadow-md p-6">
        <div class="flex items-start justify-between">
          <div class="flex-1">
            <h2 class="text-2xl font-bold text-gray-900 mb-2">
              {{ notification.data.title }}
            </h2>
            <div class="flex items-center gap-3">
              <!-- Status Badge -->
              <span :class="getStatusClass(notification.status)" class="px-3 py-1 text-sm font-semibold rounded-full inline-flex items-center gap-1">
                <!-- Spinner icon for Sending status -->
                <svg v-if="notification.status === 'Sending'" class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                  <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <!-- Checkmark icon for Sent status -->
                <svg v-if="notification.status === 'Sent'" class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" />
                </svg>
                {{ notification.status }}
              </span>
              <!-- Type Badge -->
              <span class="px-3 py-1 text-sm font-medium bg-gray-100 text-gray-700 rounded-full">
                {{ formatType(notification.type) }}
              </span>
              <!-- Priority Badge -->
              <span :class="getPriorityClass(notification.priority)" class="px-3 py-1 text-sm font-medium rounded-full">
                {{ formatPriority(notification.priority) }}
              </span>
            </div>
          </div>
        </div>
      </div>

      <!-- Notification Information -->
      <div class="bg-white rounded-lg shadow-md p-6">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">Information</h3>
        <dl class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div>
            <dt class="text-sm font-medium text-gray-500">Created By</dt>
            <dd class="mt-1 text-sm text-gray-900">
              {{ notification.creator ? notification.creator.name : 'Unknown' }}
            </dd>
          </div>
          <div>
            <dt class="text-sm font-medium text-gray-500">Created At</dt>
            <dd class="mt-1 text-sm text-gray-900">
              {{ formatDate(notification.created_at) }}
            </dd>
          </div>
          <div v-if="notification.scheduled_at">
            <dt class="text-sm font-medium text-gray-500">Scheduled For</dt>
            <dd class="mt-1 text-sm text-gray-900">
              {{ formatDate(notification.scheduled_at) }}
            </dd>
          </div>
        </dl>
      </div>

      <!-- Content Section -->
      <div class="bg-white rounded-lg shadow-md p-6">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">Content</h3>
        <div class="space-y-4">
          <div>
            <dt class="text-sm font-medium text-gray-500 mb-1">Title</dt>
            <dd class="text-base text-gray-900">{{ notification.data.title }}</dd>
          </div>
          <div>
            <dt class="text-sm font-medium text-gray-500 mb-1">Body</dt>
            <dd class="text-base text-gray-900 whitespace-pre-wrap">{{ notification.data.body }}</dd>
          </div>
          <div v-if="notification.data.action && notification.data.action.type">
            <dt class="text-sm font-medium text-gray-500 mb-1">Action</dt>
            <dd class="text-base text-gray-900">
              <span class="font-medium">{{ formatActionType(notification.data.action.type) }}:</span>
              <span v-if="notification.data.action.type === 'navigate'" class="ml-2">
                {{ notification.data.action.screen }}
              </span>
              <a v-if="notification.data.action.type === 'url'" :href="notification.data.action.url" target="_blank" class="ml-2 text-blue-600 hover:text-blue-800 underline">
                {{ notification.data.action.url }}
              </a>
            </dd>
          </div>
        </div>
      </div>

      <!-- Target Roles Section -->
      <div class="bg-white rounded-lg shadow-md p-6">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">Target Roles</h3>
        <div class="flex flex-wrap gap-2">
          <span v-for="role in notification.roles" :key="role.id" class="px-3 py-1 text-sm font-medium bg-green-100 text-green-700 rounded-full">
            {{ formatRoleName(role.role_name) }}
          </span>
        </div>
      </div>

      <!-- Progress Section (if applicable) -->
      <div v-if="shouldShowProgress" class="bg-white rounded-lg shadow-md p-6">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">Sending Progress</h3>
        <ProgressTracker :notification-id="notification.id" />
      </div>

      <!-- Creator Information -->
      <div v-if="notification.creator && notification.creator.name" class="bg-white rounded-lg shadow-md p-6">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">Created By</h3>
        <div class="flex items-center">
          <div class="flex-shrink-0 h-12 w-12 rounded-full bg-green-100 flex items-center justify-center">
            <span class="text-lg font-medium text-green-700">
              {{ notification.creator.name[0].toUpperCase() }}
            </span>
          </div>
          <div class="ml-4">
            <p class="text-sm font-medium text-gray-900">{{ notification.creator.name }}</p>
            <p class="text-sm text-gray-500">{{ notification.creator.email }}</p>
          </div>
        </div>
      </div>
    </div>

    <!-- Confirmation Dialogs -->
    <ConfirmDialog
      :show="showDeleteDialog"
      title="Delete Notification?"
      :message="deleteDialogMessage"
      sub-message="This action cannot be undone."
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
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { useRouter, useRoute } from 'vue-router';
import { useNotificationStore } from '@/stores/notification';
import ConfirmDialog from '@/components/shared/ConfirmDialog.vue';
import notificationService from '@/services/notificationService';
import { handleApiError } from '@/utils/errorHandler';
import { formatDate } from '@/utils/dateFormatter';
import ProgressTracker from '@/components/Notification/ProgressTracker.vue';

const router = useRouter();
const route = useRoute();
const notificationStore = useNotificationStore();

// State
const notification = ref(null);
const isLoading = ref(false);
const error = ref(null);

// Dialog state
const showDeleteDialog = ref(false);
const showSendDialog = ref(false);
const deleteDialogMessage = ref('');
const sendDialogMessage = ref('');

// Computed properties
const canEdit = computed(() => {
  return notification.value?.is_editable === true;
});

const canDelete = computed(() => {
  return ['Draft', 'Scheduled'].includes(notification.value?.status);
});

const canSend = computed(() => {
  return ['Draft', 'Scheduled'].includes(notification.value?.status);
});

const shouldShowProgress = computed(() => {
  return ['Sending', 'Sent'].includes(notification.value?.status) && notification.value?.progress;
});

// Helper functions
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

const getPriorityClass = (priority) => {
  switch (priority) {
    case 'high':
      return 'bg-red-100 text-red-700';
    case 'medium':
      return 'bg-yellow-100 text-yellow-700';
    case 'low':
      return 'bg-blue-100 text-blue-700';
    default:
      return 'bg-gray-100 text-gray-700';
  }
};

const formatType = (type) => {
  if (!type) return '';
  return type.charAt(0).toUpperCase() + type.slice(1);
};

const formatPriority = (priority) => {
  if (!priority) return '';
  return priority.charAt(0).toUpperCase() + priority.slice(1);
};

const formatActionType = (type) => {
  if (!type) return '';
  if (type === 'navigate') return 'Navigate to Screen';
  if (type === 'url') return 'Open URL';
  return type;
};

const formatRoleName = (roleName) => {
  if (!roleName) return '';
  return roleName.split('_').map(word => word.charAt(0).toUpperCase() + word.slice(1)).join(' ');
};

// Fetch notification details
const fetchNotification = async () => {
  isLoading.value = true;
  error.value = null;

  try {
    const response = await notificationService.getNotification(route.params.id);
    
    // Debug: Log the response structure
    console.log('Notification response:', response);
    
    // The BaseApiService returns { success, message, data, pagination }
    // So response.data contains the actual notification
    if (response && response.data) {
      notification.value = response.data;
      console.log('Notification set:', notification.value);
    } else {
      throw new Error('Invalid response structure');
    }
  } catch (err) {
    console.error('Error fetching notification:', err);
    const errorInfo = handleApiError(err);
    error.value = errorInfo.message;
    notificationStore.showNotification(errorInfo.message, 'error');
  } finally {
    isLoading.value = false;
    console.log('Loading complete. isLoading:', isLoading.value, 'notification:', notification.value);
  }
};

// Action handlers
const handleEdit = () => {
  router.push(`/admin/notification/edit/${notification.value.id}`);
};

const handleDelete = () => {
  deleteDialogMessage.value = `Are you sure you want to delete "${notification.value.data.title}"?`;
  showDeleteDialog.value = true;
};

const confirmDelete = async () => {
  showDeleteDialog.value = false;

  try {
    await notificationService.deleteNotification(notification.value.id);
    notificationStore.showNotification('Notification deleted successfully.', 'success');
    router.push('/admin/notification');
  } catch (err) {
    const errorInfo = handleApiError(err);
    notificationStore.showNotification(errorInfo.message, 'error');
  }
};

const handleSend = () => {
  const roleNames = notification.value.roles.map(r => formatRoleName(r.role_name)).join(', ');
  sendDialogMessage.value = `This will send "${notification.value.data.title}" to ${roleNames}.`;
  showSendDialog.value = true;
};

const confirmSend = async () => {
  showSendDialog.value = false;

  try {
    const response = await notificationService.sendNotification(notification.value.id);
    
    // Check if async (processing) or sync (immediate results)
    if (response.data.status === 'processing') {
      notificationStore.showNotification('Notification is being sent in the background.', 'success');
      // Refresh to show progress
      fetchNotification();
    } else {
      // Sync response with results
      const { success_count, failure_count } = response.data;
      notificationStore.showNotification(
        `Notification sent! Success: ${success_count}, Failed: ${failure_count}`,
        'success'
      );
      // Refresh to show updated status
      fetchNotification();
    }
  } catch (err) {
    const errorInfo = handleApiError(err);
    notificationStore.showNotification(errorInfo.message, 'error');
  }
};

const handleBack = () => {
  router.push('/admin/notification');
};

// Fetch notification on mount
onMounted(() => {
  fetchNotification();
});
</script>
