<template>
  <div>
    <!-- Header -->
    <header class="flex justify-between items-center mb-8 border-b border-gray-300 pb-5">
      <h1 class="text-3xl font-bold text-gray-900"> Edit Member</h1>
      <div>
        <button @click="handleDiscard"
          class="flex items-center justify-center px-4 py-2 rounded-md border border-transparent bg-red-500 text-sm font-medium text-white shadow-sm hover:bg-red-600 focus:outline-none">
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
            stroke="currentColor" class="h-4 w-4 mr-2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" />
          </svg>
          Discard
        </button>
      </div>
    </header>

    <!-- Main Content Card -->
    <div class="bg-white rounded-lg shadow-md p-8">

      <!-- Loading State -->
      <div v-if="isLoading" class="text-center p-8 text-gray-600">Loading member data...</div>

      <form v-else @submit.prevent="handleSave" class="space-y-8">

        <!-- BANNED ALERT SECTION -->
        <div v-if="formData.banned_until" class="bg-red-50 border-l-4 border-red-500 p-4 mb-6 rounded-r-md">
          <div class="flex justify-between items-center">
            <div class="flex items-center">
              <div class="ml-3">
                <p class="text-sm text-red-700 font-medium">
                  🚫 Reservation Banned until {{ formatDate(formData.banned_until) }}
                </p>
              </div>
            </div>
            <button type="button" @click="handleUnban"
              class="px-4 py-1.5 bg-red-600 text-white text-xs font-bold uppercase rounded hover:bg-red-700 transition shadow-sm">
              Unban Now
            </button>
          </div>
        </div>

        <!-- Section 1: Credentials -->
        <div class="space-y-6">

          <!-- Member ID (Read-only) -->
          <div class="space-y-2">
            <label class="block text-sm font-semibold text-gray-800">Member ID</label>
            <input type="text" :value="props.id" readonly
              class="mt-1 block w-full rounded-md border-gray-300 bg-gray-100 py-3 px-4 shadow-sm sm:text-sm cursor-not-allowed focus:outline-none">
          </div>

          <!-- Username -->
          <div class="space-y-2">
            <label for="username" class="block text-sm font-semibold text-gray-800">Username</label>
            <input id="username" type="text" v-model="formData.full_name"
              class="mt-1 block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm"
              :class="{ 'border-red-500 focus:ring-red-500': formErrors.full_name.length }">
            <div v-if="formErrors.full_name.length" class="mt-1 text-sm text-red-600">
              <p v-for="e in formErrors.full_name" :key="e">{{ e }}</p>
            </div>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-6">
            <!-- Email -->
            <div class="space-y-2">
              <label for="email" class="block text-sm font-semibold text-gray-800">Email</label>
              <input id="email" type="email" v-model="formData.email"
                class="mt-1 block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm"
                :class="{ 'border-red-500 focus:ring-red-500': formErrors.email.length }">
              <div v-if="formErrors.email.length" class="mt-1 text-sm text-red-600">
                <p v-for="e in formErrors.email" :key="e">{{ e }}</p>
              </div>
            </div>

            <!-- Phone Number -->
            <div class="space-y-2">
              <label for="phone_number" class="block text-sm font-semibold text-gray-800">Phone Number</label>
              <div class="flex rounded-md shadow-sm">
                <span class="inline-flex items-center px-3 rounded-l-md  bg-gray-50 text-gray-500 sm:text-sm">+60</span>
                <input type="text" id="phone_number" v-model="formData.phone_number_input"
                  class="flex-1 block w-full rounded-none rounded-r-md border-gray-300 py-3 px-4 focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm"
                  :class="{ 'border-red-500 focus:ring-red-500': formErrors.phone_no.length }">
              </div>
              <div v-if="formErrors.phone_no.length" class="mt-1 text-sm text-red-600">
                <p v-for="e in formErrors.phone_no" :key="e">{{ e }}</p>
              </div>
            </div>
          </div>


          <!-- Referral Information -->
          <div class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-6 pt-4 border-t border-gray-100">

            <!-- Own Refer Code -->
            <div class="space-y-2">
              <label class="block text-sm font-semibold text-gray-800">Referral Code (Self)</label>
              <div class="flex items-center mt-1">
                <span
                  class="inline-flex items-center px-3 py-2 rounded-md border border-gray-200 bg-gray-50 text-gray-700 text-sm font-mono font-medium">
                  {{ formData.refer_code || 'N/A' }}
                </span>
              </div>
            </div>

            <!-- Referrer Info (If exists) -->
            <div v-if="formData.referrer_name" class="space-y-2">
              <label class="block text-sm font-semibold text-gray-800">Referred By</label>
              <div class="p-3 rounded-md border border-blue-100 bg-blue-50">
                <div class="flex items-center">
                  <div class="flex-shrink-0">
                    <svg class="h-5 w-5 text-blue-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"
                      fill="currentColor">
                      <path
                        d="M13 6a3 3 0 11-6 0 3 3 0 016 0zM18 8a2 2 0 11-4 0 2 2 0 014 0zM14 15a4 4 0 00-8 0v3h8v-3zM6 8a2 2 0 11-4 0 2 2 0 014 0zM16 18v-3a5.972 5.972 0 00-.75-2.906A3.005 3.005 0 0119 15v3h-3zM4.75 12.094A5.973 5.973 0 004 15v3H1v-3a3 3 0 013.75-2.906z" />
                    </svg>
                  </div>
                  <div class="ml-3">
                    <p class="text-sm font-medium text-blue-900">{{ formData.referrer_name }}</p>
                    <p class="text-xs text-blue-600">{{ formData.referrer_email }}</p>
                  </div>
                </div>
              </div>
            </div>

            <!-- No Referrer State -->
            <div v-else class="space-y-2">
              <label class="block text-sm font-semibold text-gray-800">Referred By</label>
              <p class="text-sm text-gray-400 mt-2 italic">No referrer (Organic User)</p>
            </div>

          </div>

          <!-- Password Reset -->
          <div class="space-y-2">
            <label class="block text-sm font-semibold text-gray-800">Password</label>
            <div class="flex items-center space-x-3">
              <input type="password" value="••••••••" readonly
                class="block w-full rounded-md border-gray-300 bg-gray-100 py-3 px-4 shadow-sm sm:text-sm cursor-not-allowed focus:outline-none">

              <button @click="handleSendResetLink" type="button"
                class="flex-shrink-0 px-4 py-2.5 rounded-md bg-yellow-500 text-white text-sm font-medium hover:bg-yellow-600 focus:outline-none transition-colors">
                Send Password Reset Link
              </button>
            </div>
          </div>
        </div>

        <!-- Section 2: Membership Details -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-x-6 gap-y-6">

          <!-- Membership Tier -->
          <div class="space-y-2">
            <div class="mt-1">
              <CustomDropdown label="Membership Tier" v-model="formData.membership_tier_id"
                :options="tierDropdownOptions" placeholder="Select Tier" />
            </div>
          </div>

          <!-- Accumulated Point -->
          <div class="space-y-2">
            <label for="accPts" class="block text-sm font-semibold text-gray-800">Accumulated Point</label>
            <input id="accPts" type="number" v-model.number="formData.accumulated_points"
              class="mt-1 block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm"
              :class="{ 'border-red-500 focus:ring-red-500': formErrors.accumulated_points.length }">
            <div v-if="formErrors.accumulated_points.length" class="mt-1 text-sm text-red-600">
              <p v-for="e in formErrors.accumulated_points" :key="e">{{ e }}</p>
            </div>
          </div>

          <!-- Available Point -->
          <div class="space-y-2">
            <label for="availPts" class="block text-sm font-semibold text-gray-800">Available Point</label>
            <input id="availPts" type="number" v-model.number="formData.available_points"
              class="mt-1 block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm"
              :class="{ 'border-red-500 focus:ring-red-500': formErrors.available_points.length }">
            <div v-if="formErrors.available_points.length" class="mt-1 text-sm text-red-600">
              <p v-for="e in formErrors.available_points" :key="e">{{ e }}</p>
            </div>
          </div>

          <!-- Membership Plan -->
          <div class="space-y-2">
            <div class="mt-1">
              <CustomDropdown label="Membership Plan" v-model="formData.membership_plan_id"
                :options="planDropdownOptions" placeholder="Select Plan" />
            </div>
          </div>

          <!-- Start Date -->
          <div class="space-y-2">
            <label for="startDate" class="block text-sm font-semibold text-gray-800">Start Date</label>

            <input id="startDate" type="date" v-model="formData.start_date" :disabled="!formData.membership_plan_id"
              class="block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm disabled:bg-gray-100 disabled:cursor-not-allowed"
              :class="{ 'border-red-500 focus:ring-red-500': formErrors.start_date.length }">
            <div v-if="formErrors.start_date" class="mt-1 text-sm text-red-600">
              <p v-for="e in formErrors.start_date" :key="e">{{ e }}</p>
            </div>
          </div>

          <!-- End Date -->
          <div class="space-y-2">
            <label for="endDate" class="block text-sm font-semibold text-gray-800">End Date</label>

            <input id="endDate" type="date" v-model="formData.end_date" :disabled="!formData.membership_plan_id"
              class="block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm disabled:bg-gray-100 disabled:cursor-not-allowed">

          </div>
        </div>

        <!-- Section 3: Status -->
        <div class="space-y-2">
          <CustomDropdown label="Status" v-model="formData.status" :options="statusDropdownOptions" width="w-full" />
        </div>


        <!-- Bottom Actions -->
        <div class="flex justify-center space-x-4 pt-4">
          <button type="submit" :disabled="isSubmitting"
            class="px-8 py-2 rounded-md border border-transparent bg-green-500 text-sm font-medium text-white shadow-sm hover:bg-green-600 focus:outline-none disabled:opacity-50">
            {{ isSubmitting ? 'Saving...' : 'Save Changes' }}
          </button>
          <button type="button" @click="handleReset"
            class="px-8 py-2 rounded-md border border-gray-300 bg-gray-200 text-sm font-medium text-gray-800 hover:bg-gray-300 focus:outline-none">
            Reset
          </button>
        </div>
      </form>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted, watch, computed } from 'vue';
import { useRouter } from 'vue-router';
import { useUserManagementStore } from '@/stores/userManagement';
import { useMembershipStore } from '@/stores/membership';
import { useNotificationStore } from '@/stores/notification';
import { storeToRefs } from 'pinia';
import { formatDate } from '@/utils/dateFormatter';
import CustomDropdown from '@/components/Shared/CustomDropdown.vue';

const props = defineProps({ id: String });
const router = useRouter();
const userStore = useUserManagementStore();
const membershipStore = useMembershipStore();
const notificationStore = useNotificationStore();

const { allTiers, allPlans } = storeToRefs(membershipStore);
const { isSubmitting } = storeToRefs(userStore);

const isLoading = ref(true);
const originalData = ref(null);

const formData = reactive({
  full_name: '',
  email: '',
  phone_number_input: '',
  membership_tier_id: null,
  accumulated_points: 0,
  available_points: 0,
  membership_plan_id: null,
  start_date: '',
  end_date: '',
  status: 'active',
  banned_until: null,
  refer_code: '',     
  referrer_name: '', 
  referrer_email: '',
});

const formErrors = ref({ full_name: [], email: [], phone_no: [], membership_tier_id: [], available_points: [], accumulated_points: [], start_date: [] });

// --- Computed Options ---
const tierDropdownOptions = computed(() => allTiers.value.map(tier => ({ label: `${tier.name} (${tier.start_point} pt)`, value: tier.id })));

const planDropdownOptions = computed(() => {
  const defaultOption = [{ label: 'No Plan', value: null }];
  const planOptions = allPlans.value.map(plan => ({
    label: `${plan.name} (${plan.duration_value} ${plan.duration_unit})`,
    value: plan.id
  }));
  return [...defaultOption, ...planOptions];
});

const statusDropdownOptions = [
  { label: 'Active', value: 'active' },
  { label: 'Inactive', value: 'inactive' }
];

// --- Helpers ---
const getPlanDuration = () => {
  if (!formData.membership_plan_id) return 0;
  const plan = allPlans.value.find(p => p.id === formData.membership_plan_id);
  return plan ? plan.duration_in_days : 0;
};

const formatDateString = (date) => date.toISOString().split('T')[0];

const formatToMalaysiaDate = (dateInput) => {
  if (!dateInput) return '';
  const date = new Date(dateInput);

  return date.toLocaleDateString('en-CA', { timeZone: 'Asia/Kuala_Lumpur' });
};

// --- Initialization ---
onMounted(async () => {
  try {
    await Promise.all([
      membershipStore.fetchAllTiers(),
      membershipStore.fetchAllPlans(),
      userStore.fetchMember(props.id)
    ]);

    const member = userStore.member;
    if (member) {
      formData.full_name = member.full_name;
      formData.email = member.email;
      formData.phone_number_input = member.phone_no ? member.phone_no.replace(/^60/, '') : '';

      formData.membership_tier_id = member.membership_tier_id;
      formData.accumulated_points = member.accumulated_points;
      formData.available_points = member.available_points;

      formData.membership_plan_id = member.membership_plan_id;
      formData.start_date = member.plan_start_date ? formatToMalaysiaDate(member.plan_start_date) : '';
      formData.end_date = member.plan_end_date ? formatToMalaysiaDate(member.plan_end_date) : '';

      formData.status = member.status;
      formData.banned_until = member.banned_until;

      formData.refer_code = member.refer_code;
      formData.referrer_name = member.referrer_name;
      formData.referrer_email = member.referrer_email;

      originalData.value = JSON.parse(JSON.stringify(formData));
    }
  } catch (error) {
    console.error(error);
    router.push({ name: 'admin-user', query: { tab: 'Member' } });
  } finally {
    isLoading.value = false;
  }
});

// --- Watchers ---
// Sync Tier -> Points
watch(() => formData.membership_tier_id, (newTierId) => {
  if (!newTierId || isLoading.value) return;
  const tier = allTiers.value.find(t => t.id === newTierId);
  if (tier && formData.accumulated_points < tier.start_point) {
    formData.accumulated_points = tier.start_point;
  }
});

// Sync Plan -> Dates
watch(() => formData.membership_plan_id, (newPlanId) => {
  if (isLoading.value) return; // Don't override on initial load

  if (!newPlanId) {
    formData.start_date = '';
    formData.end_date = '';
    return;
  }

  if (!formData.start_date) formData.start_date = new Date().toISOString().split('T')[0];

  const duration = getPlanDuration();
  const start = new Date(formData.start_date);
  start.setDate(start.getDate() + duration);
  formData.end_date = formatDateString(start);
});

// Watch Start Date (Forward Sync)
watch(() => formData.start_date, (newStart) => {
  const duration = getPlanDuration();
  if (duration > 0 && newStart) {
    const startDate = new Date(newStart);
    const endDate = new Date(startDate);
    endDate.setDate(startDate.getDate() + duration);

    const newEndString = formatDateString(endDate);
    if (formData.end_date !== newEndString) {
      formData.end_date = newEndString;
    }
  }
});

// Watch End Date (Backward Sync)
watch(() => formData.end_date, (newEnd) => {
  const duration = getPlanDuration();
  if (duration > 0 && newEnd) {
    const endDate = new Date(newEnd);
    const startDate = new Date(endDate);
    startDate.setDate(endDate.getDate() - duration);

    const newStartString = formatDateString(startDate);
    if (formData.start_date !== newStartString) {
      formData.start_date = newStartString;
    }
  }
});

// --- Validation ---
const validateForm = () => {
  formErrors.value = { full_name: [], email: [], phone_no: [], membership_tier_id: [], accumulated_points: [], available_points: [], start_date: [] };
  let isValid = true;

  if (!formData.full_name.trim()) { formErrors.value.full_name.push('Required'); isValid = false; }
  // Validate Email
  if (!formData.email.trim()) {
    formErrors.value.email.push('Email is required.');
    isValid = false;
  } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(formData.email)) {
    formErrors.value.email.push('Invalid email format.');
    isValid = false;
  }
  // Validate Phone Number
  // Rule: Must be digits only, length 9-10 (excluding +60 prefix)
  const phoneInput = formData.phone_number_input.trim();

  if (!phoneInput) {
    formErrors.value.phone_no.push('Phone number is required.');
    isValid = false;
  } else if (!/^\d+$/.test(phoneInput)) {
    // Checks if the string contains only digits (0-9).
    formErrors.value.phone_no.push('Phone number must contain digits only (no spaces or dashes).');
    isValid = false;
  } else if (phoneInput.length < 9 || phoneInput.length > 10) {
    // Checks strict length requirement for MY numbers.
    formErrors.value.phone_no.push('Phone number must be 9 or 10 digits long.');
    isValid = false;
  } else if (!phoneInput.startsWith('1')) {
    formErrors.value.phone_no.push('Phone number must start with digit 1 (e.g., 12 345 6789). Do not include the leading 0.');
    isValid = false;
  }

  // Date Validation (Only check if modifying the date to something invalid relative to today)
  if (formData.membership_plan_id && formData.start_date) {
    const today = new Date().toISOString().split('T')[0];
    if (formData.start_date < today) {
      formErrors.value.start_date.push('Start date cannot be in the past.');
      isValid = false;
    }
  }

  // Check Acc Point
  if (formData.membership_tier_id) {
    // Find the selected tier object from the list
    const selectedTier = allTiers.value.find(t => t.id === formData.membership_tier_id); // Corrected ID

    if (selectedTier) {
      // Check Min
      if (formData.accumulated_points < selectedTier.start_point) {
        formErrors.value.accumulated_points.push(`Accumulated points must be at least ${selectedTier.start_point} for ${selectedTier.name}.`);
        isValid = false;
      }
      // Check Max (Only if end_point is not null)
      if (selectedTier.end_point !== null && formData.accumulated_points > selectedTier.end_point) {
        formErrors.value.accumulated_points.push(`Accumulated points cannot exceed ${selectedTier.end_point} for ${selectedTier.name}.`);
        isValid = false;
      }
    }
  }

  // Validate point
  if (formData.available_points > formData.accumulated_points) {
    formErrors.value.available_points.push('Available points cannot exceed Accumulated points.');
    isValid = false;
  }

  return isValid;
};

// --- Actions ---
const handleSave = async () => {
  if (!validateForm()) {
    notificationStore.showNotification('Please fix validation errors.', 'error');
    return;
  }

  isSubmitting.value = true;
  try {
    const fullPhone = `60${formData.phone_number_input}`;
    const payload = { ...formData, phone_no: fullPhone };
    delete payload.phone_number_input;
    delete payload.banned_until;

    // Clean up if plan removed
    if (!payload.membership_plan_id) {
      payload.membership_plan_id = null;
      payload.start_date = null;
      payload.end_date = null;
    }

    await userStore.updateMember(props.id, payload);
    router.push({ name: 'admin-user', query: { tab: 'Member' } });
  } catch (error) {
    if (error.response?.status === 422) {
      formErrors.value = { ...formErrors.value, ...error.response.data.errors };
    }
    notificationStore.showNotification('Update failed.', 'error');
  } finally {
    isSubmitting.value = false;
  }
};

const handleUnban = async () => {
  if (confirm('Are you sure you want to unban this member?')) {
    await userStore.unbanMember(props.id);
    formData.banned_until = null;
  }
};

const handleReset = () => {
  if (originalData.value) {
    // 1. Reset Form Data to Original State
    Object.assign(formData, JSON.parse(JSON.stringify(originalData.value)));

    // 2. Clear All Validation Errors (Match the definition in ref)
    formErrors.value = {
      full_name: [],
      email: [],
      phone_no: [],
      membership_tier_id: [],
      accumulated_points: [],
      available_points: [],
      start_date: []
    };

    notificationStore.showNotification('Form reset to original values.', 'info');
  }
};

const handleSendResetLink = async () => {
  if (confirm(`Are you sure you want to send a password reset link to ${formData.full_name}?`)) {
    await userStore.forceMemberResetPassword(props.id);
  }
};

const handleDiscard = () => router.back();
</script>