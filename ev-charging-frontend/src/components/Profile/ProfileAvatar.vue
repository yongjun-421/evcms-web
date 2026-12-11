<template>
  <div class="relative flex-shrink-0">
    <!-- Display the current avatar or a placeholder background -->
    <img class="h-48 w-48 rounded-full object-cover bg-gray-200" :src="imageUrl" alt="User avatar">

    <!-- Edit Icon Overlay -->
    <div
      class="absolute bottom-0 right-0 h-12 w-12 rounded-full bg-green-500 text-white flex items-center justify-center border-2 border-white"
      title="Change avatar">
      <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"
        class="h-4 w-4">
        <path stroke-linecap="round" stroke-linejoin="round"
          d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L6.832 19.82a4.5 4.5 0 0 1-1.897 1.13l-2.685.8.8-2.685a4.5 4.5 0 0 1 1.13-1.897L16.863 4.487Zm0 0L19.5 7.125" />
      </svg>
    </div>

    <!-- Hidden File Input -->
    <input type="file" @change="handleFileChange" class="absolute inset-0 h-full w-full opacity-0 cursor-pointer z-10"
      accept="image/png, image/jpeg" title=" ">
  </div>
</template>

<script setup>
import imageCompression from 'browser-image-compression';
import { useNotificationStore } from '@/stores/notification';

// Defines the props received from the parent component.
const props = defineProps({
  imageUrl: {
    type: String,
    required: true,
  }
});

// Defines the events that this component can emit to the parent.
const emit = defineEmits(['file-ready']);

const notificationStore = useNotificationStore();

/**
 * Handles the file selection event.
 * Compresses the image and emits the processed file to the parent.
 * 
 * @param {Event} event - The DOM event triggered by the file input.
 */
const handleFileChange = async (event) => {
  const file = event.target.files[0];

  if (!file) {
    return;
  }

  // Configuration options for the image compression library.
  const options = {
    maxSizeMB: 1,          // Limit file size to 1MB
    maxWidthOrHeight: 500, // Resize to fit within 500x500px
    useWebWorker: true,    // Use a background thread for performance
    fileType: 'image/jpeg', // Convert to JPEG
    initialQuality: 0.8,   // Set JPEG quality
  };

  try {
    notificationStore.showNotification('Processing image...', 'info');

    // Perform the image compression.
    const compressedFile = await imageCompression(file, options);

    // Emit the custom event 'file-ready' with the compressed file object.
    // The parent component will listen for this event and handle the upload.
    emit('file-ready', compressedFile);

  } catch (error) {
    console.error('Image compression failed:', error);
    notificationStore.showNotification('Could not process the image. Please try another one.', 'error');
  } finally {
    // Reset the input value to allow selecting the same file again if needed.
    if (event.target) {
      event.target.value = '';
    }
  }
};
</script>