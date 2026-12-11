<template>
  <div>
    <label class="block text-sm font-semibold text-gray-800">{{ label }}</label>
    <input type="text" :value="value || '-'" readonly
      class="mt-1 block w-full rounded-md border-gray-300 bg-gray-100 py-3 px-4 shadow-sm sm:text-sm cursor-not-allowed focus:outline-none">
  </div>
</template>
<script setup>
defineProps({
  label: String,
  value: [String, Number],
});
</script>