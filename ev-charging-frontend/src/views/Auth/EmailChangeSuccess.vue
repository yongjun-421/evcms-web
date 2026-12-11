<template>
  <AuthCard>
    <div class="text-center">
      <!-- Success Icon -->
      <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-green-100">
        <svg class="h-10 w-10 text-green-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
          stroke-width="1.5" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
        </svg>
      </div>

      <h2 class="mt-6 text-2xl font-bold tracking-tight text-gray-900 md:text-3xl">
        Email Changed Successfully!
      </h2>
      <p class="mt-3 text-sm text-gray-600 md:text-base">
        Your email address has been successfully updated.
      </p>
      <!-- Action Button -->
      <div class="mt-8">
        <router-link :to="buttonConfig.to"
          class="inline-block w-full max-w-xs rounded-md border border-transparent bg-green-500 py-3 px-4 text-sm font-medium text-white shadow-sm hover:bg-green-600 focus:outline-none">
          {{ buttonConfig.text }}
        </router-link>
      </div>
    </div>
  </AuthCard>
</template>

<script setup>
import { computed } from 'vue';
import AuthCard from '@/components/Auth/AuthCard.vue';
import { useAuthStore } from '@/stores/auth';

const authStore = useAuthStore();


const buttonConfig = computed(() => {
  if (authStore.isAuthenticated) {

    return {
      to: { name: 'admin-profile' },
      text: 'Return to My Profile'
    };
  } else {

    return {
      to: { name: 'login' },
      text: 'Back to Login'
    };
  }
});
</script>