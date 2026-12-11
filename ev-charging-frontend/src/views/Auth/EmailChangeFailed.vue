<template>
  <AuthCard>
    <div class="text-center">
      <!-- Failure Icon -->
      <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-red-100">
        <svg class="h-10 w-10 text-red-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
          stroke-width="1.5" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round"
            d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
        </svg>
      </div>

      <h2 class="mt-6 text-2xl font-bold tracking-tight text-gray-900 md:text-3xl">
        Verification Failed
      </h2>
      <p class="mt-3 text-sm text-gray-600 md:text-base">
        The verification link is invalid, has expired, or has already been used.
      </p>
      <!-- Action Button -->
      <div class="mt-8">
        <router-link :to="buttonConfig.to"
          class="inline-block w-full max-w-xs rounded-md border border-transparent bg-gray-600 py-3 px-4 text-sm font-medium text-white shadow-sm hover:bg-gray-700 focus:outline-none">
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