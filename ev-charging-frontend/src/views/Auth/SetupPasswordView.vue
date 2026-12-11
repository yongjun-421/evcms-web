<template>
  <AuthCard>
    <div class="text-center">
      <!-- Changed Title to be more welcoming -->
      <h2 class="text-3xl font-bold tracking-tight text-gray-900">
        Welcome to the Team!
      </h2>
      <p class="mt-2 text-sm text-gray-500">
        Please set up a secure password to activate your administrator account.
      </p>
    </div>

    <!-- Setup Password Form -->
    <form action="" class="mt-8 space-y-6" @submit.prevent="handleSetupPassword">

      <!-- New Password Input -->
      <div class="space-y-3">
        <div class="flex items-center space-x-2">
          <label for="new-password" class="text-sm font-semibold text-gray-800">Create Password</label>
          <PasswordRuleTooltip />
        </div>
        <div class="relative">
          <input id="new-password" name="new-password" :type="newPasswordFieldType" required v-model="password"
            class="block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm"
            placeholder="Enter your new password" />

          <!-- Show/Hide Icon -->
          <button type="button" @click="toggleNewPasswordVisibility"
            class="absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400 hover:text-gray-600">
            <svg v-if="newPasswordFieldType === 'password'" class="h-5 w-5" xmlns="http://www.w3.org/2000/svg"
              fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round"
                d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.243 4.243L6.228 6.228" />
            </svg>
            <svg v-else class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
              stroke-width="1.5" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round"
                d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
              <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
            </svg>
          </button>
        </div>
        <!-- Error Message -->
        <div v-if="formErrors.password.length" class="mt-1 space-y-1">
          <p v-for="error in formErrors.password" :key="error" class="text-xs text-red-600">
            {{ error }}
          </p>
        </div>
      </div>

      <!-- Confirm Password Input -->
      <div class="space-y-3">
        <label for="confirm-password" class="block text-sm font-semibold text-gray-800">Confirm Password</label>
        <div class="relative">
          <input id="confirm-password" name="confirm-password" :type="confirmPasswordFieldType" required
            v-model="password_confirmation"
            class="block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm"
            placeholder="Re-enter your new password" />
          <button type="button" @click="toggleConfirmPasswordVisibility"
            class="absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400 hover:text-gray-600">
            <svg v-if="confirmPasswordFieldType === 'password'" class="h-5 w-5" xmlns="http://www.w3.org/2000/svg"
              fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round"
                d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.243 4.243L6.228 6.228" />
            </svg>
            <svg v-else class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
              stroke-width="1.5" stroke="currentColor">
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

      <!-- Activate Button -->
      <div class="flex justify-center">
        <button type="submit" :disabled="isLoading"
          class="flex w-9/12 justify-center rounded-md border border-transparent bg-green-500 py-3 px-4 text-sm font-medium text-white shadow-sm hover:bg-green-600 focus:outline-none disabled:opacity-50">
          {{ isLoading ? 'Activating...' : 'Activate Account' }}
        </button>
      </div>
    </form>
  </AuthCard>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import AuthCard from '@/components/Auth/AuthCard.vue';
import PasswordRuleTooltip from '@/components/global/PasswordRuleTooltip.vue';
import { useNotificationStore } from '@/stores/notification';
import { useAuthStore } from '@/stores/auth';

// --- Dependencies ---
const notificationStore = useNotificationStore();
const authStore = useAuthStore();
const route = useRoute();
const router = useRouter();

// --- Initialization ---
// Checks for valid token and email on component mount.
// If missing, redirects to login to prevent errors.
onMounted(() => {
  if (!route.params.token || !route.query.email) {
    notificationStore.showNotification(
      'Invalid activation link.',
      'error'
    );
    router.push({ name: 'login' });
  }
});

// --- State ---
// Captures the token and email from the URL parameters.
const token = ref(route.params.token);
const email = ref(route.query.email);

const password = ref('');
const password_confirmation = ref('');
const newPasswordFieldType = ref('password');
const confirmPasswordFieldType = ref('password');
const isLoading = ref(false);

const formErrors = ref({
  password: [],
  password_confirmation: [],
});

// --- Helpers ---
const toggleNewPasswordVisibility = () => {
  newPasswordFieldType.value = newPasswordFieldType.value === 'password' ? 'text' : 'password';
};

const toggleConfirmPasswordVisibility = () => {
  confirmPasswordFieldType.value = confirmPasswordFieldType.value === 'password' ? 'text' : 'password';
};

// --- Validation Logic ---
// Performs client-side validation for password complexity and matching.
const validateForm = () => {
  formErrors.value.password = [];
  formErrors.value.password_confirmation = [];

  const newPassword = password.value;

  // Complexity Rules
  if (newPassword.length < 8) formErrors.value.password.push('Must be at least 8 characters long.');
  if (!/[A-Z]/.test(newPassword)) formErrors.value.password.push('Must contain at least one uppercase letter.');
  if (!/[a-z]/.test(newPassword)) formErrors.value.password.push('Must contain at least one lowercase letter.');
  if (!/\d/.test(newPassword)) formErrors.value.password.push('Must contain at least one number.');
  if (!/[^A-Za-z0-9]/.test(newPassword)) formErrors.value.password.push('Must contain at least one special character.');
  if (/\s/.test(newPassword)) {
    formErrors.value.password.push('Password cannot contain spaces.');
  }

  // Matching Rule
  if (password.value && password.value !== password_confirmation.value) {
    formErrors.value.password_confirmation.push('Passwords do not match.');
  }

  return formErrors.value.password.length === 0 && formErrors.value.password_confirmation.length === 0;
};

// --- Main Handler ---
const handleSetupPassword = async () => {
  if (!validateForm()) {
    notificationStore.showNotification('Please correct the errors below.', 'error');
    return;
  }

  isLoading.value = true;
  try {
    await authStore.handleResetPassword({
      token: token.value,
      email: email.value,
      password: password.value,
      password_confirmation: password_confirmation.value,
    });

    notificationStore.showNotification('Account activated successfully! Please log in.', 'success');

    // Redirect to login page after success
    router.push({ name: 'login' });

  } catch (error) {
    const errorMessage = error.response?.data?.message || 'Activation failed. Link may have expired.';
    notificationStore.showNotification(errorMessage, 'error');
  } finally {
    isLoading.value = false;
  }
};
</script>