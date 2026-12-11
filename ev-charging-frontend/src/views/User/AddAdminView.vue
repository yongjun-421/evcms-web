<template>
  <div>
    <!-- Header: Page Title and Discard Button -->
    <header class="flex justify-between items-center mb-8 border-b border-gray-300 pb-5">
      <h1 class="text-3xl font-bold text-gray-900">
        Add Admin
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

    <!-- Main Content Card -->
    <div class="bg-white rounded-lg shadow-md p-8">
      <form @submit.prevent="handleSave" class="space-y-8">

        <div class="flex flex-col md:flex-row gap-10">
          <!-- Left Column: Avatar Upload -->
          <div class="flex-shrink-0">
            <div class="mb-2 text-sm font-medium text-gray-700">Avatar</div>
            <ProfileAvatar :image-url="previewUrl" @file-ready="handleAvatarSelected" />
            <p class="mt-2 text-xs text-gray-500 text-center">Optional</p>
          </div>

          <!-- Right Column: Form Fields -->
          <div class="flex-grow space-y-6">

            <!-- Username Input -->
            <div class="space-y-2">
              <label for="username" class="block text-sm font-semibold text-gray-800">Username</label>
              <input id="username" type="text" v-model="formData.username" placeholder="Enter a username"
                class="mt-1 block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm"
                :class="{ 'border-red-500 focus:ring-red-500': formErrors.username.length > 0 }">
              <div v-if="formErrors.username.length > 0" class="mt-1 text-sm text-red-600">
                <p v-for="error in formErrors.username" :key="error">{{ error }}</p>
              </div>
            </div>

            <!-- Email Input -->
            <div class="space-y-2">
              <label for="email" class="block text-sm font-semibold text-gray-800">Email</label>
              <input id="email" type="email" v-model="formData.email" placeholder="e.g., admin@example.com"
                class="mt-1 block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm"
                :class="{ 'border-red-500 focus:ring-red-500': formErrors.email.length > 0 }">
              <div v-if="formErrors.email.length > 0" class="mt-1 text-sm text-red-600">
                <p v-for="error in formErrors.email" :key="error">{{ error }}</p>
              </div>
            </div>

            <!-- Role Selection -->
            <div class="space-y-2">
              <label class="block text-sm font-semibold text-gray-800">Role</label>
              <CustomDropdown v-model="formData.role" :options="roleOptions" width="w-full" />
              <div v-if="formErrors.role.length > 0" class="mt-1 text-sm text-red-600">
                <p v-for="error in formErrors.role" :key="error">{{ error }}</p>
              </div>
            </div>

            <!-- Info Box -->
            <div class="bg-blue-50 border-l-4 border-blue-400 p-4">
              <div class="flex">
                <div class="ml-3">
                  <p class="text-sm text-blue-700">
                    The new admin will receive an email to set up their password.
                  </p>
                </div>
              </div>
            </div>

          </div>
        </div>

        <!-- Bottom Actions -->
        <div class="flex justify-center space-x-4 pt-4">
          <button type="submit" :disabled="isSubmitting"
            class="px-8 py-2 rounded-md border border-transparent bg-green-500 text-sm font-medium text-white shadow-sm hover:bg-green-600 focus:outline-none disabled:opacity-50">
            {{ isSubmitting ? 'Saving...' : 'Save' }}
          </button>
          <button type="button" @click="handleReset"
            class="px-8 py-2 rounded-md border border-gray-300 bg-gray-200 text-sm font-medium text-gray-800 hover:bg-gray-300 focus:outline-none">
            Reset
          </button>
        </div>

      </form>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive } from 'vue';
import { useRouter } from 'vue-router';
import { useUserManagementStore } from '@/stores/userManagement';
import { useNotificationStore } from '@/stores/notification';
// Reuse the generic avatar component
import ProfileAvatar from '@/components/Profile/ProfileAvatar.vue';
import CustomDropdown from '@/components/Shared/CustomDropdown.vue';

// --- Dependencies ---
const router = useRouter();
const userStore = useUserManagementStore();
const notificationStore = useNotificationStore();

// --- Static Data ---
const roleOptions = [
  { value: 'super_admin', label: 'Super Admin' },
  { value: 'wl_admin', label: 'White Label Admin' },
];

const defaultAvatarUrl = '/images/avatar/default.jpg';

// --- Reactive State ---
const formData = reactive({
  username: '',
  email: '',
  role: '',
  avatarFile: null, 
});

const previewUrl = ref(defaultAvatarUrl);
const isSubmitting = ref(false);

const formErrors = ref({
  username: [],
  email: [],
  role: [],
});

// --- Methods ---

/**
 * Handles the file emitted from the ProfileAvatar component.
 * Stores the file in state and creates a local preview URL.
 * 
 * @param {File} file - The compressed image file.
 */
const handleAvatarSelected = (file) => {
  formData.avatarFile = file;
  // Create a temporary local URL to show the user what they selected immediately
  previewUrl.value = URL.createObjectURL(file);
};

/**
 * Validates the form inputs locally before sending to the backend.
 * @returns {boolean} True if valid, false otherwise.
 */
const validateForm = () => {
  // Reset errors
  formErrors.value = { username: [], email: [], role: [] };
  let isValid = true;

  if (!formData.username.trim()) {
    formErrors.value.username.push('Username is required.');
    isValid = false;
  }

  if (!formData.email.trim()) {
    formErrors.value.email.push('Email is required.');
    isValid = false;
  } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(formData.email)) {
    formErrors.value.email.push('Invalid email format.');
    isValid = false;
  }

  if (!formData.role) {
    formErrors.value.role.push('Please select a role.');
    isValid = false;
  }

  return isValid;
};

/**
 * Submits the form data to the store to create a new admin.
 * Uses FormData to handle file uploads correctly.
 */
const handleSave = async () => {
  if (!validateForm()) {
    notificationStore.showNotification('Please fix validation errors.', 'error');
    return;
  }

  isSubmitting.value = true;

  try {
    const payload = new FormData();
    payload.append('username', formData.username);
    payload.append('email', formData.email);
    payload.append('role', formData.role);

    // Only append the avatar if the user actually selected one
    if (formData.avatarFile) {
      payload.append('avatar', formData.avatarFile);
    }

    // Call the store action
    await userStore.createAdmin(payload);

    // Redirect on success
    router.push({ name: 'admin-user', query: { tab: 'Admin' } });

  } catch (error) {
    if (error.response && error.response.status === 422) {
      // Map backend validation errors to the form
      formErrors.value = { ...formErrors.value, ...error.response.data.errors };
      notificationStore.showNotification('Validation failed.', 'error');
    } else {
      const msg = error.response?.data?.message || 'Failed to create admin.';
      notificationStore.showNotification(msg, 'error');
    }
  } finally {
    isSubmitting.value = false;
  }
};

const handleReset = () => {
  formData.username = '';
  formData.email = '';
  formData.role = '';
  formData.avatarFile = null;
  previewUrl.value = defaultAvatarUrl;
  formErrors.value = { username: [], email: [], role: [] };
  notificationStore.showNotification('Form reset.', 'info');
};

const handleDiscard = () => {
  if (confirm('Discard changes?')) {
    router.back();
  }
};
</script>