<template>
  <div>
    <!-- Header -->
    <header class="flex justify-between items-center mb-8 border-b border-gray-300 pb-5">
      <h1 class="text-3xl font-bold text-gray-900">Plan Purchase History</h1>
      <button @click="handleBack"
        class="flex items-center justify-center px-4 py-2 rounded-md border border-gray-300 bg-gray-600 text-sm font-medium text-white shadow-sm hover:bg-gray-700 focus:outline-none">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"
          class="h-4 w-4 mr-2">
          <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" />
        </svg>
        Back
      </button>
    </header>

    <!-- Loading State -->
    <div v-if="isLoading" class="text-center p-12 text-gray-600">Loading record details...</div>

    <!-- Content -->
    <div v-else-if="record" class="bg-white rounded-lg shadow-md p-8 space-y-8">

      <!-- Section 1: User Information -->
      <div>
        <h3 class="text-lg font-semibold text-gray-800 border-b pb-2 mb-4">User Information</h3>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
          <div class="space-y-1">
            <label class="block text-sm font-medium text-gray-500">Member ID</label>
            <div class="w-full p-3 bg-gray-50 rounded-md border border-gray-200 text-gray-900">{{ record.member_id }}
            </div>
          </div>
          <div class="space-y-1">
            <label class="block text-sm font-medium text-gray-500">Username</label>
            <div class="w-full p-3 bg-gray-50 rounded-md border border-gray-200 text-gray-900">{{ record.username }}
            </div>
          </div>
          <div class="space-y-1">
            <label class="block text-sm font-medium text-gray-500">Email</label>
            <div class="w-full p-3 bg-gray-50 rounded-md border border-gray-200 text-gray-900">{{ record.email || 'N/A'
            }}</div>
          </div>
        </div>
      </div>

      <!-- Section 2: Plan Purchase Details -->
      <div>
        <h3 class="text-lg font-semibold text-gray-800 border-b pb-2 mb-4">Plan Purchase Details</h3>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
          <div class="space-y-1">
            <label class="block text-sm font-medium text-gray-500">Record ID</label>
            <div class="w-full p-3 bg-gray-50 rounded-md border border-gray-200 text-gray-900">{{ record.id }}</div>
          </div>
          <div class="space-y-1">
            <label class="block text-sm font-medium text-gray-500">Plan Name</label>
            <div class="w-full p-3 bg-gray-50 rounded-md border border-gray-200 text-gray-900">{{ record.plan_name }}
            </div>
          </div>
          <div class="space-y-1">
            <label class="block text-sm font-medium text-gray-500">Price Paid (RM)</label>
            <div class="w-full p-3 bg-gray-50 rounded-md border border-gray-200 text-gray-900">{{ record.price_paid }}
            </div>
          </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
          <div class="space-y-1">
            <label class="block text-sm font-medium text-gray-500">Point Rate</label>
            <div class="w-full p-3 bg-gray-50 rounded-md border border-gray-200 text-gray-900">{{ record.point_rate }}
            </div>
          </div>
          <div class="space-y-1">
            <label class="block text-sm font-medium text-gray-500">Extra Discount</label>
            <div class="w-full p-3 bg-gray-50 rounded-md border border-gray-200 text-gray-900">{{ record.extra_discount
            }}%</div>
          </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
          <div class="space-y-1">
            <label class="block text-sm font-medium text-gray-500">Start Date</label>
            <div class="w-full p-3 bg-gray-50 rounded-md border border-gray-200 text-gray-900"> {{
              formatDateSimple(record.start_date) }}
            </div>
          </div>
          <div class="space-y-1">
            <label class="block text-sm font-medium text-gray-500">End Date</label>
            <div class="w-full p-3 bg-gray-50 rounded-md border border-gray-200 text-gray-900"> {{
              formatDateSimple(record.end_date) }}
            </div>
          </div>
        </div>
      </div>

    </div>
  </div>
</template>

<script setup>
import { onMounted, computed } from 'vue';
import { useRouter } from 'vue-router';
import { useMembershipStore } from '@/stores/membership';
import { storeToRefs } from 'pinia';
import { formatDateSimple } from '@/utils/dateFormatter';

const props = defineProps({ id: String });
const router = useRouter();
const membershipStore = useMembershipStore();
const { selectedPlanRecord: record, isLoading } = storeToRefs(membershipStore);

onMounted(async () => {
  await membershipStore.fetchPlanRecord(props.id);
});

const handleBack = () => {
  router.push({ name: 'admin-membership', query: { tab: 'Plan History' } });
};
</script>