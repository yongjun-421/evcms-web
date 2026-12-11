<template>
  <div>
    <!-- Header -->
    <header class="flex justify-between items-center mb-8 border-b border-gray-300 pb-5">
      <h1 class="text-3xl font-bold text-gray-900">Edit Membership Plan</h1>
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

    <!-- Content -->
    <div class="bg-white rounded-lg shadow-md p-8">
      <div v-if="isFetching" class="text-center p-8 text-gray-600">Loading plan details...</div>

      <form v-else @submit.prevent="handleSave" class="space-y-8">

        <!-- Plan Name -->
        <div class="space-y-2">
          <label class="block text-sm font-semibold text-gray-800">Plan Name</label>
          <input type="text" v-model="formData.name"
            class="mt-1 block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm"
            :class="{ 'border-red-500': formErrors.name.length }">
          <div v-if="formErrors.name.length" class="mt-1 text-sm text-red-600">
            <p v-for="e in formErrors.name" :key="e">{{ e }}</p>
          </div>
        </div>

        <!-- Duration -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-6">
          <div class="space-y-2">
            <label class="block text-sm font-semibold text-gray-800">Duration</label>
            <div class="flex items-center space-x-2">
              <input type="number" v-model.number="formData.duration_value"
                class="block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm"
                :class="{ 'border-red-500': formErrors.duration_value.length }">
              <CustomDropdown v-model="formData.duration_unit" :options="durationUnitOptions" width="w-40" />
            </div>
            <div v-if="formErrors.duration_value.length" class="mt-1 text-sm text-red-600">
              <p v-for="e in formErrors.duration_value" :key="e">{{ e }}</p>
            </div>
          </div>

          <div class="space-y-2">
            <label class="block text-sm font-semibold text-gray-800">Duration in Days (Calculated)</label>
            <input type="text" :value="calculatedDaysDisplay" readonly
              class="mt-1 block w-full rounded-md border-gray-300 bg-gray-100 focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 py-3 px-4 shadow-sm sm:text-sm cursor-not-allowed">
          </div>
        </div>

        <!-- Price & Rates -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-x-6 gap-y-6">
          <div class="space-y-2">
            <label class="block text-sm font-semibold text-gray-800">Price (RM)</label>
            <input type="number" step="0.01" v-model.number="formData.price"
              class="mt-1 block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm"
              :class="{ 'border-red-500': formErrors.price.length }">
            <div v-if="formErrors.price.length" class="mt-1 text-sm text-red-600">
              <p v-for="e in formErrors.price" :key="e">{{ e }}</p>
            </div>
          </div>
          <div class="space-y-2">
            <label class="block text-sm font-semibold text-gray-800">Point Rate</label>
            <input type="number" step="0.1" v-model.number="formData.point_rate"
              class="mt-1 block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm">
          </div>
          <div class="space-y-2">
            <label class="block text-sm font-semibold text-gray-800">Extra Discount (%)</label>
            <input type="number" step="0.1" v-model.number="formData.extra_discount"
              class="mt-1 block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm">
          </div>
        </div>

        <!-- Benefits -->
        <div class="space-y-4">
          <label class="block text-sm font-semibold text-gray-800">Plan Benefits</label>
          <div v-for="(benefit, index) in formData.benefits" :key="index" class="flex items-center space-x-3">
            <input type="text" v-model="formData.benefits[index]"
              class="block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm">
            <button v-if="formData.benefits.length > 1" @click.prevent="removeBenefit(index)" type="button"
              class="text-red-500 hover:text-red-700 p-2">
              <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M15 12H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z"></path>
              </svg>
            </button>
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

        <!-- Description & Status -->
        <div class="space-y-2">
          <label class="block text-sm font-semibold text-gray-800">Description</label>
          <textarea v-model="formData.description" rows="4" placeholder="A short description of this plan"
            class="mt-1 block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm"></textarea>
        </div>
        <div class="space-y-2">
          <label class="block text-sm font-semibold text-gray-800">Status</label>
          <CustomDropdown v-model="formData.status" :options="statusOptions" width="w-full" />
        </div>

        <!-- Buttons -->
        <div class="flex justify-center space-x-4 pt-4">
          <button type="submit" :disabled="isSaving"
            class="px-8 py-2 rounded-md border border-transparent bg-green-500 text-sm font-medium text-white shadow-sm hover:bg-green-600 disabled:opacity-50">
            {{ isSaving ? 'Saving...' : 'Save Changes' }}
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
import { ref, onMounted, computed } from 'vue';
import { useRouter } from 'vue-router';
import { useMembershipStore } from '@/stores/membership';
import { useNotificationStore } from '@/stores/notification';
import CustomDropdown from '@/components/Shared/CustomDropdown.vue';

const props = defineProps({ id: String });
const router = useRouter();
const membershipStore = useMembershipStore();
const notificationStore = useNotificationStore();

const isFetching = ref(true);
const isSaving = ref(false);
const originalData = ref(null); // Backup for reset

const durationUnitOptions = [
  { label: 'Days', value: 'day' },
  { label: 'Months', value: 'month' },
  { label: 'Years', value: 'year' },
];
const statusOptions = [
  { label: 'Active', value: 'active' },
  { label: 'Inactive', value: 'inactive' },
];

const formData = ref({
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

const formErrors = ref({ name: [], price: [], duration_value: [], plan_benefits: [] });

// --- Fetch Data ---
onMounted(async () => {
  try {
    // 1. Fetch from API via Store
    await membershipStore.fetchPlan(props.id);
    const plan = membershipStore.plan; // Assuming store sets 'plan' state

    if (plan) {
      // 2. Populate form
      formData.value = {
        name: plan.name,
        duration_value: plan.duration_value,
        duration_unit: plan.duration_unit,
        point_rate: plan.point_rate,
        extra_discount: plan.extra_discount,
        price: plan.price,
        description: plan.description || '',
        status: plan.status,
        benefits: (plan.benefits && plan.benefits.length) ? [...plan.benefits] : ['']
      };
      // Backup
      originalData.value = JSON.parse(JSON.stringify(formData.value));
    }
  } catch (error) {
    console.error(error);
    router.push({ name: 'admin-membership', query: { tab: 'Plans' } });
  } finally {
    isFetching.value = false;
  }
});

// --- Helpers (Same as Add) ---
const addBenefit = () => formData.value.benefits.push('');
const removeBenefit = (i) => formData.value.benefits.splice(i, 1);
const calculatedDaysDisplay = computed(() => {
  const v = formData.value.duration_value;
  const u = formData.value.duration_unit;
  if (!v || v <= 0) return '...';
  return u === 'day' ? `${v} days` : u === 'month' ? `${v * 30} days` : `${v * 365} days`;
});

const handleSave = async () => {
  isSaving.value = true;
  formErrors.value = { name: [], price: [], duration_value: [], plan_benefits: [] };

  try {
    const payload = {
      ...formData.value,
      plan_benefits: formData.value.benefits.filter(b => b.trim() !== '')
    };
    delete payload.benefits;

    await membershipStore.updatePlan(props.id, payload);
    router.push({ name: 'admin-membership', query: { tab: 'Plans' } });

  } catch (error) {
    if (error.response?.status === 422) {
      formErrors.value = { ...formErrors.value, ...error.response.data.errors };
      notificationStore.showNotification('Validation failed.', 'error');
    } else {
      notificationStore.showNotification('Failed to update plan.', 'error');
    }
  } finally {
    isSaving.value = false;
  }
};

const handleReset = () => {
  if (originalData.value) {
    formData.value = JSON.parse(JSON.stringify(originalData.value));
    notificationStore.showNotification('Reset to original.', 'info');
  }
};

const handleDiscard = () => {
  if (confirm('Discard changes?')) router.back();
};
</script>