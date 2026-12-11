<template>
  <AuthCard>
    <div class="text-center">
      <h2 class="text-3xl font-bold tracking-tight text-gray-900">Forgot Password</h2>
      <p class="mt-2 text-sm text-gray-500">Please enter your email to continue</p>
    </div>

    <form action="" class="mt-8 space-y-6" @submit.prevent="handleForgotPassword">
      <!-- Email Input -->
      <div class="space-y-3">
        <label for="email" class="block text-sm font-semibold text-gray-800">Email</label>
        <input id="email" name="email" type="email" autocomplete="email" required v-model="email"
          class="block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm"
          placeholder="Email" />
      </div>

      <!-- Submit Button -->
      <div class="flex justify-center">
        <button type="submit" :disabled="isLoading || countdown > 0" :class="[
          isLoading || countdown > 0 ? 'bg-gray-400 cursor-not-allowed' : 'bg-green-500 hover:bg-green-600',
          'flex w-9/12 justify-center rounded-md border border-transparent py-3 px-4 text-sm font-medium text-white shadow-sm focus:outline-none'
        ]">
          <!-- Logic to toggle button text based on state -->
          <span v-if="isLoading">Sending...</span>
          <span v-else-if="countdown > 0">Resend in {{ countdown }}s</span>
          <span v-else>Send Reset Link</span>
        </button>
      </div>
    </form>
  </AuthCard>
</template>

<script setup>
import { ref, onUnmounted } from "vue";
import AuthCard from "@/components/Auth/AuthCard.vue";
import { useNotificationStore } from "@/stores/notification";
import { useAuthStore } from '@/stores/auth';


// GET AN INSTANCE OF THE STORE
const notificationStore = useNotificationStore();
const authStore = useAuthStore();

const email = ref("");
const isLoading = ref(false);

// Track remaining time
const countdown = ref(0);

let timerInterval = null;

const startCountdown = () =>{
  countdown.value = 60; 

  // clear existing timer
  if(timerInterval) clearInterval(timerInterval);

  timerInterval = setInterval(() => {
    if (countdown.value > 0) {
      countdown.value--;
    } else {
      clearInterval(timerInterval);
    }
  }, 1000);
}

// Ensures the timer is stopped if the component is destroyed
onUnmounted(() => {
  if (timerInterval) clearInterval(timerInterval);
});

const handleForgotPassword = async () => {

  if (countdown.value > 0) return;

  isLoading.value = true;

  try {
    // Call the `handleForgotPassword` action from the auth store.
    await authStore.handleForgotPassword({ email: email.value });

    notificationStore.showNotification(
      "If your email address exists in our system, you will receive a password recovery link.",
      "success"
    );

    startCountdown();
    
  } catch (error) {
    const errorMessage = error.response?.data?.message || 'An unexpected error occured.';
    notificationStore.showNotification(errorMessage, "error");
  } finally {
    isLoading.value = false;
  }
};
</script>
