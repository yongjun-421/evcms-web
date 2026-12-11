<template>
  <!-- 
    App.vue is now the universal root of the application.
    Its ONLY job is to render the component determined by the Vue Router.
    This could be AuthLayout, DashboardLayout, or any other top-level component.
  -->
  <Notification />
  <router-view />
</template>

<script setup>
import { onMounted, onBeforeUnmount } from 'vue'
import Notification from "@/components/global/PushNotification.vue"
import chatNotificationService from '@/services/chatNotificationService'

// Initialize chat notification service when app starts
// This keeps socket connection alive for background notifications
onMounted(async () => {
  // Only initialize if user is authenticated (admin)
  const { useAuthStore } = await import('@/stores/auth')
  const authStore = useAuthStore()
  
  if (authStore.isAuthenticated && authStore.admin) {
    // Initialize notification service (connects socket and sets up listeners)
    await chatNotificationService.initialize()
    
    // Request notification permission if not already granted
    if ('Notification' in window && Notification.permission === 'default') {
      // Wait a bit before requesting (better UX)
      setTimeout(() => {
        chatNotificationService.requestPermission()
      }, 2000)
    }
  }
})

onBeforeUnmount(() => {
  // Cleanup when app unmounts
  // Note: We DON'T disconnect socket - keep it alive for notifications
  // chatNotificationService.cleanup()
})
</script>

<style>
/* Any truly global styles that apply to the ENTIRE app can go here. 
   For now, we'll keep it empty. We can add our base Tailwind imports here later if needed.
*/
</style>
