<template>
  <div>
    <!-- Header -->
    <header class="flex justify-between items-center mb-8 border-b border-gray-300 pb-5">
      <h1 class="text-3xl font-bold text-gray-900">
        Add Membership Tier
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
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
          <!-- Tier Name Field -->
          <div class="space-y-2">
            <label for="name" class="block text-sm font-semibold text-gray-800">Tier Name</label>
            <input id="name" type="text" v-model="formData.name" placeholder="e.g., Platinum"
              class="mt-1 block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm"
              :class="{ 'border-red-500 focus:ring-red-500': formErrors.name.length > 0 }">
            <!-- Error Message Display -->
            <div v-if="formErrors.name.length > 0" class="mt-1 text-sm text-red-600">
              <p v-for="error in formErrors.name" :key="error">{{ error }}</p>
            </div>
          </div>

          <!-- Color Picker Field -->
          <div class="space-y-2">
            <label for="color" class="block text-sm font-semibold text-gray-800">Tier Color (Theme)</label>
            <div class="flex items-center space-x-3">
              <!-- Color Swatch & Native Picker -->
              <div class="relative">
                <!-- Visible Swatch -->
                <div class="w-10 h-10 rounded-md border border-gray-300 shadow-sm cursor-pointer"
                  :style="{ backgroundColor: formData.color }" @click="$refs.colorInput.click()"></div>
                <!-- Hidden Native Input -->
                <input ref="colorInput" type="color" v-model="formData.color"
                  class="absolute opacity-0 w-0 h-0 overflow-hidden">
              </div>
              <!-- Hex Text Input -->
              <input id="color" type="text" v-model="formData.color" placeholder="#000000" maxlength="7"
                class="block w-full rounded-md border-gray-300 py-2.5 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm uppercase"
                :class="{ 'border-red-500 focus:ring-red-500': formErrors.color && formErrors.color.length > 0 }">
            </div>
            <!-- Error Message -->
            <div v-if="formErrors.color && formErrors.color.length > 0" class="mt-1 text-sm text-red-600">
              <p v-for="error in formErrors.color" :key="error">{{ error }}</p>
            </div>
            <p class="text-xs text-gray-500">Used for mobile app theming.</p>
          </div>
        </div>

        <!-- Discount Rate Field -->
        <div class="space-y-2">
          <label for="discount_rate" class="block text-sm font-semibold text-gray-800">Discount Rate (%)</label>
          <input id="discount_rate" type="number" step="0.01" v-model="formData.discount_rate" placeholder="e.g., 10"
            class="mt-1 block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm"
            :class="{ 'border-red-500 focus:ring-red-500': formErrors.discount_rate.length > 0 }">
          <!-- Error Message Display -->
          <div v-if="formErrors.discount_rate.length > 0" class="mt-1 text-sm text-red-600">
            <p v-for="error in formErrors.discount_rate" :key="error">{{ error }}</p>
          </div>
        </div>

        <!-- Benefits Dynamic List -->
        <div class="space-y-4">
          <label class="block text-sm font-semibold text-gray-800">Benefits</label>

          <div v-for="(benefit, index) in formData.benefits" :key="index" class="flex items-center space-x-3">
            <input type="text" v-model="formData.benefits[index]" placeholder="e.g., Free monthly car wash"
              class="block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm">
            <!-- Remove Benefit Button -->
            <button v-if="formData.benefits.length > 1" @click.prevent="removeBenefit(index)" type="button"
              class="text-red-500 hover:text-red-700 p-2">
              <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M15 12H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z"></path>
              </svg>
            </button>
          </div>

          <!-- Benefits Error Display -->
          <div v-if="formErrors.benefits.length > 0" class="mt-1 text-sm text-red-600">
            <p v-for="error in formErrors.benefits" :key="error">{{ error }}</p>
          </div>

          <!-- Add Benefit Button -->
          <button @click.prevent="addBenefit" type="button"
            class="flex items-center text-sm font-medium text-green-600 hover:text-green-800">
            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M12 9v3m0 0v3m0-3h3m-3 0H9m12 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"></path>
            </svg>
            Add another benefit
          </button>
        </div>

        <!-- Description Field -->
        <div class="space-y-2">
          <label for="description" class="block text-sm font-semibold text-gray-800">Description</label>
          <textarea id="description" v-model="formData.description" rows="4"
            placeholder="A short description of this tier"
            class="mt-1 block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm"></textarea>
        </div>

        <!-- Note about Inactive Status -->
        <div class="bg-blue-50 border-l-4 border-blue-400 p-4">
          <div class="flex">
            <div class="ml-3">
              <p class="text-sm text-blue-700">
                New tiers are created with <strong>Inactive</strong> status by default.
                You can set the point range and activate it in the "Adjust Tier Structure" page later.
              </p>
            </div>
          </div>
        </div>

        <!-- Action Buttons -->
        <div class="flex justify-center space-x-4 pt-4">
          <button type="submit" :disabled="isLoading"
            class="px-8 py-2 rounded-md border border-transparent bg-green-500 text-sm font-medium text-white shadow-sm hover:bg-green-600 disabled:opacity-50">
            {{ isLoading ? 'Saving...' : 'Save' }}
          </button>
          <button type="button" @click="handleReset"
            class="px-8 py-2 rounded-md border border-gray-300 bg-gray-200 text-sm font-medium text-gray-800 hover:bg-gray-300">
            Reset
          </button>
        </div>
      </form>
    </div>
  </div>
</template>


<script setup>
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import { useMembershipStore } from '@/stores/membership';
import { useNotificationStore } from '@/stores/notification';

// --- Core Composables ---
const router = useRouter();
const membershipStore = useMembershipStore();
const notificationStore = useNotificationStore();

// --- Helper: Get Initial Data ---
const getInitialFormData = () => ({
  name: '',
  color: '#000000',
  discount_rate: null,
  description: '',
  benefits: [''],
  status: 'inactive'
});

// --- Form State ---
const formData = ref(getInitialFormData());

const formErrors = ref({
  name: [],
  color: [],
  discount_rate: [],
  benefits: [],
});

const isLoading = ref(false);

// --- Benefits Management ---
const addBenefit = () => {
  formData.value.benefits.push('');
};

const removeBenefit = (index) => {
  if (formData.value.benefits.length > 1) {
    formData.value.benefits.splice(index, 1);
  }
};

// --- Frontend Validation ---
const validateForm = () => {
  // Reset errors
  formErrors.value = { name: [], discount_rate: [], benefits: [] };
  let isValid = true;

  if (!formData.value.name.trim()) {
    formErrors.value.name.push('Tier name is required.');
    isValid = false;
  }

  if (!/^#([0-9A-F]{3}){1,2}$/i.test(formData.value.color)) {
    formErrors.value.color.push('Invalid HEX color format (e.g. #FF0000).');
    isValid = false;
  }

  if (formData.value.discount_rate === null || formData.value.discount_rate === '') {
    formErrors.value.discount_rate.push('Discount rate is required.');
    isValid = false;
  } else if (formData.value.discount_rate < 0 || formData.value.discount_rate > 100) {
    formErrors.value.discount_rate.push('Discount rate must be between 0 and 100.');
    isValid = false;
  }

  // Validate benefits (ensure no empty strings if multiple exist)
  formData.value.benefits.forEach((benefit) => {
    if (benefit.trim() === '' && formData.value.benefits.length > 1) {
      if (formErrors.value.benefits.length === 0) {
        formErrors.value.benefits.push('Please fill out all benefit fields or remove empty ones.');
        isValid = false;
      }
    }
  });

  return isValid;
};

// --- Form Actions ---
const handleSave = async () => {
  if (!validateForm()) {
    notificationStore.showNotification('Please check the form for errors.', 'error');
    return;
  }

  isLoading.value = true;
  try {
    const payload = {
      ...formData.value,
      benefits: formData.value.benefits.filter(b => b.trim() !== '')
    };

    await membershipStore.createTier(payload);

    // use 'query' parameter to tell MembershipView which tab to open.
    await router.push({ name: 'admin-membership', query: { tab: 'Tiers' } });

  } catch (error) {
    if (error.response && error.response.status === 422) {
      formErrors.value = { ...formErrors.value, ...error.response.data.errors };
      notificationStore.showNotification(error.response.data.message || 'Validation failed.', 'error');
    } else {
      const errorMessage = error.response?.data?.message || 'An unexpected error occurred.';
      notificationStore.showNotification(errorMessage, 'error');
    }
  } finally {
    isLoading.value = false;
  }
};

const handleReset = () => {
  // Reset formData to its initial state using the helper function
  formData.value = getInitialFormData();
  // Also clear any existing error messages
  formErrors.value = { name: [], discount_rate: [], benefits: [] };
  notificationStore.showNotification('Form has been reset.', 'info');
};

const handleDiscard = () => {
  if (confirm('Are you sure you want to discard changes?')) {
    router.back();
  }
};
</script>