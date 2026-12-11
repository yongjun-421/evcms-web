<template>
  <div>
    <!-- Header -->
    <header class="flex justify-between items-center mb-8 border-b border-gray-300 pb-5">
      <h1 class="text-3xl font-bold text-gray-900">Edit Program</h1>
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
      <div v-if="isLoading" class="text-center p-8 text-gray-600">Loading program data...</div>

      <form v-else @submit.prevent="handleSave" class="space-y-10">

        <!-- LOCKED WARNING BANNER -->
        <!-- Only visible if the program has participants -->
        <div v-if="hasParticipants" class="bg-yellow-50 border-l-4 border-yellow-400 p-4 rounded-r-md">
          <div class="flex">
            <div class="flex-shrink-0">
              <svg class="h-5 w-5 text-yellow-400" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd"
                  d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z"
                  clip-rule="evenodd" />
              </svg>
            </div>
            <div class="ml-3">
              <h3 class="text-sm font-medium text-yellow-800">Critical Settings Locked</h3>
              <div class="mt-2 text-sm text-yellow-700">
                <p>This program already has participants. To maintain data integrity, <strong>Trigger
                    Conditions</strong> and <strong>Requirements</strong> cannot be changed.</p>
                <p class="mt-1">If you need different rules, please <strong>Deactivate</strong> this program and create
                  a new one.</p>
              </div>
            </div>
          </div>
        </div>

        <!-- Section 1: Program Details -->
        <section>
          <h2 class="text-lg font-semibold leading-7 text-gray-900 border-b border-gray-900 pb-2 mb-6">Program Details
          </h2>

          <!-- Program ID (Read-only) -->
          <div class="mb-6">
            <label class="block text-sm font-semibold text-gray-800">Program ID</label>
            <input type="text" :value="props.id" readonly
              class="mt-1 block w-full rounded-md border-gray-300 bg-gray-100 py-3 px-4 shadow-sm sm:text-sm cursor-not-allowed focus:outline-none">
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-6">
            <!-- Program Name -->
            <div>
              <label for="program_name" class="block text-sm font-semibold text-gray-800">Program Name</label>
              <input id="program_name" type="text" v-model="formData.name"
                class="mt-1 block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm"
                :class="{ 'border-red-500 focus:ring-red-500': formErrors.name.length }">
              <div v-if="formErrors.name.length" class="mt-1 text-sm text-red-600">{{ formErrors.name[0] }}</div>
            </div>

            <!-- Status -->
            <div>
              <CustomDropdown label="Status" v-model="formData.status" :options="statusOptions" />
            </div>

            <!-- Dates -->
            <div>
              <label for="start_date" class="block text-sm font-semibold text-gray-800">Start Date</label>
              <input id="start_date" type="datetime-local" v-model="formData.start_date"
                class="mt-1 block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm"
                :class="{ 'border-red-500 focus:ring-red-500': formErrors.start_date.length }">
              <div v-if="formErrors.start_date.length" class="mt-1 text-sm text-red-600">{{ formErrors.start_date[0] }}
              </div>
            </div>

            <div>
              <label for="end_date" class="block text-sm font-semibold text-gray-800">End Date</label>
              <input id="end_date" type="datetime-local" v-model="formData.end_date"
                class="mt-1 block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm"
                :class="{ 'border-red-500 focus:ring-red-500': formErrors.end_date.length }">
              <div v-if="formErrors.end_date.length" class="mt-1 text-sm text-red-600">{{ formErrors.end_date[0] }}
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

            <!-- Condition Type (LOCKED if hasParticipants) -->
            <div>
              <CustomDropdown v-model="formData.condition_type" :options="programTriggerOptions" label="Trigger Event"
                placeholder="-- Please select an event --" :error="formErrors.condition_type?.[0]"
                :disabled="hasParticipants" />
              <!-- Helper text when disabled -->
              <p v-if="hasParticipants" class="mt-1 text-xs text-gray-500">Cannot change trigger after program start.
              </p>
            </div>

            <!-- Sessions Required (LOCKED if hasParticipants) -->
            <div v-if="isSessionRequired">
              <label for="sessions_required" class="block text-sm font-semibold text-gray-800">Number of Charges
                Required</label>
              <input id="sessions_required" type="number" v-model.number="formData.sessions_required"
                :disabled="hasParticipants" placeholder="e.g., 5"
                class="mt-1 block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm disabled:bg-gray-100 disabled:cursor-not-allowed"
                :class="{ 'border-red-500': formErrors.sessions_required.length }">
            </div>

            <!-- Users Required (LOCKED if hasParticipants) -->
            <div v-if="isUserRequired">
              <label for="users_required" class="block text-sm font-semibold text-gray-800">Number of New Users
                Required</label>
              <input id="users_required" type="number" v-model.number="formData.users_required"
                :disabled="hasParticipants" placeholder="e.g., 5"
                class="mt-1 block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm disabled:bg-gray-100 disabled:cursor-not-allowed"
                :class="{ 'border-red-500': formErrors.users_required.length }">
            </div>
          </div>
        </section>

        <!-- Section 3: Reward Action -->
        <section>
          <h2 class="text-lg font-semibold leading-7 text-gray-900 border-b border-gray-900 pb-2 mb-6">Reward Action
          </h2>
          <div class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-6">

            <!-- Reward Recipient -->
            <!-- Also locked because changing recipient mid-program is confusing -->
            <div>
              <CustomDropdown label="Who Gets the Reward?" v-model="formData.reward_issued_to"
                :options="availableRewardRecipients" :disabled="!formData.condition_type || hasParticipants"
                :error="formErrors.reward_issued_to?.[0]" />
            </div>

            <!-- Reward Voucher -->
            <!-- Allowed to change, but show warning if current is inactive -->
            <div>
              <label class="block text-sm font-semibold text-gray-800">Reward Voucher</label>
              <div class="mt-1">
                <!-- Show Dropdown if vouchers exist -->
                <CustomDropdown v-if="voucherOptions.length > 0" v-model="formData.reward_voucher_id"
                  :options="voucherOptions" placeholder="-- Select a voucher --"
                  :error="formErrors.reward_voucher_id?.[0]" />
                <div v-else class="mt-2 p-4 bg-yellow-50 border border-yellow-300 rounded-md text-yellow-800 text-sm">
                  No suitable vouchers found.
                </div>
              </div>
            </div>
          </div>
        </section>

        <!-- Bottom Action Buttons -->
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
import { ref, reactive, computed, watch, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import { useNotificationStore } from '@/stores/notification';
import { usePromotionStore } from '@/stores/promotion';
import { storeToRefs } from 'pinia';
import CustomDropdown from '@/components/Shared/CustomDropdown.vue';
import { formatDateTimeForInput } from '@/utils/dateFormatter';

const props = defineProps({ id: String });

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
const isLoading = ref(true);
const hasParticipants = ref(false); // Controls the read-only state
const originalData = ref(null);

const formData = reactive({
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

const formErrors = ref({ name: [], start_date: [], end_date: [], condition_type: [], sessions_required: [], users_required: [], reward_issued_to: [], reward_voucher_id: [] });

// --- LIFECYCLE ---
onMounted(async () => {
  try {
    // Fetch Dropdown Data + Current Program Data
    await Promise.all([
      promotionStore.fetchAvailableAutomaticVouchers(),
      promotionStore.fetchProgram(props.id)
    ]);

    const program = promotionStore.program;
    if (program) {
      formData.name = program.name;
      formData.description = program.description || '';
      formData.status = program.status;
      formData.start_date = formatDateTimeForInput(program.start_date);
      formData.end_date = formatDateTimeForInput(program.end_date);
      formData.condition_type = program.condition_type;
      formData.sessions_required = program.sessions_required;
      formData.users_required = program.users_required;
      formData.reward_issued_to = program.reward_issued_to;
      formData.reward_voucher_id = program.reward_voucher_id;

      // Set Lock State
      hasParticipants.value = program.has_participants;

      originalData.value = JSON.parse(JSON.stringify(formData));
    }
  } catch (error) {
    console.error(error);
    router.push({ name: 'admin-promotion', query: { tab: 'Program' } });
  } finally {
    isLoading.value = false;
  }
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
  if (['ON_REFERRED_USER_REGISTRATION', 'ON_X_REGISTRATIONS', 'ON_REFERRED_USER_FIRST_CHARGE', 'ON_X_REFERRAL_CHARGES'].includes(formData.condition_type)) {
    return [
      { value: 'referrer', label: 'The Referrer' },
      { value: 'target_user', label: 'The New User' },
      { value: 'both', label: 'Both' }
    ];
  }
  return [
    { value: 'target_user', label: 'The User Performing the Action' }
  ];
});

const isSessionRequired = computed(() => ['ON_X_CHARGES', 'ON_X_REFERRAL_CHARGES'].includes(formData.condition_type));
const isUserRequired = computed(() => formData.condition_type === 'ON_X_REGISTRATIONS');

// --- WATCHERS ---

watch(() => formData.condition_type, (newType) => {
  // Only apply reset logic if user is interacting, not during initial load
  if (isLoading.value) return;

  if (originalData.value && newType === originalData.value.condition_type) {
    return;
  }

  formData.reward_issued_to = null;

  // Clean up irrelevant fields
  if (!isSessionRequired.value) formData.sessions_required = null;
  if (!isUserRequired.value) formData.users_required = null;

  if (availableRewardRecipients.value.length === 1) {
    formData.reward_issued_to = availableRewardRecipients.value[0].value;
  }
});

// --- METHODS ---

const validateForm = () => {
  // Reset error messages
  formErrors.value = {
    name: [],
    description: [],
    start_date: [],
    end_date: [],
    condition_type: [],
    sessions_required: [],
    users_required: [],
    reward_issued_to: [],
    reward_voucher_id: []
  };

  let isValid = true;

  // --- 1. Basic Info Validation ---

  // Name: Required, Min length 3, Max length 255
  if (!formData.name || !formData.name.trim()) {
    formErrors.value.name.push('Program name is required.');
    isValid = false;
  } else if (formData.name.length < 3) {
    formErrors.value.name.push('Name must be at least 3 characters.');
    isValid = false;
  } else if (formData.name.length > 255) {
    formErrors.value.name.push('Name cannot exceed 255 characters.');
    isValid = false;
  }

  // Description: Max length 1000 (optional but good practice)
  if (formData.description && formData.description.length > 1000) {
    formErrors.value.description.push('Description cannot exceed 1000 characters.');
    isValid = false; 
  }

  // --- 2. Date Logic Validation ---

  const startDate = formData.start_date ? new Date(formData.start_date) : null;
  const endDate = formData.end_date ? new Date(formData.end_date) : null;

  if (!formData.start_date) {
    formErrors.value.start_date.push('Start date is required.');
    isValid = false;
  }

  if (!formData.end_date) {
    formErrors.value.end_date.push('End date is required.');
    isValid = false;
  }

  // Logic: End date must be strictly after start date
  if (startDate && endDate && endDate <= startDate) {
    formErrors.value.end_date.push('End date must be later than the start date.');
    isValid = false;
  }

  // --- 3. Trigger Condition Validation ---
  const isLocked = hasParticipants.value;

  if (!isLocked) {
    if (!formData.condition_type) {
      formErrors.value.condition_type.push('Please select a trigger event.');
      isValid = false;
    }

    // Numeric Validation: Must be Integer > 0
    if (isSessionRequired.value) {
      if (!formData.sessions_required) {
        formErrors.value.sessions_required.push('This field is required.');
        isValid = false;
      } else if (!Number.isInteger(Number(formData.sessions_required))) {
        formErrors.value.sessions_required.push('Must be a whole number.');
        isValid = false;
      } else if (Number(formData.sessions_required) <= 0) {
        formErrors.value.sessions_required.push('Must be greater than 0.');
        isValid = false;
      }
    }

    if (isUserRequired.value) {
      if (!formData.users_required) {
        formErrors.value.users_required.push('This field is required.');
        isValid = false;
      } else if (!Number.isInteger(Number(formData.users_required))) {
        formErrors.value.users_required.push('Must be a whole number.');
        isValid = false;
      } else if (Number(formData.users_required) <= 0) {
        formErrors.value.users_required.push('Must be greater than 0.');
        isValid = false;
      }
    }

    if (!formData.reward_issued_to) {
      formErrors.value.reward_issued_to.push('Please select a recipient.');
      isValid = false;
    }
  }

  // --- 4. Reward Validation ---

  if (!formData.reward_voucher_id) {
    formErrors.value.reward_voucher_id.push('A reward voucher must be selected.');
    isValid = false;
  }

  return isValid;
};

const handleSave = async () => {
  if (!validateForm()) {
    notificationStore.showNotification('Please fix validation errors.', 'error');
    return;
  }

  try {
    await promotionStore.updateProgram(props.id, formData);
    router.push({ name: 'admin-promotion', query: { tab: 'Program' } });
  } catch (error) {
    if (error.response?.status === 422) {
      formErrors.value = { ...formErrors.value, ...error.response.data.errors };
      notificationStore.showNotification('Validation failed.', 'error');
    } else {
      notificationStore.showNotification('Failed to update program.', 'error');
    }
  }
};

const handleReset = () => {
  if (originalData.value) {
    Object.assign(formData, JSON.parse(JSON.stringify(originalData.value)));
    formErrors.value = { name: [], start_date: [], end_date: [], condition_type: [], sessions_required: [], users_required: [], reward_issued_to: [], reward_voucher_id: [] };
    notificationStore.showNotification('Form reset.', 'info');
  }
};

const handleDiscard = () => router.back();
</script>