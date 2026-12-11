<template>
  <div>
    <!-- Header -->
    <header class="flex justify-between items-center mb-8 border-b border-gray-300 pb-5">
      <div>
        <h1 class="text-3xl font-bold text-gray-900">Adjust Tier Structure</h1>
        <p class="text-sm text-gray-500 mt-1">Drag tiers to activate/deactivate. Define point ranges for active tiers.
        </p>
      </div>
      <div class="flex space-x-3">
        <button @click="handleCancel"
          class="px-4 py-2 rounded-md border border-gray-300 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50">
          Cancel
        </button>
        <button @click="handleSave"
          class="px-4 py-2 rounded-md border border-transparent bg-green-500 text-sm font-medium text-white shadow-sm hover:bg-green-600 focus:outline-none">
          Save Changes
        </button>
      </div>
    </header>

    <div v-if="loading" class="text-center py-12 text-gray-500">Loading tiers...</div>

    <div v-else class="grid grid-cols-1 lg:grid-cols-3 gap-8">

      <!-- LEFT COLUMN: Active Tiers (The Structure) -->
      <div class="lg:col-span-2 space-y-4">
        <h2 class="text-lg font-bold text-gray-800 flex items-center">
          <span class="w-3 h-3 bg-green-500 rounded-full mr-2"></span>
          Active Tier Structure ({{ activeTiers.length }})
        </h2>
        <div class="bg-gray-50 p-4 rounded-lg border border-gray-200">
          <p class="text-sm text-gray-500 mb-4">
            The order determines the hierarchy. The last tier will always cover up to <strong>Infinity</strong>.
          </p>

          <!-- HEADERS -->
          <div class="grid grid-cols-12 gap-4 mb-2 px-4 text-xs font-semibold text-gray-500 uppercase">
            <div class="col-span-4">Tier Name</div>
            <div class="col-span-3">Start Point</div>
            <div class="col-span-1 text-center"></div> <!-- Arrow -->
            <div class="col-span-3">End Point</div>
            <div class="col-span-1"></div> <!-- Handle -->
          </div>

          <!-- DRAGGABLE LIST -->
          <draggable v-model="activeTiers" group="tiers" item-key="id" class="space-y-3" @change="recalculatePoints">
            <template #item="{ element, index }">
              <div
                class="bg-white p-4 rounded-lg shadow-sm border border-gray-200 flex items-center cursor-move hover:border-green-400 transition-colors group">

                <!-- Grid Layout for Row -->
                <div class="grid grid-cols-12 gap-4 w-full items-center">

                  <!-- Tier Name -->
                  <div class="col-span-4 font-medium text-gray-900 truncate text-lg" :title="element.name">
                    {{ element.name }}
                  </div>

                  <!-- Start Point (Read-only / Calculated) -->
                  <div class="col-span-3">
              
                    <div
                      class="block w-full rounded-md border border-gray-300 bg-gray-100 py-2 px-3 text-gray-500 text-sm text-center shadow-sm">
                      {{ element.start_point }}
                    </div>
                  </div>

                  <!-- Arrow Icon -->
                  <div class="col-span-1 flex justify-center text-gray-400">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                      stroke="currentColor">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M17 8l4 4m0 0l-4 4m4-4H3" />
                    </svg>
                  </div>

                  <!-- End Point (Editable or Infinity) -->
                  <div class="col-span-3">

                    <!-- CASE A: Not the last item (Editable Input) -->
                    <div v-if="index !== activeTiers.length - 1">
                 
                      <input type="number" v-model.number="element.end_point" @input="recalculatePoints"
                        placeholder="e.g., 1000"
                        :class="{ 'border-red-500 focus:border-red-500 focus:ring-red-500': hasError(index) }"
                        class="block w-full rounded-md border-gray-300 py-2 px-3 text-center shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm">
                    </div>

                    <!-- CASE B: The LAST item (Fixed Infinity) -->
       
                    <div v-else
                      class="flex items-center justify-center h-full w-full rounded-md border border-gray-200 bg-green-50 py-2 px-3">
                      <span class="text-xl font-bold text-green-600">∞</span>
                      <span class="text-xs text-green-600 ml-1 font-medium">Infinity</span>
                    </div>

                  </div>

                  <!-- Drag Handle Icon -->
                  <div class="col-span-1 flex justify-end text-gray-300 group-hover:text-gray-500">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24"
                      stroke="currentColor">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8h16M4 16h16" />
                    </svg>
                  </div>
                </div>

              </div>
            </template>
          </draggable>

          <!-- Empty State for Active -->
          <div v-if="activeTiers.length === 0"
            class="text-center py-8 border-2 border-dashed border-gray-300 rounded-lg mt-4 bg-white">
            <p class="text-gray-500">Drag available tiers here to activate them.</p>
          </div>
        </div>

        <!-- Error Message Display -->
        <div v-if="validationError" class="bg-red-50 border-l-4 border-red-500 p-4 rounded-r-md shadow-sm">
          <div class="flex">
            <div class="flex-shrink-0">
              <svg class="h-5 w-5 text-red-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd"
                  d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.28 7.22a.75.75 0 00-1.06 1.06L8.94 10l-1.72 1.72a.75.75 0 101.06 1.06L10 11.06l1.72 1.72a.75.75 0 101.06-1.06L11.06 10l1.72-1.72a.75.75 0 00-1.06-1.06L10 8.94 8.28 7.22z"
                  clip-rule="evenodd" />
              </svg>
            </div>
            <div class="ml-3">
              <p class="text-sm text-red-700">{{ validationError }}</p>
            </div>
          </div>
        </div>
      </div>

      <!-- RIGHT COLUMN: Inactive / Available Tiers -->
      <div class="lg:col-span-1 space-y-4">
        <h2 class="text-lg font-bold text-gray-800 flex items-center">
          <span class="w-3 h-3 bg-gray-400 rounded-full mr-2"></span>
          Available Tiers (Inactive)
        </h2>
        <div class="bg-white p-4 rounded-lg h-full min-h-[300px] border border-gray-200 shadow-sm">
          <draggable v-model="inactiveTiers" group="tiers" item-key="id" class="space-y-3 min-h-[200px]"
            @change="recalculatePoints">
            <template #item="{ element }">
              <div
                class="bg-gray-50 p-4 rounded-lg border border-gray-200 cursor-move hover:bg-white hover:shadow-md hover:border-gray-300 transition-all">
                <div class="flex justify-between items-center">
                  <span class="font-medium text-gray-700 text-lg">{{ element.name }}</span>
                  <span
                    class="text-xs font-semibold text-gray-500 bg-gray-200 px-2 py-1 rounded uppercase tracking-wide">Inactive</span>
                </div>
              </div>
            </template>
          </draggable>
        </div>
      </div>

    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import draggable from 'vuedraggable';
import { useMembershipStore } from '@/stores/membership';
import { useNotificationStore } from '@/stores/notification';

const router = useRouter();
const membershipStore = useMembershipStore();
const notificationStore = useNotificationStore();

const loading = ref(true);
const activeTiers = ref([]);
const inactiveTiers = ref([]);
const validationError = ref(null);

// --- Initialization ---
onMounted(async () => {
  try {
    await membershipStore.fetchTiers({ perPage: 100 });
    const allTiers = membershipStore.tiers;

    // Sort active tiers by existing start_point
    activeTiers.value = allTiers
      .filter(t => t.status === 'active')
      .sort((a, b) => a.start_point - b.start_point);

    inactiveTiers.value = allTiers.filter(t => t.status === 'inactive');

    recalculatePoints();
  } catch (error) {
    console.error('Failed to load tiers', error);
    notificationStore.showNotification('Failed to load tiers.', 'error');
  } finally {
    loading.value = false;
  }
});

// --- Core Logic: Auto-Calculate Points ---
const recalculatePoints = () => {
  if (activeTiers.value.length === 0) return;

  // Rule 1: First tier always starts at 0
  activeTiers.value[0].start_point = 0;

  // Rule 2: Loop through subsequent tiers
  for (let i = 1; i < activeTiers.value.length; i++) {
    const prevTier = activeTiers.value[i - 1];

    // If previous tier has a valid numeric end point
    if (prevTier.end_point !== null && prevTier.end_point !== '') {
      activeTiers.value[i].start_point = parseInt(prevTier.end_point) + 1;
    } else {
      activeTiers.value[i].start_point = '-';
    }
  }

  validationError.value = null;
};

// --- Validation ---
const hasError = (index) => {
  if (index === activeTiers.value.length - 1) return false;

  const tier = activeTiers.value[index];

  // Check if Start Point is valid (not '-')
  if (tier.start_point === '-') return true;

  // Check if End Point is <= Start Point
  if (tier.end_point !== null && tier.end_point !== '') {
    return parseInt(tier.end_point) < parseInt(tier.start_point);
  }

  return false;
};

const validateLocal = () => {
  validationError.value = null;

  if (activeTiers.value.length === 0) {
    validationError.value = "You must have at least one active tier.";
    return false;
  }

  for (let i = 0; i < activeTiers.value.length; i++) {
    const tier = activeTiers.value[i];
    const isLastItem = i === activeTiers.value.length - 1;

    // Rule: Middle tiers MUST have an end point
    if (!isLastItem) {
      if (tier.end_point === null || tier.end_point === '') {
        validationError.value = `Tier "${tier.name}" must have an End Point.`;
        return false;
      }
      // Rule: End > Start
      if (parseInt(tier.end_point) < parseInt(tier.start_point)) {
        validationError.value = `Tier "${tier.name}": End Point must be greater than Start Point.`;
        return false;
      }
    }
  }

  return true;
};

// --- Actions ---
const handleSave = async () => {
  recalculatePoints();

  if (!validateLocal()) {
    notificationStore.showNotification('Please fix the errors in the active tier structure.', 'error');
    return;
  }

  if (!confirm('⚠️ IMPORTANT: Saving this structure will automatically recalculate the tier level for ALL members based on these new ranges. This action cannot be undone easily.\n\nAre you sure you want to proceed?')) {
    return;
  }

  try {
    // For the LAST item,  FORCE end_point to null (Infinity), regardless of any residual data.
    const payload = activeTiers.value.map((t, index) => {
      const isLastItem = index === activeTiers.value.length - 1;
      return {
        id: t.id,
        start_point: t.start_point,
        // If it's the last item, force null. Otherwise parse the input.
        end_point: isLastItem ? null : parseInt(t.end_point)
      };
    });

    await membershipStore.adjustTierRanges(payload);

    router.push({ name: 'admin-membership', query: { tab: 'Tiers' } });

  } catch (error) {
    console.error('Save failed', error);
  }
};

const handleCancel = () => {
  router.back();
};
</script>

<style scoped>
/* Styling for the ghost element when dragging */
.sortable-ghost {
  opacity: 0.4;
  background: #ecfdf5;
  /* Light green background */
  border: 2px dashed #10b981;
  /* Green dashed border */
}
</style>