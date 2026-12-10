<template>
  <CommonBaseModal v-model="shell.notificationModalOpen" title="Notifikasi" size="md">
    <div class="space-y-4">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="dc-tab-track overflow-x-auto max-w-full">
          <button
            v-for="tab in tabs"
            :key="tab.key"
            type="button"
            :class="['dc-tab-item', activeCategory === tab.key ? 'dc-tab-item-active' : '']"
            @click="selectCategory(tab.key)"
          >
            {{ tab.label }}
          </button>
        </div>

        <button
          v-if="notifStore.unreadCount > 0"
          type="button"
          class="text-[11px] font-semibold text-dc-cyan hover:underline"
          @click="notifStore.markAllAsRead()"
        >
          Tandai Semua Dibaca
        </button>
      </div>

      <div v-if="notifStore.loading" class="py-8 flex items-center justify-center gap-2 text-xs text-dc-fgMuted">
        <Loader2 class="h-4 w-4 animate-spin text-dc-primary" />
        Memuat notifikasi...
      </div>

      <div v-else-if="notifStore.items.length === 0" class="py-8 text-center text-xs text-dc-fgMuted">
        Belum ada notifikasi pada kategori ini.
      </div>

      <div v-else class="space-y-2.5 max-h-[55vh] overflow-y-auto pr-1">
        <button
          v-for="item in notifStore.items"
          :key="item.id"
          type="button"
          :class="[
            'w-full text-left rounded-xl p-3.5 border transition',
            item.is_read
              ? 'bg-dc-surface2/60 border-dc-border opacity-80 hover:opacity-100'
              : 'bg-dc-surface2 border-dc-primary/45 hover:border-dc-primary',
          ]"
          @click="handleClick(item)"
        >
          <div class="flex items-start justify-between gap-2">
            <span class="text-xs font-bold text-white">{{ item.title }}</span>
            <span v-if="!item.is_read" class="mt-1 h-2 w-2 shrink-0 rounded-full bg-dc-mint shadow-[0_0_6px_#00FFAA]" />
          </div>
          <p class="text-[11px] text-dc-fgMuted mt-1 leading-relaxed">
            {{ item.message }} · {{ formatRelativeTime(item.created_at) }}
          </p>
        </button>
      </div>
    </div>
  </CommonBaseModal>
</template>

<script setup lang="ts">
import { Loader2 } from 'lucide-vue-next'
import type { NotificationItem } from '~/types/academate'

const shell = useAppShellStore()
const notifStore = useNotificationsStore()
const { formatRelativeTime } = useDateTime()

const activeCategory = ref<'all' | 'tenggat' | 'kelas' | 'kelompok'>('all')

const tabs = computed(() => [
  { key: 'all' as const, label: `Semua (${notifStore.counts.all})` },
  { key: 'tenggat' as const, label: 'Tenggat' },
  { key: 'kelas' as const, label: 'Kelas' },
  { key: 'kelompok' as const, label: 'Kelompok' },
])

watch(
  () => shell.notificationModalOpen,
  (open) => {
    if (open) {
      notifStore.fetchNotifications(activeCategory.value)
    }
  }
)

function selectCategory(cat: typeof activeCategory.value) {
  activeCategory.value = cat
  notifStore.fetchNotifications(cat)
}

async function handleClick(item: NotificationItem) {
  await notifStore.markAsRead(item.id)
  shell.notificationModalOpen = false

  switch (item.notifiable_type) {
    case 'Task':
      await navigateTo('/assignments')
      break
    case 'ClassMaterial':
      await navigateTo('/classrooms')
      break
    case 'Workspace':
      if (item.notifiable_id) await navigateTo(`/workspaces/${item.notifiable_id}`)
      else await navigateTo('/workspaces')
      break
    case 'WorkspaceTask':
      await navigateTo('/workspaces')
      break
    case 'Note':
      if (item.notifiable_id) await navigateTo(`/notes/${item.notifiable_id}`)
      else await navigateTo('/notes')
      break
    default:
      break
  }
}
</script>
