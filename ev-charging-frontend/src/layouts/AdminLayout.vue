<template>
  <div class="min-h-screen bg-gray-50">

    <!-- MOBILE HEADER (Visible only on small screens) -->
    <div class="sticky top-0 z-20 flex h-16 items-center justify-between bg-white px-4 shadow-sm md:hidden">
      <div class="flex items-center">
        <button @click="isMobileOpen = true" class="mr-4 text-gray-500 hover:text-gray-700 focus:outline-none">
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
            stroke="currentColor" class="h-6 w-6">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
          </svg>
        </button>
        <span class="text-lg font-bold text-gray-800">EV Admin</span>
      </div>
    </div>

    <!-- SIDEBAR COMPONENT -->
    <AdminSidebar :is-mobile-open="isMobileOpen" @close-mobile="isMobileOpen = false"
      @toggle-expand="handleSidebarExpand" />

    <!-- MAIN CONTENT -->
    <!-- 
      Dynamic Padding Logic:
      - Mobile (default): pl-0 (Sidebar is off-canvas)
      - Desktop (md): pl-20 (Collapsed) OR pl-64 (Expanded)
    -->
    <main class="transition-all duration-300 ease-in-out" :class="[
      isDesktopExpanded ? 'md:pl-64' : 'md:pl-20'
    ]">
      <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <router-view />
      </div>
    </main>

  </div>
</template>

<script setup>
import { ref } from 'vue';
import AdminSidebar from '@/components/shared/AdminSidebar.vue';

const isMobileOpen = ref(false);
const isDesktopExpanded = ref(false); // Defaults to false (collapsed)

const handleSidebarExpand = (expanded) => {
  isDesktopExpanded.value = expanded;
};
</script>