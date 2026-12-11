<template>
  <div class="min-h-screen bg-gray-50">
    <!-- Header -->
    <header class="flex justify-between items-center mb-8 border-b border-gray-300 pb-5">
      <h1 class="text-3xl font-bold text-gray-900">
        Request for Archived Logs
      </h1>
      <div>
        <button @click="handleDiscard"
          class="flex items-center justify-center px-4 py-2 rounded-md border border-transparent bg-red-500 text-sm font-medium text-white shadow-sm hover:bg-red-600 focus:outline-none">
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
            stroke="currentColor" class="h-4 w-4 mr-2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" />
          </svg>
          Discard
        </button>
      </div>
    </header>

    <!-- Main Content -->
    <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
      <form @submit.prevent="handleSubmit" class="space-y-8">
        <!-- Form Content -->
        <div class="bg-white rounded-lg shadow-md p-6">
          <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Start Date -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">
                Start Date <span class="text-red-500">*</span>
              </label>
              <div class="relative">
                <input
                  v-model="formData.startDate"
                  type="date"
                  class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-2 focus:ring-green-500 focus:border-transparent pl-10"
                  :class="{ 'border-red-300': !formData.startDate && showValidation }"
                  required
                />
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                  <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                  </svg>
                </div>
              </div>
              <p v-if="!formData.startDate && showValidation" class="text-red-500 text-xs mt-1">
                Start date is required
              </p>
            </div>

            <!-- End Date -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">
                End Date <span class="text-red-500">*</span>
              </label>
              <div class="relative">
                <input
                  v-model="formData.endDate"
                  type="date"
                  class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-2 focus:ring-green-500 focus:border-transparent pl-10"
                  :class="{ 'border-red-300': !formData.endDate && showValidation }"
                  required
                />
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                  <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                  </svg>
                </div>
              </div>
              <p v-if="!formData.endDate && showValidation" class="text-red-500 text-xs mt-1">
                End date is required
              </p>
            </div>
          </div>

          <!-- Reason for request -->
          <div class="mt-6">
            <label class="block text-sm font-medium text-gray-700 mb-1">
              Reason for request <span class="text-red-500">*</span>
            </label>
            <textarea
              v-model="formData.reason"
              rows="4"
              placeholder="Enter reason"
              class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:ring-2 focus:ring-green-500 focus:border-transparent"
              :class="{ 'border-red-300': !formData.reason && showValidation }"
              required
            ></textarea>
            <p v-if="!formData.reason && showValidation" class="text-red-500 text-xs mt-1">
              Reason is required
            </p>
          </div>
        </div>

        <!-- Submit Button -->
        <div class="flex justify-center">
          <button
            type="submit"
            :disabled="isProcessing"
            class="inline-flex items-center px-8 py-3 border border-transparent text-base font-medium rounded-md text-white bg-green-600 hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500 disabled:opacity-50 disabled:cursor-not-allowed"
          >
            <svg v-if="isProcessing" class="animate-spin -ml-1 mr-3 h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            <svg v-else class="h-5 w-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
            </svg>
            {{ isProcessing ? 'Submitting...' : 'Request' }}
          </button>
        </div>
      </form>
    </div>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue';
import { useRouter } from 'vue-router';
import { useNotificationStore } from '@/stores/notification';

const router = useRouter();
const notificationStore = useNotificationStore();

// Processing state
const isProcessing = ref(false);
const showValidation = ref(false);

// Form data
const formData = ref({
  startDate: '',
  endDate: '',
  reason: ''
});

// Validation computed property
const hasValidationErrors = computed(() => {
  return !formData.value.startDate || !formData.value.endDate || !formData.value.reason;
});

const handleDiscard = () => {
  if (confirm('Are you sure you want to discard your changes?')) {
    router.back();
  }
};

const handleSubmit = async () => {
  showValidation.value = true;

  if (hasValidationErrors.value) {
    // Scroll to the first error field
    const firstErrorField = document.querySelector('.border-red-300');
    if (firstErrorField) {
      firstErrorField.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
    return;
  }

  isProcessing.value = true;

  try {
    // Simulate API call delay
    await new Promise((resolve) => setTimeout(resolve, 2000));

    // Here you would make your actual API call
    const requestData = {
      ...formData.value,
      timestamp: new Date().toISOString(),
    };

    console.log('Request data:', requestData);

    // Show success and redirect
    notificationStore.showNotification('Archived logs request submitted successfully!', 'success');
    router.push('/admin/audit');
  } catch (error) {
    console.error('Request failed:', error);
    notificationStore.showNotification('Failed to submit request. Please try again.', 'error');
  } finally {
    isProcessing.value = false;
  }
};
</script> 