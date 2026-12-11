<script setup>
import { ref, onMounted } from 'vue';
import api from '@/services/api';
import UserList from '@/components/User/UserList.vue'; 

const users = ref([]);
const isLoading = ref(true);
const error = ref(null);

// This data-fetching logic remains in the view
onMounted(async () => {
  try {
    const response = await api.get('/users');
    users.value = response.data;
  } catch (err) {
    error.value = 'Failed to fetch users.';
    console.error(err);
  } finally {
    isLoading.value = false;
  }
});
</script>

<template>
  <div class="p-8">
    <h1 class="text-3xl font-bold mb-6 text-gray-800">User Management</h1>

    <!-- Conditional rendering for loading and error states -->
    <div v-if="isLoading" class="text-center">
      <p>Loading users...</p>
    </div>

    <div v-else-if="error" class="text-center text-red-500">
      <p>{{ error }}</p>
    </div>

    <!-- 2. Use the component and pass the 'users' data as a prop -->
    <UserList v-else :users="users" />
  </div>
</template>