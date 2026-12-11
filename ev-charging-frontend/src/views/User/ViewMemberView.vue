<template>
  <div>
    <!-- Header -->
    <header class="flex justify-between items-center mb-8 border-b border-gray-300 pb-5">
      <h1 class="text-3xl font-bold text-gray-900">View Member Details</h1>
      <div>
        <button @click="handleBack"
          class="flex items-center justify-center px-4 py-2 rounded-md border border-gray-300 bg-gray-600 text-sm font-medium text-white shadow-sm hover:bg-gray-700 focus:outline-none">
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
            stroke="currentColor" class="h-4 w-4 mr-2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" />
          </svg>
          Back
        </button>
      </div>
    </header>

    <div class="bg-white rounded-lg shadow-md p-8">

      <div v-if="isLoading" class="text-center p-8 text-gray-600">Loading member data...</div>

      <div v-else class="space-y-8">

        <!-- Section 1: Credentials -->
        <div class="space-y-6">

          <!-- Member ID -->
          <div class="space-y-2">
            <label class="block text-sm font-semibold text-gray-800">Member ID</label>
            <input type="text" :value="props.id" readonly
              class="mt-1 block w-full rounded-md border-gray-300 bg-gray-50 text-gray-500 py-3 px-4 shadow-sm sm:text-sm cursor-not-allowed focus:outline-none">
          </div>

          <!-- Username -->
          <div class="space-y-2">
            <label class="block text-sm font-semibold text-gray-800">Username</label>
            <input type="text" :value="memberData.full_name" readonly
              class="mt-1 block w-full rounded-md border-gray-300 bg-gray-50 text-gray-500 py-3 px-4 shadow-sm sm:text-sm cursor-not-allowed focus:outline-none">
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="space-y-2">
              <label class="block text-sm font-semibold text-gray-800">Email</label>
              <input type="text" :value="memberData.email" readonly
                class="mt-1 block w-full rounded-md border-gray-300 bg-gray-50 text-gray-500 py-3 px-4 shadow-sm sm:text-sm cursor-not-allowed focus:outline-none">
            </div>
            <div class="space-y-2">
              <label class="block text-sm font-semibold text-gray-800">Phone Number</label>
              <input type="text" :value="memberData.phone_no" readonly
                class="mt-1 block w-full rounded-md border-gray-300 bg-gray-50 text-gray-500 py-3 px-4 shadow-sm sm:text-sm cursor-not-allowed focus:outline-none">
            </div>
          </div>
        </div>

        <!-- Section 2: Membership Details -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">

          <!-- Membership Tier (Display Name instead of Dropdown) -->
          <div class="space-y-2">
            <label class="block text-sm font-semibold text-gray-800">Membership Tier</label>
            <input type="text" :value="memberData.tier_name" readonly
              class="mt-1 block w-full rounded-md border-gray-300 bg-gray-50 text-gray-500 py-3 px-4 shadow-sm sm:text-sm cursor-not-allowed focus:outline-none">
          </div>

          <div class="space-y-2">
            <label class="block text-sm font-semibold text-gray-800">Accumulated Point</label>
            <input type="text" :value="memberData.accumulated_points" readonly
              class="mt-1 block w-full rounded-md border-gray-300 bg-gray-50 text-gray-500 py-3 px-4 shadow-sm sm:text-sm cursor-not-allowed focus:outline-none">
          </div>

          <div class="space-y-2">
            <label class="block text-sm font-semibold text-gray-800">Available Point</label>
            <input type="text" :value="memberData.available_points" readonly
              class="mt-1 block w-full rounded-md border-gray-300 bg-gray-50 text-gray-500 py-3 px-4 shadow-sm sm:text-sm cursor-not-allowed focus:outline-none">
          </div>

          <!-- Membership Plan (Display Name) -->
          <div class="space-y-2">
            <label class="block text-sm font-semibold text-gray-800">Membership Plan</label>
            <input type="text" :value="memberData.plan_name" readonly
              class="mt-1 block w-full rounded-md border-gray-300 bg-gray-50 text-gray-500 py-3 px-4 shadow-sm sm:text-sm cursor-not-allowed focus:outline-none">
          </div>

          <div class="space-y-2">
            <label class="block text-sm font-semibold text-gray-800">Start Date</label>
            <input type="text" :value="formatDate(memberData.plan_start_date)" readonly
              class="mt-1 block w-full rounded-md border-gray-300 bg-gray-50 text-gray-500 py-3 px-4 shadow-sm sm:text-sm cursor-not-allowed focus:outline-none">
          </div>

          <div class="space-y-2">
            <label class="block text-sm font-semibold text-gray-800">End Date</label>
            <input type="text" :value="formatDate(memberData.plan_end_date)" readonly
              class="mt-1 block w-full rounded-md border-gray-300 bg-gray-50 text-gray-500 py-3 px-4 shadow-sm sm:text-sm cursor-not-allowed focus:outline-none">
          </div>
        </div>

        <!-- Section 3: Status -->
        <div class="space-y-2">
          <label class="block text-sm font-semibold text-gray-800">Status</label>

          <input type="text" :value="memberData.status" readonly
            class="mt-1 block w-full rounded-md border-gray-300 bg-gray-50 text-gray-500 py-3 px-4 shadow-sm sm:text-sm cursor-not-allowed focus:outline-none capitalize">
        </div>

      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import { useUserManagementStore } from '@/stores/userManagement';
import { useNotificationStore } from '@/stores/notification';
import { formatDate } from '@/utils/dateFormatter';

const props = defineProps({ id: String });
const router = useRouter();
const userStore = useUserManagementStore();
const notificationStore = useNotificationStore();

const isLoading = ref(true);
const memberData = ref({});

// --- Lifecycle ---
onMounted(async () => {
  try {
    // Fetch member details
    await userStore.fetchMember(props.id);

    if (userStore.member) {
      memberData.value = userStore.member;
    }
  } catch (error) {
    console.error(error);
    notificationStore.showNotification('Failed to load member details.', 'error');
    router.back();
  } finally {
    isLoading.value = false;
  }
});

const handleBack = () => {
  router.back();
};
</script>