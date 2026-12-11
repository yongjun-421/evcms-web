<template>
  <Transition name="slide-fade">
    <div
      v-if="notificationStore.show"
      class="fixed top-5 left-1/2 -translate-x-1/2 z-50 flex items-center p-4 rounded-lg shadow-lg"
      :class="colorClasses"
    >
      <div
        class="inline-flex items-center justify-center h-8 w-8 rounded-lg"
        :class="iconBgClasses"
      >
        <component :is="icon" class="h-6 w-6" />
      </div>

      <div class="ml-3 text-sm font-medium">
        {{ notificationStore.message }}
      </div>
    </div>
  </Transition>
</template>

<script setup>
import { computed } from "vue";
import { useNotificationStore } from "@/stores/notification";

// Import our new, pure SVG icon components
import IconSuccess from "@/components/icons/IconSuccess.vue";
import IconError from "@/components/icons/IconError.vue";
import IconInfo from "@/components/icons/IconInfo.vue";

const notificationStore = useNotificationStore();

// --- Computed Properties for Dynamic Styling ---

const colorClasses = computed(() => {
  switch (notificationStore.type) {
    case "success":
      return "bg-green-100 text-green-800";
    case "error":
      return "bg-red-100 text-red-800";
    case "info":
    default:
      return "bg-blue-100 text-blue-800";
  }
});

const iconBgClasses = computed(() => {
  return '';
});

// This computed property now returns components
const icon = computed(() => {
  switch (notificationStore.type) {
    case "success":
      return IconSuccess;
    case "error":
      return IconError;
    case "info":
    default:
      return IconInfo;
  }
});
</script>

<style scoped>
/* Define the duration and easing for the enter (slide down) animation */
.slide-fade-enter-active {
  transition: all 0.4s ease-out;
}

/* Define the duration and easing for the leave (slide up) animation */
.slide-fade-leave-active {
  transition: all 0.3s ease-in;
}

.slide-fade-enter-from,
.slide-fade-leave-to {
  transform: translateY(-120%) translateX(-50%);
  opacity: 0;
}
</style>
