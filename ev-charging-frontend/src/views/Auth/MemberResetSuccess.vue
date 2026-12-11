<template>
  <div class="min-h-screen flex flex-col justify-center py-12 sm:px-6 lg:px-8 px-4">
    <div class="sm:mx-auto sm:w-full sm:max-w-md">
      <div class="py-8 px-4 shadow sm:rounded-lg sm:px-10 text-center bg-white">

        <!-- Success Icon -->
        <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-green-100">
          <svg class="h-6 w-6 text-green-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
            stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
          </svg>
        </div>

        <h2 class="mt-6 text-2xl font-extrabold text-gray-900">
          Password Reset Successful!
        </h2>

        <p class="mt-2 text-sm text-gray-600">
          You have successfully updated your password. You can now log in to our mobile app with your new credentials.
        </p>

      </div>
    </div>
  </div>
</template>

<script setup>
// No logic needed
</script>