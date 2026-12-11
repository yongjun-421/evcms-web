<template>
  <div>
    <!-- Header -->
    <header class="flex justify-between items-center mb-8 border-b border-gray-300 pb-5">
      <h1 class="text-3xl font-bold text-gray-900">Add Member</h1>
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
      <form @submit.prevent="handleSave" class="space-y-8">

        <!-- Section 1: User Credentials -->
        <div class="space-y-6">
          <!-- Username -->
          <div class="space-y-2">
            <label for="username" class="block text-sm font-semibold text-gray-800">Username</label>
            <input id="username" type="text" v-model="formData.full_name" placeholder="Enter username"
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
              <input id="email" type="email" v-model="formData.email" placeholder="e.g., member@example.com"
                class="mt-1 block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm"
                :class="{ 'border-red-500 focus:ring-red-500': formErrors.email.length }">
              <div v-if="formErrors.email.length" class="mt-1 text-sm text-red-600">
                <p v-for="e in formErrors.email" :key="e">{{ e }}</p>
              </div>
            </div>

            <!-- Phone Number (Fixed Prefix +60) -->
            <div class="space-y-2">
              <label for="phone_number" class="block text-sm font-semibold text-gray-800">Phone Number</label>
              <div class="flex rounded-md shadow-sm">
                <span class="inline-flex items-center px-3 rounded-l-md bg-gray-50 text-gray-500 sm:text-sm">
                  +60
                </span>
                <input type="text" id="phone_number" v-model="formData.phone_number_input" placeholder="123456789"
                  class="flex-1 block w-full rounded-none rounded-r-md border-gray-300 py-3 px-4 focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm"
                  :class="{ 'border-red-500 focus:ring-red-500': formErrors.phone_no.length }">
              </div>
              <div v-if="formErrors.phone_no.length" class="mt-1 text-sm text-red-600">
                <p v-for="e in formErrors.phone_no" :key="e">{{ e }}</p>
              </div>
            </div>


            <!-- Referrer Search -->
            <div class="md:col-span-2">
              <label class="block text-sm font-semibold text-gray-800">Referrer (Optional)</label>
              <p class="text-xs text-gray-500 mb-1">Search by Name, Email, or Refer Code</p>

              <!-- If referrer selected, show pill -->
              <div v-if="selectedReferrer" class="flex items-center mt-1">
                <span
                  class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-blue-100 text-blue-800">
                  Referrer: {{ selectedReferrer.full_name }} ({{ selectedReferrer.refer_code }})
                  <button @click="removeReferrer"
                    class="ml-2 text-blue-600 hover:text-blue-900 focus:outline-none">×</button>
                </span>
              </div>

              <!-- Search Input (Hide if selected) -->
              <div v-else class="relative mt-1">
                <input v-model="referrerSearchQuery" @input="handleReferrerSearch" type="text"
                  placeholder="Start typing to search..."
                  class="w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm">
                <!-- Dropdown Results -->
                <ul v-if="referrerSearchResults.length > 0"
                  class="absolute z-10 w-full bg-white border border-gray-300 rounded-md mt-1 max-h-60 overflow-y-auto shadow-lg">
                  <li v-for="m in referrerSearchResults" :key="m.id" @click="selectReferrer(m)"
                    class="cursor-pointer hover:bg-green-50 p-3 border-b last:border-b-0">
                    <p class="font-medium text-gray-900">{{ m.full_name }}</p>
                    <p class="text-xs text-gray-500">{{ m.email }} [Code:{{ m.refer_code }}]</p>
                  </li>
                </ul>
              </div>
            </div>

          </div>
        </div>

        <!-- Section 2: Membership Details -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-x-6 gap-y-6">

          <!-- Membership Tier -->
          <div class="space-y-2">
            <div class="mt-1">
              <CustomDropdown label="Membership Tier" v-model="formData.membership_tier_id"
                :options="tierDropdownOptions" placeholder="Select Tier" :error="formErrors.membership_tier_id[0]" />
            </div>
            <div v-if="formErrors.membership_tier_id.length" class="mt-1 text-sm text-red-600">
              <p v-for="e in formErrors.membership_tier_id" :key="e">{{ e }}</p>
            </div>
          </div>

          <!-- Accumulated Point -->
          <div class="space-y-2">
            <label class="block text-sm font-semibold text-gray-800">Accumulated Point</label>
            <input type="number" v-model.number="formData.accumulated_points"
              class="mt-1 block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm">
            <div v-if="formErrors.accumulated_points.length" class="mt-1 text-sm text-red-600">
              <p v-for="e in formErrors.accumulated_points" :key="e">{{ e }}</p>
            </div>
          </div>

          <!-- Available Point -->
          <div class="space-y-2">
            <label class="block text-sm font-semibold text-gray-800">Available Point</label>
            <input type="number" v-model.number="formData.available_points"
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
          <div v-if="formData.membership_plan_id" class="space-y-2">
            <label class="block text-sm font-semibold text-gray-800">Start Date</label>
            <input type="date" v-model="formData.start_date"
              class="mt-1 block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm"
              :class="{ 'border-red-500 focus:ring-red-500': formErrors.start_date.length }">
            <div v-if="formErrors.start_date" class="mt-1 text-sm text-red-600">
              <p v-for="e in formErrors.start_date" :key="e">{{ e }}</p>
            </div>
          </div>

          <!-- End Date -->
          <div v-if="formData.membership_plan_id" class="space-y-2">
            <label class="block text-sm font-semibold text-gray-800">End Date</label>
            <input type="date" v-model="formData.end_date"
              class="mt-1 block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm">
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
import { ref, reactive, onMounted, watch, computed } from 'vue';
import { useRouter } from 'vue-router';
import { useUserManagementStore } from '@/stores/userManagement';
import { useMembershipStore } from '@/stores/membership';
import { useNotificationStore } from '@/stores/notification';
import { storeToRefs } from 'pinia';
import CustomDropdown from '@/components/Shared/CustomDropdown.vue';
import { debounce } from 'lodash'; 

// --- Dependencies ---
const router = useRouter();
const userStore = useUserManagementStore();
const membershipStore = useMembershipStore();
const notificationStore = useNotificationStore();

const { allTiers, allPlans } = storeToRefs(membershipStore);
const { isSubmitting } = storeToRefs(userStore);

const getLocalDateString = () => {
  const date = new Date();
  const year = date.getFullYear();
  const month = String(date.getMonth() + 1).padStart(2, '0');
  const day = String(date.getDate()).padStart(2, '0');
  return `${year}-${month}-${day}`;
};

// --- State ---
const formData = reactive({
  full_name: '',
  email: '',
  phone_number_input: '',
  membership_tier_id: null,
  accumulated_points: 0,
  available_points: 0,
  membership_plan_id: null,
  start_date: getLocalDateString(),
  end_date: '',
  status: 'active',
  referrer_id: null,
});

const referrerSearchQuery = ref('');
const referrerSearchResults = ref([]);
const selectedReferrer = ref(null);

const formErrors = ref({ full_name: [], email: [], phone_no: [], membership_tier_id: [], available_points: [], accumulated_points: [], start_date: [] });

// --- Computed Options ---
const tierDropdownOptions = computed(() => {
  return allTiers.value.map(tier => ({ label: `${tier.name} (${tier.start_point} pt)`, value: tier.id }));
});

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

// Referrer Search
const handleReferrerSearch = debounce(async () => {
  if (!referrerSearchQuery.value || referrerSearchQuery.value.length < 1) {
    referrerSearchResults.value = [];
    return;
  }
  try {
    await userStore.fetchMembers({ search: referrerSearchQuery.value, perPage: 10 });
    referrerSearchResults.value = userStore.members;
  } catch (e) { console.error(e); }
}, 300);

const selectReferrer = (member) => {
  selectedReferrer.value = member;
  formData.referrer_id = member.id;
  referrerSearchQuery.value = '';
  referrerSearchResults.value = [];
};

const removeReferrer = () => {
  selectedReferrer.value = null;
  formData.referrer_id = null;
};

// --- Lifecycle ---
onMounted(async () => {
  await Promise.all([
    membershipStore.fetchAllTiers(),
    membershipStore.fetchAllPlans()
  ]);

  if (allTiers.value.length > 0) {
    const sortedTiers = [...allTiers.value].sort((a, b) => a.start_point - b.start_point);
    formData.membership_tier_id = sortedTiers[0].id;
  }
});

// --- Helper Methods ---

/**
 * Retrieves the duration in days of the currently selected plan.
 * @returns {number} Duration in days, or 0 if no plan is selected.
 */
const getPlanDuration = () => {
  if (!formData.membership_plan_id) return 0;
  const plan = allPlans.value.find(p => p.id === formData.membership_plan_id);
  return plan ? plan.duration_in_days : 0;
};

/**
 * Formats a Date object to YYYY-MM-DD string.
 * @param {Date} date 
 * @returns {string}
 */
const formatDateString = (date) => {
  return date.toISOString().split('T')[0];
};

// --- Watchers (Logic) ---
// Sync Tier -> Points
watch(() => formData.membership_tier_id, (newTierId) => {
  if (!newTierId) return;
  const tier = allTiers.value.find(t => t.id === newTierId);
  if (tier && formData.accumulated_points < tier.start_point) {
    formData.accumulated_points = tier.start_point;
  }
});

// 3. Sync Plan -> Dates (Reset or Initialize)
watch(() => formData.membership_plan_id, (newPlanId) => {
  if (!newPlanId) {
    formData.start_date = '';
    formData.end_date = '';
    return;
  }

  if (!formData.start_date) {
    formData.start_date = new Date().toISOString().split('T')[0];
  }
  // Trigger the start_date watcher logic manually or let Vue handle it
  const duration = getPlanDuration();
  const start = new Date(formData.start_date);
  start.setDate(start.getDate() + duration);
  formData.end_date = formatDateString(start);
});

// 4. Watch Start Date -> Calculate End Date (Forward Sync)
watch(() => formData.start_date, (newStart) => {
  const duration = getPlanDuration();
  if (duration > 0 && newStart) {
    const startDate = new Date(newStart);
    const endDate = new Date(startDate);
    endDate.setDate(startDate.getDate() + duration);

    const newEndString = formatDateString(endDate);

    // Only update if different to prevent infinite loops
    if (formData.end_date !== newEndString) {
      formData.end_date = newEndString;
    }
  }
});

// 5. Watch End Date -> Calculate Start Date (Backward Sync)
watch(() => formData.end_date, (newEnd) => {
  const duration = getPlanDuration();
  if (duration > 0 && newEnd) {
    const endDate = new Date(newEnd);
    const startDate = new Date(endDate);
    startDate.setDate(endDate.getDate() - duration); 

    const newStartString = formatDateString(startDate);

    // Only update if different to prevent infinite loops
    if (formData.start_date !== newStartString) {
      formData.start_date = newStartString;
    }
  }
});

// --- Validation ---
const validateForm = () => {
  formErrors.value = { full_name: [], email: [], phone_no: [], membership_tier_id: [], accumulated_points: [], available_points: [], start_date: [] };
  let isValid = true;

  if (!formData.full_name.trim()) { formErrors.value.full_name.push('Username is required.'); isValid = false; }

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
    formErrors.value.phone_no.push('Phone number must start with digit 1 (12 345 6789). Do not include the leading 0.');
    isValid = false;
  }

  // Date Validation
  if (formData.membership_plan_id) {
    const today = new Date().toISOString().split('T')[0];
    if (formData.start_date < today) {
      formErrors.value.start_date.push('Start date cannot be in the past.');
      isValid = false;
    }
  }

  // Tier & Points Consistency Check
  if (formData.membership_tier_id) {
    // Find the selected tier object from the list
    const selectedTier = allTiers.value.find(t => t.id === formData.membership_tier_id);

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

  try {
    const fullPhone = `60${formData.phone_number_input}`;
    const payload = { ...formData, phone_no: fullPhone };
    delete payload.phone_number_input;

    if (!payload.membership_plan_id) {
      payload.membership_plan_id = null;
      payload.start_date = null;
      payload.end_date = null;
    } 

     console.log('Payload sending:', payload);
    await userStore.createMember(payload);
    router.push({ name: 'admin-user', query: { tab: 'Member' } });

  } catch (error) {
    if (error.response?.status === 422) {
      formErrors.value = { ...formErrors.value, ...error.response.data.errors };
      notificationStore.showNotification('Validation failed.', 'error');
    } else {
      notificationStore.showNotification('Failed to create member.', 'error');
    }
  }
};

const handleReset = () => {
  formData.full_name = '';
  formData.email = '';
  formData.phone_number_input = '';
  formData.accumulated_points = 0;
  formData.available_points = 0;
  formData.membership_plan_id = null;
  formData.start_date = new Date().toISOString().split('T')[0];
  formData.end_date = '';
  formData.referrer_id = null;
  selectedReferrer.value = null;

  if (allTiers.value.length > 0) {
    const sortedTiers = [...allTiers.value].sort((a, b) => a.start_point - b.start_point);
    formData.membership_tier_id = sortedTiers[0].id;
  }

  formErrors.value = { full_name: [], email: [], phone_no: [], membership_tier_id: [], available_points: [], start_date: [] };
  notificationStore.showNotification('Form reset.', 'info');
};

const handleDiscard = () => {
  if (confirm('Discard changes?')) router.back();
};
</script>