<template>
  <div class="space-y-6">
    <!-- Header (4.3 / M1.5) -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
      <div>
        <h1 class="text-2xl font-bold text-white">Tugas Akademik</h1>
        <p class="text-xs text-dc-fgMuted mt-1">Kelola tenggat tugas kelas maupun tugas kelompok Anda</p>
      </div>
      <button type="button" class="dc-btn-primary text-xs self-start sm:self-auto" @click="shell.openAgendaModal({ tab: 'task' })">
        <Plus class="h-4 w-4" />
        Tambah Tugas
      </button>
    </div>

    <!-- Filter Row -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
      <div class="dc-tab-track overflow-x-auto max-w-full">
        <button
          v-for="tab in tabs"
          :key="tab.key"
          type="button"
          :class="['dc-tab-item', activeTab === tab.key ? 'dc-tab-item-active' : '']"
          @click="selectTab(tab.key)"
        >
          {{ tab.label }}
        </button>
      </div>

      <div class="flex flex-wrap items-center gap-2.5">
        <div class="w-48">
          <CommonBaseSelect
            v-model="selectedClassId"
            :options="classSelectOptions"
            size="sm"
            placeholder="Semua Kelas"
          />
        </div>

        <div class="relative w-full sm:w-60">
          <Search class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-3.5 w-3.5 text-dc-fgLight" />
          <input v-model="search" type="text" placeholder="Cari tugas..." class="dc-input pl-9 py-2 text-xs" />
        </div>
      </div>
    </div>

    <!-- Loading -->
    <div v-if="loading && items.length === 0" class="grid gap-6 lg:grid-cols-12">
      <div class="min-w-0 lg:col-span-7 space-y-3">
        <div v-for="i in 4" :key="i" class="dc-card rounded-2xl h-20 animate-pulse bg-dc-surface2/50" />
      </div>
      <div class="hidden lg:block lg:col-span-5 dc-card rounded-2xl h-80 animate-pulse bg-dc-surface2/50" />
    </div>

    <CommonEmptyState
      v-else-if="items.length === 0"
      title="Belum ada tugas di kategori ini"
      description="Tambahkan tugas baru atau ubah filter untuk melihat daftar tugas Anda."
    />

    <!-- 2-Column Layout -->
    <div v-else class="grid gap-6 lg:grid-cols-12 items-start">
      <!-- Left List -->
      <div class="min-w-0 lg:col-span-7 space-y-3">
        <div
          v-for="item in items"
          :key="`${item.item_type}-${item.id}`"
          :class="[
            'dc-card rounded-2xl p-4 flex items-center justify-between gap-3 cursor-pointer transition',
            isSelected(item) ? 'border-dc-primary shadow-dc-primary' : 'hover:border-dc-primary/50',
          ]"
          @click="openItem(item)"
        >
          <div class="flex items-start gap-3 min-w-0">
            <button
              type="button"
              :class="[
                'mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-md border transition',
                item.my_status === 'done'
                  ? 'bg-dc-mint/20 border-dc-mint text-dc-mint'
                  : 'bg-dc-canvas border-dc-border hover:border-dc-mint',
              ]"
              title="Ubah status selesai"
              @click.stop="quickToggleDone(item)"
            >
              <Check v-if="item.my_status === 'done'" class="h-3.5 w-3.5" />
            </button>

            <div class="min-w-0">
              <div
                :class="[
                  'text-xs sm:text-sm font-bold truncate',
                  item.my_status === 'done' ? 'text-dc-fgMuted line-through' : 'text-white',
                ]"
              >
                {{ item.title }}
              </div>
              <div class="text-[11px] text-dc-fgMuted mt-0.5 truncate">
                {{ item.workspace_name ? `${item.workspace_name} · ` : '' }}{{ item.class_name }} ·
                {{ formatDueReadable(item.due_date) }}
              </div>
            </div>
          </div>

          <CommonStatusBadge :variant="statusBadgeVariant(item)">
            {{ statusBadgeText(item) }}
          </CommonStatusBadge>
        </div>
      </div>

      <!-- Desktop Right Detail Panel -->
      <aside class="hidden lg:block min-w-0 lg:col-span-5 dc-card rounded-2xl p-5 lg:sticky lg:top-24">
        <AssignmentsAssignmentDetailContent
          v-if="selectedItem"
          :item="selectedItem"
          :owner-class-ids="ownerClassIds"
          @updated="handleDetailUpdated"
          @deleted="handleDetailDeleted"
        />
        <div v-else class="py-12 text-center text-xs text-dc-fgMuted">
          Pilih salah satu tugas di sebelah kiri untuk melihat detailnya.
        </div>
      </aside>
    </div>

    <!-- Mobile Detail Bottom-Sheet Modal (M3.9) -->
    <CommonBaseModal v-model="mobileDetailOpen" title="Detail Tugas" size="lg" class="lg:hidden">
      <AssignmentsAssignmentDetailContent
        v-if="selectedItem"
        :item="selectedItem"
        :owner-class-ids="ownerClassIds"
        @updated="handleDetailUpdated"
        @deleted="handleDetailDeleted"
        @close="mobileDetailOpen = false"
      />
    </CommonBaseModal>
  </div>
</template>

<script setup lang="ts">
import { Check, Plus, Search } from 'lucide-vue-next'
import type { BaseSelectOption } from '~/components/common/BaseSelect.vue'
import { extractApiError } from '~/composables/useApi'
import type { AssignmentItem, Classroom } from '~/types/academate'

definePageMeta({
  middleware: 'auth',
})

const route = useRoute()
const shell = useAppShellStore()
const { apiFetch } = useApi()
const { formatDueBadge, formatDueReadable } = useDateTime()
const toast = useToast()

const classrooms = ref<Classroom[]>([])
const items = ref<AssignmentItem[]>([])
const counts = ref({ all: 0, active: 0, class: 0, group: 0, done: 0 })
const activeTab = ref<'all' | 'active' | 'class' | 'group' | 'done'>('all')
const selectedClassId = ref<number | null>(null)
const search = ref('')
const loading = ref(false)

const selectedKey = ref<string | null>(null)
const mobileDetailOpen = ref(false)

const ownerClassIds = computed(() =>
  classrooms.value.filter((c) => c.my_role === 'owner').map((c) => c.id)
)

const classSelectOptions = computed<BaseSelectOption[]>(() => [
  { value: null, label: 'Semua Kelas' },
  ...classrooms.value.map((c) => ({
    value: c.id,
    label: c.name,
    badge: c.class_code,
    badgeVariant: 'neutral' as const,
  })),
])

const tabs = computed(() => [
  { key: 'all' as const, label: `Semua (${counts.value.all})` },
  { key: 'active' as const, label: `Aktif (${counts.value.active})` },
  { key: 'class' as const, label: `Tugas Kelas (${counts.value.class})` },
  { key: 'group' as const, label: `Kelompok (${counts.value.group})` },
  { key: 'done' as const, label: `Selesai (${counts.value.done})` },
])

const selectedItem = computed(
  () => items.value.find((i) => `${i.item_type}-${i.id}` === selectedKey.value) || null
)

function isSelected(item: AssignmentItem): boolean {
  return `${item.item_type}-${item.id}` === selectedKey.value
}

function statusBadgeText(item: AssignmentItem): string {
  if (item.my_status === 'done') return 'Selesai'
  if (item.my_status === 'in_progress') return 'Dikerjakan'
  const b = formatDueBadge(item.due_date)
  return b.urgent || b.warn ? b.text : 'Aktif'
}

function statusBadgeVariant(item: AssignmentItem): 'mint' | 'amber' | 'danger' | 'neutral' {
  if (item.my_status === 'done') return 'mint'
  const b = formatDueBadge(item.due_date)
  if (b.urgent) return 'danger'
  if (item.my_status === 'in_progress' || b.warn) return 'amber'
  return 'neutral'
}

async function fetchClassrooms() {
  try {
    const res = await apiFetch<{ data: Classroom[] }>('/classrooms')
    classrooms.value = res.data
  } catch {
    classrooms.value = []
  }
}

async function fetchAssignments() {
  loading.value = true
  try {
    const res = await apiFetch<{ data: AssignmentItem[]; counts: typeof counts.value }>('/assignments', {
      query: {
        tab: activeTab.value,
        ...(selectedClassId.value ? { class_id: selectedClassId.value } : {}),
        ...(search.value.trim() ? { search: search.value.trim() } : {}),
      },
    })
    items.value = res.data
    counts.value = res.counts

    const queryTaskId = Number(route.query.taskId)
    if (queryTaskId && !selectedKey.value) {
      const target = res.data.find((i) => i.item_type === 'Task' && i.id === queryTaskId)
      if (target) {
        selectedKey.value = `${target.item_type}-${target.id}`
        return
      }
    }

    if (res.data.length > 0 && (!selectedKey.value || !selectedItem.value)) {
      selectedKey.value = `${res.data[0].item_type}-${res.data[0].id}`
    } else if (res.data.length === 0) {
      selectedKey.value = null
    }
  } catch (err: unknown) {
    toast.error(extractApiError(err, 'Gagal memuat daftar tugas.').message)
  } finally {
    loading.value = false
  }
}

function selectTab(tab: typeof activeTab.value) {
  activeTab.value = tab
  fetchAssignments()
}

function openItem(item: AssignmentItem) {
  selectedKey.value = `${item.item_type}-${item.id}`
  if (import.meta.client && window.innerWidth < 1024) {
    mobileDetailOpen.value = true
  }
}

async function quickToggleDone(item: AssignmentItem) {
  const nextDone = item.my_status !== 'done'
  try {
    if (item.item_type === 'Task') {
      await apiFetch(`/assignments/${item.id}/progress`, {
        method: 'PATCH',
        body: { status: nextDone ? 'done' : 'todo' },
      })
    } else {
      await apiFetch(`/workspace-tasks/${item.id}/status`, {
        method: 'PATCH',
        body: { status: nextDone ? 'Done' : 'To Do' },
      })
    }
    toast.success(nextDone ? 'Tugas ditandai selesai.' : 'Status tugas dikembalikan.')
    await fetchAssignments()
    shell.refreshCounts()
  } catch (err: unknown) {
    toast.error(extractApiError(err, 'Gagal memperbarui status tugas.').message)
  }
}

async function handleDetailUpdated() {
  await fetchAssignments()
  shell.refreshCounts()
}

async function handleDetailDeleted() {
  mobileDetailOpen.value = false
  selectedKey.value = null
  await fetchAssignments()
  shell.refreshCounts()
}

let searchTimer: ReturnType<typeof setTimeout> | null = null
watch(search, () => {
  if (searchTimer) clearTimeout(searchTimer)
  searchTimer = setTimeout(fetchAssignments, 280)
})

watch(selectedClassId, fetchAssignments)
watch(() => shell.refreshTick, fetchAssignments)

onMounted(async () => {
  await fetchClassrooms()
  await fetchAssignments()
})
</script>
