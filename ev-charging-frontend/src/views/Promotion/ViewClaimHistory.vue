<template>
  <div>
    <!-- Header -->
    <header class="flex justify-between items-center mb-8 border-b border-gray-300 pb-5">
      <h1 class="text-3xl font-bold text-gray-900">Claim Details</h1>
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
    <div v-if="isLoading" class="text-center p-12 text-gray-600">Loading claim details...</div>

    <!-- Content -->
    <div v-else-if="claim" class="bg-white rounded-lg shadow-md p-8 space-y-10">

      <!-- SECTION 1: Claim Summary -->
      <section>
        <h3 class="text-lg font-semibold text-gray-900 border-b border-gray-200 pb-2 mb-4">Claim Summary</h3>

        <div class="space-y-6">
          <div class="space-y-1">
            <label class="block text-sm font-medium text-gray-500">Claim ID</label>
            <div class="w-full p-3 bg-gray-50 rounded-md border border-gray-200 text-gray-900">{{ claim.claim_id }}
            </div>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="space-y-1">
              <label class="block text-sm font-medium text-gray-500">Claim Date</label>
              <div class="w-full p-3 bg-gray-50 rounded-md border border-gray-200 text-gray-900 flex items-center">
                <svg class="w-4 h-4 mr-2 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
                {{ formatDate(claim.claim_date) }}
              </div>
            </div>
            <div class="space-y-1"> 
              <label class="block text-sm font-medium text-gray-500">Redeemed Date</label>
              <div class="w-full p-3 bg-gray-50 rounded-md border border-gray-200 text-gray-900 flex items-center">
                <svg class="w-4 h-4 mr-2 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
                {{ formatDate(claim.redeemed_date) }}
              </div>
            </div>
            <div class="space-y-1">
              <label class="block text-sm font-medium text-gray-500">Expiry Date</label>
              <div class="w-full p-3 bg-gray-50 rounded-md border border-gray-200 text-gray-900 flex items-center">
                <svg class="w-4 h-4 mr-2 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
                {{ formatDate(claim.expiry_date) }}
              </div>
            </div>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="space-y-1">
              <label class="block text-sm font-medium text-gray-500">Status</label>
              <div class="w-full p-3 bg-gray-50 rounded-md border border-gray-200">
                <span :class="getStatusClass(claim.status)" class="px-2.5 py-1 text-xs font-bold rounded-full">
                  {{ claim.status }}
                </span>
              </div>
            </div>
            <div class="space-y-1">
              <label class="block text-sm font-medium text-gray-500">Claim Type</label>
              <div class="w-full p-3 bg-gray-50 rounded-md border border-gray-200 text-gray-900">{{ claim.claim_type }}
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- SECTION 2: User Information -->
      <section>
        <h3 class="text-lg font-semibold text-gray-900 border-b border-gray-200 pb-2 mb-4">User Information</h3>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
          <div class="space-y-1">
            <label class="block text-sm font-medium text-gray-500">Member ID</label>
            <div class="w-full p-3 bg-gray-50 rounded-md border border-gray-200 text-gray-900">{{ claim.member_id }}
            </div>
          </div>
          <div class="space-y-1">
            <label class="block text-sm font-medium text-gray-500">Username</label>
            <div class="w-full p-3 bg-gray-50 rounded-md border border-gray-200 text-gray-900">{{ claim.member_name }}
            </div>
          </div>
          <div class="space-y-1">
            <label class="block text-sm font-medium text-gray-500">Email</label>
            <div class="w-full p-3 bg-gray-50 rounded-md border border-gray-200 text-gray-900">{{ claim.member_email }}
            </div>
          </div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
          <div class="space-y-1">
            <label class="block text-sm font-medium text-gray-500">Phone Number</label>
            <div class="w-full p-3 bg-gray-50 rounded-md border border-gray-200 text-gray-900">{{ claim.member_phone }}
            </div>
          </div>
          <div class="space-y-1">
            <label class="block text-sm font-medium text-gray-500">Membership Tier</label>
            <div class="w-full p-3 bg-gray-50 rounded-md border border-gray-200 text-gray-900">{{ claim.member_tier }}
            </div>
          </div>
          <div class="space-y-1">
            <label class="block text-sm font-medium text-gray-500">Membership Plan</label>
            <div class="w-full p-3 bg-gray-50 rounded-md border border-gray-200 text-gray-900">{{ claim.member_plan }}
            </div>
          </div>
        </div>
      </section>

      <!-- SECTION 3: Voucher Information (Snapshot) -->
      <section>
        <h3 class="text-lg font-semibold text-gray-900 border-b border-gray-200 pb-2 mb-4">Voucher Snapshot</h3>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
          <div class="space-y-1">
            <label class="block text-sm font-medium text-gray-500">Voucher Code</label>
            <div class="w-full p-3 bg-gray-50 rounded-md border border-gray-200 text-gray-900 font-mono">{{
              claim.voucher_code }}</div>
          </div>
          <div class="space-y-1">
            <label class="block text-sm font-medium text-gray-500">Voucher Title</label>
            <div class="w-full p-3 bg-gray-50 rounded-md border border-gray-200 text-gray-900">{{ claim.voucher_title }}
            </div>
          </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
          <div class="space-y-1">
            <label class="block text-sm font-medium text-gray-500">Discount Type</label>
            <div class="w-full p-3 bg-gray-50 rounded-md border border-gray-200 text-gray-900 capitalize">{{
              claim.details.discount_type }}</div>
          </div>
          <div class="space-y-1">
            <label class="block text-sm font-medium text-gray-500">Discount Value</label>
            <div class="w-full p-3 bg-gray-50 rounded-md border border-gray-200 text-gray-900">
              {{ claim.details.discount_type === 'percentage' ? claim.details.discount_value + '%' : 'RM ' +
              parseFloat(claim.details.discount_value).toFixed(2) }}
            </div>
          </div>
        </div>

        <!-- Targeting Data (Now available via details object) -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
          <div class="space-y-1">
            <label class="block text-sm font-medium text-gray-500">Eligible Tiers</label>
            <div class="w-full p-3 bg-gray-50 rounded-md border border-gray-200 text-gray-900">{{
              claim.details.eligible_tiers }}</div>
          </div>
          <div class="space-y-1">
            <label class="block text-sm font-medium text-gray-500">Eligible Plans</label>
            <div class="w-full p-3 bg-gray-50 rounded-md border border-gray-200 text-gray-900">{{
              claim.details.eligible_plans }}</div>
          </div>
        </div>

        <!-- Original Campaign Dates (New fields) -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
          <div class="space-y-1">
            <label class="block text-sm font-medium text-gray-500">Original Voucher Start Date</label>
            <div class="w-full p-3 bg-gray-50 rounded-md border border-gray-200 text-gray-900 flex items-center">
              <svg class="w-4 h-4 mr-2 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
              </svg>
              {{ formatDate(claim.voucher_start_date) }}
            </div>
          </div>
          <div class="space-y-1">
            <label class="block text-sm font-medium text-gray-500">Original Voucher Expiry Date</label>
            <div class="w-full p-3 bg-gray-50 rounded-md border border-gray-200 text-gray-900 flex items-center">
              <svg class="w-4 h-4 mr-2 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
              </svg>
              {{ formatDate(claim.voucher_end_date) }}
            </div>
          </div>
        </div>

        <div class="grid grid-cols-1 gap-6">
          <div class="space-y-1">
            <label class="block text-sm font-medium text-gray-500">Description</label>
            <div class="w-full p-3 bg-gray-50 rounded-md border border-gray-200 text-gray-900">{{
              claim.details.description || '-' }}</div>
          </div>
          <div class="space-y-1">
            <label class="block text-sm font-medium text-gray-500">Terms & Conditions</label>
            <div class="w-full p-3 bg-gray-50 rounded-md border border-gray-200 text-gray-900 whitespace-pre-line">{{
              claim.details.terms || '-' }}</div>
          </div>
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
const { claim, isLoading } = storeToRefs(store);

onMounted(async () => {
  try {
    await store.fetchClaimDetails(props.id);
  } catch (error) {
    console.error(error);
  }
});

const getStatusClass = (status) => {
  switch (status) {
    case 'CLAIMED': return 'bg-blue-100 text-blue-700';
    case 'REDEEMED': return 'bg-green-100 text-green-700';
    case 'EXPIRED': return 'bg-red-100 text-red-700';
    default: return 'bg-gray-100 text-gray-700';
  }
};
</script>