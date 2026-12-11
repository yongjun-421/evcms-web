<template>
  <Transition name="modal">
    <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center" style="background-color: rgba(0, 0, 0, 0.15);" @click="handleCancel">
      <!-- Modal Card -->
      
      <div class="relative bg-white rounded-lg shadow-xl max-w-md w-full mx-4 p-6" @click.stop>
        <!-- Icon -->
        <div class="flex justify-center mb-4">
          <div 
            :class="[
              'w-16 h-16 rounded-full flex items-center justify-center',
              type === 'warning' ? 'bg-yellow-100' : 'bg-red-100'
            ]"
          >
            <svg 
              v-if="type === 'warning'"
              class="w-8 h-8 text-yellow-600" 
              fill="currentColor" 
              viewBox="0 0 20 20"
            >
              <path 
                fill-rule="evenodd" 
                d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" 
                clip-rule="evenodd"
              />
            </svg>
            <svg 
              v-else
              class="w-8 h-8 text-red-600" 
              fill="currentColor" 
              viewBox="0 0 20 20"
            >
              <path 
                fill-rule="evenodd" 
                d="M9 2a1 1 0 00-.894.553L7.382 4H4a1 1 0 000 2v10a2 2 0 002 2h8a2 2 0 002-2V6a1 1 0 100-2h-3.382l-.724-1.447A1 1 0 0011 2H9zM7 8a1 1 0 012 0v6a1 1 0 11-2 0V8zm5-1a1 1 0 00-1 1v6a1 1 0 102 0V8a1 1 0 00-1-1z" 
                clip-rule="evenodd"
              />
            </svg>
          </div>
        </div>

        <!-- Title -->
        <h3 class="text-xl font-semibold text-gray-900 text-center mb-2">
          {{ title }}
        </h3>

        <!-- Message -->
        <p class="text-gray-600 text-center mb-2">
          {{ message }}
        </p>

        <!-- Sub-message -->
        <p v-if="subMessage" class="text-sm text-gray-500 text-center mb-6">
          {{ subMessage }}
        </p>

        <!-- Buttons -->
        <div class="flex justify-center space-x-3 mt-6">
          <button
            @click="handleCancel"
            class="px-6 py-2 text-sm font-medium text-gray-700 bg-gray-100 rounded-md hover:bg-gray-200 focus:outline-none focus:ring-2 focus:ring-gray-300 transition-colors min-w-[100px]"
          >
            {{ cancelText }}
          </button>
          <button
            @click="handleConfirm"
            :class="confirmButtonClass || [
              'px-6 py-2 text-sm font-medium text-white rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 transition-colors min-w-[100px]',
              type === 'warning' ? 'bg-yellow-500 hover:bg-yellow-600 focus:ring-yellow-500' : 'bg-red-500 hover:bg-red-600 focus:ring-red-500'
            ]"
          >
            {{ confirmText }}
          </button>
        </div>
      </div>
    </div>
  </Transition>
</template>

<script setup>
const props = defineProps({
  show: {
    type: Boolean,
    default: false
  },
  title: {
    type: String,
    default: 'Confirm Action'
  },
  message: {
    type: String,
    required: true
  },
  subMessage: {
    type: String,
    default: ''
  },
  confirmText: {
    type: String,
    default: 'Yes'
  },
  cancelText: {
    type: String,
    default: 'Cancel'
  },
  type: {
    type: String,
    default: 'warning', // 'warning' or 'danger'
    validator: (value) => ['warning', 'danger'].includes(value)
  },
  confirmButtonClass: {
    type: String,
    default: ''
  }
})

const emit = defineEmits(['confirm', 'cancel', 'close'])

const handleConfirm = () => {
  emit('confirm')
  emit('close')
}

const handleCancel = () => {
  emit('cancel')
  emit('close')
}

// Handle Escape key
const handleKeydown = (event) => {
  if (event.key === 'Escape' && props.show) {
    handleCancel()
  }
}

// Add event listener when component mounts
import { onMounted, onUnmounted } from 'vue'

onMounted(() => {
  document.addEventListener('keydown', handleKeydown)
})

onUnmounted(() => {
  document.removeEventListener('keydown', handleKeydown)
})
</script>

<style scoped>
.modal-enter-active,
.modal-leave-active {
  transition: opacity 0.3s ease;
}

.modal-enter-from,
.modal-leave-to {
  opacity: 0;
}

.modal-enter-active .relative,
.modal-leave-active .relative {
  transition: transform 0.3s ease;
}

.modal-enter-from .relative,
.modal-leave-to .relative {
  transform: scale(0.9);
}
</style>
