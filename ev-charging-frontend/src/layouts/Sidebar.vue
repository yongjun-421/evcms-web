<script setup>
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import { 
  IconDashboard, 
  IconStations, 
  IconUsers, 
  IconSettings 
} from '@/components/icons';

const router = useRouter();
const activeSection = ref('stations');
const isExpanded = ref(false);

const navigationItems = [
  { id: 'dashboard', label: 'Dashboard', icon: IconDashboard },
  { id: 'stations', label: 'Stations', icon: IconStations },
  { id: 'users', label: 'Users', icon: IconUsers },
  { id: 'settings', label: 'Settings', icon: IconSettings }
];

const handleNavigation = (section) => {
  activeSection.value = section;
  if (section === 'stations') {
    router.push('/stations');
  } else if (section === 'users') {
    router.push('/users');
  } else if (section === 'dashboard') {
    router.push('/');
  }
};

const toggleSidebar = () => {
  isExpanded.value = !isExpanded.value;
};
</script>

<template>
  <div 
    :class="[
      'bg-gray-100 flex flex-col transition-all duration-300 ease-in-out',
      isExpanded ? 'w-64' : 'w-16'
    ]"
  >
    <!-- Header with Logo and Toggle -->
    <div class="flex items-center justify-between p-4 border-b border-gray-200">
      <div class="flex items-center gap-3">
        <div class="w-8 h-8 rounded flex items-center justify-center flex-shrink-0">
            <svg
          width="48"
          height="48"
          viewBox="0 0 48 48"
          fill="none"
          xmlns="http://www.w3.org/2000/svg"
        >
          <path
            d="M10 36H6C4.93913 36 3.92172 35.5786 3.17157 34.8284C2.42143 34.0783 2 33.0609 2 32V16C2 14.9391 2.42143 13.9217 3.17157 13.1716C3.92172 12.4214 4.93913 12 6 12H12.38M30 12H34C35.0609 12 36.0783 12.4214 36.8284 13.1716C37.5786 13.9217 38 14.9391 38 16V32C38 33.0609 37.5786 34.0783 36.8284 34.8284C36.0783 35.5786 35.0609 36 34 36H27.62M46 26V22M22 12L14 24H26L18 36"
            stroke="#22C55E"
            stroke-width="4"
            stroke-linecap="round"
            stroke-linejoin="round"
          />
        </svg>
        </div>
        <span v-if="isExpanded" class="text-lg font-bold text-gray-900">Title</span>
      </div>
      
      <!-- Toggle Button -->
      <button 
        @click="toggleSidebar"
        class="text-green-500 hover:text-green-600 transition-colors"
      >
        <svg 
          :class="[
            'w-4 h-4 transition-transform duration-300',
            isExpanded ? '' : 'rotate-180'
          ]"
          fill="none" 
          stroke="currentColor" 
          viewBox="0 0 24 24"
        >
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
        </svg>
      </button>
    </div>
    
    <!-- nav items -->
    <div class="flex-1 py-4">
      <div class="space-y-2">
        <button
          v-for="item in navigationItems"
          :key="item.id"
          @click="handleNavigation(item.id)"
          :class="[
            'w-full flex items-center gap-3 px-4 py-3 transition-colors',
            activeSection === item.id 
              ? 'bg-green-500 text-white' 
              : 'text-gray-600 hover:text-gray-900 hover:bg-gray-200'
          ]"
        >
          <component 
            :is="item.icon" 
            class="w-5 h-5 flex-shrink-0" 
          />
          <span v-if="isExpanded" class="text-sm font-medium">{{ item.label }}</span>
        </button>
      </div>
    </div>
    
    <!-- user profile section -->
    <div class="border-t border-gray-200 p-4">
      <div class="flex items-center gap-3">
        <div class="w-8 h-8 bg-gray-300 rounded-full flex items-center justify-center flex-shrink-0">
          <svg class="w-4 h-4 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
          </svg>
        </div>
        <div v-if="isExpanded" class="flex-1 min-w-0">
          <div class="text-sm font-medium text-gray-900">Evano</div>
          <div class="text-xs text-gray-500">Super Admin</div>
        </div>
        <button v-if="isExpanded" class="text-green-500 hover:text-green-600">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
          </svg>
        </button>
      </div>
    </div>
  </div>
</template> 