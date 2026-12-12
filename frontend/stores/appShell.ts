import { defineStore } from 'pinia'
import type { DashboardSummary } from '~/types/academate'

export const useAppShellStore = defineStore('appShell', {
  state: () => ({
    sidebarCounts: {
      classes_count: 0,
      active_assignments_count: 0,
      workspaces_count: 0,
      unread_notifications_count: 0,
    },
    telegramStatus: {
      is_connected: false,
      is_active: false,
      telegram_username: null as string | null,
    },
    searchModalOpen: false,
    notificationModalOpen: false,
    classModalOpen: false,
    classModalTab: 'join' as 'join' | 'create',
    classJoinModalOpen: false,
    classCreateModalOpen: false,
    agendaModalOpen: false,
    agendaModalTab: 'task' as 'task' | 'schedule',
    agendaScheduleAction: 'create' as 'create' | 'status',
    agendaDefaultDate: '' as string,
    agendaDefaultClassId: null as number | null,
    taskModalOpen: false,
    taskDefaultDate: '' as string,
    taskDefaultClassId: null as number | null,
    scheduleCreateModalOpen: false,
    scheduleCreateDefaultDate: '' as string,
    scheduleCreateDefaultClassId: null as number | null,
    scheduleStatusModalOpen: false,
    scheduleStatusDefaultClassId: null as number | null,
    logoutModalOpen: false,
    profileMenuOpen: false,
    refreshTick: 0,
  }),

  actions: {
    applyDashboardSummary(summary: DashboardSummary) {
      this.sidebarCounts = { ...summary.sidebar_counts }
      this.telegramStatus = { ...summary.telegram }
    },

    async refreshCounts() {
      const auth = useAuthStore()
      if (!auth.isAuthenticated || !auth.isProfileCompleted) return
      const { apiFetch } = useApi()
      try {
        const res = await apiFetch<{ data: DashboardSummary }>('/dashboard/summary')
        this.applyDashboardSummary(res.data)
      } catch {
        // silent background refresh
      }
    },

    triggerRefresh() {
      this.refreshTick++
      this.refreshCounts()
    },

    openSearch() {
      this.searchModalOpen = true
    },

    openNotifications() {
      this.notificationModalOpen = true
    },

    openClassModal(tab: 'join' | 'create' = 'join') {
      this.classModalTab = tab
      this.classModalOpen = true
    },

    openClassJoinModal() {
      this.classJoinModalOpen = true
    },

    openClassCreateModal() {
      this.classCreateModalOpen = true
    },

    openAgendaModal(options?: {
      tab?: 'task' | 'schedule'
      date?: string
      classId?: number | null
      scheduleAction?: 'create' | 'status'
    }) {
      this.agendaModalTab = options?.tab || 'task'
      this.agendaScheduleAction = options?.scheduleAction || 'create'
      this.agendaDefaultDate = options?.date || ''
      this.agendaDefaultClassId = options?.classId ?? null
      this.agendaModalOpen = true
    },

    openTaskModal(options?: { date?: string; classId?: number | null }) {
      this.taskDefaultDate = options?.date || ''
      this.taskDefaultClassId = options?.classId ?? null
      this.taskModalOpen = true
    },

    openScheduleCreateModal(options?: { date?: string; classId?: number | null }) {
      this.scheduleCreateDefaultDate = options?.date || ''
      this.scheduleCreateDefaultClassId = options?.classId ?? null
      this.scheduleCreateModalOpen = true
    },

    openScheduleStatusModal(options?: { classId?: number | null }) {
      this.scheduleStatusDefaultClassId = options?.classId ?? null
      this.scheduleStatusModalOpen = true
    },
  },
})
