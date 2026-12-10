import { defineStore } from 'pinia'
import type { NotificationItem } from '~/types/academate'

export const useNotificationsStore = defineStore('notifications', {
  state: () => ({
    items: [] as NotificationItem[],
    unreadCount: 0,
    counts: {
      all: 0,
      tenggat: 0,
      kelas: 0,
      kelompok: 0,
      sistem: 0,
    },
    loading: false,
  }),

  actions: {
    async fetchNotifications(category: 'all' | 'tenggat' | 'kelas' | 'kelompok' | 'sistem' = 'all') {
      const { apiFetch } = useApi()
      const shell = useAppShellStore()
      this.loading = true
      try {
        const res = await apiFetch<{
          data: NotificationItem[]
          unread_count: number
          counts: { all: number; tenggat: number; kelas: number; kelompok: number; sistem: number }
        }>('/notifications', {
          query: { category },
        })
        this.items = res.data
        this.unreadCount = res.unread_count
        this.counts = res.counts
        shell.sidebarCounts.unread_notifications_count = res.unread_count
      } finally {
        this.loading = false
      }
    },

    async markAsRead(id: number) {
      const { apiFetch } = useApi()
      const shell = useAppShellStore()
      const target = this.items.find((n) => n.id === id)
      const wasUnread = target && !target.is_read
      await apiFetch(`/notifications/${id}/read`, { method: 'PATCH' })
      if (target) target.is_read = true
      if (wasUnread) {
        this.unreadCount = Math.max(0, this.unreadCount - 1)
        this.counts.all = Math.max(0, this.counts.all - 1)
        if (target && target.category in this.counts) {
          this.counts[target.category] = Math.max(0, this.counts[target.category] - 1)
        }
        shell.sidebarCounts.unread_notifications_count = this.unreadCount
      }
    },

    async markAllAsRead() {
      const { apiFetch } = useApi()
      const shell = useAppShellStore()
      await apiFetch('/notifications/read-all', { method: 'POST' })
      this.items = this.items.map((n) => ({ ...n, is_read: true }))
      this.unreadCount = 0
      this.counts = { all: 0, tenggat: 0, kelas: 0, kelompok: 0, sistem: 0 }
      shell.sidebarCounts.unread_notifications_count = 0
    },
  },
})
