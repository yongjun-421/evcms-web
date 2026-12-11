<template>
  <div>
    <header class="flex justify-between items-center mb-8 border-b border-gray-300 pb-5">
      <h1 class="text-3xl font-bold text-gray-900">
        Change Password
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
    <div class="bg-white rounded-lg shadow-md p-8">
      <form @submit.prevent="handleSubmit" class="space-y-6 max-w-lg mx-auto">

        <!-- Current Password -->
        <div class="space-y-3">
          <div class="flex items-center space-x-2">
            <label for="new-password" class="text-sm font-semibold text-gray-800">Current Password</label>
            <PasswordRuleTooltip />
          </div>
          <div class="relative">
            <input id="current-password" v-model="currentPassword" :type="currentPasswordFieldType" required
              class="block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm"
              placeholder="Enter your current password">

            <!-- NEW: v-if/v-else logic for the icon -->
            <button type="button" @click="toggleVisibility('current')"
              class="absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400 hover:text-gray-600">
              <svg v-if="currentPasswordFieldType === 'password'" xmlns="http://www.w3.org/2000/svg" fill="none"
                viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="h-5 w-5">
                <path stroke-linecap="round" stroke-linejoin="round"
                  d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.243 4.243L6.228 6.228" />
              </svg>
              <svg v-else xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                stroke="currentColor" class="h-5 w-5">
                <path stroke-linecap="round" stroke-linejoin="round"
                  d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
              </svg>
            </button>
          </div>
          <div v-if="formErrors.current_password.length" class="mt-1 space-y-1">
            <p v-for="error in formErrors.current_password" :key="error" class="text-xs text-red-600">
              {{ error }}
            </p>
          </div>
        </div>

        <!-- New Password -->
        <div class="space-y-2">
          <div class="flex items-center space-x-2">
            <label for="new-password" class="text-sm font-semibold text-gray-800">New Password</label>
            <PasswordRuleTooltip />
          </div>
          <div class="relative">
            <input id="new-password" v-model="newPassword" :type="newPasswordFieldType" required
              class="block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm"
              placeholder="Enter your new password">

            <button type="button" @click="toggleVisibility('new')"
              class="absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400 hover:text-gray-600">
              <svg v-if="newPasswordFieldType === 'password'" xmlns="http://www.w3.org/2000/svg" fill="none"
                viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="h-5 w-5">
                <path stroke-linecap="round" stroke-linejoin="round"
                  d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.243 4.243L6.228 6.228" />
              </svg>
              <svg v-else xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                stroke="currentColor" class="h-5 w-5">
                <path stroke-linecap="round" stroke-linejoin="round"
                  d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
              </svg>
            </button>
          </div>
          <div v-if="formErrors.password.length" class="mt-1 space-y-1">
            <p v-for="error in formErrors.password" :key="error" class="text-xs text-red-600">
              {{ error }}
            </p>
          </div>
        </div>

        <!-- Confirm Password -->
        <div class="space-y-2">
          <div class="flex items-center space-x-2">
            <label for="new-password" class="text-sm font-semibold text-gray-800">Confirm Password</label>
            <PasswordRuleTooltip />
          </div>
          <div class="relative">
            <input id="confirm-password" v-model="confirmPassword" :type="confirmPasswordFieldType" required
              class="block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm"
              placeholder="Confirm your new password">

            <button type="button" @click="toggleVisibility('confirm')"
              class="absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400 hover:text-gray-600">
              <svg v-if="confirmPasswordFieldType === 'password'" xmlns="http://www.w3.org/2000/svg" fill="none"
                viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="h-5 w-5">
                <path stroke-linecap="round" stroke-linejoin="round"
                  d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.243 4.243L6.228 6.228" />
              </svg>
              <svg v-else xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                stroke="currentColor" class="h-5 w-5">
                <path stroke-linecap="round" stroke-linejoin="round"
                  d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
              </svg>
            </button>
          </div>
          <div v-if="formErrors.password_confirmation.length" class="mt-1">
            <p v-for="error in formErrors.password_confirmation" :key="error" class="text-xs text-red-600">
              {{ error }}
            </p>
          </div>
        </div>


        <!-- Action Buttons -->
        <div class="flex justify-center space-x-4 pt-4">
          <button type="submit" :disabled="isLoading"
            class="px-8 py-2 rounded-md border border-transparent bg-green-500 text-sm font-medium text-white shadow-sm hover:bg-green-600 disabled:opacity-50">
            {{ isLoading ? 'Saving...' : 'Save Changes' }}
          </button>
          <button type="reset"
            class="px-8 py-2 rounded-md border border-gray-300 bg-gray-200 text-sm font-medium text-gray-800 hover:bg-gray-300">
            Reset
          </button>
        </div>
      </form>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue';
import { useProfileStore } from '@/stores/profile';
import { useNotificationStore } from '@/stores/notification';
import { useRouter } from 'vue-router';
import PasswordRuleTooltip from '@/components/global/PasswordRuleTooltip.vue';

const profileStore = useProfileStore();
const notificationStore = useNotificationStore();
const router = useRouter();


// --- Form State ---
const currentPassword = ref('');
const newPassword = ref('');
const confirmPassword = ref('');

const currentPasswordFieldType = ref('password');
const newPasswordFieldType = ref('password');
const confirmPasswordFieldType = ref('password');

const formErrors = ref({
  current_password: [],
  password: [],
  password_confirmation: [],
});
const isLoading = ref(false);


// --- toggleVisibility now uses a switch statement ---
const toggleVisibility = (field) => {
  switch (field) {
    case 'current':
      currentPasswordFieldType.value = currentPasswordFieldType.value === 'password' ? 'text' : 'password';
      break;
    case 'new':
      newPasswordFieldType.value = newPasswordFieldType.value === 'password' ? 'text' : 'password';
      break;
    case 'confirm':
      confirmPasswordFieldType.value = confirmPasswordFieldType.value === 'password' ? 'text' : 'password';
      break;
  }
};

const validateForm = () => {
  // 1. Clear previous errors 
  formErrors.value = { current_password: [], password: [], password_confirmation: [] };

  // 2. Validate current password is not empty
  if (!currentPassword.value) {
    formErrors.value.current_password.push('Current password is required.');
  }

  const newPwd = newPassword.value;

  // Validate new password is not the same as the current password.
  if (newPwd && currentPassword.value && newPwd === currentPassword.value) {
    formErrors.value.password.push('New password cannot be the same as the current password.');
  }

  // 3. Validate new password complexity
  if (!newPwd) {
    formErrors.value.password.push('New password is required.');
  } else {
    if (newPwd.length < 8) {
      formErrors.value.password.push('Must be at least 8 characters long.');
    }
    if (!/[A-Z]/.test(newPwd)) {
      formErrors.value.password.push('Must contain at least one uppercase letter.');
    }
    if (!/[a-z]/.test(newPwd)) {
      formErrors.value.password.push('Must contain at least one lowercase letter.');
    }
    if (!/\d/.test(newPwd)) {
      formErrors.value.password.push('Must contain at least one number.');
    }
    if (!/[^A-Za-z0-9]/.test(newPwd)) {
      formErrors.value.password.push('Must contain at least one special character.');
    }
    if (/\s/.test(newPwd)) {
      formErrors.value.password.push('Password cannot contain spaces.');
    }
  }

  // 4. Validate that new password and confirmation match
  if (newPassword.value && newPassword.value !== confirmPassword.value) {
    formErrors.value.password_confirmation.push('Passwords do not match.');
  }

  // 5. Return a boolean indicating if the form is valid
  return formErrors.value.current_password.length === 0 &&
    formErrors.value.password.length === 0 &&
    formErrors.value.password_confirmation.length === 0;
};

const handleSubmit = async () => {
  // 1. Run frontend validation
  if (!validateForm()) {
    notificationStore.showNotification('Please correct the errors below.', 'error');
    return;
  }

  isLoading.value = true;
  try {
    // 2. Call the store action, passing the field names the backend expects
    await profileStore.changePassword({
      current_password: currentPassword.value,
      password: newPassword.value,
      password_confirmation: confirmPassword.value,
    });

    notificationStore.showNotification("Password changed successfully!", "success");

    // 3. On success, navigate the user back to the profile page
    router.push({ name: 'admin-profile' });

  } catch (error) {
    // 4. Handle errors from the backend
    if (error.response && error.response.status === 422) {
      // If it's a validation error, populate our formErrors object
      formErrors.value = { ...formErrors.value, ...error.response.data.errors };
      notificationStore.showNotification(error.response.data.message, 'error');
    } else {
      // For other error types, show a generic message
      const errorMessage = error.response?.data?.message || 'An unexpected error occurred.';
      notificationStore.showNotification(errorMessage, 'error');
    }
  } finally {
    isLoading.value = false;
  }
};

const handleDiscard = () => {
  router.back();
};
</script>