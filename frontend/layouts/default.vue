<template>
  <div class="min-h-screen bg-dc-bg text-white flex">
    <!-- Desktop Fixed Sidebar -->
    <aside class="hidden lg:flex lg:w-64 lg:flex-col lg:fixed lg:inset-y-0 bg-dc-deep border-r border-dc-border z-30">
      <div class="p-4 border-b border-dc-border/70">
        <NuxtLink to="/dashboard" class="inline-flex w-full items-center justify-center rounded-2xl bg-white px-4 py-2.5 shadow-sm">
          <img src="/images/academate-logo-full.png" alt="Academate" class="h-8 w-auto object-contain" />
        </NuxtLink>
      </div>

      <div class="flex-1 overflow-y-auto px-3 py-4 space-y-1">
        <div class="px-3 pb-1.5 text-[10px] font-bold uppercase tracking-wider text-dc-fgLight">
          MENU UTAMA
        </div>

        <NuxtLink
          v-for="item in navItems"
          :key="item.to"
          :to="item.to"
          :class="[
            'flex items-center justify-between gap-2 rounded-xl px-3.5 py-2.5 text-xs font-semibold transition-all',
            isActive(item.to)
              ? 'bg-dc-primary text-white shadow-dc-primary'
              : 'text-dc-fgMuted hover:bg-dc-surface2 hover:text-white',
          ]"
        >
          <span class="flex items-center gap-3">
            <component :is="item.icon" class="h-4 w-4 shrink-0" />
            <span>{{ item.label }}</span>
          </span>
          <span
            v-if="item.badge !== undefined && item.badge > 0"
            :class="[
              'rounded-full px-2 py-0.5 font-mono text-[10px] font-bold',
              isActive(item.to)
                ? 'bg-white/20 text-white'
                : 'bg-dc-surface2 text-dc-body border border-dc-border',
            ]"
          >
            {{ item.badge }}
          </span>
        </NuxtLink>
      </div>

      <!-- Telegram Widget -->
      <div class="px-3 pb-3">
        <NuxtLink
          to="/settings#telegram"
          class="block rounded-2xl bg-dc-surface border border-dc-border p-3.5 hover:border-dc-cyan/50 transition"
        >
          <div class="flex items-center justify-between gap-2">
            <span class="flex items-center gap-2 text-xs font-bold text-white">
              <Send class="h-3.5 w-3.5 text-dc-cyan" />
              Telegram
            </span>
            <CommonStatusBadge :variant="shell.telegramStatus.is_connected ? 'mint' : 'neutral'">
              {{ shell.telegramStatus.is_connected ? 'Aktif' : 'Belum' }}
            </CommonStatusBadge>
          </div>
          <p class="mt-1.5 text-[11px] text-dc-fgMuted truncate">
            {{
              shell.telegramStatus.is_connected
                ? `Terhubung ke ${shell.telegramStatus.telegram_username || 'Telegram'}`
                : 'Klik untuk hubungkan bot'
            }}
          </p>
        </NuxtLink>
      </div>

      <!-- Footer Links -->
      <div class="p-3 border-t border-dc-border space-y-1">
        <NuxtLink
          to="/settings"
          :class="[
            'flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-xs font-semibold transition',
            isActive('/settings')
              ? 'bg-dc-primary text-white shadow-dc-primary'
              : 'text-dc-fgMuted hover:bg-dc-surface2 hover:text-white',
          ]"
        >
          <Settings class="h-4 w-4" />
          <span>Pengaturan</span>
        </NuxtLink>

        <button
          type="button"
          class="flex w-full items-center gap-3 rounded-xl px-3.5 py-2.5 text-xs font-semibold text-dc-fgMuted hover:bg-dc-danger/15 hover:text-red-300 transition"
          @click="shell.logoutModalOpen = true"
        >
          <LogOut class="h-4 w-4" />
          <span>Keluar</span>
        </button>
      </div>
    </aside>

    <!-- Main Column -->
    <div class="flex-1 lg:pl-64 flex flex-col min-w-0 overflow-x-clip">
      <!-- Topbar (Desktop & Mobile) -->
      <header class="sticky top-0 z-30 h-16 bg-dc-deep/90 backdrop-blur-xl border-b border-dc-border px-4 lg:px-7 flex items-center justify-between gap-3">
        <!-- Mobile Brand Logo -->
        <NuxtLink to="/dashboard" class="lg:hidden inline-flex items-center rounded-xl bg-white px-2.5 py-1.5 shadow-sm shrink-0">
          <img src="/images/academate-logo-full.png" alt="Academate" class="h-6 w-auto object-contain" />
        </NuxtLink>

        <!-- Desktop Global Search Trigger -->
        <button
          type="button"
          class="hidden lg:flex items-center justify-between gap-3 w-full max-w-md rounded-xl bg-dc-canvas border border-dc-border px-3.5 py-2 text-xs text-dc-fgMuted hover:border-dc-primary/60 transition"
          @click="shell.openSearch()"
        >
          <span class="flex items-center gap-2.5 truncate">
            <Search class="h-4 w-4 text-dc-fgLight shrink-0" />
            <span class="truncate">Cari kelas, materi, tugas, atau catatan...</span>
          </span>
          <span class="rounded bg-dc-surface2 border border-dc-border px-1.5 py-0.5 font-mono text-[10px] text-dc-fgMuted">
            Cari
          </span>
        </button>

        <!-- Right Controls -->
        <div class="flex items-center gap-2.5 ml-auto">
          <!-- Mobile Search Button -->
          <button
            type="button"
            class="lg:hidden flex h-9 w-9 items-center justify-center rounded-xl bg-dc-surface border border-dc-border text-dc-body hover:text-white"
            aria-label="Pencarian cepat"
            @click="shell.openSearch()"
          >
            <Search class="h-4 w-4" />
          </button>

          <!-- Timezone Pill -->
          <div class="hidden sm:inline-flex items-center gap-1.5 rounded-xl bg-dc-surface border border-dc-border px-3 py-1.5 font-mono text-[11px] font-semibold text-dc-body">
            <Clock class="h-3.5 w-3.5 text-dc-fgMuted" />
            <span>{{ tzShortLabel }}</span>
          </div>

          <!-- Notifications Bell -->
          <button
            type="button"
            class="relative flex h-9 items-center gap-1.5 rounded-xl bg-dc-surface border border-dc-border px-2.5 text-dc-body hover:border-dc-primary/60 hover:text-white transition"
            aria-label="Notifikasi"
            @click="shell.openNotifications()"
          >
            <Bell class="h-4 w-4" />
            <span
              v-if="shell.sidebarCounts.unread_notifications_count > 0"
              class="rounded-full bg-dc-primary px-1.5 py-0.2 font-mono text-[10px] font-bold text-white"
            >
              {{ shell.sidebarCounts.unread_notifications_count }}
            </span>
          </button>

          <!-- Profile Dropdown Trigger -->
          <div class="relative" ref="profileRef">
            <button
              type="button"
              class="flex items-center gap-2.5 rounded-xl bg-dc-surface border border-dc-border p-1 lg:pr-3 hover:border-dc-primary/60 transition"
              @click="shell.profileMenuOpen = !shell.profileMenuOpen"
            >
              <img
                v-if="auth.user?.avatar_url && !avatarLoadError"
                :src="auth.user.avatar_url"
                :alt="auth.user?.name || 'Avatar'"
                referrerpolicy="no-referrer"
                class="h-7 w-7 rounded-full object-cover border border-dc-border"
                @error="avatarLoadError = true"
              />
              <span v-else class="flex h-7 w-7 items-center justify-center rounded-full bg-dc-primary font-bold text-[11px] text-white">
                {{ auth.initials }}
              </span>
              <div class="hidden lg:block text-left leading-tight">
                <div class="text-xs font-bold text-white">{{ auth.shortName }}</div>
                <div class="text-[10px] text-dc-fgMuted">Mahasiswa</div>
              </div>
              <ChevronDown class="hidden lg:block h-3.5 w-3.5 text-dc-fgMuted" />
            </button>

            <!-- Profile Dropdown (2.2A) -->
            <div
              v-if="shell.profileMenuOpen"
              class="absolute right-0 mt-2 w-64 dc-glass rounded-2xl p-4 z-50 space-y-3"
            >
              <div>
                <div class="text-sm font-bold text-white truncate">{{ auth.user?.name }}</div>
                <div class="text-[11px] text-dc-fgMuted font-mono mt-0.5 truncate">
                  {{ auth.user?.nim || 'NIM belum diisi' }} · {{ auth.user?.study_program || 'Prodi belum diisi' }}
                </div>
              </div>
              <div class="space-y-1.5 pt-1 border-t border-dc-border">
                <NuxtLink
                  to="/settings"
                  class="flex items-center gap-2.5 rounded-xl bg-dc-surface2 px-3 py-2 text-xs font-semibold text-dc-body hover:text-white transition"
                  @click="shell.profileMenuOpen = false"
                >
                  <Settings class="h-3.5 w-3.5 text-dc-primary" />
                  Pengaturan Akun
                </NuxtLink>
                <NuxtLink
                  to="/settings#telegram"
                  class="flex items-center gap-2.5 rounded-xl bg-dc-surface2 px-3 py-2 text-xs font-semibold text-dc-body hover:text-white transition"
                  @click="shell.profileMenuOpen = false"
                >
                  <Send class="h-3.5 w-3.5 text-dc-cyan" />
                  Pengingat Telegram
                </NuxtLink>
                <button
                  type="button"
                  class="flex w-full items-center gap-2.5 rounded-xl bg-dc-danger/15 border border-dc-danger/35 px-3 py-2 text-xs font-semibold text-red-300 hover:text-white transition"
                  @click="handleOpenLogoutFromMenu"
                >
                  <LogOut class="h-3.5 w-3.5" />
                  Keluar
                </button>
              </div>
            </div>
          </div>
        </div>
      </header>

      <!-- Page Content -->
      <main class="flex-1 min-w-0 p-4 sm:p-6 lg:p-7 pb-24 lg:pb-8 max-w-[1400px] w-full mx-auto">
        <slot />
      </main>
    </div>

    <!-- Mobile Bottom Navigation Bar (5 Tabs per M1.2) -->
    <nav class="lg:hidden fixed bottom-0 inset-x-0 z-40 bg-dc-deep/95 backdrop-blur-xl border-t border-dc-border px-2 py-1.5 grid grid-cols-5 gap-1">
      <NuxtLink
        v-for="item in mobileNavItems"
        :key="item.to"
        :to="item.to"
        :class="[
          'flex flex-col items-center justify-center gap-0.5 rounded-xl py-1.5 text-[10px] font-semibold transition',
          isActive(item.to)
            ? 'bg-dc-primary text-white shadow-dc-primary'
            : 'text-dc-fgMuted hover:text-white',
        ]"
      >
        <component :is="item.icon" class="h-4 w-4" />
        <span class="truncate">{{ item.label }}</span>
      </NuxtLink>
    </nav>

    <!-- Global Overlays -->
    <OverlaysQuickSearchModal />
    <OverlaysNotificationModal />
    <OverlaysClassActionModal />
    <OverlaysClassJoinModal />
    <OverlaysClassCreateModal />
    <OverlaysTaskCreateModal />
    <OverlaysScheduleCreateModal />
    <OverlaysScheduleStatusModal />
    <OverlaysAgendaActionModal />
    <OverlaysLogoutConfirmModal />
  </div>
</template>

<script setup lang="ts">
import {
  Bell,
  BookOpen,
  Calendar,
  CheckSquare,
  ChevronDown,
  Clock,
  FileText,
  LayoutGrid,
  LogOut,
  Search,
  Send,
  Settings,
  Users,
} from 'lucide-vue-next'

const route = useRoute()
const auth = useAuthStore()
const shell = useAppShellStore()
const { tzShortLabel } = useDateTime()

const profileRef = ref<HTMLElement | null>(null)
const avatarLoadError = ref(false)

watch(
  () => auth.user?.avatar_url,
  () => {
    avatarLoadError.value = false
  }
)

const navItems = computed(() => [
  { label: 'Beranda', to: '/dashboard', icon: LayoutGrid },
  { label: 'Ruang Kelas', to: '/classrooms', icon: BookOpen, badge: shell.sidebarCounts.classes_count },
  { label: 'Jadwal & Kalender', to: '/schedules', icon: Calendar },
  { label: 'Tugas Akademik', to: '/assignments', icon: CheckSquare, badge: shell.sidebarCounts.active_assignments_count },
  { label: 'Workspace Kelompok', to: '/workspaces', icon: Users, badge: shell.sidebarCounts.workspaces_count },
  { label: 'Bank Catatan', to: '/notes', icon: FileText },
])

const mobileNavItems = [
  { label: 'Beranda', to: '/dashboard', icon: LayoutGrid },
  { label: 'Kelas', to: '/classrooms', icon: BookOpen },
  { label: 'Jadwal', to: '/schedules', icon: Calendar },
  { label: 'Kelompok', to: '/workspaces', icon: Users },
  { label: 'Catatan', to: '/notes', icon: FileText },
]

function isActive(target: string): boolean {
  if (target === '/dashboard') return route.path === '/dashboard'
  return route.path === target || route.path.startsWith(`${target}/`)
}

function handleOpenLogoutFromMenu() {
  shell.profileMenuOpen = false
  shell.logoutModalOpen = true
}

function handleClickOutside(e: MouseEvent) {
  if (shell.profileMenuOpen && profileRef.value && !profileRef.value.contains(e.target as Node)) {
    shell.profileMenuOpen = false
  }
}

onMounted(() => {
  document.addEventListener('click', handleClickOutside)
  if (auth.isAuthenticated) {
    shell.refreshCounts()
  }
})

onBeforeUnmount(() => {
  document.removeEventListener('click', handleClickOutside)
})
</script>
