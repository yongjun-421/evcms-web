<template>
  <div>
    <!-- Header -->
    <header class="flex justify-between items-center mb-8 border-b border-gray-300 pb-5">
      <h1 class="text-3xl font-bold text-gray-900">
        Edit Admin
      </h1>
      <div>
        <button @click="handleDiscard"
          class="flex items-center justify-center px-4 py-2 rounded-md border border-transparent bg-red-500 text-sm font-medium text-white shadow-sm hover:bg-red-600 focus:outline-none">
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
            stroke="currentColor" class="h-4 w-4 mr-2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" />
          </svg>
          Discard
        </button>
      </div>
    </header>

    <!-- Main Content Card -->
    <div class="bg-white rounded-lg shadow-md p-8">

      <!-- Loading State -->
      <div v-if="isLoading" class="text-center p-8 text-gray-600">Loading admin details...</div>

      <form v-else @submit.prevent="handleSave" class="space-y-8">

        <div class="flex flex-col md:flex-row gap-10">

          <!-- Left Column: Avatar -->
          <div class="flex-shrink-0">
            <div class="mb-2 text-sm font-medium text-gray-700">Avatar</div>
            <ProfileAvatar :image-url="previewUrl || defaultAvatarUrl" @file-ready="handleAvatarSelected" />
          </div>

          <!-- Right Column: Form Fields -->
          <div class="flex-grow space-y-6">

            <!-- Admin ID (Read-only) -->
            <div class="space-y-2">
              <label class="block text-sm font-semibold text-gray-800">Admin ID</label>
              <input type="text" :value="formData.id" readonly
                class="mt-1 block w-full rounded-md border-gray-300 bg-gray-100 py-3 px-4 shadow-sm sm:text-sm cursor-not-allowed focus:outline-none">
            </div>

            <!-- Full Name (Renamed from Username) -->
            <div class="space-y-2">
              <label for="full_name" class="block text-sm font-semibold text-gray-800">Username</label>
              <input id="full_name" type="text" v-model="formData.full_name"
                class="mt-1 block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm"
                :class="{ 'border-red-500 focus:ring-red-500': formErrors.full_name.length > 0 }">
              <div v-if="formErrors.full_name.length" class="mt-1 text-sm text-red-600">
                <p v-for="error in formErrors.full_name" :key="error">{{ error }}</p>
              </div>
            </div>

            <!-- Email -->
            <div class="space-y-2">
              <label for="email" class="block text-sm font-semibold text-gray-800">Email</label>
              <input id="email" type="email" v-model="formData.email"
                class="mt-1 block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm"
                :class="{ 'border-red-500 focus:ring-red-500': formErrors.email.length > 0 }">
              <div v-if="formErrors.email.length" class="mt-1 text-sm text-red-600">
                <p v-for="error in formErrors.email" :key="error">{{ error }}</p>
              </div>
            </div>

            <!-- Password (Reset Only) -->
            <div class="space-y-2">
              <label class="block text-sm font-semibold text-gray-800">Password</label>
              <div class="flex items-center space-x-3">
                <input type="password" value="••••••••" readonly
                  class="block w-full rounded-md border-gray-300 bg-gray-100 py-3 px-4 shadow-sm sm:text-sm cursor-not-allowed focus:outline-none">
                <button type="button" @click="handleSendResetLink"
                  class="flex-shrink-0 bg-yellow-500 text-white px-4 py-2.5 rounded-md text-sm font-medium hover:bg-yellow-600 focus:outline-none">
                  Send Password Reset Link
                </button>
              </div>
            </div>

            <!-- Role -->
            <div class="space-y-2">
              <label class="block text-sm font-semibold text-gray-800">Role</label>
              <input type="text" :value="formatRole(formData.role)" readonly
                class="mt-1 block w-full rounded-md border-gray-300 bg-gray-100 py-3 px-4 shadow-sm sm:text-sm cursor-not-allowed focus:outline-none">
              <p class="text-xs text-gray-500">Role cannot be changed.</p>
            </div>

            <!-- Status -->
            <div class="space-y-2">
              <label class="block text-sm font-semibold text-gray-800">Status</label>
              <CustomDropdown v-model="formData.status" :options="statusOptions" width="w-full" />
            </div>

          </div>
        </div>

        <!-- Bottom Actions -->
        <div class="flex justify-center space-x-4 pt-4">
          <button type="submit" :disabled="isSubmitting"
            class="px-8 py-2 rounded-md border border-transparent bg-green-500 text-sm font-medium text-white shadow-sm hover:bg-green-600 focus:outline-none disabled:opacity-50">
            {{ isSubmitting ? 'Saving...' : 'Save Changes' }}
          </button>
          <button type="button" @click="handleReset"
            class="px-8 py-2 rounded-md border border-gray-300 bg-gray-200 text-sm font-medium text-gray-800 hover:bg-gray-300 focus:outline-none">
            Reset
          </button>
        </div>

      </form>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue';
import { useRouter, useRoute } from 'vue-router';
import { useUserManagementStore } from '@/stores/userManagement';
import { useNotificationStore } from '@/stores/notification';
import { useAuthStore } from '@/stores/auth';
import ProfileAvatar from '@/components/Profile/ProfileAvatar.vue';
import CustomDropdown from '@/components/Shared/CustomDropdown.vue';

// --- Dependencies ---
const router = useRouter();
const route = useRoute();
const userStore = useUserManagementStore();
const notificationStore = useNotificationStore();
const authStore = useAuthStore();

const props = defineProps({ id: String });

// --- Static Data ---
const statusOptions = [
  { value: 'active', label: 'Active' },
  { value: 'inactive', label: 'Inactive' },
];
const defaultAvatarUrl = 'https://ui-avatars.com/api/?name=Admin&background=random';

// --- State ---
const isLoading = ref(true);
const isSubmitting = ref(false);
const previewUrl = ref('');
const originalData = ref(null);

const formData = reactive({
  id: '',
  full_name: '',
  email: '',
  role: '',
  status: '',
  avatarFile: null,
});

const formErrors = ref({ full_name: [], email: [] });

// --- Helper: Format Role ---
const formatRole = (role) => {
  if (!role) return '';

  // Define specific mappings for your database roles
  const roleMap = {
    'root': 'Root',
    'super_admin': 'Super Admin',
    'wl_admin': 'White Labelling Admin' 
  };

  return roleMap[role] || role;
};

// --- Lifecycle ---
onMounted(async () => {
  // Security Check: Prevent editing self
  if (parseInt(props.id) === authStore.admin.id) {
    notificationStore.showNotification('Please use "My Profile" to edit your own details.', 'warning');
    router.push({ name: 'admin-profile' });
    return;
  }

  try {
    await userStore.fetchAdmin(props.id);
    const admin = userStore.admin;

    if (admin) {
      formData.id = admin.id;
      formData.full_name = admin.full_name;
      formData.email = admin.email;
      formData.role = formatRole(admin.role);
      formData.status = admin.status;
      previewUrl.value = admin.avatar_url;

      originalData.value = JSON.parse(JSON.stringify(formData));
    }
  } catch (error) {
    console.error(error);
    router.push({ name: 'admin-user', query: { tab: 'Admin' } });
  } finally {
    isLoading.value = false;
  }
});

// --- Methods ---

const handleAvatarSelected = (file) => {
  formData.avatarFile = file;
  previewUrl.value = URL.createObjectURL(file);
};

const validateForm = () => {
  formErrors.value = { full_name: [], email: [] };
  let isValid = true;

  if (!formData.full_name.trim()) {
    formErrors.value.full_name.push('Full Name is required.');
    isValid = false;
  }
  if (!formData.email.trim()) {
    formErrors.value.email.push('Email is required.');
    isValid = false;
  }

  return isValid;
};

const handleSave = async () => {
  if (!validateForm()) {
    notificationStore.showNotification('Please fix validation errors.', 'error');
    return;
  }

  isSubmitting.value = true;

  try {
    const payload = new FormData();
    payload.append('full_name', formData.full_name);
    payload.append('email', formData.email);
    payload.append('status', formData.status);

    if (formData.avatarFile) {
      payload.append('avatar', formData.avatarFile);
    }

    await userStore.updateAdmin(props.id, payload);

    router.push({ name: 'admin-user', query: { tab: 'Admin' } });

  } catch (error) {
    if (error.response?.status === 422) {
      formErrors.value = { ...formErrors.value, ...error.response.data.errors };
      notificationStore.showNotification('Validation failed.', 'error');
    } else {
      notificationStore.showNotification('Failed to update admin.', 'error');
    }
  } finally {
    isSubmitting.value = false;
  }
};

const handleSendResetLink = async () => {
  if (confirm('Are you sure you want to send a password reset link to this admin?')) {
    await userStore.forceResetPassword(props.id);
  }
};

const handleReset = () => {
  if (originalData.value) {
    const backup = originalData.value;
    formData.full_name = backup.full_name;
    formData.email = backup.email;
    formData.status = backup.status;
    formData.avatarFile = null;
    notificationStore.showNotification('Form reset to original values.', 'info');
  }
};

const handleDiscard = () => {
  router.back();
};
</script>