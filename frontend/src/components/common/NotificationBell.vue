<template>
  <div class="notification-bell" ref="bellRef">
    <!-- Bell icon button -->
    <button
      class="btn btn-link nav-link notification-bell-btn"
      @click="toggleDropdown"
      title="Notifications"
      type="button"
    >
      <i class="bi bi-bell-fill"></i>
      <span v-if="unreadCount > 0" class="notification-badge">
        {{ unreadCount > 99 ? '99+' : unreadCount }}
      </span>
    </button>

    <!-- Dropdown panel -->
    <div v-if="isOpen" class="notification-dropdown">
      <div class="notification-header">
        <h6 class="mb-0">Notifications</h6>
        <button
          v-if="unreadCount > 0"
          class="btn btn-link btn-sm p-0 text-decoration-none"
          @click="handleMarkAllRead"
        >
          Mark all read
        </button>
      </div>

      <!-- Loading state -->
      <div v-if="loading" class="notification-loading">
        <div class="spinner-border spinner-border-sm text-secondary" role="status"></div>
        <span class="ms-2 text-muted">Loading…</span>
      </div>

      <!-- Empty state -->
      <div v-else-if="notifications.length === 0" class="notification-empty">
        <i class="bi bi-bell-slash text-muted"></i>
        <p class="text-muted mb-0 mt-2">No notifications yet</p>
      </div>

      <!-- Notification list -->
      <ul v-else class="notification-list">
        <li
          v-for="notification in notifications"
          :key="notification.id"
          class="notification-item"
          :class="{ unread: !notification.read_at }"
          @click="handleNotificationClick(notification)"
        >
          <div class="notification-icon-wrapper">
            <i
              class="bi"
              :class="getIcon(notification.data)"
            ></i>
          </div>
          <div class="notification-content">
            <p class="notification-message mb-0">{{ notification.data.message }}</p>
            <small class="notification-time text-muted">{{ timeAgo(notification.created_at) }}</small>
          </div>
          <span
            v-if="!notification.read_at"
            class="notification-dot"
          ></span>
        </li>
      </ul>

      <!-- Footer -->
      <div v-if="notifications.length > 0" class="notification-footer">
        <small class="text-muted">
          {{ unreadCount }} unread · {{ pagination.total }} total
        </small>
      </div>
    </div>
  </div>
</template>

<script>
import { ref, onMounted, onBeforeUnmount, watch } from 'vue'
import { useRouter } from 'vue-router'
import ApiService from '../../services/api.js'

export default {
  name: 'NotificationBell',
  props: {
    /** Polling interval in milliseconds (default 45 seconds) */
    pollInterval: {
      type: Number,
      default: 45000
    }
  },
  setup(props) {
    const router = useRouter()
    const bellRef = ref(null)
    const isOpen = ref(false)
    const loading = ref(false)
    const unreadCount = ref(0)
    const notifications = ref([])
    const pagination = ref({ current_page: 1, last_page: 1, total: 0 })
    let pollTimer = null

    // ─── Fetch unread count (lightweight, for polling) ──────
    async function fetchUnreadCount() {
      try {
        const res = await ApiService.getUnreadNotificationCount()
        if (res.success) {
          unreadCount.value = res.unread_count
        }
      } catch (e) {
        // silent — polling shouldn't break the UI
      }
    }

    // ─── Fetch full notification list ───────────────────────
    async function fetchNotifications() {
      loading.value = true
      try {
        const res = await ApiService.getNotifications(1, 20)
        if (res.success) {
          notifications.value = res.data
          unreadCount.value = res.unread_count
          pagination.value = res.pagination
        }
      } catch (e) {
        console.error('Failed to load notifications:', e)
      } finally {
        loading.value = false
      }
    }

    // ─── Toggle dropdown ────────────────────────────────────
    function toggleDropdown() {
      isOpen.value = !isOpen.value
      if (isOpen.value) {
        fetchNotifications()
      }
    }

    // ─── Click a notification → mark read + navigate ────────
    async function handleNotificationClick(notification) {
      if (!notification.read_at) {
        try {
          await ApiService.markNotificationAsRead(notification.id)
          notification.read_at = new Date().toISOString()
          unreadCount.value = Math.max(0, unreadCount.value - 1)
        } catch (e) { /* ignore */ }
      }

      // Navigate to the relevant page based on notification type
      const data = notification.data || {}
      if (data.type === 'low_stock' && data.inventory_id) {
        router.push('/inventory')
      }

      isOpen.value = false
    }

    // ─── Mark all as read ───────────────────────────────────
    async function handleMarkAllRead() {
      try {
        await ApiService.markAllNotificationsAsRead()
        notifications.value.forEach(n => {
          n.read_at = n.read_at || new Date().toISOString()
        })
        unreadCount.value = 0
      } catch (e) {
        console.error('Failed to mark all read:', e)
      }
    }

    // ─── Outside-click to close ─────────────────────────────
    function handleOutsideClick(e) {
      if (bellRef.value && !bellRef.value.contains(e.target)) {
        isOpen.value = false
      }
    }

    // ─── Time-ago helper ────────────────────────────────────
    function timeAgo(dateStr) {
      const now = new Date()
      const date = new Date(dateStr)
      const seconds = Math.floor((now - date) / 1000)

      if (seconds < 60) return 'just now'
      const minutes = Math.floor(seconds / 60)
      if (minutes < 60) return `${minutes}m ago`
      const hours = Math.floor(minutes / 60)
      if (hours < 24) return `${hours}h ago`
      const days = Math.floor(hours / 24)
      if (days < 7) return `${days}d ago`
      return date.toLocaleDateString()
    }

    // ─── Icon by notification type ──────────────────────────
    function getIcon(data) {
      if (!data) return 'bi-bell'
      if (data.urgency === 'critical') return 'bi-exclamation-triangle-fill text-danger'
      if (data.type === 'low_stock') return 'bi-box-seam text-warning'
      return 'bi-bell text-info'
    }

    // ─── Lifecycle ──────────────────────────────────────────
    onMounted(() => {
      fetchUnreadCount()
      pollTimer = setInterval(fetchUnreadCount, props.pollInterval)
      document.addEventListener('click', handleOutsideClick)
    })

    onBeforeUnmount(() => {
      if (pollTimer) clearInterval(pollTimer)
      document.removeEventListener('click', handleOutsideClick)
    })

    return {
      bellRef,
      isOpen,
      loading,
      unreadCount,
      notifications,
      pagination,
      toggleDropdown,
      handleNotificationClick,
      handleMarkAllRead,
      timeAgo,
      getIcon
    }
  }
}
</script>

<style scoped>
.notification-bell {
  position: relative;
}

.notification-bell-btn {
  color: rgba(255, 255, 255, 0.8) !important;
  font-size: 1.15rem;
  padding: 0.5rem 0.65rem;
  border-radius: var(--r-sm, 6px);
  transition: all 0.2s ease;
  text-decoration: none;
  line-height: 1;
  position: relative;
}

.notification-bell-btn:hover {
  color: #ffffff !important;
  background-color: rgba(255, 255, 255, 0.1);
  transform: translateY(-1px);
}

.notification-badge {
  position: absolute;
  top: 2px;
  right: 0;
  background: #ef4444;
  color: #fff;
  font-size: 0.65rem;
  font-weight: 700;
  min-width: 18px;
  height: 18px;
  line-height: 18px;
  text-align: center;
  border-radius: 9px;
  padding: 0 4px;
  pointer-events: none;
}

/* ─── Dropdown ─────────────────────────────────────────── */
.notification-dropdown {
  position: absolute;
  top: calc(100% + 8px);
  right: 0;
  width: 360px;
  max-height: 480px;
  background: #fff;
  border-radius: 12px;
  box-shadow: 0 10px 40px rgba(0, 0, 0, 0.15);
  z-index: 1050;
  overflow: hidden;
  display: flex;
  flex-direction: column;
}

.notification-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 14px 16px;
  border-bottom: 1px solid #e5e7eb;
}

.notification-header h6 {
  font-weight: 700;
  font-size: 0.95rem;
}

.notification-loading,
.notification-empty {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 32px 16px;
}

.notification-empty i {
  font-size: 2rem;
}

/* ─── List ─────────────────────────────────────────────── */
.notification-list {
  list-style: none;
  margin: 0;
  padding: 0;
  overflow-y: auto;
  max-height: 360px;
}

.notification-item {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  padding: 12px 16px;
  cursor: pointer;
  transition: background 0.15s ease;
  position: relative;
  border-bottom: 1px solid #f3f4f6;
}

.notification-item:hover {
  background: #f9fafb;
}

.notification-item.unread {
  background: #eff6ff;
}

.notification-item.unread:hover {
  background: #dbeafe;
}

.notification-icon-wrapper {
  flex-shrink: 0;
  width: 32px;
  height: 32px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 8px;
  background: #f3f4f6;
  font-size: 0.95rem;
}

.notification-item.unread .notification-icon-wrapper {
  background: #fef3c7;
}

.notification-content {
  flex: 1;
  min-width: 0;
}

.notification-message {
  font-size: 0.85rem;
  color: #374151;
  line-height: 1.4;
  word-wrap: break-word;
}

.notification-time {
  font-size: 0.75rem;
}

.notification-dot {
  flex-shrink: 0;
  width: 8px;
  height: 8px;
  border-radius: 50%;
  background: #3b82f6;
  margin-top: 6px;
}

/* ─── Footer ───────────────────────────────────────────── */
.notification-footer {
  padding: 10px 16px;
  border-top: 1px solid #e5e7eb;
  text-align: center;
}

/* ─── Responsive ───────────────────────────────────────── */
@media (max-width: 576px) {
  .notification-dropdown {
    width: calc(100vw - 24px);
    right: -60px;
  }
}
</style>
