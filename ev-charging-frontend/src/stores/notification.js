import { defineStore } from 'pinia'
import { ref } from 'vue'

export const useNotificationStore = defineStore('notification', () => {
  // --- STATE ---
  // The message to display (e.g., "Login successful!")
  const message = ref('')
  // The type of notification ('success', 'error', 'info')
  const type = ref('success')
  // Whether the notification is currently visible
  const show = ref(false)
  // To keep track of the timeout, so we can reset it
  let timeoutId = null

  // --- ACTIONS ---
  function showNotification(newMessage, newType = 'success') {
    // If a notification is already showing, clear its timeout
    if (timeoutId) {
      clearTimeout(timeoutId)
    }

    message.value = newMessage
    type.value = newType
    show.value = true

    // Set a timeout to hide the notification after 3 seconds (3000 milliseconds)
    timeoutId = setTimeout(() => {
      show.value = false
    }, 3000)
  }

  // --- We must return everything we want to use elsewhere ---
  return { message, type, show, showNotification }
})