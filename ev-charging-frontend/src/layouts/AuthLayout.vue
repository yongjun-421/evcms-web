<template>
  <!-- This is the layout for all authentication pages -->
  <div class="flex min-h-screen flex-col bg-gray-100">
    <!-- Header -->
    <header class="absolute top-0 left-0 w-full p-6 sm:p-8">
      <div class="flex items-center gap-x-2">
   
        <h1 class="hidden sm:block text-3xl font-bold text-gray-800">
          EV Charger Management System
        </h1>

        <svg width="48" height="48" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg">
          <path
            d="M10 36H6C4.93913 36 3.92172 35.5786 3.17157 34.8284C2.42143 34.0783 2 33.0609 2 32V16C2 14.9391 2.42143 13.9217 3.17157 13.1716C3.92172 12.4214 4.93913 12 6 12H12.38M30 12H34C35.0609 12 36.0783 12.4214 36.8284 13.1716C37.5786 13.9217 38 14.9391 38 16V32C38 33.0609 37.5786 34.0783 36.8284 34.8284C36.0783 35.5786 35.0609 36 34 36H27.62M46 26V22M22 12L14 24H26L18 36"
            stroke="#22C55E" stroke-width="4" stroke-linecap="round" stroke-linejoin="round" />
        </svg>
      </div>
    </header>


    <main class="flex flex-1 items-center justify-center p-4"> 
      <router-view />
    </main>
  </div>
</template>