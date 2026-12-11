<template>
  <div ref="dropdownRef">
    <!-- The label for the dropdown, passed in as a prop -->
    <label v-if="label" class="block text-sm font-semibold text-gray-800 mb-1">
      {{ label }}
    </label>

    <div class="relative">
      <!-- The main button that the user sees and clicks -->
      <button @click="isOpen = !isOpen" type="button" :class="sizeClasses" :disabled="disabled"
        class="relative w-full py-3 px-4 shadow-sm border-gray-300 rounded-md text-sm focus:outline-none focus:ring-2 focus:ring-green-600 focus:border-transparent text-left bg-white">
        <!-- Display the selected label or the placeholder -->

        <span :class="{ 'text-gray-500': !modelValue, 'text-gray-900': modelValue }" class="truncate">
          {{ selectedLabel }}
        </span>

        <!-- The dropdown arrow icon -->
        <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
          <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
          </svg>
        </div>
      </button>

      <!-- The dropdown panel that appears when `isOpen` is true -->
      <div v-if="isOpen"
        class="absolute z-10 w-full mt-1 bg-white border border-gray-300 rounded-md shadow-lg max-h-60 overflow-y-auto">
        <div class="p-1">
          <!-- Loop through the main options array -->
          <template v-for="(option, index) in options" :key="index">

            <!-- CASE 1: The option is a GROUP (it has an 'options' property) -->
            <div v-if="option.options">
              <!-- Render the non-clickable group label -->
              <div class="px-3 py-2 text-xs font-bold text-gray-500 uppercase">
                {{ option.label }}
              </div>
              <!-- Loop through the items WITHIN the group -->
              <div v-for="item in option.options" :key="item.value" @click="selectOption(item.value)"
                class="flex items-center px-4 py-2 hover:bg-green-50 rounded cursor-pointer text-sm text-gray-700">
                {{ item.label }}
              </div>
            </div>

            <!-- CASE 2: The option is a SINGLE item -->
            <div v-else @click="selectOption(option.value)"
              class="flex items-center px-3 py-2 hover:bg-green-50 rounded cursor-pointer text-sm text-gray-700">
              {{ option.label }}
            </div>

          </template>
        </div>
      </div>
    </div>

    <!-- Error Message Display -->
    <div v-if="error" class="mt-1 text-sm text-red-600">
      {{ error }}
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';

const props = defineProps({
  modelValue: [String, Number, null], // The current value, for v-model
  options: { type: Array, required: true }, // The array of options
  label: { type: String, default: '' }, // The label above the dropdown
  placeholder: { type: String, default: 'Select an option' }, // Default text
  size: {
    type: String,
    default: 'md', // Default size is 'medium'
    validator: (value) => ['sm', 'md', 'lg'].includes(value), // Ensures only these values are accepted
  },
  disabled: {
    type: Boolean,
    default: false,
  },
  error: { type: String, default: '' }
});

const emit = defineEmits(['update:modelValue']);

// Local state to control the dropdown's visibility
const isOpen = ref(false);

// This ref will hold a direct reference to the component's root <div>
const dropdownRef = ref(null);

// --- LIFECYCLE HOOKS FOR "CLICK OUTSIDE" LOGIC ---

/**
 * This function is called on ANY click on the page.
 * It checks if the click happened outside the component's boundaries.
 * @param {Event} event - The DOM click event.
 */
const handleClickOutside = (event) => {
  // If the ref is set and the clicked element is NOT inside the component, close the dropdown.
  if (dropdownRef.value && !dropdownRef.value.contains(event.target)) {
    isOpen.value = false;
  }
};

// When the component is added to the page, start listening for global clicks.
onMounted(() => {
  document.addEventListener('click', handleClickOutside);
});

// IMPORTANT: When the component is removed from the page, stop listening to prevent memory leaks.
onUnmounted(() => {
  document.removeEventListener('click', handleClickOutside);
});

const sizeClasses = computed(() => {
  switch (props.size) {
    case 'sm':
      return 'pl-3 pr-8 py-1.5 text-xs';  // Smaller padding and text
    case 'lg':
      return 'pl-4 pr-10 py-3 text-base'; // Larger padding and text
    case 'md':
    default:
      return 'pl-3 pr-8 py-3 text-sm'; // The original, default size
  }
});

/**
 * Finds the label corresponding to the currently selected value.
 * This is a computed property, so it will automatically update.
 */
const selectedLabel = computed(() => {
  // Flatten the options to make searching easy, whether they are grouped or not
  const flatOptions = props.options.flatMap(opt => opt.options || opt);
  const selected = flatOptions.find(opt => opt.value === props.modelValue);
  return selected ? selected.label : props.placeholder;
});


/**
 * Handles the click on an option.
 * @param {*} value - The value of the selected option.
 */
function selectOption(value) {
  emit('update:modelValue', value); // Send the new value back to the parent
  isOpen.value = false; // Close the dropdown
}
</script>