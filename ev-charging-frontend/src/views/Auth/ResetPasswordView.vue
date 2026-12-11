<template>
  <AuthCard>
    <div class="text-center">
      <h2 class="text-3xl font-bold tracking-tight text-gray-900">Reset Password</h2>
      <p class="mt-2 text-sm text-gray-500">Please enter new password to continue</p>
    </div>

    <!-- Reset Password Form -->
    <form action="" class="mt-8 space-y-6" @submit.prevent="handleResetPassword">
      <!-- New Password Input -->
      <div class="space-y-3">
        <div class="flex items-center space-x-2">
          <label for="new-password" class="text-sm font-semibold text-gray-800">New Password</label>
          <PasswordRuleTooltip />
        </div>
        <div class="relative">
          <input id="new-password" name="new-password" :type="newPasswordFieldType" required v-model="password"
            class="block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm"
            placeholder="New Password" />

          <!-- Show/Hide Icon -->
          <button type="button" @click="toggleNewPasswordVisibility"
            class="absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400 hover:text-gray-600">
            <!-- Icons for show/hide password -->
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
            placeholder="Confirm Password" />
          <!-- Show/Hide Icon -->
          <button type="button" @click="toggleConfirmPasswordVisibility"
            class="absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400 hover:text-gray-600">
            <!-- Icons are the same as above, just duplicated for the second field -->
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

      <!-- Submit Button -->
      <div class="flex justify-center">
        <button type="submit" :disabled="isLoading"
          class="flex w-9/12 justify-center rounded-md border border-transparent bg-green-500 py-3 px-4 text-sm font-medium text-white shadow-sm hover:bg-green-600 focus:outline-none disabled:opacity-50 disabled:cursor-not-allowed">
          <span v-if="isLoading">Processing...</span>
          <span v-else>Confirm</span>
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

const notificationStore = useNotificationStore();
const authStore = useAuthStore(); // Get the auth store instance
// --- Get the current route information ---
const route = useRoute();
const router = useRouter();

onMounted(() => {
  // Check for the presence of both `token` and `email` in the URL.
  if (!route.params.token || !route.query.email) {

    // Display a clear error message indicating an invalid link.
    notificationStore.showNotification(
      'The password reset link is invalid or has expired.',
      'error'
    );

    // Immediately redirect the user to the login page.
    router.push({ name: 'login' });
  }
});

// This grabs the 'token' from the URL (e.g., /auth/reset-password/aBc123XyZ)
const token = ref(route.params.token);
const email = ref(route.query.email);


// --- State for our form fields ---
const password = ref('');
const password_confirmation = ref('');
const newPasswordFieldType = ref('password');
const confirmPasswordFieldType = ref('password');
const formErrors = ref({
  password: [],
  password_confirmation: [],
});
const isLoading = ref(false);

// --- Methods ---
const toggleNewPasswordVisibility = () => {
  newPasswordFieldType.value = newPasswordFieldType.value === 'password' ? 'text' : 'password';
};

const toggleConfirmPasswordVisibility = () => {
  confirmPasswordFieldType.value = confirmPasswordFieldType.value === 'password' ? 'text' : 'password';
};

const validateForm = () => {

  // Clear previous errors before each validation run.
  formErrors.value.password = [];
  formErrors.value.password_confirmation = [];

  const newPassword = password.value;

  // --- Password Complexity Checks ---
  if (newPassword.length < 8) {
    formErrors.value.password.push('Must be at least 8 characters long.');
  }
  if (!/[A-Z]/.test(newPassword)) {
    formErrors.value.password.push('Must contain at least one uppercase letter.');
  }
  if (!/[a-z]/.test(newPassword)) {
    formErrors.value.password.push('Must contain at least one lowercase letter.');
  }
  if (!/\d/.test(newPassword)) {
    formErrors.value.password.push('Must contain at least one number.');
  }
  if (!/[^A-Za-z0-9]/.test(newPassword)) {
    formErrors.value.password.push('Must contain at least one special character.');
  }

  if (/\s/.test(newPassword)) {
    formErrors.value.password.push('Password cannot contain spaces.');
  }

  // --- Password Confirmation Check ---
  if (password.value && password.value !== password_confirmation.value) {
    formErrors.value.password_confirmation.push('Passwords do not match.');
  }

  // Return a boolean indicating if the entire form is valid.
  return formErrors.value.password.length === 0 && formErrors.value.password_confirmation.length === 0;
};


const handleResetPassword = async () => {


  if (!validateForm()) {
    // If validation fails, show a generic notification; specific errors are shown inline.
    notificationStore.showNotification('Please correct the errors before submitting.', 'error');
    return;
  }

  isLoading.value = true;
  try {
    // Call the `handleResetPassword` action with the complete payload required by the backend.
    await authStore.handleResetPassword({
      token: token.value,
      email: email.value,
      password: password.value,
      password_confirmation: password_confirmation.value,
    });

    notificationStore.showNotification('Password has been reset successfully! You can now log in.', 'success');
  } catch (error) {
    // Catch and display any errors returned from the backend (e.g., invalid token, weak password).
    const errorMessage = error.response?.data?.message || 'An unexpected error occurred.';
    notificationStore.showNotification(errorMessage, 'error');
  } finally {
    isLoading.value = false;
  }
};
</script>
