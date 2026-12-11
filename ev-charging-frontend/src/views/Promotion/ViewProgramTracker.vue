<template>
  <div>
    <!-- Header -->
    <header class="flex justify-between items-center mb-8 border-b border-gray-300 pb-5">
      <h1 class="text-3xl font-bold text-gray-900">Program Tracker Details</h1>
      <button @click="router.back()"
        class="flex items-center justify-center px-4 py-2 rounded-md border border-gray-300 bg-gray-600 text-sm font-medium text-white shadow-sm hover:bg-gray-700 focus:outline-none">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"
          class="h-4 w-4 mr-2">
          <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" />
        </svg>
        Back
      </button>
    </header>

    <!-- Loading State -->
    <div v-if="isLoading" class="text-center p-12 text-gray-600">Loading tracker data...</div>

    <!-- Content -->
    <div v-else-if="tracker" class="bg-white rounded-lg shadow-md p-8 space-y-10">

      <!-- SECTION 1: Tracker Summary & Progress Bar -->
      <section>
        <h3 class="text-lg font-semibold text-gray-900 border-b border-gray-200 pb-2 mb-4">Tracker Summary</h3>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
          <!-- ID -->
          <div class="space-y-1">
            <label class="block text-sm font-medium text-gray-500">Progress ID</label>
            <div class="w-full p-3 bg-gray-50 rounded-md border border-gray-200 text-gray-900">{{ tracker.id }}</div>
          </div>

          <!-- Status -->
          <div class="space-y-1">
            <label class="block text-sm font-medium text-gray-500">Status</label>

            <div class="flex items-center space-x-3">
              <!-- Status Badge -->
              <div class="w-full p-3 bg-gray-50 rounded-md border border-gray-200">
                <span :class="getStatusClass(tracker.status)" class="px-2.5 py-1 text-xs font-bold rounded-full">
                  {{ tracker.status }}
                </span>
              </div>

              <!-- Retry Button -->
              <!-- Only show if status is 'COMPLETED' (meaning not yet rewarded) -->
              <button v-if="tracker.status === 'COMPLETED'" @click="handleRetry" :disabled="isLoading"
                class="flex items-center justify-center px-3 py-1.5 border border-transparent rounded-md shadow-sm text-xs font-bold text-white bg-green-500 hover:bg-green-600 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500 disabled:opacity-50 transition-colors"
                title="Retry Issuing Reward">
                <!-- Refresh/Retry Icon -->
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2"
                  stroke="currentColor" class="w-3.5 h-3.5 mr-1.5">
                  <path stroke-linecap="round" stroke-linejoin="round"
                    d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                </svg>
                Retry Reward
              </button>


            </div>
          </div>

          <!-- VISUAL PROGRESS BAR -->
          <div class="space-y-1">
            <label class="block text-sm font-medium text-gray-500">
              Progress ({{ tracker.progress_count }} / {{ tracker.target_count }})
            </label>
            <div class="w-full h-12 flex items-center">
              <div class="w-full bg-gray-200 rounded-full h-4 overflow-hidden">
                <!-- Dynamic width based on percentage -->
                <div class="bg-green-500 h-4 rounded-full transition-all duration-500 ease-out"
                  :style="{ width: tracker.percentage + '%' }"></div>
              </div>
              <span class="ml-3 text-sm font-bold text-gray-700">{{ tracker.percentage }}%</span>
            </div>
          </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
          <div class="space-y-1">
            <label class="block text-sm font-medium text-gray-500">Created At</label>
            <div class="w-full p-3 bg-gray-50 rounded-md border border-gray-200 text-gray-900">{{
              formatDate(tracker.created_at) }}</div>
          </div>
          <div class="space-y-1">
            <label class="block text-sm font-medium text-gray-500">Last Updated</label>
            <div class="w-full p-3 bg-gray-50 rounded-md border border-gray-200 text-gray-900">{{
              formatDate(tracker.updated_at) }}</div>
          </div>
        </div>
      </section>

      <!-- SECTION 2: User Information -->
      <section>
        <h3 class="text-lg font-semibold text-gray-900 border-b border-gray-200 pb-2 mb-4">User Information</h3>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
          <div class="space-y-1">
            <label class="block text-sm font-medium text-gray-500">Member ID</label>
            <div class="w-full p-3 bg-gray-50 rounded-md border border-gray-200 text-gray-900">{{ tracker.member_id }}
            </div>
          </div>
          <div class="space-y-1">
            <label class="block text-sm font-medium text-gray-500">Username</label>
            <div class="w-full p-3 bg-gray-50 rounded-md border border-gray-200 text-gray-900">{{ tracker.member_name }}
            </div>
          </div>
          <div class="space-y-1">
            <label class="block text-sm font-medium text-gray-500">Email</label>
            <div class="w-full p-3 bg-gray-50 rounded-md border border-gray-200 text-gray-900">{{ tracker.member_email
              }}</div>
          </div>
        </div>
      </section>

      <!-- SECTION 3: Program & Reward Information -->
      <section>
        <h3 class="text-lg font-semibold text-gray-900 border-b border-gray-200 pb-2 mb-4">Program & Reward Information
        </h3>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
          <div class="space-y-1">
            <label class="block text-sm font-medium text-gray-500">Program Name</label>
            <div class="w-full p-3 bg-gray-50 rounded-md border border-gray-200 text-gray-900">{{ tracker.program_name
              }}</div>
          </div>
          <div class="space-y-1">
            <label class="block text-sm font-medium text-gray-500">Program Type</label>
            <div class="w-full p-3 bg-gray-50 rounded-md border border-gray-200 text-gray-900"> {{
              tracker.program_type }}</div>
          </div>
          <div class="space-y-1">
            <label class="block text-sm font-medium text-gray-500">Program Condition</label>
            <div class="w-full p-3 bg-gray-50 rounded-md border border-gray-200 text-gray-900">{{
              tracker.program_condition }}</div>
          </div>
        </div>


        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
          <div class="space-y-1">
            <label class="block text-sm font-medium text-gray-500">Reward Voucher Name</label>
            <div class="w-full p-3 bg-gray-50 rounded-md border border-gray-200 text-gray-900">{{
              tracker.reward_voucher_name }}</div>
          </div>
          <div class="space-y-1">
            <label class="block text-sm font-medium text-gray-500">Reward Voucher Code</label>
            <div class="w-full p-3 bg-gray-50 rounded-md border border-gray-200 text-gray-900">{{
              tracker.reward_voucher_code || 'N/A' }}</div>
          </div>
          <div class="space-y-1">
            <label class="block text-sm font-medium text-gray-500">Reward Issued To</label>
            <div class="w-full p-3 bg-gray-50 rounded-md border border-gray-200 text-gray-900"> {{
              tracker.program_reward_issued_to.replace(/_/g, ' ') }}</div>
          </div>
        </div>
      </section>

      <!-- SECTION 4: Contribution Log (The Evidence) -->
      <section>
        <h3 class="text-lg font-semibold text-gray-900 border-b border-gray-200 pb-2 mb-4">Contribution Log</h3>

        <div class="overflow-x-auto border border-gray-200 rounded-md">
          <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
              <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Event
                  Timestamp</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Details</th>
              </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
              <tr v-if="!tracker.logs || tracker.logs.length === 0">
                <td colspan="3" class="px-6 py-4 text-center text-gray-500 text-sm">No contribution logs found.</td>
              </tr>
              <tr v-for="log in tracker.logs" :key="log.id" class="hover:bg-gray-50">
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ formatDate(log.event_timestamp) }}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 font-medium">{{ log.type }}</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ log.description }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>

    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import { usePromotionStore } from '@/stores/promotion';
import { storeToRefs } from 'pinia';
import { formatDate } from '@/utils/dateFormatter';

const props = defineProps({ id: String });
const router = useRouter();
const store = usePromotionStore();
const { tracker, isLoading } = storeToRefs(store);

onMounted(async () => {
  try {
    await store.fetchTrackerDetails(props.id);
  } catch (error) {
    console.error(error);
  }
});

const getStatusClass = (status) => {
  switch (status) {
    case 'IN_PROGRESS': return 'bg-yellow-100 text-yellow-800';
    case 'COMPLETED': return 'bg-green-100 text-green-800';
    case 'REWARDED': return 'bg-blue-100 text-blue-800';
    default: return 'bg-gray-100 text-gray-800';
  }
};

const handleRetry = async () => {
  if (confirm('Are you sure you want to manually issue the reward for this user?')) {
    await store.retryReward(props.id);
  }
};
</script>