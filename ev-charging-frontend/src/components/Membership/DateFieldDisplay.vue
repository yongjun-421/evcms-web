<template>
  <div>
    <label class="block text-sm font-semibold text-gray-800">{{ label }}</label>
    <div class="relative mt-1">
      <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"
          class="w-5 h-5 text-gray-400">
          <path stroke-linecap="round" stroke-linejoin="round"
            d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0h18M-4.5 12h18" />
        </svg>
      </div>
      <input type="text" :value="value || '-'" readonly
        class="block w-full rounded-md border-gray-300 bg-gray-100 py-3 pl-10 pr-4 shadow-sm sm:text-sm cursor-not-allowed focus:outline-none">
    </div>
  </div>
</template>
<script setup>
defineProps({
  label: String,
  value: String,
});
</script>