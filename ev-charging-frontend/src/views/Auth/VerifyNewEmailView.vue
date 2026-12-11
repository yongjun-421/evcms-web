<template>
  <AuthCard>
    <div class="text-center">
      <h2 class="text-3xl font-bold tracking-tight text-gray-900">
        Verifying Your Email...
      </h2>
      <p class="mt-2 text-sm text-gray-500">
        Please wait a moment.
      </p>
      <div class="mt-8 flex justify-center">
        <svg class="animate-spin h-10 w-10 text-green-500" xmlns="http://www.w3.org/2000/svg" fill="none"
          viewBox="0 0 24 24">
          <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
          <path class="opacity-75" fill="currentColor"
            d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
          </path>
        </svg>
      </div>
    </div>
  </AuthCard>
</template>


<script setup>
import { onMounted } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import api from '@/services/api';
import AuthCard from '@/components/Auth/AuthCard.vue';
import { useNotificationStore } from '@/stores/notification';

const route = useRoute();
const router = useRouter();
const notificationStore = useNotificationStore();

onMounted(async () => {
  const token = route.params.token;

  if (!token) {
    notificationStore.showNotification('Invalid verification link.', 'error');
    router.push({ name: 'login' });
    return;
  }

  try {
    await api.get(`/verify-new-email/${token}`);

    router.push({ name: 'email-change-success' });

  } catch (error) {

    console.error('Email verification failed:', error);
    router.push({ name: 'email-change-failed' });
  }
});
</script>