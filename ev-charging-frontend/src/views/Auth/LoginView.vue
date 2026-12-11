<template>
  <AuthCard>
    <!-- Card Header -->
    <div class="text-center">
      <h2 class="text-3xl font-bold tracking-tight text-gray-900">Login to Account</h2>
      <p class="mt-2 text-sm text-gray-500">
        Please enter your email and password to continue
      </p>
    </div>

    <!-- Login Form -->
    <form class="mt-8 space-y-6" @submit.prevent="handleLogin">
      <!-- Email Input -->
      <div class="space-y-3">
        <label for="email" class="block text-sm font-semibold text-gray-800">Email</label>
        <input id="email" name="email" type="email" autocomplete="email" required v-model="email"
          class="block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm"
          placeholder="Email" />
      </div>

      <!-- Password Input -->
      <div class="space-y-3">
        <div class="flex items-center justify-between">
          <label for="password" class="block text-sm font-semibold text-gray-800">Password</label>
          <div class="text-sm">
            <router-link :to="{ name: 'forgot-password' }" class="font-medium text-gray-500 hover:text-gray-700">
              Forgot Password?
            </router-link>
          </div>
        </div>
        <div class="relative">
          <input id="password" name="password" :type="passwordFieldType" autocomplete="current-password" required
            v-model="password"
            class="block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm"
            placeholder="Password" />
          <!-- Show/Hide Password Icon Button -->
          <button type="button" @click="togglePasswordVisibility"
            class="absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400 hover:text-gray-600">
            <svg v-if="passwordFieldType === 'password'" xmlns="http://www.w3.org/2000/svg" fill="none"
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
      </div>

      <!-- Submit Button -->
      <div class="flex justify-center">
        <button type="submit" :disabled="isLoading"
          class="flex w-9/12 justify-center rounded-md border border-transparent bg-green-500 py-3 px-4 text-sm font-medium text-white shadow-sm hover:bg-green-600 focus:outline-none disabled:opacity-50 disabled:cursor-not-allowed">
          <span v-if="isLoading">Signing in...</span>
          <span v-else>Sign In</span>
        </button>
      </div>
    </form>
  </AuthCard>
</template>

<script setup>
import { ref } from "vue";
import AuthCard from "@/components/Auth/AuthCard.vue";
import { useNotificationStore } from '@/stores/notification';
import { useAuthStore } from '@/stores/auth';

// Get instances of the notification and auth stores.
const notificationStore = useNotificationStore();
const authStore = useAuthStore();

const email = ref("");
const password = ref("");
const passwordFieldType = ref("password");
const isLoading = ref(false);

console.log('Inspecting the authStore instance:', authStore);

const togglePasswordVisibility = () => {
  passwordFieldType.value = passwordFieldType.value === "password" ? "text" : "password";
};

const handleLogin = async () => {
  isLoading.value = true;
  try {
    // Call the `handleLogin` action from the auth store with the user's credentials.
    await authStore.handleLogin({
      email: email.value,
      password: password.value,
    });
    notificationStore.showNotification('Login successful! Welcome back', 'success');
  } catch (error) {
    const errorMessage = error.response?.data?.message || 'An unexpected error occurred. Please try again.';
    notificationStore.showNotification(errorMessage, 'error');
  } finally {
    isLoading.value = false;
  }
};
</script>
