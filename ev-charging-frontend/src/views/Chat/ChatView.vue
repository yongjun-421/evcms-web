<template>
  <div class="min-h-screen bg-gray-50 p-6">
    <!-- Audio Enable Banner (shows once) -->
    <div 
      v-if="showAudioPrompt" 
      class="mb-4 bg-blue-50 border border-blue-200 rounded-lg p-4 flex items-center justify-between shadow-sm"
    >
      <div class="flex items-center gap-3">
        <div class="text-blue-600">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.536 8.464a5 5 0 010 7.072m2.828-9.9a9 9 0 010 12.728M6.343 6.343L4.93 4.93M17.657 17.657l1.414 1.414M6.343 17.657L4.93 19.07M17.657 6.343l1.414-1.414M13 10V8a1 1 0 00-1-1H8m4 6v2a1 1 0 01-1 1H8" />
          </svg>
        </div>
        <p class="text-sm text-blue-800">Enable notification sounds to hear new messages</p>
      </div>
      <button
        @click="enableAudio"
        class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors text-sm font-medium"
      >
        Enable Sounds
      </button>
    </div>

    <!-- Notification Permission Banner -->
    <div 
      v-if="notificationPermission === 'default' && isNotificationSupported" 
      class="mb-4 bg-green-50 border border-green-200 rounded-lg p-4 flex items-center justify-between shadow-sm"
    >
      <div class="flex items-center gap-3">
        <div class="text-green-600">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
          </svg>
        </div>
        <p class="text-sm text-green-800">Enable browser notifications to see messages when you're on another page</p>
      </div>
      <button
        @click="requestNotificationPermission"
        class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors text-sm font-medium"
      >
        Enable Notifications
      </button>
    </div>

    <!-- Header -->
    <div class="mb-6">
      <h1 class="text-2xl font-bold text-gray-900">Customer Service Chat</h1>
      <p class="text-gray-600 mt-1">Manage customer conversations in real-time</p>
    </div>

    <!-- Statistics Cards -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
      <div class="bg-white rounded-lg shadow p-4">
        <div class="text-sm text-gray-600">Active Chats</div>
        <div class="text-2xl font-bold text-gray-900">{{ statistics.total_active || 0 }}</div>
      </div>
      <div class="bg-white rounded-lg shadow p-4">
        <div class="text-sm text-gray-600">Open</div>
        <div class="text-2xl font-bold text-green-600">{{ statistics.open || 0 }}</div>
      </div>
      <div class="bg-white rounded-lg shadow p-4">
        <div class="text-sm text-gray-600">Unread</div>
        <div class="text-2xl font-bold text-red-600">{{ statistics.unread || 0 }}</div>
      </div>
      <div class="bg-white rounded-lg shadow p-4">
        <div class="text-sm text-gray-600">Escalated</div>
        <div class="text-2xl font-bold text-orange-600">{{ statistics.escalated || 0 }}</div>
      </div>
    </div>

    <!-- Tabs -->
    <div class="bg-white rounded-lg shadow mb-6">
      <div class="border-b border-gray-200">
        <nav class="flex -mb-px">
          <button
            @click="activeTab = 'chats'"
            :class="[
              'px-6 py-4 text-sm font-medium border-b-2 transition-colors',
              activeTab === 'chats'
                ? 'border-green-500 text-green-600'
                : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'
            ]"
          >
            Chats
          </button>
          <button
            @click="activeTab = 'history'"
            :class="[
              'px-6 py-4 text-sm font-medium border-b-2 transition-colors',
              activeTab === 'history'
                ? 'border-green-500 text-green-600'
                : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'
            ]"
          >
            History
          </button>
        </nav>
      </div>
    </div>

    <!-- History View -->
    <div v-if="activeTab === 'history'" class="bg-white rounded-lg shadow">
      <!-- History Search and Controls -->
      <div class="p-4 border-b border-gray-200 flex items-center gap-4">
        <div class="flex-1 relative">
          <input
            v-model="historySearchQuery"
            type="text"
            placeholder="Search"
            class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent"
            @input="debouncedHistorySearch"
          />
          <svg class="absolute left-3 top-2.5 w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
          </svg>
        </div>
        <button
          @click="handleExportHistory"
          :disabled="selectedHistorySessions.length === 0"
          class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors text-sm font-medium flex items-center gap-2 disabled:bg-gray-400 disabled:cursor-not-allowed"
        >
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
          </svg>
          Export {{ selectedHistorySessions.length > 0 ? `(${selectedHistorySessions.length})` : '' }}
        </button>
        <button
          @click="showArchivedModal = true; loadArchivedSessions()"
          class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors text-sm font-medium flex items-center gap-2"
        >
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z" />
          </svg>
          Archived Chats
        </button>
      </div>

      <!-- History Table -->
      <div class="overflow-x-auto">
        <table class="w-full">
          <thead class="bg-gray-50">
            <tr>
              <!-- Checkbox Header -->
              <th class="w-12 px-6 py-3">
                <input
                  type="checkbox"
                  :checked="isAllHistorySelected"
                  @change="toggleSelectAllHistory"
                  class="h-4 w-4 rounded border-gray-300 text-green-600 focus:ring-green-500 accent-green-600"
                />
              </th>
              <th 
                class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer hover:bg-gray-100"
                @click="handleHistorySort('member_name')"
              >
                <div class="flex items-center space-x-1">
                  <span>User</span>
                  <svg v-if="historySortBy === 'member_name'" class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none"
                    viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round"
                      :d="historySortOrder === 'asc' ? 'M5 15l7-7 7 7' : 'M19 9l-7 7-7-7'" />
                  </svg>
                </div>
              </th>
              <th 
                class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer hover:bg-gray-100"
                @click="handleHistorySort('created_at')"
              >
                <div class="flex items-center space-x-1">
                  <span>Date Started</span>
                  <svg v-if="historySortBy === 'created_at'" class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none"
                    viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round"
                      :d="historySortOrder === 'asc' ? 'M5 15l7-7 7 7' : 'M19 9l-7 7-7-7'" />
                  </svg>
                </div>
              </th>
              <th 
                class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer hover:bg-gray-100"
                @click="handleHistorySort('status')"
              >
                <div class="flex items-center space-x-1">
                  <span>Status</span>
                  <svg v-if="historySortBy === 'status'" class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none"
                    viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round"
                      :d="historySortOrder === 'asc' ? 'M5 15l7-7 7 7' : 'M19 9l-7 7-7-7'" />
                  </svg>
                </div>
              </th>
              <th 
                class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer hover:bg-gray-100"
                @click="handleHistorySort('duration')"
              >
                <div class="flex items-center space-x-1">
                  <span>Duration</span>
                  <svg v-if="historySortBy === 'duration'" class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none"
                    viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round"
                      :d="historySortOrder === 'asc' ? 'M5 15l7-7 7 7' : 'M19 9l-7 7-7-7'" />
                  </svg>
                </div>
              </th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>
            </tr>
          </thead>
          <tbody class="bg-white divide-y divide-gray-200">
            <tr v-if="loadingHistory" class="text-center">
              <td colspan="6" class="px-6 py-4 text-gray-500">Loading history...</td>
            </tr>
            <tr v-else-if="historySessions.length === 0" class="text-center">
              <td colspan="6" class="px-6 py-4 text-gray-500">No history found</td>
            </tr>
            <tr
              v-for="session in historySessions"
              :key="session.id"
              class="hover:bg-gray-50"
              :class="{ 'bg-green-50': selectedHistorySessions.includes(session.id) }"
            >
              <!-- Checkbox Cell -->
              <td class="w-12 px-6 py-4">
                <input
                  type="checkbox"
                  :value="session.id"
                  v-model="selectedHistorySessions"
                  class="h-4 w-4 rounded border-gray-300 text-green-600 focus:ring-green-500 accent-green-600"
                />
              </td>
              <td class="px-6 py-4 whitespace-nowrap">
                <div class="text-sm font-medium text-gray-900">{{ session.member?.full_name || 'Unknown' }}</div>
                <div class="text-sm text-gray-500">{{ session.member?.email || '' }}</div>
              </td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                {{ formatDate(session.created_at) }}
              </td>
              <td class="px-6 py-4 whitespace-nowrap">
                <span :class="[
                  'px-2 py-1 text-xs font-medium rounded-full',
                  session.status === 'closed' ? 'bg-gray-100 text-gray-800' :
                  session.status === 'resolved' ? 'bg-green-100 text-green-800' :
                  session.status === 'open' ? 'bg-blue-100 text-blue-800' :
                  'bg-orange-100 text-orange-800'
                ]">
                  {{ session.status }}
                </span>
              </td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                {{ calculateDuration(session.created_at, session.resolved_at || session.archived_at) }}
              </td>
              <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                <button
                  @click="viewHistorySession(session)"
                  class="text-green-600 hover:text-green-900"
                  title="View Chat"
                >
                  <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                  </svg>
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- History Pagination -->
      <div v-if="historyPagination && historyPagination.total > 0" class="bg-white px-6 py-4 border-t border-gray-200">
        <div class="flex items-center justify-between">
          <div class="text-sm text-gray-700">
            Showing data {{ historyPagination.from || 0 }} to {{ historyPagination.to || 0 }} of {{ historyPagination.total || 0 }} entries
          </div>
          <div class="flex items-center space-x-1">
            <button 
              @click="loadHistorySessions(historyPagination.current_page - 1)" 
              :disabled="historyPagination.current_page === 1"
              class="p-2 rounded-md hover:bg-gray-100 disabled:opacity-50 disabled:cursor-not-allowed"
            >
              <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd"
                  d="M12.707 5.293a1 1 0 0 1 0 1.414L9.414 10l3.293 3.293a1 1 0 0 1-1.414 1.414l-4-4a1 1 0 0 1 0-1.414l4-4a1 1 0 0 1 1.414 0Z"
                  clip-rule="evenodd" />
              </svg>
            </button>
            <button 
              v-for="page in historyVisiblePages" 
              :key="page"
              @click="loadHistorySessions(page)"
              :class="[
                'px-3 py-1 rounded-md text-sm',
                historyPagination.current_page === page 
                  ? 'bg-green-500 text-white font-bold' 
                  : 'hover:bg-gray-100'
              ]"
            >
              {{ page }}
            </button>
            <button 
              @click="loadHistorySessions(historyPagination.current_page + 1)" 
              :disabled="historyPagination.current_page === (historyPagination.last_page || 1)"
              class="p-2 rounded-md hover:bg-gray-100 disabled:opacity-50 disabled:cursor-not-allowed"
            >
              <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd"
                  d="M7.293 14.707a1 1 0 0 1 0-1.414L10.586 10 7.293 6.707a1 1 0 0 1 1.414-1.414l4 4a1 1 0 0 1 0 1.414l-4 4a1 1 0 0 1-1.414 0Z"
                  clip-rule="evenodd" />
              </svg>
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Active Chats View (existing code) -->
    <div v-if="activeTab === 'chats'">
    <!-- Main Chat Interface -->
    <div class="grid grid-cols-12 gap-6">
      <!-- Chat List Sidebar -->
      <div class="col-span-4 bg-white rounded-lg shadow">
        <!-- Search and Filters -->
        <div class="p-4 border-b border-gray-200">
          <input
            v-model="searchQuery"
            type="text"
            placeholder="Search chats..."
            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent"
            @input="debouncedSearch"
          />
          <div class="mt-2 flex gap-2">
            <select v-model="statusFilter" @change="loadChatSessions" class="flex-1 px-3 py-2 border border-gray-300 rounded-lg text-sm">
              <option value="">All Status</option>
              <option value="open">Open</option>
              <option value="resolved">Resolved</option>
              <option value="escalated">Escalated</option>
            </select>
          </div>
        </div>

        <!-- Chat List -->
        <div class="overflow-y-auto" style="max-height: 600px;">
          <div v-if="loading" class="p-4 text-center text-gray-500">
            Loading chats...
          </div>
          <div v-else-if="sessions.length === 0" class="p-4 text-center text-gray-500">
            No active chats
          </div>
          <div v-else>
            <div
              v-for="session in sessions"
              :key="session.id"
              @click="selectSession(session)"
              :class="[
                'p-4 border-b border-gray-200 cursor-pointer hover:bg-gray-50 transition-colors',
                selectedSession?.id === session.id ? 'bg-green-50 border-l-3 border-l-green-400' : ''
              ]"
            >
              <div class="flex justify-between items-start">
                <div class="flex-1">
                  <div class="flex items-center gap-2">
                    <span class="font-medium text-gray-900">{{ session.member.full_name }}</span>
                    <span :class="[
                      'px-2 py-1 text-xs font-medium rounded-full',
                      session.status === 'open' ? 'bg-green-100 text-green-800' :
                      session.status === 'resolved' ? 'bg-gray-100 text-gray-800' :
                      'bg-orange-100 text-orange-800'
                    ]">
                      {{ session.status }}
                    </span>
                  </div>
                  <p class="text-sm text-gray-600 mt-1 truncate">
                    {{ session.last_message?.message || 'No messages yet' }}
                  </p>
                  <p class="text-xs text-gray-400 mt-1">
                    {{ formatTime(session.last_activity_at) }}
                  </p>
                </div>
                <div v-if="session.unread_admin_count > 0" class="ml-2">
                  <span class="bg-red-500 text-white text-xs font-bold rounded-full w-6 h-6 flex items-center justify-center">
                    {{ session.unread_admin_count }}
                  </span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Chat Messages Area -->
      <div class="col-span-5 bg-white rounded-lg shadow flex flex-col" style="height: 700px;">
        <div v-if="!selectedSession" class="flex-1 flex items-center justify-center text-gray-500">
          Select a chat to start messaging
        </div>
        <template v-else>
          <!-- Chat Header -->
          <div class="p-4 border-b border-gray-200 flex justify-between items-center">
            <div>
              <h3 class="font-medium text-gray-900">{{ selectedSession.member.full_name }}</h3>
              <p class="text-sm text-gray-600">{{ selectedSession.member.email }}</p>
            </div>
            <div class="flex gap-2">
              <select
                v-model="selectedSession.status"
                @change="updateStatus"
                class="px-3 py-1 border border-gray-300 rounded text-sm"
              >
                <option value="open">Open</option>
                <option value="escalated">Escalated</option>
              </select>
            </div>
          </div>

          <!-- Messages -->
          <div ref="messagesContainer" class="flex-1 overflow-y-auto p-4 space-y-4">
            <div v-if="loadingMessages" class="text-center text-gray-500">
              Loading messages...
            </div>
            <div v-else-if="messages.length === 0" class="text-center text-gray-500">
              No messages yet. Start the conversation!
            </div>
            <div v-else v-for="message in messages" :key="message.id">
              <div :class="[
                'flex',
                message.sender_type === 'admin' ? 'justify-end' : 'justify-start'
              ]">
                <div :class="[
                  'max-w-xs lg:max-w-md px-4 py-2 rounded-lg',
                  message.sender_type === 'admin'
                    ? 'bg-green-500 text-white'
                    : 'bg-gray-200 text-gray-900'
                ]">
                  <p class="text-sm">{{ message.message }}</p>
                  <p :class="[
                    'text-xs mt-1',
                    message.sender_type === 'admin' ? 'text-green-100' : 'text-gray-500'
                  ]">
                    {{ formatTime(message.created_at) }}
                  </p>
                </div>
              </div>
            </div>
            <div v-if="isTyping" class="flex justify-start">
              <div class="bg-gray-200 text-gray-600 px-4 py-2 rounded-lg text-sm">
                <span class="italic">Member is typing...</span>
              </div>
            </div>
          </div>

          <!-- Message Input -->
          <div class="p-4 border-t border-gray-200">
            <div class="flex gap-2">
              <input
                v-model="newMessage"
                type="text"
                placeholder="Type a message..."
                class="flex-1 px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent"
                @keyup.enter="sendMessage"
                @input="handleTyping"
              />
              <button
                @click="sendMessage"
                :disabled="!newMessage.trim()"
                class="px-4 py-2 bg-green-500 text-white rounded-lg hover:bg-green-600 disabled:bg-gray-300 disabled:cursor-not-allowed"
              >
                Send
              </button>
            </div>
          </div>
        </template>
      </div>

      <!-- User Info Sidebar -->
      <div class="col-span-3 bg-white rounded-lg shadow p-4">
        <h3 class="font-medium text-gray-900 mb-4">User Information</h3>
        <div v-if="selectedSession">
          <div class="space-y-3">
            <div>
              <label class="text-sm text-gray-600">Name:</label>
              <p class="font-medium">{{ selectedSession.member.full_name }}</p>
            </div>
            <div>
              <label class="text-sm text-gray-600">Email:</label>
              <p class="font-medium">{{ selectedSession.member.email }}</p>
            </div>
            <div>
              <label class="text-sm text-gray-600">Phone:</label>
              <p class="font-medium">{{ selectedSession.member.phone_no || 'N/A' }}</p>
            </div>
            <div>
              <label class="text-sm text-gray-600">Status:</label>
              <p class="font-medium">{{ selectedSession.member.status }}</p>
            </div>
            <div>
              <label class="text-sm text-gray-600">Session Created:</label>
              <p class="font-medium">{{ formatTime(selectedSession.created_at) }}</p>
            </div>
          </div>
          <div class="mt-6 space-y-2">
            <button
              @click="showSingleExportModal = true"
              class="w-full px-4 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600 text-sm flex items-center justify-center gap-2"
            >
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
              </svg>
              Export
            </button>
            <button
              v-if="selectedSession.status !== 'resolved' && selectedSession.status !== 'closed'"
              @click="showResolveConfirmDialog = true"
              class="w-full px-4 py-2 bg-green-500 text-white rounded-lg hover:bg-green-600 text-sm"
            >
              Mark as Resolved
            </button>
          </div>
        </div>
        <div v-else class="text-center text-gray-500 py-8">
          Select a chat to view user information
        </div>
      </div>
    </div>
    </div>
    <!-- End Active Chats View -->
  </div>

  <!-- Archived Chats Modal -->
  <div
    v-if="showArchivedModal"
    class="fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center p-4"
    @click.self="showArchivedModal = false"
  >
    <div class="bg-white rounded-lg shadow-xl w-full max-w-6xl max-h-[90vh] flex flex-col">
      <!-- Modal Header -->
      <div class="p-6 border-b border-gray-200 flex justify-between items-center">
        <h2 class="text-xl font-semibold text-gray-900">Archived Chats</h2>
        <button
          @click="showArchivedModal = false"
          class="text-gray-400 hover:text-gray-600"
        >
          <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
          </svg>
        </button>
      </div>

      <!-- Modal Content -->
      <div class="flex-1 overflow-hidden flex flex-col">
        <!-- Search and Controls -->
        <div class="p-4 border-b border-gray-200 flex justify-between items-center bg-white">
          <input
            type="text"
            placeholder="Search archived chats..."
            v-model="archivedSearchQuery"
            class="px-4 py-2 border border-gray-300 rounded-lg text-sm w-64"
            @input="debouncedArchivedSearch"
          />
          <div class="flex gap-2">
            <button
              @click="handleExportArchived"
              :disabled="selectedArchivedSessions.length === 0"
              class="px-4 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600 disabled:bg-gray-300 disabled:cursor-not-allowed text-sm"
            >
              Export {{ selectedArchivedSessions.length > 0 ? `(${selectedArchivedSessions.length})` : '' }}
            </button>
            <button
              @click="loadArchivedSessions"
              class="px-4 py-2 bg-gray-500 text-white rounded-lg hover:bg-gray-600 text-sm"
            >
              Refresh
            </button>
          </div>
        </div>

        <!-- Archived Table -->
        <div class="flex-1 overflow-y-auto">
          <table class="w-full">
            <thead class="bg-gray-50 sticky top-0">
              <tr>
                <!-- Checkbox Header -->
                <th class="w-12 px-6 py-3">
                  <input
                    type="checkbox"
                    :checked="isAllArchivedSelected"
                    @change="toggleSelectAllArchived"
                    class="h-4 w-4 rounded border-gray-300 text-green-600 focus:ring-green-500 accent-green-600"
                  />
                </th>
                <th 
                  class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer hover:bg-gray-100"
                  @click="handleArchivedSort('member_name')"
                >
                  <div class="flex items-center space-x-1">
                    <span>User</span>
                    <svg v-if="archivedSortBy === 'member_name'" class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none"
                      viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                      <path stroke-linecap="round" stroke-linejoin="round"
                        :d="archivedSortOrder === 'asc' ? 'M5 15l7-7 7 7' : 'M19 9l-7 7-7-7'" />
                    </svg>
                  </div>
                </th>
                <th 
                  class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer hover:bg-gray-100"
                  @click="handleArchivedSort('created_at')"
                >
                  <div class="flex items-center space-x-1">
                    <span>Date Started</span>
                    <svg v-if="archivedSortBy === 'created_at'" class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none"
                      viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                      <path stroke-linecap="round" stroke-linejoin="round"
                        :d="archivedSortOrder === 'asc' ? 'M5 15l7-7 7 7' : 'M19 9l-7 7-7-7'" />
                    </svg>
                  </div>
                </th>
                <th 
                  class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider cursor-pointer hover:bg-gray-100"
                  @click="handleArchivedSort('status')"
                >
                  <div class="flex items-center space-x-1">
                    <span>Status</span>
                    <svg v-if="archivedSortBy === 'status'" class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none"
                      viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                      <path stroke-linecap="round" stroke-linejoin="round"
                        :d="archivedSortOrder === 'asc' ? 'M5 15l7-7 7 7' : 'M19 9l-7 7-7-7'" />
                    </svg>
                  </div>
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>
              </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
              <tr v-if="loadingArchived" class="text-center">
                <td colspan="5" class="px-6 py-4 text-gray-500">Loading archived chats...</td>
              </tr>
              <tr v-else-if="archivedSessions.length === 0" class="text-center">
                <td colspan="5" class="px-6 py-4 text-gray-500">No archived chats found</td>
              </tr>
              <tr
                v-for="session in archivedSessions"
                :key="session.id"
                class="hover:bg-gray-50"
                :class="{ 'bg-green-50': selectedArchivedSessions.includes(session.id) }"
              >
                <!-- Checkbox Cell -->
                <td class="w-12 px-6 py-4">
                  <input
                    type="checkbox"
                    :value="session.id"
                    v-model="selectedArchivedSessions"
                    class="h-4 w-4 rounded border-gray-300 text-green-600 focus:ring-green-500 accent-green-600"
                  />
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <div class="text-sm font-medium text-gray-900">{{ session.member?.full_name || 'Unknown' }}</div>
                  <div class="text-sm text-gray-500">{{ session.member?.email || '' }}</div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                  {{ formatDate(session.created_at) }}
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <span :class="[
                    'px-2 py-1 text-xs font-medium rounded-full',
                    session.status === 'closed' ? 'bg-gray-100 text-gray-800' :
                    session.status === 'resolved' ? 'bg-green-100 text-green-800' :
                    session.status === 'escalated' ? 'bg-yellow-100 text-yellow-800' :
                    'bg-blue-100 text-blue-800'
                  ]">
                    {{ session.status === 'closed' ? 'Closed' : session.status === 'resolved' ? 'Resolved' : session.status === 'escalated' ? 'Escalated' : 'Open' }}
                  </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                  <button
                    @click="viewHistorySession(session)"
                    class="text-green-600 hover:text-green-900"
                    title="View Chat"
                  >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                    </svg>
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Pagination -->
        <div v-if="archivedPagination && archivedPagination.total > 0" class="p-4 border-t border-gray-200 bg-white">
          <div class="flex items-center justify-between">
            <div class="text-sm text-gray-700">
              Showing data {{ archivedPagination.from || 0 }} to {{ archivedPagination.to || 0 }} of {{ archivedPagination.total || 0 }} entries
            </div>
            <div class="flex items-center space-x-2">
              <button
                @click="loadArchivedSessions(archivedPagination.current_page - 1)" 
                :disabled="archivedPagination.current_page === 1"
                class="p-2 rounded-md hover:bg-gray-100 disabled:opacity-50 disabled:cursor-not-allowed"
                type="button"
              >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                </svg>
              </button>
              <button
                v-for="page in archivedVisiblePages" 
                :key="page"
                @click="() => loadArchivedSessions(page)"
                :class="[
                  'px-3 py-1 border rounded-md text-sm',
                  archivedPagination.current_page === page 
                    ? 'bg-green-500 text-white border-green-500' 
                    : 'border-gray-300 hover:bg-gray-50'
                ]"
                type="button"
              >
                {{ page }}
              </button>
              <button
                @click="loadArchivedSessions(archivedPagination.current_page + 1)" 
                :disabled="archivedPagination.current_page === (archivedPagination.last_page || 1)"
                class="p-2 rounded-md hover:bg-gray-100 disabled:opacity-50 disabled:cursor-not-allowed"
                type="button"
              >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                </svg>
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <!-- End Archived Chats Modal -->

  <!-- Confirm Resolve Dialog -->
  <ConfirmDialog
    :show="showResolveConfirmDialog"
    title="Mark as Resolved?"
    message="Are you sure you want to mark this chat session as resolved?"
    sub-message="This will move the chat to the history section."
    confirm-text="Mark as Resolved"
    cancel-text="Cancel"
    type="warning"
    @confirm="confirmResolveSession"
    @cancel="showResolveConfirmDialog = false"
  />

  <!-- History View Modal -->
  <div
    v-if="showHistoryModal"
    class="fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center p-4"
    @click.self="closeHistoryModal"
  >
    <div class="bg-white rounded-lg shadow-xl w-full max-w-4xl h-[90vh] flex flex-col">
      <!-- Modal Header -->
      <div class="p-4 border-b border-gray-200 flex justify-between items-center">
        <div>
          <h3 class="text-lg font-semibold text-gray-900">
            Chat History - {{ historyViewSession?.member?.full_name || 'Unknown' }}
          </h3>
          <p class="text-sm text-gray-600">{{ historyViewSession?.member?.email || '' }}</p>
        </div>
        <button
          @click="closeHistoryModal"
          class="text-gray-400 hover:text-gray-600 transition-colors"
        >
          <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
          </svg>
        </button>
      </div>

      <!-- Chat Messages Area -->
      <div
        id="history-modal-messages"
        class="flex-1 overflow-y-auto p-4 space-y-4 bg-gray-50"
        style="max-height: calc(90vh - 140px);"
      >
        <div v-if="loadingHistoryMessages" class="text-center text-gray-500">
          Loading messages...
        </div>
        <div v-else-if="historyViewMessages.length === 0" class="text-center text-gray-500">
          No messages in this chat.
        </div>
        <div v-else v-for="message in historyViewMessages" :key="message.id">
          <div :class="[
            'flex',
            message.sender_type === 'admin' ? 'justify-end' : 'justify-start'
          ]">
            <div :class="[
              'max-w-xs lg:max-w-md px-4 py-2 rounded-lg',
              message.sender_type === 'admin'
                ? 'bg-green-500 text-white'
                : 'bg-gray-200 text-gray-900'
            ]">
              <p class="text-sm">{{ message.message }}</p>
              <p :class="[
                'text-xs mt-1',
                message.sender_type === 'admin' ? 'text-green-100' : 'text-gray-500'
              ]">
                {{ formatTime(message.created_at) }}
              </p>
            </div>
          </div>
        </div>
      </div>

      <!-- Modal Footer -->
      <div class="p-4 border-t border-gray-200 bg-white flex justify-between items-center">
        <div class="text-sm text-gray-600">
          <span>Started: {{ historyViewSession?.created_at ? formatDate(historyViewSession.created_at) : 'N/A' }}</span>
          <span v-if="historyViewSession?.resolved_at || historyViewSession?.archived_at" class="ml-4">
            Resolved: {{ formatDate(historyViewSession.resolved_at || historyViewSession.archived_at) }}
          </span>
        </div>
        <div class="flex gap-2">
          <button
            v-if="historyViewSession"
            @click="exportPdfFromHistory(historyViewSession.id)"
            class="px-4 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600 text-sm transition-colors"
          >
            Export PDF
          </button>
          <button
            @click="closeHistoryModal"
            class="px-4 py-2 bg-gray-500 text-white rounded-lg hover:bg-gray-600 text-sm transition-colors"
          >
            Close
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- Export Format Selection Modal (for Single Session) -->
  <div
    v-if="showSingleExportModal"
    class="fixed inset-0 overflow-y-auto h-full w-full z-50 flex items-center justify-center"
    @click.self="showSingleExportModal = false"
  >
    <div class="relative mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
      <div class="mt-3 text-center">
        <!-- Icon -->
        <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-green-100">
          <svg class="h-6 w-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M9 19l3 3m0 0l3-3m-3 3V10" />
          </svg>
        </div>
        
        <!-- Title -->
        <h3 class="text-lg font-medium text-gray-900 mt-4">
          Export Chat
        </h3>
        
        <!-- Format Section -->
        <div class="mt-6 text-left">
          <h4 class="text-sm font-medium text-gray-900 mb-3">Format</h4>
          <div class="space-y-2">
            <label class="flex items-center cursor-pointer">
              <input
                type="radio"
                v-model="exportFormat"
                value="csv"
                class="h-4 w-4 text-green-600 focus:ring-green-500 border-gray-300"
              />
              <span class="ml-2 text-sm text-gray-700">CSV</span>
            </label>
            <label class="flex items-center cursor-pointer">
              <input
                type="radio"
                v-model="exportFormat"
                value="pdf"
                class="h-4 w-4 text-green-600 focus:ring-green-500 border-gray-300"
              />
              <span class="ml-2 text-sm text-gray-700">PDF</span>
            </label>
          </div>
        </div>
        
        <!-- Selected Count Info -->
        <div class="mt-4 text-sm text-gray-600">
          1 chat selected
        </div>
        
        <!-- Buttons -->
        <div class="flex justify-center gap-3 mt-6">
          <button
            @click="showSingleExportModal = false"
            class="px-4 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500"
          >
            Cancel
          </button>
          <button
            @click="handleExportModalConfirm"
            class="px-4 py-2 bg-green-500 text-white rounded-md text-sm font-medium hover:bg-green-600 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500 flex items-center gap-2"
          >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
            </svg>
            Export
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- Export Format Selection Modal (for History/Archived) -->
  <div
    v-if="showExportModal"
    class="fixed inset-0 overflow-y-auto h-full w-full z-50 flex items-center justify-center"
    @click.self="showExportModal = false"
  >
    <div class="relative mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
      <div class="mt-3 text-center">
        <!-- Icon -->
        <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-green-100">
          <svg class="h-6 w-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M9 19l3 3m0 0l3-3m-3 3V10" />
          </svg>
        </div>
        
        <!-- Title -->
        <h3 class="text-lg font-medium text-gray-900 mt-4">
          Export Chats
        </h3>
        
        <!-- Format Section -->
        <div class="mt-6 text-left">
          <h4 class="text-sm font-medium text-gray-900 mb-3">Format</h4>
          <div class="space-y-2">
            <label class="flex items-center cursor-pointer">
              <input
                type="radio"
                v-model="exportFormat"
                value="csv"
                class="h-4 w-4 text-green-600 focus:ring-green-500 border-gray-300"
              />
              <span class="ml-2 text-sm text-gray-700">CSV</span>
            </label>
            <label class="flex items-center cursor-pointer">
              <input
                type="radio"
                v-model="exportFormat"
                value="pdf"
                class="h-4 w-4 text-green-600 focus:ring-green-500 border-gray-300"
              />
              <span class="ml-2 text-sm text-gray-700">PDF</span>
            </label>
          </div>
        </div>
        
        <!-- Selected Count Info -->
        <div class="mt-4 text-sm text-gray-600">
          {{ showArchivedModal ? selectedArchivedSessions.length : selectedHistorySessions.length }} chat{{ (showArchivedModal ? selectedArchivedSessions.length : selectedHistorySessions.length) !== 1 ? 's' : '' }} selected
        </div>
        
        <!-- Buttons -->
        <div class="flex justify-center gap-3 mt-6">
          <button
            @click="showExportModal = false"
            class="px-4 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500"
          >
            Cancel
          </button>
          <button
            @click="handleExportModalConfirm"
            class="px-4 py-2 bg-green-500 text-white rounded-md text-sm font-medium hover:bg-green-600 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500 flex items-center gap-2"
          >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
            </svg>
            Export
          </button>
        </div>
      </div>
    </div>
  </div>
</template>


<script setup>
import { ref, computed, onMounted, onBeforeUnmount, nextTick, watch } from 'vue'
import socketService from '@/services/socketService'
import chatService from '@/services/chatService'
import { useAuthStore } from '@/stores/auth'
import ConfirmDialog from '@/components/shared/ConfirmDialog.vue'

const authStore = useAuthStore()

// State
const statistics = ref({})
const sessions = ref([])
const selectedSession = ref(null)
const messages = ref([])
const newMessage = ref('')
const searchQuery = ref('')
const statusFilter = ref('')
const loading = ref(false)
const loadingMessages = ref(false)
const isTyping = ref(false)
const messagesContainer = ref(null)
const showAudioPrompt = ref(false)
const notificationPermission = ref(typeof Notification !== 'undefined' ? Notification.permission : 'default') // 'default', 'granted', 'denied'
const activeTab = ref('chats') // 'chats' or 'history'
const historySessions = ref([])
const historySearchQuery = ref('')
const historySortBy = ref('resolved_at') // Column key for sorting (default: newest first)
const historySortOrder = ref('desc') // 'asc' or 'desc'
const loadingHistory = ref(false)
const historyPagination = ref(null)
const showHistoryModal = ref(false)
const historyViewSession = ref(null)
const historyViewMessages = ref([])
const loadingHistoryMessages = ref(false)
const selectedHistorySessions = ref([]) // Selected chat session IDs
const showExportModal = ref(false)
const showSingleExportModal = ref(false) // Modal for single session export
const exportFormat = ref('csv') // 'csv' or 'pdf'
const showResolveConfirmDialog = ref(false)

// Archived chats modal state
const showArchivedModal = ref(false)
const archivedSessions = ref([])
const archivedSearchQuery = ref('')
const archivedSortBy = ref('created_at') // Column key for sorting (default: Date Started)
const archivedSortOrder = ref('desc') // 'asc' or 'desc'
const loadingArchived = ref(false)
const archivedPagination = ref(null)
const selectedArchivedSessions = ref([]) // Selected archived chat session IDs

let typingTimeout = null
let sessionSyncTimeout = null

// Audio context for notification sounds (must be initialized on user interaction due to browser autoplay policies)
let audioContext = null
let audioInitialized = false

// Computed
const admin = computed(() => authStore.admin)

// Safely check if Notification API is supported
const isNotificationSupported = computed(() => {
  return typeof window !== 'undefined' && 'Notification' in window
})

// Methods
const loadStatistics = async () => {
  try {
    const data = await chatService.getStatistics()
    console.log('Statistics loaded:', data) // Debug log
    // Handle both direct response and wrapped response
    if (data && typeof data === 'object') {
    statistics.value = data
    } else {
      console.error('Unexpected statistics format:', data)
    }
  } catch (error) {
    console.error('Error loading statistics:', error)
    // Set default values on error
    statistics.value = {
      total_active: 0,
      open: 0,
      resolved: 0,
      escalated: 0,
      unread: 0,
      archived: 0
    }
  }
}

const loadChatSessions = async () => {
  loading.value = true
  try {
    const params = {
      search: searchQuery.value,
      status: statusFilter.value,
      sort_by: 'last_activity_at',
      sort_order: 'desc'
    }
    const response = await chatService.getChatSessions(params)
    sessions.value = response.data
  } catch (error) {
    console.error('Error loading chat sessions:', error)
  } finally {
    loading.value = false
  }
}

const selectSession = async (session) => {
  selectedSession.value = session
  loadingMessages.value = true

  // Initialize audio context on first user interaction (required by browser autoplay policies)
  // This ensures notification sounds can play even if page was just loaded
  if (!audioInitialized) {
    initAudioContext()
    unlockAudio() // Try to unlock audio when user clicks a chat
  }

  // Immediately clear unread count in UI for optimistic update
  const hadUnreadMessages = session.unread_admin_count > 0
  if (hadUnreadMessages) {
    session.unread_admin_count = 0
  }
  
  try {
    // Join socket room for this session
    socketService.adminJoinSession(session.id)
    
    // Load messages - this API call automatically marks messages as read on backend
    const response = await chatService.getChatSession(session.id)
    messages.value = response.data.messages || []
    
    // Update session data from response (includes updated unread count = 0)
    if (response.data.unread_admin_count !== undefined) {
      session.unread_admin_count = response.data.unread_admin_count
    }
    
    // Always reload statistics AFTER backend has marked messages as read
    // This ensures the unread count in statistics is accurate and updates in real-time
    await loadStatistics()
    
    // Wait for messages to render in DOM before scrolling
    await nextTick()
    // Use double nextTick to ensure Vue has rendered the list
    await nextTick()
    // Scroll to bottom with multiple attempts to ensure it works
    scrollToBottom(true)
    
    // Emit socket event to notify others that messages are marked as read
    socketService.markMessagesAsRead(session.id, 'admin')
    
    // Also try to call markAsRead endpoint if it exists (as backup)
    chatService.markAsRead(session.id).catch(err => {
      // Ignore if endpoint doesn't exist - getChatSession already marks as read
      console.log('Mark as read endpoint not available (this is OK):', err)
    })
  } catch (error) {
    console.error('Error loading session:', error)
  } finally {
    loadingMessages.value = false
  }
}

const sendMessage = () => {
  if (!newMessage.value.trim() || !selectedSession.value) return
  
  const messageData = {
    sessionId: selectedSession.value.id,
    message: newMessage.value,
    senderType: 'admin',
    senderId: admin.value.id,
    senderName: admin.value.full_name
  }
  
  // Send via socket
  socketService.sendMessage(
    selectedSession.value.id,
    newMessage.value,
    'admin',
    admin.value.id,
    admin.value.full_name
  )
  
  // Clear input
  newMessage.value = ''
  
  // Stop typing indicator
  socketService.stopTyping(selectedSession.value.id)
}

const handleTyping = () => {
  if (!selectedSession.value) return
  
  // Start typing
  socketService.startTyping(selectedSession.value.id, 'admin', admin.value.full_name)
  
  // Clear existing timeout
  if (typingTimeout) {
    clearTimeout(typingTimeout)
  }
  
  // Stop typing after 2 seconds of inactivity
  typingTimeout = setTimeout(() => {
    socketService.stopTyping(selectedSession.value.id)
  }, 2000)
}

const updateStatus = async () => {
  if (!selectedSession.value) return
  
  // Store the new status (already updated by v-model)
  const newStatus = selectedSession.value.status
  const oldStatus = selectedSession.value.status === 'open' ? 'escalated' : 'open' // Infer old status
  
  try {
    // Update status on backend
    await chatService.updateStatus(selectedSession.value.id, newStatus)
    
    // Update session in the sessions list
    const session = sessions.value.find(s => s.id === selectedSession.value.id)
    if (session) {
      session.status = newStatus
    }
    
    // Notify via socket
    socketService.updateSessionStatus(selectedSession.value.id, newStatus)
    
    // Reload sessions and statistics to ensure UI is in sync
    await loadChatSessions()
    // Wait a bit to ensure backend has processed the status change
    await new Promise(resolve => setTimeout(resolve, 200))
    await loadStatistics()
  } catch (error) {
    console.error('Error updating status:', error)
    // Revert status on error
    selectedSession.value.status = oldStatus
    const session = sessions.value.find(s => s.id === selectedSession.value.id)
    if (session) {
      session.status = oldStatus
    }
  }
}

const confirmResolveSession = async () => {
  if (!selectedSession.value) return
  
  showResolveConfirmDialog.value = false
  
  try {
    await chatService.updateStatus(selectedSession.value.id, 'resolved')
    
    // Update local state
    selectedSession.value.status = 'resolved'
    
    // Notify via socket
    socketService.updateSessionStatus(selectedSession.value.id, 'resolved')
    
    // Close the session since it's resolved
    selectedSession.value = null
    messages.value = []
    
    // Reload sessions and statistics
    await loadChatSessions()
    await loadStatistics()
  } catch (error) {
    console.error('Error resolving session:', error)
    alert('Failed to mark session as resolved. Please try again.')
  }
}


const debouncedSearch = (() => {
  let timeout
  return () => {
    clearTimeout(timeout)
    timeout = setTimeout(() => {
      loadChatSessions() // Search should reload the sessions with the search query
    }, 500)
  }
})()

const debouncedHistorySearch = (() => {
  let timeout
  return () => {
    clearTimeout(timeout)
    timeout = setTimeout(() => {
      loadHistorySessions() // Search history
    }, 500)
  }
})()

const debouncedArchivedSearch = (() => {
  let timeout
  return () => {
    clearTimeout(timeout)
    timeout = setTimeout(() => {
      loadArchivedSessions() // Search archived
    }, 500)
  }
})()

// History methods
const loadHistorySessions = async (page = 1) => {
  loadingHistory.value = true
  try {
    const params = {
      search: historySearchQuery.value,
      page: page,
      per_page: 10,
    }
    
    // Apply sorting
    params.sort_by = historySortBy.value || 'resolved_at'
    params.sort_order = historySortOrder.value || 'desc'
    
    const response = await chatService.getArchivedSessions(params)
    historySessions.value = response.data || []
    historyPagination.value = response.meta || response // Handle both Laravel pagination formats
  } catch (error) {
    console.error('Error loading history sessions:', error)
    historySessions.value = []
  } finally {
    loadingHistory.value = false
  }
}

// Archived methods
const loadArchivedSessions = async (page = 1) => {
  loadingArchived.value = true
  try {
    const params = {
      page,
      per_page: 15
    }
    
    if (archivedSearchQuery.value) {
      params.search = archivedSearchQuery.value
    }
    
    params.sort_by = archivedSortBy.value || 'created_at'
    params.sort_order = archivedSortOrder.value || 'desc'
    
    console.log('📡 Loading archived sessions with params:', params);
    const response = await chatService.getClosedSessions(params)
    archivedSessions.value = response.data || []
    archivedPagination.value = response.meta || response // Handle both Laravel pagination formats
    console.log('✅ Loaded archived sessions:', archivedSessions.value.length, 'sessions');
  } catch (error) {
    console.error('❌ Error loading archived sessions:', error)
    archivedSessions.value = []
  } finally {
    loadingArchived.value = false
  }
}

// Handle archived sorting
const handleArchivedSort = (key) => {
  if (archivedSortBy.value === key) {
    // Toggle sort order if clicking same column
    archivedSortOrder.value = archivedSortOrder.value === 'asc' ? 'desc' : 'asc'
  } else {
    // New column, default to descending
    archivedSortBy.value = key
    archivedSortOrder.value = 'desc'
  }
  // Reload with new sort
  loadArchivedSessions(archivedPagination.value?.current_page || 1)
}

// Computed property for visible archived pagination pages
const archivedVisiblePages = computed(() => {
  if (!archivedPagination.value) return []
  
  const current = archivedPagination.value.current_page || 1
  const total = archivedPagination.value.last_page || 1
  const pages = []
  
  // Logic to show a window of pages (similar to ReservationList/MembershipList)
  let startPage = Math.max(1, current - 1)
  let endPage = Math.min(total, startPage + 2)
  
  if (endPage - startPage < 2 && total > 2) {
    startPage = Math.max(1, endPage - 2)
  }
  
  for (let i = startPage; i <= endPage; i++) {
    pages.push(i)
  }
  
  return pages
})

// Toggle select all archived sessions
const isAllArchivedSelected = computed(() => {
  if (archivedSessions.value.length === 0) return false
  const currentIds = archivedSessions.value.map(s => s.id)
  return currentIds.length > 0 && currentIds.every(id => selectedArchivedSessions.value.includes(id))
})

const toggleSelectAllArchived = () => {
  const currentIds = archivedSessions.value.map(s => s.id)
  if (isAllArchivedSelected.value) {
    // Deselect all
    selectedArchivedSessions.value = selectedArchivedSessions.value.filter(id => !currentIds.includes(id))
  } else {
    // Select all
    selectedArchivedSessions.value = [...new Set([...selectedArchivedSessions.value, ...currentIds])]
  }
}

// Handle export archived button click
const handleExportArchived = () => {
  if (selectedArchivedSessions.value.length === 0) {
    alert('Please select at least one archived chat to export')
    return
  }
  showExportModal.value = true
}

// Export archived chats
const exportArchived = async () => {
  if (selectedArchivedSessions.value.length === 0) {
    return
  }
  
  try {
    if (exportFormat.value === 'csv') {
      for (const sessionId of selectedArchivedSessions.value) {
        await chatService.exportCsv(sessionId)
        await new Promise(resolve => setTimeout(resolve, 500)) // Small delay between downloads
      }
    } else if (exportFormat.value === 'pdf') {
      for (const sessionId of selectedArchivedSessions.value) {
        await chatService.exportPdf(sessionId)
        await new Promise(resolve => setTimeout(resolve, 500)) // Small delay between downloads
      }
    }
    
    showExportModal.value = false
  } catch (error) {
    console.error('Error exporting archived:', error)
    alert('Failed to export archived chats. Please try again.')
  }
}

// Handle export modal confirm button (for history, archived, and single session)
const handleExportModalConfirm = () => {
  if (showSingleExportModal.value) {
    exportSingleSession()
  } else if (showArchivedModal.value) {
    exportArchived()
  } else {
    exportHistory()
  }
}

// Export single session (from active chat)
const exportSingleSession = async () => {
  if (!selectedSession.value) {
    return
  }
  
  try {
    if (exportFormat.value === 'csv') {
      await chatService.exportCsv(selectedSession.value.id)
    } else if (exportFormat.value === 'pdf') {
      await chatService.exportPdf(selectedSession.value.id)
    }
    
    showSingleExportModal.value = false
  } catch (error) {
    console.error('Error exporting session:', error)
    alert('Failed to export chat session. Please try again.')
  }
}

const calculateDuration = (startDate, endDate) => {
  if (!startDate || !endDate) return 'N/A'
  
  const start = new Date(startDate)
  const end = new Date(endDate)
  const diffMs = end - start
  const diffMins = Math.floor(diffMs / 60000)
  
  if (diffMins < 60) {
    return `${diffMins} ${diffMins === 1 ? 'min' : 'mins'}`
  }
  
  const hours = Math.floor(diffMins / 60)
  const mins = diffMins % 60
  
  if (mins === 0) {
    return `${hours} ${hours === 1 ? 'hr' : 'hrs'}`
  }
  
  return `${hours}h ${mins}m`
}

const formatDate = (dateString) => {
  if (!dateString) return 'N/A'
  const date = new Date(dateString)
  return date.toLocaleString('en-US', {
    year: 'numeric',
    month: 'numeric',
    day: 'numeric',
    hour: '2-digit',
    minute: '2-digit'
  })
}

const viewHistorySession = async (session) => {
  // Open modal and load messages
  historyViewSession.value = session
  showHistoryModal.value = true
  loadingHistoryMessages.value = true
  
  try {
    const response = await chatService.getChatSession(session.id)
    if (response.data) {
      historyViewSession.value = response.data
      historyViewMessages.value = response.data.messages || []
    }
  } catch (error) {
    console.error('Error loading history session:', error)
    alert('Failed to load chat session')
    showHistoryModal.value = false
  } finally {
    loadingHistoryMessages.value = false
    // Scroll to bottom after messages load
    await nextTick()
    const modalMessagesContainer = document.getElementById('history-modal-messages')
    if (modalMessagesContainer) {
      modalMessagesContainer.scrollTop = modalMessagesContainer.scrollHeight
    }
  }
}

const closeHistoryModal = () => {
  showHistoryModal.value = false
  historyViewSession.value = null
  historyViewMessages.value = []
}

const exportPdfFromHistory = async (sessionId) => {
  try {
    await chatService.exportPdf(sessionId)
  } catch (error) {
    console.error('Error exporting PDF:', error)
    alert('Failed to export PDF. Please try again.')
  }
}

// Computed property for select all checkbox
const isAllHistorySelected = computed(() => {
  if (historySessions.value.length === 0) return false
  const currentIds = historySessions.value.map(s => s.id)
  return currentIds.length > 0 && currentIds.every(id => selectedHistorySessions.value.includes(id))
})

// Toggle select all history sessions
const toggleSelectAllHistory = () => {
  const currentIds = historySessions.value.map(s => s.id)
  if (isAllHistorySelected.value) {
    // Unselect all items on the current page
    selectedHistorySessions.value = selectedHistorySessions.value.filter(id => !currentIds.includes(id))
  } else {
    // Select all items on the current page
    selectedHistorySessions.value = [...new Set([...selectedHistorySessions.value, ...currentIds])]
  }
}

// Handle export button click - show modal if items selected
const handleExportHistory = () => {
  if (selectedHistorySessions.value.length === 0) {
    alert('Please select at least one chat session to export')
    return
  }
  showExportModal.value = true
}

// Export selected history sessions
const exportHistory = async () => {
  if (selectedHistorySessions.value.length === 0) {
    alert('Please select at least one chat session to export')
    return
  }

  try {
    if (exportFormat.value === 'csv') {
      // Export as CSV - export each session separately
      for (const sessionId of selectedHistorySessions.value) {
        await chatService.exportCsv(sessionId)
        // Small delay between downloads to avoid browser blocking multiple downloads
        await new Promise(resolve => setTimeout(resolve, 500))
      }
    } else if (exportFormat.value === 'pdf') {
      // Export as PDF - export each session separately
      for (const sessionId of selectedHistorySessions.value) {
        await chatService.exportPdf(sessionId)
        // Small delay between downloads to avoid browser blocking multiple downloads
        await new Promise(resolve => setTimeout(resolve, 500))
      }
    }
    
    showExportModal.value = false
    // Optionally clear selection after export
    // selectedHistorySessions.value = []
  } catch (error) {
    console.error('Error exporting history:', error)
    alert('Failed to export chat sessions. Please try again.')
  }
}

// Handle history sorting (similar to reservation page)
const handleHistorySort = (key) => {
  if (historySortBy.value === key) {
    // Toggle sort order if clicking same column
    historySortOrder.value = historySortOrder.value === 'asc' ? 'desc' : 'asc'
  } else {
    // New column, default to descending
    historySortBy.value = key
    historySortOrder.value = 'desc'
  }
  // Reload with new sort
  loadHistorySessions(historyPagination.value?.current_page || 1)
}

// Computed property for visible history pagination pages (matching Reservation/Membership style)
const historyVisiblePages = computed(() => {
  if (!historyPagination.value) return []
  
  const current = historyPagination.value.current_page || 1
  const total = historyPagination.value.last_page || 1
  const pages = []
  
  // Logic to show a window of pages (similar to ReservationList/MembershipList)
  let startPage = Math.max(1, current - 1)
  let endPage = Math.min(total, startPage + 2)
  
  if (endPage - startPage < 2 && total > 2) {
    startPage = Math.max(1, endPage - 2)
  }
  
  for (let i = startPage; i <= endPage; i++) {
    pages.push(i)
  }
  
  return pages
})

const formatTime = (timestamp) => {
  if (!timestamp) return ''
  const date = new Date(timestamp)
  const now = new Date()
  const diff = now - date
  
  // Less than 1 minute
  if (diff < 60000) {
    return 'Just now'
  }
  
  // Less than 1 hour
  if (diff < 3600000) {
    const minutes = Math.floor(diff / 60000)
    return `${minutes}m ago`
  }
  
  // Less than 24 hours
  if (diff < 86400000) {
    const hours = Math.floor(diff / 3600000)
    return `${hours}h ago`
  }
  
  // More than 24 hours
  return date.toLocaleDateString() + ' ' + date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })
}

const scrollToBottom = (force = false) => {
  if (messagesContainer.value) {
    // Use requestAnimationFrame to ensure DOM is updated
    requestAnimationFrame(() => {
  if (messagesContainer.value) {
    messagesContainer.value.scrollTop = messagesContainer.value.scrollHeight
  }
    })
    
    // Also try after a short delay to ensure all content is rendered
    setTimeout(() => {
      if (messagesContainer.value) {
        messagesContainer.value.scrollTop = messagesContainer.value.scrollHeight
      }
    }, 100)
    
    // One more attempt after images/content might load
    if (force) {
      setTimeout(() => {
        if (messagesContainer.value) {
          messagesContainer.value.scrollTop = messagesContainer.value.scrollHeight
        }
      }, 300)
    }
  }
}

// Track recent message IDs to prevent duplicates
const recentMessageIds = new Set()

// Socket event handlers
const handleNewMessage = (data) => {
  // Skip member messages here - they're handled by handleNewMessageFromMember
  // This prevents duplicate messages when both message:receive and message:new-from-member fire
  if (data.senderType === 'member') {
    return
  }
  
  // Create a unique identifier for this message to prevent duplicates
  // Use combination of sessionId, message, timestamp, and senderType
  const messageKey = `${data.sessionId}-${data.message}-${new Date(data.timestamp).getTime()}-${data.senderType}`
  
  // Add message to current chat if session is selected
  if (selectedSession.value && data.sessionId === selectedSession.value.id) {
    // Check for duplicates before adding - use a time window (within 2 seconds) and same message content
    const messageTime = new Date(data.timestamp).getTime()
    const isDuplicate = messages.value.some(msg => {
      const msgTime = new Date(msg.created_at).getTime()
      return msg.message === data.message && 
        Math.abs(msgTime - messageTime) < 2000 && // Within 2 seconds
        msg.sender_type === data.senderType
    })
    
    // Also check recent message IDs to prevent duplicates from socket broadcasts
    if (!isDuplicate && !recentMessageIds.has(messageKey)) {
      recentMessageIds.add(messageKey)
      
      // Clean up old message IDs (keep only last 100)
      if (recentMessageIds.size > 100) {
        const firstKey = recentMessageIds.values().next().value
        recentMessageIds.delete(firstKey)
      }
      
    messages.value.push({
      id: Date.now(),
      message: data.message,
      sender_type: data.senderType,
      created_at: data.timestamp
    })
    
    nextTick(() => {
      scrollToBottom()
    })
    } else if (isDuplicate) {
      console.log('Duplicate message prevented:', data.message)
    }
  }
  
  // Update the session in the list (only if message is from admin)
  // Skip this for member messages since handleNewMessageFromMember already handles it
  if (data.senderType === 'admin') {
  const session = sessions.value.find(s => s.id === data.sessionId)
    if (session) {
      // Update last message info
      if (!session.last_message) {
        session.last_message = {}
      }
    session.last_message.message = data.message
    session.last_message.sender_type = data.senderType
    session.last_message.created_at = data.timestamp
    session.last_activity_at = data.timestamp
      
      // Move session to top of list (most recent first)
      const index = sessions.value.indexOf(session)
      if (index > 0) {
        sessions.value.splice(index, 1)
        sessions.value.unshift(session)
      }
  }

    // Don't reload statistics on every admin message - it's not necessary
    // Statistics will update when needed (new session, status change, etc.)
  }
  // For member messages, handleNewMessageFromMember already handles everything
}


// Initialize audio context (attempts auto-init, but may require user interaction)
const initAudioContext = () => {
  if (audioContext && audioInitialized) return audioContext
  
  if (typeof window === 'undefined') {
    console.log('Window object not available, cannot initialize audio context')
    return null
  }
  
  try {
    audioContext = new (window.AudioContext || window.webkitAudioContext)()
    audioInitialized = true
    
    // Resume audio context if it's suspended (required by browser autoplay policies)
    if (audioContext.state === 'suspended') {
      audioContext.resume().catch(err => {
        console.log('Could not resume audio context:', err)
      })
    }
    
    return audioContext
  } catch (error) {
    console.log('Could not initialize audio context:', error)
    return null
  }
}

// Attempt to unlock audio by playing a silent sound (works in some browsers)
const unlockAudio = async () => {
  if (!audioContext || !audioInitialized) {
    initAudioContext()
  }
  
  if (!audioContext) return false
  
  try {
    // Create and play a very short, silent sound to unlock audio
    // Some browsers allow this to activate audio context
    const oscillator = audioContext.createOscillator()
    const gainNode = audioContext.createGain()
    
    // Make it completely silent
    gainNode.gain.setValueAtTime(0.001, audioContext.currentTime)
    gainNode.gain.exponentialRampToValueAtTime(0.0001, audioContext.currentTime + 0.01)
    
    oscillator.frequency.value = 20 // Very low frequency, barely audible
    oscillator.type = 'sine'
    
    oscillator.connect(gainNode)
    gainNode.connect(audioContext.destination)
    
    oscillator.start(audioContext.currentTime)
    oscillator.stop(audioContext.currentTime + 0.01) // Very short duration
    
    // Try to resume if suspended
    if (audioContext.state === 'suspended') {
      await audioContext.resume()
}

    return true
  } catch (error) {
    // Browser blocked autoplay - user interaction required
    console.log('Audio unlock failed (requires user interaction):', error.message)
    return false
  }
}

// Enable audio with user interaction (called from button click)
const enableAudio = async () => {
  // Initialize audio context
  initAudioContext()
  
  // Try to unlock audio
  const unlocked = await unlockAudio()
  
  if (unlocked) {
    // Test play a sound to confirm it works
    playNotificationSound()
    
    // Save to localStorage so banner doesn't show again
    localStorage.setItem('chat_audio_enabled', 'true')
    showAudioPrompt.value = false
  }
}

// Notification sound using Web Audio API
const playNotificationSound = () => {
  // Ensure audio context is initialized (requires user interaction first)
  if (!audioContext || !audioInitialized) {
    // Try to initialize if not already done
    const ctx = initAudioContext()
    if (!ctx) {
      // Can't play sound - audio context not initialized (user hasn't interacted yet)
      return
    }
  }
  
  try {
    // Resume audio context if suspended (browser autoplay policy)
    if (audioContext.state === 'suspended') {
      audioContext.resume().then(() => {
        playSound()
      }).catch(err => {
        console.log('Could not resume audio context:', err)
        // Try to play anyway
        playSound()
      })
    } else {
      playSound()
    }
  } catch (error) {
    console.log('Could not play notification sound:', error)
  }
  
  function playSound() {
    try {
      if (!audioContext || audioContext.state === 'closed') return
      
    const oscillator = audioContext.createOscillator()
    const gainNode = audioContext.createGain()
    
    oscillator.connect(gainNode)
    gainNode.connect(audioContext.destination)
    
    oscillator.frequency.value = 800
    oscillator.type = 'sine'
    
    gainNode.gain.setValueAtTime(0.3, audioContext.currentTime)
    gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.5)
    
    oscillator.start(audioContext.currentTime)
    oscillator.stop(audioContext.currentTime + 0.5)
  } catch (error) {
      console.log('Error playing sound:', error)
    }
  }
}

// Request browser notification permission
const requestNotificationPermission = async () => {
  if (typeof window === 'undefined' || !('Notification' in window)) {
    console.log('This browser does not support notifications')
    return false
  }

  if (Notification.permission === 'granted') {
    notificationPermission.value = 'granted'
    return true
  }

  if (Notification.permission !== 'denied') {
    const permission = await Notification.requestPermission()
    notificationPermission.value = permission
    return permission === 'granted'
  }

  notificationPermission.value = 'denied'
  return false
}

// Show browser notification
const showBrowserNotification = (title, message, icon = null) => {
  // Only show if permission is granted
  if (notificationPermission.value !== 'granted') {
    return
  }

  // Check if page/tab is in background (user is on another tab or page)
  const isPageVisible = !document.hidden
  
  // Show notification when page is not visible (user is on another tab/page)
  // This allows users to see notifications even when the chat page is in the background
  if (!isPageVisible) {
    try {
      const notification = new Notification(title, {
        body: message,
        icon: icon || '/favicon.ico',
        badge: '/favicon.ico',
        tag: 'chat-message', // Group notifications with same tag
        requireInteraction: false, // Don't require user to close manually
        silent: false, // Allow notification sound (if browser setting allows)
      })

      // Close notification after 5 seconds
      setTimeout(() => {
        notification.close()
      }, 5000)

      // Handle notification click - focus window and navigate to chat
      notification.onclick = () => {
        window.focus()
        // If user clicked notification, try to bring the chat page to front
        if (window.location.hash !== '#/chat') {
          window.location.hash = '#/chat'
        }
        notification.close()
      }
    } catch (error) {
      console.error('Error showing notification:', error)
    }
  }
}

const handleNewSession = async (data) => {
  // Play notification sound for new chat
  playNotificationSound()
  // Note: Browser notifications are handled by global notification service
  
  // Reload sessions to get the new session in the list
  await loadChatSessions()
  
  // Update statistics
  loadStatistics()
}

const handleNewMessageFromMember = async (data) => {
  // Check if session exists in list
  let session = sessions.value.find(s => s.id === data.sessionId)
  
  // Play notification sound (only if not viewing this session)
  // Note: Browser notifications are handled by global notification service
  // We only handle in-page updates here
  if (!selectedSession.value || selectedSession.value.id !== data.sessionId) {
    playNotificationSound()
    // Don't show browser notification here - global service handles it when on other pages
  }
  
  if (!session) {
    // Session doesn't exist - reload immediately to get it from API
    await loadChatSessions()
    session = sessions.value.find(s => s.id === data.sessionId)
  } else {
    // Session exists - update last message info immediately for real-time feel
    if (!session.last_message) {
      session.last_message = {}
    }
    session.last_message.message = data.message
    session.last_message.sender_type = 'member'
    session.last_message.created_at = data.timestamp
    session.last_activity_at = data.timestamp
    
    // Increment unread count optimistically (only if not viewing this session)
    // The database will have the accurate count, but we update UI immediately
    if (!selectedSession.value || selectedSession.value.id !== data.sessionId) {
      if (typeof session.unread_admin_count === 'undefined' || session.unread_admin_count === null) {
        session.unread_admin_count = 0
      }
      session.unread_admin_count++
    }
    
    // Move session to top of list
    const index = sessions.value.indexOf(session)
    if (index > 0) {
      sessions.value.splice(index, 1)
      sessions.value.unshift(session)
    }
  }
  
  // Update statistics (lighter operation, doesn't reload sessions)
  loadStatistics()
  
  // Add message to chat view if session is currently open
  // We do this directly here instead of calling handleNewMessage to avoid duplicates
  // (handleNewMessage skips member messages to prevent double-processing)
  if (selectedSession.value && selectedSession.value.id === data.sessionId) {
    const messageKey = `${data.sessionId}-${data.message}-${new Date(data.timestamp).getTime()}-member`
    
    // Check for duplicates before adding
    const messageTime = new Date(data.timestamp).getTime()
    const isDuplicate = messages.value.some(msg => {
      const msgTime = new Date(msg.created_at).getTime()
      return msg.message === data.message && 
        Math.abs(msgTime - messageTime) < 2000 && // Within 2 seconds
        msg.sender_type === 'member'
    })
    
    if (!isDuplicate && !recentMessageIds.has(messageKey)) {
      recentMessageIds.add(messageKey)
      
      // Clean up old message IDs (keep only last 100)
      if (recentMessageIds.size > 100) {
        const firstKey = recentMessageIds.values().next().value
        recentMessageIds.delete(firstKey)
      }
      
      messages.value.push({
        id: Date.now(),
        message: data.message,
        sender_type: 'member',
        created_at: data.timestamp
      })
      
      nextTick(() => {
        scrollToBottom()
      })
    }
  }
}

const handleTypingStart = (data) => {
  if (selectedSession.value && data.sessionId === selectedSession.value.id && data.userType === 'member') {
    isTyping.value = true
  }
}

const handleTypingStop = () => {
  isTyping.value = false
}

const handleStatusChanged = async (data) => {
  // Update selected session if it's the one being changed
  if (selectedSession.value && data.sessionId === selectedSession.value.id) {
    selectedSession.value.status = data.status || 'resolved'
  }
  
  // Update session in the sessions list
  const session = sessions.value.find(s => s.id === data.sessionId)
  if (session) {
    session.status = data.status || 'resolved'
    
    // If session is resolved or closed, remove it from active chats list
    // It will appear in History tab instead
    if (session.status === 'resolved' || session.status === 'closed') {
      const index = sessions.value.indexOf(session)
      if (index > -1) {
        sessions.value.splice(index, 1)
      }
      
      // If this was the selected session, close it
      if (selectedSession.value && data.sessionId === selectedSession.value.id) {
        selectedSession.value = null
        messages.value = []
      }
    }
  }
  
  // Update statistics - use await to ensure it completes
  await loadStatistics()
}

// Handle auto-resolved sessions (dedicated handler for better UI updates)
const handleAutoResolved = async (data) => {
  console.log('Session auto-resolved:', data);
  
  // Update selected session if it's the one being resolved
  if (selectedSession.value && data.sessionId === selectedSession.value.id) {
    selectedSession.value.status = 'resolved'
    // Close the session automatically since it's resolved
    selectedSession.value = null
    messages.value = []
  }
  
  // Remove resolved session from active chats list immediately (for instant UI update)
  const sessionIndex = sessions.value.findIndex(s => s.id === data.sessionId)
  if (sessionIndex > -1) {
    sessions.value.splice(sessionIndex, 1)
    console.log(`✅ Removed resolved session ${data.sessionId} from active chats list immediately`);
  } else {
    console.log(`Session ${data.sessionId} not found in active chats list (may have already been removed)`);
  }
  
  // Update statistics immediately to reflect the change
  await loadStatistics()
  
  console.log(`Session ${data.sessionId} auto-resolved and removed from active chats`);
}

// Handle archived sessions - remove from active list and close if currently selected
// Status changes to 'closed' when archived
const handleSessionArchived = async (data) => {
  console.log('📦 Session archived event received (status changed to closed):', data);
  
  // Close the selected session if it's the one being archived
  if (selectedSession.value && data.sessionId === selectedSession.value.id) {
    // Update status if provided (should be 'closed')
    if (data.status) {
      selectedSession.value.status = data.status;
    }
    selectedSession.value = null
    messages.value = []
    console.log(`✅ Closed archived session ${data.sessionId} from active view`);
  }
  
  // Remove archived session from active chats list immediately
  const sessionIndex = sessions.value.findIndex(s => s.id === data.sessionId)
  if (sessionIndex > -1) {
    // Update status if provided (should be 'closed')
    if (data.status) {
      sessions.value[sessionIndex].status = data.status;
    }
    sessions.value.splice(sessionIndex, 1)
    console.log(`✅ Removed archived (closed) session ${data.sessionId} from active chats list immediately`);
  }
  
  // Remove archived session from history list immediately (if present)
  // History only shows resolved sessions, not closed/archived ones
  const historySessionIndex = historySessions.value.findIndex(s => s.id === data.sessionId)
  if (historySessionIndex > -1) {
    historySessions.value.splice(historySessionIndex, 1)
    console.log(`✅ Removed archived (closed) session ${data.sessionId} from history list immediately`);
    
    // Reload history to ensure pagination is correct
    if (activeTab.value === 'history') {
      console.log(`🔄 History tab is open - reloading history sessions to update pagination...`);
      try {
        await loadHistorySessions(historyPagination.value?.current_page || 1)
        console.log(`✅ Successfully reloaded history sessions list`);
      } catch (error) {
        console.error('❌ Error reloading history sessions:', error);
      }
    }
  }
  
  // Update statistics immediately to reflect the change
  await loadStatistics()
  
  // Reload archived modal if it's currently open (real-time update)
  if (showArchivedModal.value) {
    console.log(`🔄 Archived modal is open - reloading archived sessions list...`);
    try {
      await loadArchivedSessions(archivedPagination.value?.current_page || 1)
      console.log(`✅ Successfully reloaded archived sessions list in modal`);
    } catch (error) {
      console.error('❌ Error reloading archived sessions in modal:', error);
    }
  } else {
    console.log(`ℹ️ Archived modal is not open - skipping reload`);
  }
  
  console.log(`✅ Session ${data.sessionId} archived and status changed to closed`);
}

// Handle when messages are marked as read (via socket event)
const handleMessagesMarkedRead = (data) => {
  // Update unread count in session list
  const session = sessions.value.find(s => s.id === data.sessionId)
  if (session && data.userType === 'admin') {
    session.unread_admin_count = 0
  }
  
  // Reload statistics to update unread count in cards
  loadStatistics()
}

// Lifecycle
onMounted(async () => {
  // Check if audio was already enabled (from localStorage)
  const audioEnabled = localStorage.getItem('chat_audio_enabled') === 'true'
  
  if (audioEnabled) {
    // Audio was previously enabled - try to initialize immediately
    initAudioContext()
    unlockAudio()
    showAudioPrompt.value = false
  } else {
    // Audio not enabled yet - show the prompt banner
    showAudioPrompt.value = true
  }
  
  // Try to unlock audio immediately on page load (may work in some browsers)
  // This attempts to play a silent sound to activate audio without user interaction
  const attemptAutoUnlock = async () => {
    // Only try if page is visible and audio not manually enabled yet
    if (!document.hidden && !audioEnabled) {
      const unlocked = await unlockAudio()
      if (unlocked) {
        // Auto-unlock worked - hide prompt and save preference
        localStorage.setItem('chat_audio_enabled', 'true')
        showAudioPrompt.value = false
      }
    }
  }
  
  // Try immediately (for cases where browser allows it)
  setTimeout(attemptAutoUnlock, 100)
  
  // Also try when page becomes visible (Page Visibility API)
  document.addEventListener('visibilitychange', () => {
    if (!document.hidden && !audioEnabled) {
      attemptAutoUnlock()
    }
  }, { once: true })
  
  // Try on window focus
  window.addEventListener('focus', attemptAutoUnlock, { once: true })
  
  // Also set up listeners for user interaction as fallback
  // This ensures audio works even if auto-unlock fails
  const initAudioOnInteraction = () => {
    initAudioContext()
    unlockAudio() // Try to unlock when user interacts
    
    // If successful, save preference and hide banner
    setTimeout(() => {
      if (audioContext && audioContext.state === 'running') {
        localStorage.setItem('chat_audio_enabled', 'true')
        showAudioPrompt.value = false
      }
    }, 100)
    
    // Remove listeners after first interaction to clean up
    document.removeEventListener('click', initAudioOnInteraction)
    document.removeEventListener('keydown', initAudioOnInteraction)
    document.removeEventListener('touchstart', initAudioOnInteraction)
  }
  
  // Only set up listeners if audio not already enabled
  if (!audioEnabled) {
    // Listen for first user interaction to initialize audio (fallback)
    document.addEventListener('click', initAudioOnInteraction, { once: true })
    document.addEventListener('keydown', initAudioOnInteraction, { once: true })
    document.addEventListener('touchstart', initAudioOnInteraction, { once: true })
  }
  
  // Connect socket
  const socket = socketService.connect()
  
  // Wait for socket to connect before joining as admin
  socket.on('connect', () => {
    console.log('Socket connected, joining as admin...')
    // Join as admin
    if (admin.value) {
      socketService.adminJoin(admin.value.id, admin.value.full_name)
    }
  })
  // Load initial statistics
  await loadStatistics()
  
  await loadChatSessions()
  
  // Request notification permission on mount
  requestNotificationPermission()
  
  // Watch for when messages finish loading - auto scroll to bottom
  watch(loadingMessages, (isLoading) => {
    if (!isLoading && messages.value.length > 0) {
      // Messages just finished loading, scroll to bottom
      nextTick(() => {
        scrollToBottom(true)
      })
    }
  })
  
  // Watch for when selected session changes - scroll to bottom when switching chats
  watch(selectedSession, () => {
    if (selectedSession.value && messages.value.length > 0) {
      nextTick(() => {
        scrollToBottom(true)
      })
    }
  })

  // Watch for tab changes - load data when switching tabs
  watch(activeTab, (newTab) => {
    if (newTab === 'history') {
      loadHistorySessions()
    }
  })
  
  // Listen for socket events
  socketService.on('message:receive', handleNewMessage)
  socketService.on('chat:new-session', handleNewSession)
  socketService.on('message:new-from-member', handleNewMessageFromMember)
  socketService.on('typing:user-typing', handleTypingStart)
  socketService.on('typing:user-stopped', handleTypingStop)
  socketService.on('session:status-changed', handleStatusChanged)
  socketService.on('session:auto-resolved', handleAutoResolved)
  socketService.on('session:archived', handleSessionArchived)
  socketService.on('messages:marked-read', handleMessagesMarkedRead)
  
  // Test socket connection for admin notifications
  console.log('✅ All socket event listeners registered, including session:archived')
  console.log('🔍 Socket connection status:', socketService.isConnected())
})

onBeforeUnmount(() => {
  // Clear timeouts
  if (typingTimeout) {
    clearTimeout(typingTimeout)
  }
  if (sessionSyncTimeout) {
    clearTimeout(sessionSyncTimeout)
  }
  
  // Leave current session
  if (selectedSession.value) {
    socketService.adminLeaveSession(selectedSession.value.id)
  }
  
  // DON'T disconnect socket - keep it alive for background notifications
  // The global notification service will handle notifications when on other pages
  // socketService.disconnect() // Commented out to keep connection alive
  
  // Remove only the chat-specific event listeners
  // Keep the global notification listeners active for background notifications
  socketService.off('message:receive', handleNewMessage)
  socketService.off('typing:user-typing', handleTypingStart)
  socketService.off('typing:user-stopped', handleTypingStop)
  socketService.off('session:status-changed', handleStatusChanged)
  socketService.off('session:auto-resolved', handleAutoResolved)
  socketService.off('session:archived', handleSessionArchived)
  socketService.off('messages:marked-read', handleMessagesMarkedRead)
  
  // Note: Don't remove 'chat:new-session' and 'message:new-from-member' listeners
  // These are handled by the global notification service for background notifications
})
</script>
