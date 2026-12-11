<template>
  <div>
    <!-- Header -->
    <header class="flex justify-between items-center mb-8 border-b border-gray-300 pb-5">
      <h1 class="text-3xl font-bold text-gray-900">
        Add Membership Plan
      </h1>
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

        <!-- Plan Name -->
        <div class="space-y-2">
          <label for="name" class="block text-sm font-semibold text-gray-800">Plan Name</label>
          <input id="name" type="text" v-model="formData.name" placeholder="e.g., Annual Premium"
            class="mt-1 block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm"
            :class="{ 'border-red-500 focus:ring-red-500': formErrors.name.length > 0 }">
          <!-- Error Message -->
          <div v-if="formErrors.name.length > 0" class="mt-1 text-sm text-red-600">
            <p v-for="error in formErrors.name" :key="error">{{ error }}</p>
          </div>
        </div>

        <!-- Duration Section -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-6">
          <div class="space-y-2">
            <label for="duration_value" class="block text-sm font-semibold text-gray-800">Duration</label>
            <div class="flex items-center space-x-2">
              <input id="duration_value" type="number" v-model.number="formData.duration_value" placeholder="e.g., 3"
                class="block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm"
                :class="{ 'border-red-500 focus:ring-red-500': formErrors.duration_value.length > 0 }">
              <CustomDropdown v-model="formData.duration_unit" :options="durationUnitOptions" width="w-40" />
            </div>
            <div v-if="formErrors.duration_value.length > 0" class="mt-1 text-sm text-red-600">
              <p v-for="error in formErrors.duration_value" :key="error">{{ error }}</p>
            </div>
          </div>

          <!-- Calculated Display (Read-only) -->
          <div class="space-y-2">
            <label class="block text-sm font-semibold text-gray-800">Duration in Days (Calculated)</label>
            <input type="text" :value="calculatedDaysDisplay" readonly
              class="mt-1 block w-full rounded-md border-gray-300 bg-gray-100 py-3 px-4 shadow-sm sm:text-sm cursor-not-allowed focus:outline-none">
            <p class="text-xs text-gray-500 mt-1">Backend will store this value for sorting.</p>
          </div>
        </div>

        <!-- Price & Rates Section -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-x-6 gap-y-6">
          <!-- Price -->
          <div class="space-y-2">
            <label for="price" class="block text-sm font-semibold text-gray-800">Price (RM)</label>
            <input id="price" type="number" step="0.01" v-model.number="formData.price" placeholder="e.g., 100.00"
              class="mt-1 block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm"
              :class="{ 'border-red-500 focus:ring-red-500': formErrors.price.length > 0 }">
            <div v-if="formErrors.price.length > 0" class="mt-1 text-sm text-red-600">
              <p v-for="error in formErrors.price" :key="error">{{ error }}</p>
            </div>
          </div>

          <!-- Point Rate -->
          <div class="space-y-2">
            <label for="point_rate" class="block text-sm font-semibold text-gray-800">Point Rate (Multiplier)</label>
            <input id="point_rate" type="number" step="0.1" v-model.number="formData.point_rate" placeholder="e.g., 1.5"
              class="mt-1 block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm"
              :class="{ 'border-red-500 focus:ring-red-500': formErrors.point_rate.length > 0 }">
            <div v-if="formErrors.point_rate.length > 0" class="mt-1 text-sm text-red-600">
              <p v-for="error in formErrors.point_rate" :key="error">{{ error }}</p>
            </div>
          </div>

          <!-- Extra Discount -->
          <div class="space-y-2">
            <label for="extra_discount" class="block text-sm font-semibold text-gray-800">Extra Discount (%)</label>
            <input id="extra_discount" type="number" step="0.1" v-model.number="formData.extra_discount"
              placeholder="e.g., 5"
              class="mt-1 block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm"
              :class="{ 'border-red-500 focus:ring-red-500': formErrors.extra_discount.length > 0 }">
            <div v-if="formErrors.extra_discount.length > 0" class="mt-1 text-sm text-red-600">
              <p v-for="error in formErrors.extra_discount" :key="error">{{ error }}</p>
            </div>
          </div>
        </div>

        <!-- Dynamic Benefits -->
        <div class="space-y-4">
          <label class="block text-sm font-semibold text-gray-800">Plan Benefits</label>
          <div v-for="(benefit, index) in formData.benefits" :key="index" class="flex items-center space-x-3">
            <input type="text" v-model="formData.benefits[index]" placeholder="e.g., Priority customer support"
              class="block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm">
            <button v-if="formData.benefits.length > 1" @click.prevent="removeBenefit(index)" type="button"
              class="text-red-500 hover:text-red-700 p-2">
              <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M15 12H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z"></path>
              </svg>
            </button>
          </div>
          <div v-if="formErrors.plan_benefits.length > 0" class="mt-1 text-sm text-red-600">
            <p v-for="error in formErrors.plan_benefits" :key="error">{{ error }}</p>
          </div>
          <button @click.prevent="addBenefit" type="button"
            class="flex items-center text-sm font-medium text-green-600 hover:text-green-800">
            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M12 9v3m0 0v3m0-3h3m-3 0H9m12 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"></path>
            </svg>
            Add another benefit
          </button>
        </div>

        <!-- Description -->
        <div class="space-y-2">
          <label for="description" class="block text-sm font-semibold text-gray-800">Description</label>
          <textarea id="description" v-model="formData.description" rows="4"
            placeholder="A short description of this plan"
            class="mt-1 block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm"></textarea>
        </div>

        <!-- Status -->
        <div class="space-y-2">
          <label class="block text-sm font-semibold text-gray-800">Status</label>
          <CustomDropdown v-model="formData.status" :options="statusOptions" width="w-full" />
        </div>

        <!-- Actions -->
        <div class="flex justify-center space-x-4 pt-4">
          <button type="submit" :disabled="isLoading"
            class="px-8 py-2 rounded-md border border-transparent bg-green-500 text-sm font-medium text-white shadow-sm hover:bg-green-600 focus:outline-none disabled:opacity-50">
            {{ isLoading ? 'Saving...' : 'Save' }}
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
import { ref, computed } from 'vue';
import { useRouter } from 'vue-router';
import { useMembershipStore } from '@/stores/membership';
import { useNotificationStore } from '@/stores/notification';
import CustomDropdown from '@/components/Shared/CustomDropdown.vue';

// --- Core ---
const router = useRouter();
const membershipStore = useMembershipStore();
const notificationStore = useNotificationStore();

// --- Constants ---
const durationUnitOptions = [
  { label: 'Days', value: 'day' },
  { label: 'Months', value: 'month' },
  { label: 'Years', value: 'year' },
];

const statusOptions = [
  { label: 'Active', value: 'active' }, 
  { label: 'Inactive', value: 'inactive' },
];

// --- State ---
const getInitialFormData = () => ({
  name: '',
  duration_value: null,
  duration_unit: 'month',
  point_rate: 1.0,
  extra_discount: 0,
  price: null,
  benefits: [''],
  description: '',
  status: 'active',
});

const formData = ref(getInitialFormData());
const isLoading = ref(false);

const formErrors = ref({
  name: [],
  price: [],
  duration_value: [],
  point_rate: [],
  extra_discount: [],
  plan_benefits: []
});

// --- Helpers ---
const addBenefit = () => formData.value.benefits.push('');
const removeBenefit = (index) => formData.value.benefits.splice(index, 1);

const calculateDurationInDays = (value, unit) => {
  if (!value || value <= 0) return 0;
  switch (unit) {
    case 'day': return value;
    case 'month': return value * 30;
    case 'year': return value * 365;
    default: return 0;
  }
};

const calculatedDaysDisplay = computed(() => {
  const days = calculateDurationInDays(formData.value.duration_value, formData.value.duration_unit);
  return days > 0 ? `${days} days` : '...';
});

// --- Validation ---
const validateForm = () => {
  formErrors.value = { name: [], price: [], duration_value: [], point_rate: [], extra_discount: [], plan_benefits: [] };
  let isValid = true;

  if (!formData.value.name.trim()) {
    formErrors.value.name.push('Plan name is required.');
    isValid = false;
  }
  if (!formData.value.price || formData.value.price < 0) {
    formErrors.value.price.push('Valid price is required.');
    isValid = false;
  }
  if (!formData.value.duration_value || formData.value.duration_value <= 0) {
    formErrors.value.duration_value.push('Duration must be greater than 0.');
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

  isLoading.value = true;
  try {
    // Prepare payload: Map 'benefits' (frontend) to 'plan_benefits' (backend)
    const payload = {
      ...formData.value,
      plan_benefits: formData.value.benefits.filter(b => b.trim() !== '')
    };
    // Remove the temporary 'benefits' key from payload to be clean
    delete payload.benefits;

    await membershipStore.createPlan(payload);

    router.push({ name: 'admin-membership', query: { tab: 'Plans' } });

  } catch (error) {
    if (error.response && error.response.status === 422) {
      formErrors.value = { ...formErrors.value, ...error.response.data.errors };
      notificationStore.showNotification('Validation failed.', 'error');
    } else {
      notificationStore.showNotification('Failed to create plan.', 'error');
    }
  } finally {
    isLoading.value = false;
  }
};

const handleReset = () => {
  formData.value = getInitialFormData();
  formErrors.value = { name: [], price: [], duration_value: [], point_rate: [], extra_discount: [], plan_benefits: [] };
  notificationStore.showNotification('Form has been reset.', 'info');
};

const handleDiscard = () => {
  if (confirm('Discard changes?')) router.back();
};
</script>