<template>
  <div>
    <!-- Header -->
    <header class="flex justify-between items-center mb-8 border-b border-gray-300 pb-5">
      <h1 class="text-3xl font-bold text-gray-900">Add New Program</h1>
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
      <form @submit.prevent="handleSave" class="space-y-10">

        <!-- Section 1: Program Details -->
        <section>
          <h2 class="text-lg font-semibold leading-7 text-gray-900 border-b border-gray-900 pb-2 mb-6">Program Details
          </h2>
          <div class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-6">

            <!-- Program Name -->
            <div>
              <label for="program_name" class="block text-sm font-semibold text-gray-800">Program Name</label>
              <input id="program_name" type="text" v-model="formData.name" placeholder="e.g., New Member Welcome Gift"
                class="mt-1 block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm"
                :class="{ 'border-red-500 focus:ring-red-500': formErrors.name.length }">
              <div v-if="formErrors.name.length" class="mt-1 text-sm text-red-600">
                <p v-for="e in formErrors.name" :key="e">{{ e }}</p>
              </div>
            </div>

            <!-- Status -->
            <div>
              <CustomDropdown label="Status" v-model="formData.status" :options="statusOptions" />
            </div>

            <!-- Start Date (Required by DB) -->
            <div>
              <label for="start_date" class="block text-sm font-semibold text-gray-800">Start Date</label>
              <input id="start_date" type="datetime-local" v-model="formData.start_date"
                class="mt-1 block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm"
                :class="{ 'border-red-500 focus:ring-red-500': formErrors.start_date.length }">
              <div v-if="formErrors.start_date.length" class="mt-1 text-sm text-red-600">
                <p v-for="e in formErrors.start_date" :key="e">{{ e }}</p>
              </div>
            </div>

            <!-- End Date -->
            <div>
              <label for="end_date" class="block text-sm font-semibold text-gray-800">End Date</label>
              <input id="end_date" type="datetime-local" v-model="formData.end_date"
                class="mt-1 block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm"
                :class="{ 'border-red-500 focus:ring-red-500': formErrors.end_date.length }">
              <div v-if="formErrors.end_date.length" class="mt-1 text-sm text-red-600">
                <p v-for="e in formErrors.end_date" :key="e">{{ e }}</p>
              </div>
            </div>

            <!-- Description -->
            <div class="md:col-span-2">
              <label for="description" class="block text-sm font-semibold text-gray-800">Description (Optional)</label>
              <textarea id="description" v-model="formData.description" rows="2"
                placeholder="Internal notes about this program..."
                class="mt-1 block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm"></textarea>
            </div>
          </div>
        </section>

        <!-- Section 2: Trigger Condition -->
        <section>
          <h2 class="text-lg font-semibold leading-7 text-gray-900 border-b border-gray-900 pb-2 mb-6">Trigger Condition
          </h2>
          <div class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-6">

            <!-- Condition Type -->
            <div>
              <CustomDropdown v-model="formData.condition_type" :options="programTriggerOptions" label="Trigger Event"
                placeholder="-- Please select an event --" :error="formErrors.condition_type?.[0]" />
            </div>

            <!-- Conditional Inputs: Sessions Required -->
            <div v-if="isSessionRequired">
              <label for="sessions_required" class="block text-sm font-semibold text-gray-800">Number of Charges
                Required</label>
              <input id="sessions_required" type="number" v-model.number="formData.sessions_required"
                placeholder="e.g., 5"
                class="mt-1 block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm"
                :class="{ 'border-red-500 focus:ring-red-500': formErrors.sessions_required.length }">
              <div v-if="formErrors.sessions_required.length" class="mt-1 text-sm text-red-600">
                <p v-for="e in formErrors.sessions_required" :key="e">{{ e }}</p>
              </div>
            </div>

            <!-- Conditional Inputs: Users Required -->
            <div v-if="isUserRequired">
              <label for="users_required" class="block text-sm font-semibold text-gray-800">Number of New Users
                Required</label>
              <input id="users_required" type="number" v-model.number="formData.users_required" placeholder="e.g., 3"
                class="mt-1 block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm"
                :class="{ 'border-red-500 focus:ring-red-500': formErrors.users_required.length }">
              <div v-if="formErrors.users_required.length" class="mt-1 text-sm text-red-600">
                <p v-for="e in formErrors.users_required" :key="e">{{ e }}</p>
              </div>
            </div>
          </div>
        </section>

        <!-- Section 3: Reward Action -->
        <section>
          <h2 class="text-lg font-semibold leading-7 text-gray-900 border-b border-gray-900 pb-2 mb-6">Reward Action
          </h2>
          <div class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-6">

            <!-- Reward Recipient -->
            <div>
              <CustomDropdown label="Who Gets the Reward?" v-model="formData.reward_issued_to"
                :options="availableRewardRecipients" :disabled="!formData.condition_type"
                :error="formErrors.reward_issued_to?.[0]" />
            </div>

            <!-- Reward Voucher (Dropdown from API) -->
            <div>
              <label class="block text-sm font-semibold text-gray-800">Reward Voucher</label>
              <div class="mt-1">
                <!-- Show Dropdown if vouchers exist -->
                <CustomDropdown v-if="voucherOptions.length > 0" v-model="formData.reward_voucher_id"
                  :options="voucherOptions" placeholder="-- Select a voucher --"
                  :error="formErrors.reward_voucher_id?.[0]" />

                <!-- Show Warning if NO valid vouchers exist -->
                <div v-else class="mt-2 p-4 bg-yellow-50 border border-yellow-300 rounded-md text-yellow-800 text-sm">
                  <p class="font-bold mb-1">No suitable vouchers found.</p>
                  <p>Please create a voucher with:</p>
                  <ul class="list-disc ml-5 mt-1">
                    <li>Status: <strong>Active</strong></li>
                    <li>Claim Type: <strong>Automatic</strong></li>
                  </ul>
                  <button @click="router.push({ name: 'admin-add-voucher' })"
                    class="mt-2 text-blue-600 underline hover:text-blue-800">
                    Go to Add Voucher
                  </button>
                </div>
              </div>
            </div>
          </div>
        </section>

        <!-- Bottom Action Buttons -->
        <div class="flex justify-center space-x-4 pt-4">
          <button type="submit" :disabled="isSubmitting"
            class="px-8 py-2 rounded-md border border-transparent bg-green-500 text-sm font-medium text-white shadow-sm hover:bg-green-600 focus:outline-none disabled:opacity-50">
            {{ isSubmitting ? 'Saving...' : 'Save' }}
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
import { reactive, computed, watch, onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import { useNotificationStore } from '@/stores/notification';
import { usePromotionStore } from '@/stores/promotion'; 
import { storeToRefs } from 'pinia';
import CustomDropdown from '@/components/Shared/CustomDropdown.vue';

// --- INITIALIZATION ---
const router = useRouter();
const notificationStore = useNotificationStore();
const promotionStore = usePromotionStore();
const { availableAutomaticVouchers, isSubmitting } = storeToRefs(promotionStore);

// --- STATIC OPTIONS ---
const programTriggerOptions = [
  {
    label: 'Personal Milestones',
    options: [
      { value: 'ON_REGISTRATION', label: 'On New User Registration' },
      { value: 'ON_FIRST_CHARGE', label: "On User's First Charge" },
      { value: 'ON_X_CHARGES', label: "On Completing 'X' Charges" },
    ]
  },
  {
    label: 'Referral Milestones',
    options: [
      { value: 'ON_REFERRED_USER_REGISTRATION', label: 'On Referred User Registration' },
      { value: 'ON_X_REGISTRATIONS', label: "On Referring 'X' New Users" },
      { value: 'ON_REFERRED_USER_FIRST_CHARGE', label: "On Referred User's First Charge" },
      { value: 'ON_X_REFERRAL_CHARGES', label: "On Referred Users' Total 'X' Charges" },
    ]
  }
];

const statusOptions = [
  { value: 'active', label: 'Active' },
  { value: 'inactive', label: 'Inactive' },
  { value: 'draft', label: 'Draft' },
];

// --- STATE ---
const getInitialFormData = () => ({
  name: '',
  description: '',
  status: 'active',
  start_date: '',
  end_date: '',
  condition_type: null,
  sessions_required: null,
  users_required: null,
  reward_issued_to: null,
  reward_voucher_id: null,
});

const formData = reactive(getInitialFormData());
const formErrors = ref({ name: [], start_date: [], end_date: [], condition_type: [], sessions_required: [], users_required: [], reward_issued_to: [], reward_voucher_id: [] });

// --- LIFECYCLE ---
onMounted(() => {
  // Fetch vouchers that can be used as rewards
  promotionStore.fetchAvailableAutomaticVouchers();
});

// --- COMPUTED PROPERTIES ---

const voucherOptions = computed(() => {
  return availableAutomaticVouchers.value.map(voucher => ({
    label: `${voucher.name} (${voucher.code}) - Left: ${voucher.stock_left ?? '∞'}`,
    value: voucher.id
  }));
});

const availableRewardRecipients = computed(() => {
  if (!formData.condition_type) {
    return [{ value: null, label: 'Select a trigger event first' }];
  }
  // If Referral Trigger
  if (['ON_REFERRED_USER_REGISTRATION', 'ON_X_REGISTRATIONS', 'ON_REFERRED_USER_FIRST_CHARGE', 'ON_X_REFERRAL_CHARGES'].includes(formData.condition_type)) {
    return [
      { value: 'referrer', label: 'The Referrer' },
      { value: 'target_user', label: 'The New User' },
      { value: 'both', label: 'Both' }
    ];
  }
  // If Personal Trigger
  return [
    { value: 'target_user', label: 'The User Performing the Action' }
  ];
});

const isSessionRequired = computed(() => ['ON_X_CHARGES', 'ON_X_REFERRAL_CHARGES'].includes(formData.condition_type));
const isUserRequired = computed(() => formData.condition_type === 'ON_X_REGISTRATIONS');

// --- WATCHERS ---

watch(() => formData.condition_type, (newType) => {
  // Reset recipient logic to prevent invalid states
  formData.reward_issued_to = null;

  // Clean up irrelevant fields
  if (!isSessionRequired.value) formData.sessions_required = null;
  if (!isUserRequired.value) formData.users_required = null;

  // Auto-select recipient if only 1 option exists (Personal types)
  if (availableRewardRecipients.value.length === 1) {
    formData.reward_issued_to = availableRewardRecipients.value[0].value;
  }
});

// --- METHODS ---

const validateForm = () => {
  formErrors.value = { name: [], start_date: [], end_date: [], condition_type: [], sessions_required: [], users_required: [], reward_issued_to: [], reward_voucher_id: [] };
  let isValid = true;

  if (!formData.name) { formErrors.value.name.push('Name is required'); isValid = false; }
  if (!formData.start_date) { formErrors.value.start_date.push('Start date is required'); isValid = false; }
  if (!formData.end_date) { formErrors.value.end_date.push('End date is required'); isValid = false; }
  if (formData.start_date && formData.end_date && new Date(formData.end_date) <= new Date(formData.start_date)) {
    formErrors.value.end_date.push('End date must be after start date'); isValid = false;
  }

  if (!formData.condition_type) { formErrors.value.condition_type.push('Trigger is required'); isValid = false; }

  if (isSessionRequired.value && (!formData.sessions_required || formData.sessions_required < 1)) {
    formErrors.value.sessions_required.push('Required count must be at least 1'); isValid = false;
  }
  if (isUserRequired.value && (!formData.users_required || formData.users_required < 1)) {
    formErrors.value.users_required.push('Required count must be at least 1'); isValid = false;
  }

  if (!formData.reward_issued_to) { formErrors.value.reward_issued_to.push('Recipient is required'); isValid = false; }
  if (!formData.reward_voucher_id) { formErrors.value.reward_voucher_id.push('Reward voucher is required'); isValid = false; }

  return isValid;
};

const handleSave = async () => {
  if (!validateForm()) {
    notificationStore.showNotification('Please fix validation errors.', 'error');
    return;
  }

  try {
    await promotionStore.createProgram(formData);
    router.push({ name: 'admin-promotion', query: { tab: 'Program' } });
  } catch (error) {
    if (error.response?.status === 422) {
      formErrors.value = { ...formErrors.value, ...error.response.data.errors };
      notificationStore.showNotification('Validation failed.', 'error');
    } else {
      notificationStore.showNotification('Failed to create program.', 'error');
    }
  }
};

const handleReset = () => {
  Object.assign(formData, getInitialFormData());
  formErrors.value = { name: [], start_date: [], end_date: [], condition_type: [], sessions_required: [], users_required: [], reward_issued_to: [], reward_voucher_id: [] };
  notificationStore.showNotification('Form reset.', 'info');
};

const handleDiscard = () => {
  if (confirm('Are you sure you want to discard your changes?')) {
    router.back();
  }
};
</script>