import socketService from './socketService'
import { useAuthStore } from '@/stores/auth'

/**
 * Global Chat Notification Service
 * Handles notifications when user is on other pages
 * Keeps socket connection alive for background notifications
 */
class ChatNotificationService {
  constructor() {
    this.initialized = false
    this.authStore = null
    this.notificationPermission = 'default'
    this.audioContext = null
    this.audioInitialized = false
  }

  /**
   * Initialize the notification service
   * Should be called once when app starts
   */
  async initialize() {
    if (this.initialized) return

    this.authStore = useAuthStore()
    
    // Check notification permission
    if ('Notification' in window) {
      this.notificationPermission = Notification.permission
    }

    // Initialize audio context
    this.initAudioContext()

    // Connect socket if not already connected
    // Check if socket is already connected from ChatView
    if (!socketService.isConnected()) {
      const socket = socketService.connect()
      
      // Set up socket connection handler
      socket.on('connect', () => {
        console.log('Background socket connected for notifications')
        // Join as admin if authenticated
        if (this.authStore.admin) {
          socketService.adminJoin(this.authStore.admin.id, this.authStore.admin.full_name)
        }
      })
    } else {
      // Socket already connected - just join as admin
      console.log('Socket already connected, joining as admin for notifications')
      if (this.authStore.admin) {
        socketService.adminJoin(this.authStore.admin.id, this.authStore.admin.full_name)
      }
    }

    // Listen for new messages from members
    socketService.on('message:new-from-member', (data) => {
      this.handleNewMessage(data)
    })

    // Listen for new chat sessions
    socketService.on('chat:new-session', (data) => {
      this.handleNewSession(data)
    })

    this.initialized = true
    console.log('Chat notification service initialized')
  }

  /**
   * Initialize audio context for notification sounds
   */
  initAudioContext() {
    if (this.audioContext && this.audioInitialized) return this.audioContext
    
    try {
      this.audioContext = new (window.AudioContext || window.webkitAudioContext)()
      this.audioInitialized = true
      
      if (this.audioContext.state === 'suspended') {
        this.audioContext.resume().catch(err => {
          console.log('Could not resume audio context:', err)
        })
      }
      
      return this.audioContext
    } catch (error) {
      console.log('Could not initialize audio context:', error)
      return null
    }
  }

  /**
   * Play notification sound
   */
  playNotificationSound() {
    if (!this.audioContext || !this.audioInitialized) {
      this.initAudioContext()
      if (!this.audioContext) return
    }
    
    try {
      if (this.audioContext.state === 'suspended') {
        this.audioContext.resume().then(() => {
          this.playSound()
        }).catch(() => {
          this.playSound()
        })
      } else {
        this.playSound()
      }
    } catch (error) {
      console.log('Could not play notification sound:', error)
    }
  }

  playSound() {
    try {
      if (!this.audioContext || this.audioContext.state === 'closed') return
      
      const oscillator = this.audioContext.createOscillator()
      const gainNode = this.audioContext.createGain()
      
      oscillator.connect(gainNode)
      gainNode.connect(this.audioContext.destination)
      
      oscillator.frequency.value = 800
      oscillator.type = 'sine'
      
      gainNode.gain.setValueAtTime(0.3, this.audioContext.currentTime)
      gainNode.gain.exponentialRampToValueAtTime(0.01, this.audioContext.currentTime + 0.5)
      
      oscillator.start(this.audioContext.currentTime)
      oscillator.stop(this.audioContext.currentTime + 0.5)
    } catch (error) {
      console.log('Error playing sound:', error)
    }
  }

  /**
   * Request notification permission
   */
  async requestPermission() {
    if (!('Notification' in window)) {
      console.log('This browser does not support notifications')
      return false
    }

    if (Notification.permission === 'granted') {
      this.notificationPermission = 'granted'
      return true
    }

    if (Notification.permission !== 'denied') {
      const permission = await Notification.requestPermission()
      this.notificationPermission = permission
      return permission === 'granted'
    }

    this.notificationPermission = 'denied'
    return false
  }

  /**
   * Check if user is currently on the chat page
   */
  isOnChatPage() {
    // Check if URL contains chat route
    return window.location.hash && (
      window.location.hash.includes('#/admin/chat') || 
      window.location.hash.includes('/chat')
    )
  }

  /**
   * Show browser notification
   */
  showBrowserNotification(title, message, icon = null) {
    // Only show if permission is granted
    if (this.notificationPermission !== 'granted') {
      return
    }

    // Always show notification when called (the caller decides if it should show)
    try {
      const notification = new Notification(title, {
        body: message,
        icon: icon || '/favicon.ico',
        badge: '/favicon.ico',
        tag: 'chat-message',
        requireInteraction: false,
        silent: false,
      })

      // Close notification after 5 seconds
      setTimeout(() => {
        notification.close()
      }, 5000)

      // Handle notification click - focus window and navigate to chat
      notification.onclick = () => {
        window.focus()
        // Navigate to chat page
        if (window.location.hash !== '#/admin/chat') {
          window.location.hash = '#/admin/chat'
        }
        notification.close()
      }
    } catch (error) {
      console.error('Error showing notification:', error)
    }
  }

  /**
   * Handle new message from member
   */
  handleNewMessage(data) {
    // Check if user is viewing the chat page - if so, let ChatView handle it
    const isOnChatPage = this.isOnChatPage()
    const isPageHidden = document.hidden
    
    // Show notification if:
    // 1. Page is hidden (user is on another tab/browser), OR
    // 2. User is on another page in the app (not on chat page)
    if (!isOnChatPage || isPageHidden) {
      // Play sound
      this.playNotificationSound()
      
      // Show browser notification
      const memberName = data.memberName || 'Customer'
      const messagePreview = data.message && data.message.length > 50 
        ? data.message.substring(0, 50) + '...' 
        : (data.message || 'New message')
      
      this.showBrowserNotification(
        `New message from ${memberName}`,
        messagePreview,
        null
      )
    }
  }

  /**
   * Handle new chat session
   */
  handleNewSession(data) {
    // Check if user is viewing the chat page - if so, let ChatView handle it
    const isOnChatPage = this.isOnChatPage()
    const isPageHidden = document.hidden
    
    // Show notification if:
    // 1. Page is hidden (user is on another tab/browser), OR
    // 2. User is on another page in the app (not on chat page)
    if (!isOnChatPage || isPageHidden) {
      // Play sound
      this.playNotificationSound()
      
      // Show browser notification
      this.showBrowserNotification(
        'New Chat Started',
        `${data.memberName || 'A customer'} started a new chat`,
        null
      )
    }
  }

  /**
   * Cleanup (call when app unmounts)
   */
  cleanup() {
    // Don't disconnect socket - keep it alive for notifications
    // Just remove our listeners
    socketService.off('message:new-from-member')
    socketService.off('chat:new-session')
    this.initialized = false
  }
}

export default new ChatNotificationService()

