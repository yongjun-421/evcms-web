<template>
  <div>
    <!-- Header -->
    <header class="flex justify-between items-center mb-8 border-b border-gray-300 pb-5">
      <h1 class="text-3xl font-bold text-gray-900">Add Voucher</h1>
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

        <!-- SECTION A: Quick Start (Load Template) -->
        <section>
          <h2 class="text-lg font-semibold leading-7 text-gray-900 border-b border-gray-200 pb-2 mb-6">Quick Start</h2>
          <div class="flex items-end space-x-4">
            <div class="flex-grow max-w">
              <CustomDropdown label="Load from Template (Optional)" v-model="selectedTemplateId"
                :options="templateOptions" placeholder="-- Select a template --" />
            </div>
            <button @click.prevent="handleLoadTemplate" :disabled="!selectedTemplateId"
              class="px-6 py-3 rounded-md border border-transparent bg-green-500 text-sm font-medium text-white shadow-sm hover:bg-green-600 disabled:bg-gray-300 disabled:cursor-not-allowed transition-colors">
              Load
            </button>
          </div>
        </section>

        <!-- SECTION B: Basic Information -->
        <section>
          <h2 class="text-lg font-semibold leading-7 text-gray-900 border-b border-gray-200 pb-2 mb-6">Basic Information
          </h2>
          <div class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-6">

            <!-- Voucher Code -->
            <div>
              <label for="code" class="block text-sm font-semibold text-gray-800">Voucher Code</label>
              <div class="flex items-center space-x-2 mt-1">
                <input id="code" type="text" v-model="formData.code" placeholder="e.g., WELCOME2024"
                  class="block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm"
                  :class="{ 'border-red-500 focus:ring-red-500': formErrors.code.length }">
                <button @click.prevent="handleGenerateCode" type="button"
                  class="px-4 py-3 text-sm font-medium text-white bg-gray-600 rounded-md hover:bg-gray-700 transition-colors">
                  Generate
                </button>
              </div>
              <div v-if="formErrors.code.length" class="mt-1 text-xs text-red-600">{{ formErrors.code[0] }}</div>
            </div>

            <!-- Name -->
            <div>
              <label for="name" class="block text-sm font-semibold text-gray-800">Voucher Name / Title</label>
              <input id="name" type="text" v-model="formData.name" placeholder="e.g., Mid-Year Sale RM10 Off"
                class="mt-1 block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm"
                :class="{ 'border-red-500 focus:ring-red-500': formErrors.name.length }">
              <div v-if="formErrors.name.length" class="mt-1 text-xs text-red-600">{{ formErrors.name[0] }}</div>
            </div>

            <!-- Claim Type -->
            <div>
              <CustomDropdown label="Claim Type" v-model="formData.claim_type" :options="claimTypeOptions"
                :error="formErrors.claim_type?.[0]" />
            </div>

            <!-- Points Required -->
            <div v-if="formData.claim_type === 'By Points'">
              <label for="points_required" class="block text-sm font-semibold text-gray-800">Required Points</label>
              <input id="points_required" type="number" v-model.number="formData.points_required"
                placeholder="e.g., 200"
                class="mt-1 block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm"
                :class="{ 'border-red-500 focus:ring-red-500': formErrors.points_required.length }">
              <div v-if="formErrors.points_required.length" class="mt-1 text-xs text-red-600">{{
                formErrors.points_required[0] }}</div>
            </div>

            <!-- Description & Terms -->
            <div class="md:col-span-2">
              <label for="description" class="block text-sm font-semibold text-gray-800">Description</label>
              <textarea id="description" v-model="formData.description" rows="3"
                placeholder="Enter a short description for this voucher..."
                class="mt-1 block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm"></textarea>
            </div>
            <div class="md:col-span-2">
              <label for="terms" class="block text-sm font-semibold text-gray-800">Terms & Conditions</label>
              <textarea id="terms" v-model="formData.terms" rows="3"
                placeholder="e.g., Valid for one-time use only. Cannot be combined with other offers."
                class="mt-1 block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm"></textarea>
            </div>
          </div>
        </section>

        <!-- SECTION C: Discount Settings -->
        <section>
          <h2 class="text-lg font-semibold leading-7 text-gray-900 border-b border-gray-200 pb-2 mb-6">Discount Settings
          </h2>
          <div class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-6">

            <div>
              <CustomDropdown label="Discount Type" v-model="formData.discount_type" :options="discountTypeOptions" />
            </div>

            <div>
              <label for="discount_value" class="block text-sm font-semibold text-gray-800">Discount Value</label>
              <input id="discount_value" type="number" step="0.01" v-model.number="formData.discount_value"
                placeholder="e.g., 10.00 or 15"
                class="mt-1 block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm"
                :class="{ 'border-red-500 focus:ring-red-500': formErrors.discount_value.length }">
              <div v-if="formErrors.discount_value.length" class="mt-1 text-xs text-red-600">{{
                formErrors.discount_value[0] }}</div>
            </div>

            <div>
              <label for="min_spend" class="block text-sm font-semibold text-gray-800">Min. Spend (RM)</label>
              <input id="min_spend" type="number" step="0.01" v-model.number="formData.min_spend"
                class="mt-1 block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm">
            </div>

            <div v-if="formData.discount_type === 'percentage'">
              <label for="discount_cap" class="block text-sm font-semibold text-gray-800">Discount Cap (RM)</label>
              <input id="discount_cap" type="number" step="0.01" v-model.number="formData.discount_cap"
                placeholder="Max amount"
                class="mt-1 block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm">
            </div>
          </div>
        </section>

        <!-- SECTION D: Availability -->
        <section>
          <h2 class="text-lg font-semibold leading-7 text-gray-900 border-b border-gray-200 pb-2 mb-6">Redemption Rules
            & Availability</h2>
          <div class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-6">

            <!-- Status -->
            <div>
              <CustomDropdown label="Status" v-model="formData.status" :options="statusOptions" />
            </div>

            <!-- Max Claim -->
            <div>
              <label for="usage_limit" class="block text-sm font-semibold text-gray-800">Max Claim per User</label>
              <input id="usage_limit" type="number" v-model.number="formData.usage_limit_per_user"
                class="mt-1 block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm">
            </div>

            <!-- Total Stock -->
            <div class="md:col-span-2">
              <label class="block text-sm font-semibold text-gray-800">Total Stock</label>
              <div class="flex items-center space-x-4 mt-2">
                <label class="inline-flex items-center">
                  <input type="radio" v-model="stockType" value="Limited"
                    class="h-4 w-4 border-gray-300 text-green-600 focus:ring-green-500 accent-green-600">
                  <span class="ml-2 text-sm text-gray-900">Limited Quantity</span>
                </label>
                <label class="inline-flex items-center">
                  <input type="radio" v-model="stockType" value="Unlimited"
                    class="h-4 w-4 border-gray-300 text-green-600 focus:ring-green-500 accent-green-600">
                  <span class="ml-2 text-sm text-gray-900">Unlimited</span>
                </label>
              </div>
              <input v-if="stockType === 'Limited'" type="number" v-model.number="formData.total_stock"
                placeholder="e.g., 1000"
                class="mt-2 block w-full md:w-1/2 rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm">
            </div>

            <div class="md:col-span-2">
              <label for="valid_days" class="block text-sm font-semibold text-gray-800">Valid Days After Claim</label>
              <p class="text-xs text-gray-500 mb-1">How many days is the voucher valid once the user receives it?</p>
              <input id="valid_days" type="number" v-model.number="formData.valid_days_after_claim"
                placeholder="e.g., 30"
                class="block w-full md:w-1/2 rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm">
            </div>

            <!-- Dates -->
            <div>
              <label for="start_date" class="block text-sm font-semibold text-gray-800">Start Date & Time</label>
              <input id="start_date" type="datetime-local" v-model="formData.start_date"
                class="mt-1 block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm"
                :class="{ 'border-red-500': formErrors.start_date.length }">
              <div v-if="formErrors.start_date.length" class="mt-1 text-xs text-red-600">{{ formErrors.start_date[0] }}
              </div>
            </div>

            <div>
              <label for="end_date" class="block text-sm font-semibold text-gray-800">Expired Date & Time</label>
              <input id="end_date" type="datetime-local" v-model="formData.end_date"
                class="mt-1 block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm"
                :class="{ 'border-red-500': formErrors.end_date.length }">
              <div v-if="formErrors.end_date.length" class="mt-1 text-xs text-red-600">{{ formErrors.end_date[0] }}
              </div>
            </div>
          </div>
        </section>

        <!-- SECTION E: Targeting -->
        <section v-if="formData.claim_type !== 'Automatic'">
          <h2 class="text-lg font-semibold leading-7 text-gray-900 border-b border-gray-200 pb-2 mb-6">Targeting</h2>

          <div v-if="formErrors.targeting.length"
            class="mb-4 p-3 bg-red-50 text-red-700 rounded-md text-sm border border-red-200">
            {{ formErrors.targeting[0] }}
          </div>

          <!-- Member Search -->
          <div class="mb-6 relative">
            <label class="block text-sm font-semibold text-gray-800">Target Specific Members (Optional)</label>
            <p class="text-sm text-gray-500 mb-2">Leave empty to make this voucher publicly claimable by anyone who
              meets the criteria below.</p>

            <input v-model="memberSearchQuery" @input="handleMemberSearch" type="text"
              placeholder="Search by name, email..."
              class="w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm">

            <ul v-if="memberSearchResults.length > 0"
              class="absolute z-10 w-full bg-white border border-gray-300 rounded-md mt-1 max-h-60 overflow-y-auto shadow-lg">
              <li v-for="m in memberSearchResults" :key="m.id" @click="selectMember(m)"
                class="cursor-pointer hover:bg-green-50 p-3 border-b last:border-b-0">
                <p class="font-medium text-gray-900">[{{ m.id }}] {{ m.full_name }}</p>
                <p class="text-xs text-gray-500">{{ m.email }}</p>
              </li>
            </ul>

            <div class="mt-3 flex flex-wrap gap-2">
              <span v-for="m in selectedMembers" :key="m.id"
                class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-green-100 text-green-800">
                {{ m.full_name }}
                <button @click="removeMember(m.id)"
                  class="ml-2 text-green-600 hover:text-green-900 focus:outline-none">×</button>
              </span>
            </div>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Tiers -->
            <div>
              <label class="block text-sm font-semibold text-gray-800 mb-2">Eligible Tiers</label>
              <div class="flex flex-wrap gap-4">
                <label class="inline-flex items-center">
                  <input type="checkbox" :checked="isAllTiersSelected" @change="toggleAllTiers"
                    class="h-4 w-4 rounded border-gray-300 text-green-600 focus:ring-green-500 accent-green-600">
                  <span class="ml-2 text-sm text-gray-700 font-medium">All</span>
                </label>
                <label v-for="tier in allTiers" :key="tier.id" class="inline-flex items-center">
                  <input type="checkbox" :value="tier.id" v-model="formData.eligible_tiers"
                    class="h-4 w-4 rounded border-gray-300 text-green-600 focus:ring-green-500 accent-green-600">
                  <span class="ml-2 text-sm text-gray-700">{{ tier.name }}</span>
                </label>
              </div>
            </div>

            <!-- Plans -->
            <div>
              <label class="block text-sm font-semibold text-gray-800 mb-2">Eligible Plans</label>
              <div class="flex flex-wrap gap-4">
                <label class="inline-flex items-center">
                  <input type="checkbox" :checked="isAllPlansSelected" @change="toggleAllPlans"
                    class="h-4 w-4 rounded border-gray-300 text-green-600 focus:ring-green-500 accent-green-600">
                  <span class="ml-2 text-sm text-gray-700 font-medium">All</span>
                </label>
                <label v-for="plan in allPlans" :key="plan.id" class="inline-flex items-center">
                  <input type="checkbox" :value="plan.id" v-model="formData.eligible_plans"
                    class="h-4 w-4 rounded border-gray-300 text-green-600 focus:ring-green-500 accent-green-600">
                  <span class="ml-2 text-sm text-gray-700">{{ plan.name }}</span>
                </label>
              </div>
            </div>
          </div>
        </section>

        <!-- Automatic Mode Info -->
        <section v-else class="bg-blue-50 border-l-4 border-blue-400 p-4 rounded-r-md">
          <div class="flex">
            <div class="ml-3">
              <h3 class="text-sm font-medium text-blue-800">Automatic Distribution Mode</h3>
              <div class="mt-2 text-sm text-blue-700">
                <p>Automatic vouchers are distributed by <strong>Programs</strong> (on registration, referral).
                  Targeting rules are defined in the Program settings.</p>
              </div>
            </div>
          </div>
        </section>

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
import { ref, reactive, onMounted, computed, watch } from 'vue';
import { useRouter } from 'vue-router';
import { usePromotionStore } from '@/stores/promotion';
import { useMembershipStore } from '@/stores/membership';
import { useUserManagementStore } from '@/stores/userManagement';
import { useNotificationStore } from '@/stores/notification';
import { storeToRefs } from 'pinia';
import { debounce } from 'lodash';
import CustomDropdown from '@/components/Shared/CustomDropdown.vue';

const router = useRouter();
const promotionStore = usePromotionStore();
const membershipStore = useMembershipStore();
const userStore = useUserManagementStore();
const notificationStore = useNotificationStore();

const { allTemplates, isSubmitting } = storeToRefs(promotionStore);
const { allTiers, allPlans } = storeToRefs(membershipStore);

const claimTypeOptions = [
  { value: 'Free Claim', label: 'Free Claim' },
  { value: 'By Points', label: 'By Points' },
  { value: 'Automatic', label: 'Automatic' },
];
const discountTypeOptions = [
  { value: 'fixed', label: 'Fixed Amount' },
  { value: 'percentage', label: 'Percentage' },
];
const statusOptions = [
  { value: 'active', label: 'Active' },
  { value: 'inactive', label: 'Inactive' },
  { value: 'draft', label: 'Draft' },
];

const templateOptions = computed(() => {
  return allTemplates.value.map(t => ({ label: t.name, value: t.id }));
});

const selectedTemplateId = ref(null);
const stockType = ref('Limited');
const memberSearchQuery = ref('');
const memberSearchResults = ref([]);
const selectedMembers = ref([]);

// Added valid_days_after_claim to initial state
const getInitialFormData = () => ({
  code: '',
  name: '',
  claim_type: 'Free Claim',
  points_required: null,
  description: '',
  terms: '',
  discount_type: 'fixed',
  discount_value: null,
  min_spend: 0,
  discount_cap: null,
  total_stock: 1000,
  usage_limit_per_user: 1,
  start_date: '',
  end_date: '',
  valid_days_after_claim: 30, // Default
  status: 'active',
  eligible_tiers: [],
  eligible_plans: [],
  specific_members: [],
});

const formData = reactive(getInitialFormData());

const formErrors = ref({ code: [], name: [], points_required: [], discount_value: [], start_date: [], end_date: [], targeting: [] });

onMounted(async () => {
  await Promise.all([
    membershipStore.fetchAllTiers(),
    membershipStore.fetchAllPlans(),
    promotionStore.fetchAllTemplates(),
  ]);
});

// --- Methods ---

const handleGenerateCode = async () => {
  const code = await promotionStore.generateCode();
  if (code) formData.code = code;
};

/**
 * Populates the form with data from a selected template.
 * Ensures complex fields like specific members and usage limits are correctly mapped.
 */
const handleLoadTemplate = async () => {
  // 1. Validation: Ensure a template is actually selected
  if (!selectedTemplateId.value) return;

  // 2. Find the template object from the store's state
  const template = allTemplates.value.find(t => t.id === selectedTemplateId.value);

  if (template) {
    // 3. Copy Basic Fields
    formData.name = template.name;
    formData.description = template.description;
    formData.terms = template.terms;
    formData.claim_type = template.claim_type;
    formData.points_required = template.points_required;

    // 4. Copy Discount Settings
    formData.discount_type = template.discount_type;
    formData.discount_value = parseFloat(template.discount_value);
    formData.min_spend = parseFloat(template.min_spend);
    formData.discount_cap = template.discount_cap ? parseFloat(template.discount_cap) : null;

    // 5. Copy Limits & Validity 
    formData.usage_limit_per_user = template.usage_limit_per_user; // Copied from template default
    if (template.valid_days_after_claim) {
      formData.valid_days_after_claim = template.valid_days_after_claim;
    }

    // 6. Copy Targeting Rules (Arrays)
    // Use spread syntax to create a new array copy, avoiding reference issues.
    if (template.eligible_tiers) formData.eligible_tiers = [...template.eligible_tiers];
    if (template.eligible_plans) formData.eligible_plans = [...template.eligible_plans];

    // 7. Copy Specific Members 
    // The template resource returns an array of objects: [{id: 1, full_name: '...'}, ...]
    if (template.specific_members && template.specific_members.length > 0) {
      // Update the UI pill list (requires full objects)
      selectedMembers.value = [...template.specific_members];
      // Update the form payload (requires IDs only)
      formData.specific_members = template.specific_members.map(m => m.id);
    } else {
      // Clear if template has no specific members
      selectedMembers.value = [];
      formData.specific_members = [];
    }

    notificationStore.showNotification(`Template "${template.name}" loaded successfully.`, 'info');
  }
};

const handleMemberSearch = debounce(async () => {
  if (!memberSearchQuery.value || memberSearchQuery.value.length < 1) {
    memberSearchResults.value = [];
    return;
  }
  try {
    const response = await userStore.fetchMembers({ search: memberSearchQuery.value, perPage: 10 });
    memberSearchResults.value = userStore.members;
  } catch (e) { console.error(e); }
}, 300);

const selectMember = (member) => {
  if (!selectedMembers.value.find(m => m.id === member.id)) {
    selectedMembers.value.push(member);
    formData.specific_members.push(member.id);
  }
  memberSearchQuery.value = '';
  memberSearchResults.value = [];
};

const removeMember = (id) => {
  selectedMembers.value = selectedMembers.value.filter(m => m.id !== id);
  formData.specific_members = formData.specific_members.filter(mid => mid !== id);
};

const isAllTiersSelected = computed(() => allTiers.value.length > 0 && formData.eligible_tiers.length === allTiers.value.length);
const toggleAllTiers = () => {
  if (isAllTiersSelected.value) formData.eligible_tiers = [];
  else formData.eligible_tiers = allTiers.value.map(t => t.id);
};

const isAllPlansSelected = computed(() => allPlans.value.length > 0 && formData.eligible_plans.length === allPlans.value.length);
const toggleAllPlans = () => {
  if (isAllPlansSelected.value) formData.eligible_plans = [];
  else formData.eligible_plans = allPlans.value.map(p => p.id);
};

const validateForm = () => {
  formErrors.value = { code: [], name: [], points_required: [], discount_value: [], start_date: [], end_date: [], targeting: [] };
  let isValid = true;

  if (!formData.code) { formErrors.value.code.push('Code is required'); isValid = false; }
  if (!formData.name) { formErrors.value.name.push('Name is required'); isValid = false; }
  if (formData.claim_type === 'By Points' && (!formData.points_required || formData.points_required < 1)) {
    formErrors.value.points_required.push('Points required'); isValid = false;
  }
  if (!formData.discount_value || formData.discount_value <= 0) {
    formErrors.value.discount_value.push('Invalid discount'); isValid = false;
  }
  if (!formData.start_date) { formErrors.value.start_date.push('Start date required'); isValid = false; }
  if (!formData.end_date) { formErrors.value.end_date.push('End date required'); isValid = false; }
  if (new Date(formData.end_date) <= new Date(formData.start_date)) {
    formErrors.value.end_date.push('End date must be after start date'); isValid = false;
  }

  if (formData.claim_type !== 'Automatic') {
    const hasTier = formData.eligible_tiers.length > 0;
    const hasPlan = formData.eligible_plans.length > 0;
    const hasMember = formData.specific_members.length > 0;

    if (!hasTier && !hasPlan && !hasMember) {
      formErrors.value.targeting.push('Please select at least one Tier, Plan, or Specific Member.');
      isValid = false;
    }
  }

  return isValid;
};

const handleSave = async () => {
  if (!validateForm()) {
    notificationStore.showNotification('Please fix validation errors.', 'error');
    return;
  }

  try {
    const payload = { ...formData };
    if (stockType.value === 'Unlimited') payload.total_stock = null;

    await promotionStore.createVoucher(payload);
    router.push({ name: 'admin-promotion', query: { tab: 'Voucher' } });
  } catch (error) {
    if (error.response?.status === 422) {
      formErrors.value = { ...formErrors.value, ...error.response.data.errors };
      notificationStore.showNotification('Validation failed.', 'error');
    }
  }
};

const handleReset = () => {
  Object.assign(formData, { ...getInitialFormData() });
  selectedMembers.value = [];
  stockType.value = 'Limited';
  formErrors.value = { code: [], name: [], points_required: [], discount_value: [], start_date: [], end_date: [], targeting: [] };
  notificationStore.showNotification('Form reset.', 'info');
};

const handleDiscard = () => router.back();

watch(() => formData.claim_type, (newVal) => {
  if (newVal !== 'By Points') formData.points_required = null;
});
</script>