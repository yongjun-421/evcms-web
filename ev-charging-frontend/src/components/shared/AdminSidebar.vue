<template>
  <div>
    <!-- Mobile Overlay (Backdrop) -->
    <div v-if="isMobileOpen" @click="$emit('close-mobile')"
      class="fixed inset-0 z-30 bg-gray-900 bg-opacity-50 transition-opacity md:hidden"></div>

    <!-- Main Sidebar -->
    <aside
      class="fixed top-0 left-0 z-40 h-screen bg-white shadow-xl transition-transform duration-300 ease-in-out md:translate-x-0"
      :class="[
        isExpanded ? 'w-64' : 'w-20',
        isMobileOpen ? 'translate-x-0' : '-translate-x-full'
      ]">
      <div class="flex h-full flex-col justify-between overflow-hidden">

        <!-- TOP: Logo & Toggle -->
        <div class="flex h-16 items-center flex-shrink-0 border-b border-gray-100"
          :class="isExpanded ? 'justify-between px-6' : 'justify-center'">

          <div class="flex items-center overflow-hidden whitespace-nowrap transition-all duration-300"
            :class="isExpanded ? 'w-auto opacity-100' : 'w-0 opacity-0'">
            <svg class="h-8 w-auto flex-shrink-0 text-green-500" viewBox="0 0 48 48" fill="none"
              xmlns="http://www.w3.org/2000/svg">
              <path
                d="M10 36H6C4.93913 36 3.92172 35.5786 3.17157 34.8284C2.42143 34.0783 2 33.0609 2 32V16C2 14.9391 2.42143 13.9217 3.17157 13.1716C3.92172 12.4214 4.93913 12 6 12H12.38M30 12H34C35.0609 12 36.0783 12.4214 36.8284 13.1716C37.5786 13.9217 38 14.9391 38 16V32C38 33.0609 37.5786 34.0783 36.8284 34.8284C36.0783 35.5786 35.0609 36 34 36H27.62M46 26V22M22 12L14 24H26L18 36"
                stroke="#22C55E" stroke-width="4" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
            <span class="ml-2 font-bold text-lg text-gray-800">EV Charger</span>
          </div>

          <!-- Desktop Collapse Button -->
          <button @click="toggleSidebar" class="hidden md:block p-2 rounded-full hover:bg-gray-100 focus:outline-none">
            <svg v-if="isExpanded" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
              stroke="currentColor" class="w-6 h-6">
              <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" />
            </svg>
            <svg v-else xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
              stroke="currentColor" class="w-6 h-6">
              <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
            </svg>
          </button>

          <!-- Mobile Close Button -->
          <button @click="$emit('close-mobile')" class="md:hidden p-2 text-gray-500 hover:bg-gray-100 rounded-md">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
              stroke="currentColor" class="w-6 h-6">
              <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
          </button>
        </div>

        <!-- MIDDLE: Navigation Links -->
        <div class="flex-1 overflow-y-auto py-4 custom-scrollbar">
          <nav>
            <ul>
              <li v-for="item in navItems" :key="item.name" class="px-3">
                <router-link :to="{ name: item.routeName }" custom v-slot="{ isActive, href, navigate }">

                  <a :href="href" @click="navigate"
                    class="flex items-center my-1 rounded-lg px-3 py-2 transition-colors duration-200" :class="{
                      'bg-green-500 text-white hover:bg-green-600 hover:text-white': isActive,
                      'text-gray-700 hover:bg-green-100 hover:text-green-800': !isActive,
                      'justify-center': !isExpanded
                    }">

                    <!-- Icon -->
                    <component :is="item.icon" class="h-6 w-6 flex-shrink-0" />

                    <!-- Text -->
                    <span v-if="isExpanded" class="ml-4 font-medium whitespace-nowrap overflow-hidden transition-all">
                      {{ item.name }}
                    </span>
                  </a>
                </router-link>
              </li>
            </ul>
          </nav>
        </div>

        <!-- BOTTOM: User Profile -->
        <div class="flex-shrink-0 p-3 bg-white border-t border-gray-100">
          <div class="flex items-center justify-between">
            <!-- Profile Link -->
            <router-link :to="{ name: 'admin-profile' }" custom v-slot="{ href, navigate }">
              <a :href="href" @click="navigate"
                class="flex items-center rounded-lg p-2 flex-1 min-w-0 hover:bg-gray-50 transition-colors"
                title="View Profile">
                <img :src="currentUser.avatar_url" alt="User avatar"
                  class="h-8 w-8 rounded-full object-cover bg-gray-200 flex-shrink-0">

                <div v-if="isExpanded" class="ml-3 overflow-hidden">
                  <p class="font-semibold text-sm truncate text-gray-700">
                    {{ currentUser.full_name }}
                  </p>
                  <p class="text-xs text-gray-400 truncate">
                    View Profile
                  </p>
                </div>
              </a>
            </router-link>

            <button v-if="isExpanded" @click="handleLogout"
              class="ml-2 p-2 rounded-full text-gray-500 hover:bg-red-100 hover:text-red-600 focus:outline-none transition-colors"
              title="Logout">
              <IconLogout class="h-6 w-6" />
            </button>
          </div>
        </div>
      </div>
    </aside>
  </div>
</template>

<script setup>
import { ref, computed, watch } from 'vue';
import { useRoute } from 'vue-router';
import { useAuthStore } from '@/stores/auth';

// Import Icons
import IconDashboard from '@/components/icons/IconDashboard.vue';
import IconReservation from '@/components/icons/IconReservation.vue';
import IconUser from '@/components/icons/IconUser.vue';
import IconMembership from '@/components/icons/IconMembership.vue';
import IconPromotion from '@/components/icons/IconPromotion.vue';
import IconStation from '@/components/icons/IconStation.vue';
import IconNotification from '@/components/icons/IconNotification.vue';
import IconReport from '@/components/icons/IconReport.vue';
import IconAudit from '@/components/icons/IconAudit.vue';
import IconChat from '@/components/icons/IconChat.vue';
import IconVehicle from '@/components/icons/IconVehicle.vue';
import IconLogout from '@/components/icons/IconLogout.vue';

const props = defineProps({
  isMobileOpen: { type: Boolean, default: false }
});

const emit = defineEmits(['toggle-expand', 'close-mobile']);

const authStore = useAuthStore();
const route = useRoute();

const currentUser = computed(() => {
  return authStore.admin || { full_name: 'Guest', avatar_url: '' };
});

const isExpanded = ref(false);

// This watcher runs whenever the route changes (user clicked a link).
watch(() => route.path, () => {
  // 1. Always close mobile menu on navigation
  emit('close-mobile');

  // 2. Auto-collapse desktop menu on navigation
  if (isExpanded.value) {
    isExpanded.value = false;
    emit('toggle-expand', false); // Notify layout to adjust padding
  }
});

const toggleSidebar = () => {
  isExpanded.value = !isExpanded.value;
  emit('toggle-expand', isExpanded.value);
};

const handleLogout = () => {
  authStore.handleLogout();
};

const navItems = computed(() => {
  const allNavItems = [
    { name: 'Dashboard', routeName: 'admin-dashboard', icon: IconDashboard },
    { name: 'Reservation', routeName: 'admin-reservation', icon: IconReservation },
    { name: 'User', routeName: 'admin-user', icon: IconUser },
    { name: 'Membership', routeName: 'admin-membership', icon: IconMembership, meta: { roles: ['root', 'super_admin'] } },
    { name: 'Promotion', routeName: 'admin-promotion', icon: IconPromotion, meta: { roles: ['root', 'super_admin'] } },
    { name: 'Station', routeName: 'admin-station', icon: IconStation },
    { name: 'Vehicle', routeName: 'admin-vehicle-management', icon: IconVehicle, meta: { roles: ['root', 'super_admin'] } },
    { name: 'Notification', routeName: 'admin-notification', icon: IconNotification },
    // Restrict Report & Analysis page to root admins only (hide from super admin and white label)
    { name: 'Report', routeName: 'admin-report', icon: IconReport, meta: { roles: ['root'] } },
    { name: 'Audit Log', routeName: 'admin-audit-log', icon: IconAudit, meta: { roles: ['root', 'super_admin'] } },
    { name: 'Live Chat', routeName: 'admin-chat', icon: IconChat, meta: { roles: ['root', 'super_admin'] } },
  ];

  return allNavItems.filter(item => {
    if (!item.meta?.roles || !authStore.admin) return true;
    return item.meta.roles.includes(authStore.admin.role);
  });
});
</script>

<style scoped>
.custom-scrollbar::-webkit-scrollbar {
  width: 4px;
}

.custom-scrollbar::-webkit-scrollbar-track {
  background: transparent;
}

.custom-scrollbar::-webkit-scrollbar-thumb {
  background-color: #e5e7eb;
  border-radius: 20px;
}
</style>