<template>
  <div class="space-y-4">
    <!-- Loading State -->
    <div v-if="isLoading && !progress" class="flex justify-center py-4">
      <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-green-500"></div>
    </div>

    <!-- Progress Content -->
    <div v-if="progress">
      <!-- Progress Bar -->
      <div class="mb-6">
        <div class="flex justify-between items-center mb-2">
          <span class="text-sm font-medium text-gray-700">Progress</span>
          <span class="text-sm font-medium text-gray-900">{{ percentageDisplay }}</span>
        </div>
        <div class="w-full bg-gray-200 rounded-full h-3 overflow-hidden">
          <div 
            class="bg-green-500 h-3 rounded-full transition-all duration-500 ease-out"
            :style="{ width: percentageDisplay }"
          ></div>
        </div>
      </div>

      <!-- Metrics Grid -->
      <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
        <div class="bg-gray-50 rounded-lg p-4">
          <dt class="text-sm font-medium text-gray-500 mb-1">Total Recipients</dt>
          <dd class="text-2xl font-bold text-gray-900">{{ progress.total_recipients }}</dd>
        </div>
        <div class="bg-green-50 rounded-lg p-4">
          <dt class="text-sm font-medium text-green-600 mb-1">Sent</dt>
          <dd class="text-2xl font-bold text-green-700">{{ progress.sent_count }}</dd>
        </div>
        <div class="bg-red-50 rounded-lg p-4">
          <dt class="text-sm font-medium text-red-600 mb-1">Failed</dt>
          <dd class="text-2xl font-bold text-red-700">{{ progress.failed_count }}</dd>
        </div>
        <div class="bg-blue-50 rounded-lg p-4">
          <dt class="text-sm font-medium text-blue-600 mb-1">Success Rate</dt>
          <dd class="text-2xl font-bold text-blue-700">{{ successRateDisplay }}</dd>
        </div>
      </div>

      <!-- Status Indicator -->
      <div class="flex items-center justify-center p-4 rounded-lg" :class="statusIndicatorClass">
        <!-- Sending Status -->
        <div v-if="!isComplete" class="flex items-center gap-3">
          <svg class="animate-spin h-6 w-6 text-blue-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
          </svg>
          <span class="text-base font-medium text-blue-700">Sending in progress...</span>
        </div>
        <!-- Complete Status -->
        <div v-else class="flex flex-col items-center gap-2">
          <div class="flex items-center gap-3">
            <svg :class="statusIconClass" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path v-if="progress.success_rate > 0" stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" />
              <path v-else stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
            <span class="text-base font-medium" :class="statusTextClass">{{ statusMessage }}</span>
          </div>
          <p v-if="statusSubMessage" class="text-sm" :class="statusSubTextClass">{{ statusSubMessage }}</p>
        </div>
      </div>

      <!-- Timestamps -->
      <div class="mt-6 pt-6 border-t border-gray-200">
        <dl class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div v-if="progress.started_at">
            <dt class="text-sm font-medium text-gray-500">Started At</dt>
            <dd class="mt-1 text-sm text-gray-900">{{ formatDate(progress.started_at) }}</dd>
          </div>
          <div v-if="progress.completed_at">
            <dt class="text-sm font-medium text-gray-500">Completed At</dt>
            <dd class="mt-1 text-sm text-gray-900">{{ formatDate(progress.completed_at) }}</dd>
          </div>
        </dl>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import notificationService from '@/services/notificationService';
import { formatDate } from '@/utils/dateFormatter';

const props = defineProps({
  notificationId: {
    type: Number,
    required: true
  }
});

// State
const progress = ref(null);
const isLoading = ref(false);
const isPolling = ref(false);
const pollInterval = ref(null);

// Computed properties
const isComplete = computed(() => {
  return progress.value?.completed_at !== null;
});

const percentageDisplay = computed(() => {
  if (!progress.value) return '0%';
  return progress.value.percentage_complete.toFixed(1) + '%';
});

const successRateDisplay = computed(() => {
  if (!progress.value) return '0%';
  return progress.value.success_rate.toFixed(1) + '%';
});

// Status message based on results
const statusMessage = computed(() => {
  if (!progress.value) return '';
  
  const { sent_count, failed_count, total_recipients } = progress.value;
  
  // All failed
  if (sent_count === 0 && failed_count === total_recipients) {
    return 'All notifications failed to send';
  }
  
  // All succeeded
  if (sent_count === total_recipients && failed_count === 0) {
    return 'All notifications sent successfully!';
  }
  
  // Partial success
  if (sent_count > 0 && failed_count > 0) {
    return 'Notification sending completed with some failures';
  }
  
  // No recipients
  if (total_recipients === 0) {
    return 'No eligible recipients found';
  }
  
  return 'Notification sending completed';
});

const statusSubMessage = computed(() => {
  if (!progress.value) return '';
  
  const { sent_count, failed_count, total_recipients } = progress.value;
  
  // All failed
  if (sent_count === 0 && failed_count === total_recipients) {
    return 'All device tokens were invalid or users have disabled notifications';
  }
  
  // Partial success
  if (sent_count > 0 && failed_count > 0) {
    return `${sent_count} sent successfully, ${failed_count} failed`;
  }
  
  return '';
});

const statusIndicatorClass = computed(() => {
  if (!isComplete.value) return 'bg-blue-50';
  if (!progress.value) return 'bg-gray-50';
  
  const { sent_count, failed_count, total_recipients } = progress.value;
  
  // All failed
  if (sent_count === 0 && failed_count === total_recipients) {
    return 'bg-red-50';
  }
  
  // All succeeded
  if (sent_count === total_recipients && failed_count === 0) {
    return 'bg-green-50';
  }
  
  // Partial success
  return 'bg-yellow-50';
});

const statusIconClass = computed(() => {
  if (!progress.value) return 'h-6 w-6 text-gray-600';
  
  const { sent_count, failed_count, total_recipients } = progress.value;
  
  // All failed
  if (sent_count === 0 && failed_count === total_recipients) {
    return 'h-6 w-6 text-red-600';
  }
  
  // All succeeded
  if (sent_count === total_recipients && failed_count === 0) {
    return 'h-6 w-6 text-green-600';
  }
  
  // Partial success
  return 'h-6 w-6 text-yellow-600';
});

const statusTextClass = computed(() => {
  if (!progress.value) return 'text-gray-700';
  
  const { sent_count, failed_count, total_recipients } = progress.value;
  
  // All failed
  if (sent_count === 0 && failed_count === total_recipients) {
    return 'text-red-700';
  }
  
  // All succeeded
  if (sent_count === total_recipients && failed_count === 0) {
    return 'text-green-700';
  }
  
  // Partial success
  return 'text-yellow-700';
});

const statusSubTextClass = computed(() => {
  if (!progress.value) return 'text-gray-600';
  
  const { sent_count, failed_count, total_recipients } = progress.value;
  
  // All failed
  if (sent_count === 0 && failed_count === total_recipients) {
    return 'text-red-600';
  }
  
  // Partial success
  return 'text-yellow-600';
});

// Fetch progress data
const fetchProgress = async () => {
  try {
    const response = await notificationService.getNotificationProgress(props.notificationId);
    progress.value = response.data;

    // Stop polling if complete
    if (isComplete.value && isPolling.value) {
      stopPolling();
    }
  } catch (err) {
    // Log error but continue polling
    console.error('Failed to fetch progress:', err);
  }
};

// Start polling
const startPolling = () => {
  if (isPolling.value) return;

  isPolling.value = true;

  // Set up interval (every 2 seconds)
  pollInterval.value = setInterval(() => {
    fetchProgress();
  }, 2000);
};

// Stop polling
const stopPolling = () => {
  if (pollInterval.value) {
    clearInterval(pollInterval.value);
    pollInterval.value = null;
  }
  isPolling.value = false;
};

// Lifecycle hooks
onMounted(async () => {
  isLoading.value = true;
  await fetchProgress(); // Fetch once immediately
  isLoading.value = false;
  
  // Start polling after initial fetch
  if (!isComplete.value) {
    startPolling();
  }
});

onUnmounted(() => {
  stopPolling();
});
</script>
