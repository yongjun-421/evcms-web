<template>
  <div class="min-h-screen bg-gray-50">
    <!-- Header -->
    <header class="flex justify-between items-center mb-8 border-b border-gray-300 pb-5">
      <h1 class="text-3xl font-bold text-gray-900">
        {{ pageTitle }}
      </h1>
      <div>
        <button @click="handleDiscard"
          class="flex items-center justify-center px-4 py-2 rounded-md border border-transparent bg-red-500 text-sm font-medium text-white shadow-sm hover:bg-red-600 focus:outline-none">
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
            stroke="currentColor" class="h-4 w-4 mr-2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" />
          </svg>
          Cancel
        </button>
      </div>
    </header>

    <!-- Loading Spinner -->
    <div v-if="isLoading" class="flex justify-center items-center py-12">
      <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-green-500"></div>
    </div>

    <!-- Edit Restriction Warning -->
    <div v-if="isEditMode && !isEditable" class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 mb-4">
      <div class="bg-yellow-50 border border-yellow-200 rounded-md p-4">
        <div class="flex">
          <svg class="h-5 w-5 text-yellow-400" fill="currentColor" viewBox="0 0 20 20">
            <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
          </svg>
          <div class="ml-3">
            <p class="text-sm text-yellow-700">
              This notification cannot be edited because it has already been sent or is currently being sent.
            </p>
          </div>
        </div>
      </div>
    </div>

    <!-- Main Content -->
    <div v-if="!isLoading" class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
      <form @submit.prevent="handleSave" class="space-y-8">
        <!-- Notification Information -->
        <div class="bg-white rounded-lg shadow-md p-6">
          <h2 class="text-lg font-semibold text-gray-900 mb-4">Notification Information</h2>
          
          <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Title -->
            <div class="md:col-span-2">
              <label class="block text-sm font-medium text-gray-700 mb-1">
                Title <span class="text-red-500">*</span>
              </label>
              <input
                v-model="formData.data.title"
                type="text"
                placeholder="Enter notification title (max 100 characters)"
                :class="inputClasses('data.title')"
                :disabled="!isEditable"
                maxlength="100"
              />
              <p v-if="showFieldError('data.title')" class="text-red-500 text-xs mt-1">
                {{ getFieldError('data.title') }}
              </p>
              <p class="text-xs text-gray-500 mt-1">
                {{ formData.data.title.length }}/100 characters
              </p>
            </div>

            <!-- Type -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">
                Type <span class="text-red-500">*</span>
              </label>
              <CustomDropdown 
                v-model="formData.type"
                :options="typeOptions"
                placeholder="Select notification type"
                :disabled="!isEditable"
                size="md"
              />
              <p v-if="showFieldError('type')" class="text-red-500 text-xs mt-1">
                {{ getFieldError('type') }}
              </p>
            </div>

            <!-- Priority -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">
                Priority <span class="text-red-500">*</span>
              </label>
              <CustomDropdown 
                v-model="formData.priority"
                :options="priorityOptions"
                placeholder="Select priority"
                :disabled="!isEditable"
                size="md"
              />
              <p v-if="showFieldError('priority')" class="text-red-500 text-xs mt-1">
                {{ getFieldError('priority') }}
              </p>
            </div>
          </div>

          <!-- Body Content -->
          <div class="mt-6">
            <label class="block text-sm font-medium text-gray-700 mb-1">
              Body <span class="text-red-500">*</span>
            </label>
            <textarea
              v-model="formData.data.body"
              rows="6"
              placeholder="Enter notification body (max 500 characters)"
              :class="textareaClasses"
              :disabled="!isEditable"
              maxlength="500"
            ></textarea>
            <p v-if="showFieldError('data.body')" class="text-red-500 text-xs mt-1">
              {{ getFieldError('data.body') }}
            </p>
            <p class="text-xs text-gray-500 mt-1">
              {{ formData.data.body.length }}/500 characters
            </p>
          </div>

          <!-- Target Audience -->
          <div class="mt-6">
            <label class="block text-sm font-medium text-gray-700 mb-2">
              Target Audience <span class="text-red-500">*</span>
            </label>
            
            <!-- Member Role (Always checked, disabled) -->
            <div class="flex items-center mb-3">
              <input
                id="role-member"
                type="checkbox"
                value="member"
                v-model="formData.roles"
                disabled
                checked
                class="h-4 w-4 rounded border-gray-300 text-green-600 focus:ring-green-500 opacity-50 cursor-not-allowed"
              />
              <label for="role-member" class="ml-2 text-sm font-semibold text-gray-900">
                Members
              </label>
            </div>

            <!-- Membership Tiers -->
            <div class="ml-6 space-y-2 border-l-2 border-gray-200 pl-4">
              <p class="text-xs text-gray-500 mb-2">Select specific membership tiers (optional):</p>
              <div v-for="tier in membershipTiers" :key="tier.id" class="flex items-center">
                <input
                  :id="`tier-${tier.id}`"
                  type="checkbox"
                  :value="tier.id"
                  v-model="formData.membership_tiers"
                  :disabled="!isEditable"
                  class="h-4 w-4 rounded border-gray-300 text-green-600 focus:ring-green-500 disabled:opacity-50 disabled:cursor-not-allowed"
                />
                <label :for="`tier-${tier.id}`" class="ml-2 text-sm text-gray-700">
                  {{ tier.name }}
                </label>
              </div>
              <p class="text-xs text-gray-500 mt-2">
                Leave empty to send to all members regardless of tier
              </p>
            </div>

            <p v-if="showFieldError('roles')" class="text-red-500 text-xs mt-1">
              {{ getFieldError('roles') }}
            </p>
          </div>
        </div>

        <!-- Action Configuration -->
        <div class="bg-white rounded-lg shadow-md p-6">
          <h2 class="text-lg font-semibold text-gray-900 mb-4">Action Configuration (Optional)</h2>
          
          <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Action Type -->
            <div class="md:col-span-2">
              <label class="block text-sm font-medium text-gray-700 mb-1">
                Action Type
              </label>
              <CustomDropdown 
                v-model="formData.data.action.type"
                :options="actionTypeOptions"
                placeholder="Select action type"
                :disabled="!isEditable"
                size="md"
              />
            </div>

            <!-- Screen Name (for navigate action) -->
            <div v-if="formData.data.action.type === 'navigate'" class="md:col-span-2">
              <label class="block text-sm font-medium text-gray-700 mb-1">
                Screen Name <span class="text-red-500">*</span>
              </label>
              <input
                v-model="formData.data.action.screen"
                type="text"
                placeholder="Enter screen name (e.g., HomeScreen, ProfileScreen)"
                :class="inputClasses('data.action.screen')"
                :disabled="!isEditable"
              />
              <p v-if="showFieldError('data.action.screen')" class="text-red-500 text-xs mt-1">
                {{ getFieldError('data.action.screen') }}
              </p>
            </div>

            <!-- URL (for url action) -->
            <div v-if="formData.data.action.type === 'url'" class="md:col-span-2">
              <label class="block text-sm font-medium text-gray-700 mb-1">
                URL <span class="text-red-500">*</span>
              </label>
              <input
                v-model="formData.data.action.url"
                type="url"
                placeholder="Enter URL (e.g., https://example.com)"
                :class="inputClasses('data.action.url')"
                :disabled="!isEditable"
              />
              <p v-if="showFieldError('data.action.url')" class="text-red-500 text-xs mt-1">
                {{ getFieldError('data.action.url') }}
              </p>
            </div>
          </div>
        </div>

        <!-- Scheduling Section -->
        <div class="bg-white rounded-lg shadow-md p-6">
          <h2 class="text-lg font-semibold text-gray-900 mb-4">Scheduling (Optional)</h2>
          
          <div class="grid grid-cols-1 gap-6">
            <!-- Scheduled DateTime -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">
                Schedule For
              </label>
              <input
                v-model="formData.scheduled_at"
                type="datetime-local"
                :class="inputClasses('scheduled_at')"
                :disabled="!isEditable"
              />
              <p v-if="showFieldError('scheduled_at')" class="text-red-500 text-xs mt-1">
                {{ getFieldError('scheduled_at') }}
              </p>
              <p class="text-xs text-gray-500 mt-1">
                Leave empty to save as draft. Notifications will be sent at the scheduled time.
              </p>
            </div>
          </div>
        </div>

        <!-- Save Button -->
        <div v-if="isEditable" class="flex justify-center">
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
            {{ isProcessing ? 'Saving...' : (isEditMode ? 'Update Notification' : 'Create Notification') }}
          </button>
        </div>
      </form>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { useRouter, useRoute } from 'vue-router';
import { useNotificationStore } from '@/stores/notification';
import CustomDropdown from '@/components/Shared/CustomDropdown.vue';
import notificationService from '@/services/notificationService';
import { handleApiError, formatValidationErrors } from '@/utils/errorHandler';
import { formatDateTimeForInput } from '@/utils/dateFormatter';

const router = useRouter();
const route = useRoute();
const notificationStore = useNotificationStore();

// State
const isLoading = ref(false);
const isProcessing = ref(false);
const showValidation = ref(false);
const notification = ref(null);
const formErrors = ref({});
const membershipTiers = ref([]);

// Check if we're in edit mode
const isEditMode = computed(() => route.params.id !== undefined);

// Computed properties
const pageTitle = computed(() => {
  if (isEditMode.value) return 'Edit Notification';
  return 'Add Notification';
});

// Check if notification is editable
const isEditable = computed(() => {
  if (!isEditMode.value) return true; // New notifications are always editable
  return notification.value?.is_editable !== false;
});

// Form data matching API structure
const formData = ref({
  type: '',
  priority: '',
  data: {
    title: '',
    body: '',
    action: {
      type: '',
      screen: '',
      url: ''
    }
  },
  roles: ['member'], // Always member
  membership_tiers: [], // Optional tier filtering
  scheduled_at: null
});

// Dropdown options
const typeOptions = [
  { value: 'manual', label: 'Manual' },
  { value: 'promotional', label: 'Promotional' },
  { value: 'automated', label: 'Automated' },
  { value: 'personal', label: 'Personal' }
];

const priorityOptions = [
  { value: 'high', label: 'High' },
  { value: 'medium', label: 'Medium' },
  { value: 'low', label: 'Low' }
];

const roleOptions = [
  { value: 'member', label: 'Member' }
];

const actionTypeOptions = [
  { value: '', label: 'No Action' },
  { value: 'navigate', label: 'Navigate to Screen' },
  { value: 'url', label: 'Open URL' }
];

// Helper functions
const getTypeLabel = (value) => {
  const type = typeOptions.find(t => t.value === value);
  return type ? type.label : value;
};

const getPriorityLabel = (value) => {
  const priority = priorityOptions.find(p => p.value === value);
  return priority ? priority.label : value;
};

const getActionTypeLabel = (value) => {
  const actionType = actionTypeOptions.find(a => a.value === value);
  return actionType ? actionType.label : value;
};

// Validation
const validateForm = () => {
  const errors = {};

  // Title validation
  if (!formData.value.data.title || formData.value.data.title.trim() === '') {
    errors['data.title'] = 'Title is required';
  } else if (formData.value.data.title.length > 100) {
    errors['data.title'] = 'Title must not exceed 100 characters';
  }

  // Body validation
  if (!formData.value.data.body || formData.value.data.body.trim() === '') {
    errors['data.body'] = 'Body is required';
  } else if (formData.value.data.body.length > 500) {
    errors['data.body'] = 'Body must not exceed 500 characters';
  }

  // Type validation
  if (!formData.value.type) {
    errors.type = 'Type is required';
  }

  // Priority validation
  if (!formData.value.priority) {
    errors.priority = 'Priority is required';
  }

  // Roles validation
  if (!formData.value.roles || formData.value.roles.length === 0) {
    errors.roles = 'At least one role must be selected';
  }

  // Action validation
  if (formData.value.data.action.type) {
    if (formData.value.data.action.type === 'navigate' && !formData.value.data.action.screen) {
      errors['data.action.screen'] = 'Screen name is required for navigate action';
    }
    if (formData.value.data.action.type === 'url' && !formData.value.data.action.url) {
      errors['data.action.url'] = 'URL is required for URL action';
    }
    if (formData.value.data.action.type === 'url' && formData.value.data.action.url) {
      try {
        new URL(formData.value.data.action.url);
      } catch {
        errors['data.action.url'] = 'Please enter a valid URL';
      }
    }
  }

  // Scheduled date validation
  if (formData.value.scheduled_at) {
    const scheduledDate = new Date(formData.value.scheduled_at);
    const now = new Date();
    if (scheduledDate <= now) {
      errors.scheduled_at = 'Scheduled date must be in the future';
    }
  }

  return errors;
};

const hasValidationErrors = computed(() => {
  return Object.keys(validateForm()).length > 0;
});

const showFieldError = (fieldName) => {
  return showValidation.value && (formErrors.value[fieldName] || validateForm()[fieldName]);
};

const getFieldError = (fieldName) => {
  return formErrors.value[fieldName] || validateForm()[fieldName] || '';
};

// Input classes
const inputClasses = (fieldName) => {
  const baseClasses = 'mt-1 block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm';
  const errorClasses = 'border-red-300';
  const disabledClasses = 'bg-gray-50 cursor-not-allowed';
  
  let classes = baseClasses;
  
  if (!isEditable.value) {
    classes += ` ${disabledClasses}`;
  }
  
  if (showFieldError(fieldName)) {
    classes += ` ${errorClasses}`;
  }
  
  return classes;
};

const textareaClasses = computed(() => {
  const baseClasses = 'mt-1 block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm';
  const errorClasses = 'border-red-300';
  const disabledClasses = 'bg-gray-50 cursor-not-allowed';
  
  let classes = baseClasses;
  
  if (!isEditable.value) {
    classes += ` ${disabledClasses}`;
  }
  
  if (showFieldError('data.body')) {
    classes += ` ${errorClasses}`;
  }
  
  return classes;
});

// Load notification data
const loadNotification = async () => {
  if (!isEditMode.value) return;

  isLoading.value = true;

  try {
    const response = await notificationService.getNotification(route.params.id);
    notification.value = response.data;

    // Populate form with notification data
    formData.value = {
      type: notification.value.type,
      priority: notification.value.priority,
      data: {
        title: notification.value.data.title,
        body: notification.value.data.body,
        action: {
          type: notification.value.data.action?.type || '',
          screen: notification.value.data.action?.screen || '',
          url: notification.value.data.action?.url || ''
        }
      },
      roles: ['member'], // Always member
      membership_tiers: notification.value.roles
        ?.filter(r => r.role_name.startsWith('tier:'))
        .map(r => parseInt(r.role_name.substring(5))) || [],
      scheduled_at: notification.value.scheduled_at ? formatDateTimeForInput(notification.value.scheduled_at) : null
    };
  } catch (err) {
    const errorInfo = handleApiError(err);
    notificationStore.showNotification(errorInfo.message, 'error');
    router.push('/admin/notification');
  } finally {
    isLoading.value = false;
  }
};

// Handle save
const handleSave = async () => {
  showValidation.value = true;
  formErrors.value = {};

  const errors = validateForm();
  if (Object.keys(errors).length > 0) {
    // Scroll to first error
    const firstErrorField = document.querySelector('.border-red-300');
    if (firstErrorField) {
      firstErrorField.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
    return;
  }

  isProcessing.value = true;

  try {
    // Build request payload
    const payload = {
      type: formData.value.type,
      priority: formData.value.priority,
      data: {
        title: formData.value.data.title,
        body: formData.value.data.body
      },
      roles: formData.value.roles
    };

    // Add membership tiers if selected
    if (formData.value.membership_tiers && formData.value.membership_tiers.length > 0) {
      payload.membership_tiers = formData.value.membership_tiers;
    }

    // Add action if configured
    if (formData.value.data.action.type) {
      payload.data.action = {
        type: formData.value.data.action.type
      };
      if (formData.value.data.action.type === 'navigate') {
        payload.data.action.screen = formData.value.data.action.screen;
      } else if (formData.value.data.action.type === 'url') {
        payload.data.action.url = formData.value.data.action.url;
      }
    }

    // Add scheduled_at if set (convert to UTC)
    if (formData.value.scheduled_at) {
      const localDate = new Date(formData.value.scheduled_at);
      payload.scheduled_at = localDate.toISOString();
    }

    // Call API
    if (isEditMode.value) {
      await notificationService.updateNotification(route.params.id, payload);
      notificationStore.showNotification('Notification updated successfully!', 'success');
    } else {
      await notificationService.createNotification(payload);
      notificationStore.showNotification('Notification created successfully!', 'success');
    }

    router.push('/admin/notification');
  } catch (err) {
    const errorInfo = handleApiError(err);
    
    // Handle validation errors
    if (errorInfo.type === 'validation' && errorInfo.errors) {
      formErrors.value = formatValidationErrors(errorInfo.errors);
      notificationStore.showNotification('Please fix the validation errors.', 'error');
    } else {
      notificationStore.showNotification(errorInfo.message, 'error');
    }
  } finally {
    isProcessing.value = false;
  }
};

const handleDiscard = () => {
  if (confirm('Are you sure you want to discard your changes?')) {
    router.push('/admin/notification');
  }
};

// Load membership tiers
const loadMembershipTiers = async () => {
  try {
    // Fetch active tiers from the admin API
    const response = await fetch('/api/admin/all-tiers', {
      headers: {
        'Authorization': `Bearer ${localStorage.getItem('token')}`,
        'Content-Type': 'application/json'
      }
    });
    
    if (response.ok) {
      const data = await response.json();
      // The endpoint returns the array directly, not wrapped in 'data'
      membershipTiers.value = Array.isArray(data) ? data : [];
    }
  } catch (err) {
    console.error('Failed to load membership tiers:', err);
  }
};

// Load notification on mount if editing
onMounted(async () => {
  await loadMembershipTiers();
  
  if (isEditMode.value) {
    await loadNotification();
  }
});
</script> 