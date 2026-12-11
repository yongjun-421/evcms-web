<template>
  <div>
    <!-- Header (with Discard button) -->
    <header class="flex justify-between items-center mb-8 border-b border-gray-300 pb-5">
      <h1 class="text-3xl font-bold text-gray-900">
        My Profile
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
      <!-- Use a form tag for semantic correctness -->
      <form class="space-y-8">

        <!-- Top Section: Avatar + Form Fields -->
        <div class="flex items-start space-x-10">

          <!-- Column 1: Avatar -->
          <ProfileAvatar :image-url="formData.avatar_url" @file-ready="handleAvatarUpload" />

          <!-- Column 2: Form Fields -->
          <div class="flex-grow space-y-6">

            <!-- Admin ID (Read-only) -->
            <div class="space-y-2">
              <label for="admin-id" class="block text-sm font-semibold text-gray-800">Admin ID</label>
              <input id="admin-id" type="text" v-model="formData.id" readonly
                class="mt-1 block w-full rounded-md border-gray-300 bg-gray-100 py-3 px-4 shadow-sm sm:text-sm cursor-not-allowed focus:outline-none">
            </div>

            <!-- Username -->
            <div>
              <label for="username" class="block text-sm font-semibold text-gray-800">Username</label>
              <div class="mt-1 flex items-center space-x-3">
                <input id="username" type="text" v-model="formData.full_name" required
                  class="block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm">
                <!-- New Save Button -->
                <button @click="handleSave" type="button"
                  class="flex-shrink-0 px-6 py-2.5 rounded-md text-white text-sm font-medium" :class="{
                    'bg-green-500 hover:bg-green-600': isUsernameDirty,
                    'bg-gray-400 cursor-not-allowed': !isUsernameDirty
                  }" :disabled="!isUsernameDirty">
                  Save
                </button>
              </div>
            </div>

            <!-- Email (with verification) -->
            <div>
              <label for="email" class="block text-sm font-semibold text-gray-800">Email</label>
              <div class="mt-1 flex items-center space-x-3">
                <input id="email" type="email" v-model="formData.email" required
                  class="block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm"
                  :disabled="showPendingMessage" :class="{ 'bg-gray-100 cursor-not-allowed': showPendingMessage }">

                <!-- Show Verify button if the email has been changed -->
                <button v-if="showVerifyButton" @click="handleSendVerification" type="button"
                  class="flex-shrink-0 w-[100px] flex justify-center px-4 py-2.5 rounded-md text-white text-sm font-medium"
                  :class="{
                    'bg-green-500 hover:bg-green-600': !isSendingVerification,
                    'bg-green-600 cursor-not-allowed': isSendingVerification
                  }" :disabled="isSendingVerification">
              
                  <span v-if="!isSendingVerification">Verify</span>
        
                  <svg v-else class="animate-spin h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none"
                    viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor"
                      d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                    </path>
                  </svg>
                </button>

                <!-- Show Verified badge -->
                <div v-if="showVerifiedBadge" class="flex-shrink-0 flex items-center text-green-600">
                  <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="w-6 h-6 mr-1">
                    <path fill-rule="evenodd"
                      d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.857-9.809a.75.75 0 0 0-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 1 0-1.06 1.061l2.5 2.5a.75.75 0 0 0 1.137-.089l4-5.5Z"
                      clip-rule="evenodd" />
                  </svg>
                  <span class="text-sm font-medium">Verified</span>
                </div>

                <!-- Show Pending message -->
                <div v-if="showPendingMessage" class="flex-shrink-0 flex items-center text-yellow-600">
                  <span class="text-sm font-medium">Pending Verification...</span>
                </div>
              </div>
            </div>



            <!-- Password -->
            <div class="space-y-2">
              <label for="password" class="block text-sm font-semibold text-gray-800">Password</label>
              <div class="mt-1 flex items-center space-x-3">
                <input id="password" type="password" value="••••••••" readonly
                  class="block w-full rounded-md border-gray-300 bg-gray-100 py-3 px-4 shadow-sm sm:text-sm  cursor-not-allowed focus:outline-none">
                <router-link :to="{ name: 'admin-change-password' }"
                  class="flex-shrink-0 px-4 py-2.5 rounded-md bg-green-500 text-white text-sm hover:bg-green-600">Change</router-link>
              </div>
            </div>

            <!-- Role Read Only-->
            <div class="space-y-2">
              <label for="role" class="block text-sm font-semibold text-gray-800">Role</label>
              <input id="role" type="text" :value="formatRole(formData.role)" readonly
                class="mt-1 block w-full rounded-md border-gray-300 bg-gray-100 py-3 px-4 shadow-sm sm:text-sm cursor-not-allowed focus:outline-none">
            </div>

          </div>
        </div>
      </form>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue';
import { useRouter } from 'vue-router';
import ProfileAvatar from '@/components/Profile/ProfileAvatar.vue';
import { useProfileStore } from '@/stores/profile';
import { useNotificationStore } from '@/stores/notification';

// =================================================================================
// Store and Router Initialization
// =================================================================================
// Get instance of the stores
const profileStore = useProfileStore();
const notificationStore = useNotificationStore();
const router = useRouter();

// --- Helper: Format Role ---
const formatRole = (role) => {
  if (!role) return '';

  const roleMap = {
    'root': 'Root',
    'super_admin': 'Super Admin',
    'wl_admin': 'White Labelling Admin'
  };

  return roleMap[role] || role;
};


// =================================================================================
// Component State
// =================================================================================
const formData = ref({
  id: '',
  full_name: '',
  email: '',
  role: '',
  avatar_url: ''
});

const originalFullName = ref('');
const originalEmail = ref('');
const showPendingMessage = ref(false);
const isSendingVerification = ref(false);

// =================================================================================
// Computed Properties
// =================================================================================

const isUsernameDirty = computed(() => formData.value.full_name !== originalFullName.value);
const isEmailDirty = computed(() => formData.value.email !== originalEmail.value);
const showVerifyButton = computed(() => isEmailDirty.value && !showPendingMessage.value);
const showVerifiedBadge = computed(() => !isEmailDirty.value && !showPendingMessage.value);

// =================================================================================
// Watchers
// =================================================================================
// This function runs automatically whenever profileStore.profile is first loaded or updated.
watch(() => profileStore.profile, (newProfile) => {
  if (newProfile) {
    // Update local formData and original values with the new data from the store.
    formData.value = { ...newProfile };
    originalFullName.value = newProfile.full_name;
    originalEmail.value = newProfile.email;
  }
}, { immediate: true });

// =================================================================================
// Lifecycle Hooks
// =================================================================================
// The onMounted hook is called after the component has been mounted to the DOM.
// It's the ideal place to fetch initial data.
onMounted(async () => {
  try {
    await profileStore.fetchProfile();
  } catch (error) {
    const errorMessage = error.response?.data?.message || 'Failed to load profile data. Please try again later.';
    notificationStore.showNotification(errorMessage, 'error');
  }
});


// =================================================================================
// Methods
// =================================================================================
// Navigates the user to the previous page.
const handleDiscard = () => {
  router.back();
};

/**
 * Handles the avatar upload logic specifically for the logged-in user profile.
 * It creates a FormData object and calls the profile store action.
 * 
 * @param {File} file - The compressed image file emitted by ProfileAvatar.
 */
const handleAvatarUpload = async (file) => {
  // 1. Create a new FormData instance to send binary file data.
  const formDataPayload = new FormData();
  formDataPayload.append('avatar', file);

  try {
    // 2. Call the store action to upload the avatar to the backend.
    await profileStore.updateAvatar(formDataPayload);
  } catch (error) {
    console.error('Avatar upload error:', error);
  }
};

const handleSave = async () => {
  try {
    // Call the store action pass the full name to update
    await profileStore.updateDetails({ full_name: formData.value.full_name });

    notificationStore.showNotification('Username updated successfully!', 'success');

  } catch (error) {
    const errorMessage = error.response?.data?.message || 'Failed to update username.';
    notificationStore.showNotification(errorMessage, 'error');
  }
};

const handleSendVerification = async () => {
  isSendingVerification.value = true;
  try {
    const successMessage = await profileStore.requestEmailChange({ new_email: formData.value.email });
    notificationStore.showNotification(successMessage, 'success');

    // Show Pending 
    showPendingMessage.value = true;

  } catch (error) {
    const errorMessage = error.response?.data?.errors?.new_email?.[0] || error.response?.data?.message || 'Failed to send verification email.';
    notificationStore.showNotification(errorMessage, 'error');
  } finally {
    isSendingVerification.value = false;
  }
};
</script>