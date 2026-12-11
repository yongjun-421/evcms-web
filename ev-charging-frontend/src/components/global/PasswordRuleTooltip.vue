<template>
  <div class="relative inline-flex items-center group">
    <!-- The '?' Icon -->
    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"
      class="w-4 h-4 text-gray-400 cursor-pointer hover:text-gray-600">
      <path stroke-linecap="round" stroke-linejoin="round"
        d="M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.45 1.827v.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 5.25h.008v.008H12v-.008Z" />
    </svg>

    <!-- The Tooltip Popover -->
    <!-- The tooltip popover, hidden by default. -->
    <div
      class="absolute bottom-full left-1/2 z-20 mb-2 w-64 -translate-x-1/2 rounded-lg bg-gray-800 text-white text-sm shadow-lg opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-300">
      <div class="p-3">
        <h3 class="font-bold border-b border-gray-600 pb-1 mb-2">Password must contain:</h3>
        <ul class="list-disc list-inside space-y-1">
          <li>At least 8 characters</li>
          <li>An uppercase letter (A-Z)</li>
          <li>A lowercase letter (a-z)</li>
          <li>A number (0-9)</li>
          <li>A special symbol (e.g., !@#$)</li>
        </ul>
      </div>
      <!-- Little triangle at the bottom -->
      <div
        class="absolute left-1/2 top-full -translate-x-1/2 w-0 h-0 border-x-8 border-x-transparent border-t-8 border-t-gray-800">
      </div>
    </div>
  </div>
</template>
<script setup>
</script>