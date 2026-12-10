<template>
  <div class="space-y-6">
    <!-- Loading -->
    <div v-if="loading && !workspace" class="space-y-4">
      <div class="h-20 rounded-2xl bg-dc-surface2/50 animate-pulse" />
      <div class="h-44 rounded-2xl bg-dc-surface2/50 animate-pulse" />
      <div class="h-72 rounded-2xl bg-dc-surface2/50 animate-pulse" />
    </div>

    <!-- Private / Forbidden State -->
    <CommonEmptyState
      v-else-if="forbidden"
      title="Ruang Kerja Privat"
      description="Anda bukan anggota kelompok ini sehingga tidak memiliki akses ke papan Kanban dan rincian tugasnya."
    >
      <template #icon>
        <Lock class="h-6 w-6 text-dc-violet" />
      </template>
      <template #action>
        <NuxtLink to="/workspaces" class="dc-btn-primary text-xs mt-2">
          Kembali ke Daftar Workspace
        </NuxtLink>
      </template>
    </CommonEmptyState>

    <template v-else-if="workspace">
      <!-- Header (5.2 / M1.6) -->
      <div class="space-y-4">
        <div class="flex items-center gap-2 text-xs text-dc-fgMuted">
          <NuxtLink to="/workspaces" class="hover:text-white transition">Workspace Kelompok</NuxtLink>
          <span>/</span>
          <span class="text-dc-body truncate">{{ workspace.name }}</span>
        </div>

        <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-4">
          <div class="space-y-1">
            <h1 class="text-2xl font-bold text-white">{{ workspace.name }}</h1>
            <p class="text-xs text-dc-fgMuted">
              {{ workspace.classroom?.name }}
              <template v-if="workspace.due_date"> · Tenggat {{ formatShortDate(workspace.due_date) }}</template>
            </p>
          </div>

          <div class="flex flex-wrap items-center gap-2.5">
            <button
              v-if="isLeader"
              type="button"
              class="dc-btn-secondary text-xs py-2"
              @click="editWsModalOpen = true"
            >
              <Settings class="h-3.5 w-3.5" />
              Edit Workspace
            </button>

            <button type="button" class="dc-btn-secondary text-xs py-2" @click="membersModalOpen = true">
              <Users class="h-3.5 w-3.5" />
              Kelola Anggota ({{ members.length }})
            </button>

            <button type="button" class="dc-btn-primary text-xs py-2" @click="openCreateTask">
              <Plus class="h-3.5 w-3.5" />
              Tambah Tugas
            </button>
          </div>
        </div>
      </div>

      <!-- Top Metrics Row (5.2) -->
      <div class="grid gap-4 lg:grid-cols-12 items-stretch">
        <!-- Ringkasan Tugas -->
        <section class="min-w-0 lg:col-span-4 dc-card rounded-2xl p-5 space-y-3 flex flex-col justify-between">
          <h2 class="text-sm font-bold text-white">Ringkasan Tugas</h2>
          <div class="grid grid-cols-3 gap-2.5">
            <div class="rounded-xl bg-dc-surface2 border border-dc-border p-3 space-y-1">
              <div class="text-[11px] font-semibold text-dc-fgMuted">Belum</div>
              <div class="text-base sm:text-lg font-bold text-white">{{ recap.todo_count }} Tugas</div>
              <div class="font-mono text-[11px] text-dc-fgMuted">{{ recap.todo_weight }} Poin</div>
            </div>
            <div class="rounded-xl bg-dc-amber/10 border border-dc-amber/40 p-3 space-y-1">
              <div class="text-[11px] font-semibold text-dc-amber">Proses</div>
              <div class="text-base sm:text-lg font-bold text-white">{{ recap.in_progress_count }} Tugas</div>
              <div class="font-mono text-[11px] text-dc-amber">{{ recap.in_progress_weight }} Poin</div>
            </div>
            <div class="rounded-xl bg-dc-mint/10 border border-dc-mint/40 p-3 space-y-1">
              <div class="text-[11px] font-semibold text-dc-mint">Selesai</div>
              <div class="text-base sm:text-lg font-bold text-white">{{ recap.done_count }} Tugas</div>
              <div class="font-mono text-[11px] text-dc-mint">{{ recap.done_weight }} Poin</div>
            </div>
          </div>
        </section>

        <!-- Kontribusi Anggota Tim -->
        <section class="min-w-0 lg:col-span-8 dc-card rounded-2xl p-5 space-y-3.5">
          <div class="flex items-center justify-between gap-2">
            <h2 class="text-sm font-bold text-white">Kontribusi Anggota Tim</h2>
            <CommonStatusBadge variant="mint">
              <span class="font-mono">{{ recap.done_weight }} Poin Selesai</span>
            </CommonStatusBadge>
          </div>

          <div class="space-y-2.5">
            <div
              v-for="c in contributions"
              :key="c.user_id"
              class="grid grid-cols-1 sm:grid-cols-[200px_1fr_auto] items-center gap-2 sm:gap-4"
            >
              <div class="flex items-center gap-2.5 min-w-0">
                <span
                  :class="[
                    'flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-[10px] font-bold',
                    c.member_role === 'leader' ? 'bg-dc-primary text-white' : 'bg-dc-surface2 text-dc-body border border-dc-border',
                  ]"
                >
                  {{ getInitials(c.user_name || '') }}
                </span>
                <span class="text-xs font-semibold text-white truncate">
                  {{ c.user_name }}{{ c.member_role === 'leader' ? ' (Ketua)' : '' }}
                </span>
              </div>

              <div class="h-1.5 w-full rounded-full bg-dc-canvas overflow-hidden">
                <div
                  v-if="c.done_weight > 0"
                  class="h-full rounded-full bg-dc-mint transition-all"
                  :style="{ width: `${Math.max(4, c.contribution_pct)}%` }"
                />
                <div
                  v-else-if="c.in_progress_tasks_count > 0"
                  class="h-full rounded-full bg-dc-amber transition-all w-2"
                />
              </div>

              <div class="font-mono text-[11px] text-right whitespace-nowrap">
                <span v-if="c.done_weight > 0" class="text-dc-fgMuted">
                  {{ formatPct(c.contribution_pct) }}% · {{ c.done_weight }} Poin
                </span>
                <span v-else-if="c.in_progress_tasks_count > 0" class="text-dc-amber">
                  0% · {{ c.in_progress_tasks_count }} sedang dikerjakan
                </span>
                <span v-else class="text-dc-fgLight">0% · 0 Poin</span>
              </div>
            </div>
          </div>
        </section>
      </div>

      <!-- Mobile Column Switcher (M1.6) -->
      <div class="lg:hidden">
        <div class="dc-tab-track w-full grid grid-cols-3">
          <button
            v-for="col in kanbanCols"
            :key="col.key"
            type="button"
            :class="['dc-tab-item text-center', mobileCol === col.key ? 'dc-tab-item-active' : '']"
            @click="mobileCol = col.key"
          >
            {{ col.shortLabel }} ({{ columns[col.key].length }})
          </button>
        </div>
      </div>

      <!-- 3-Column Kanban Board with Drag-and-Drop -->
      <div class="grid gap-4 lg:grid-cols-3 items-start">
        <section
          v-for="col in kanbanCols"
          :key="col.key"
          :class="[
            'dc-card rounded-2xl p-4 space-y-3 min-h-[340px] transition-all',
            col.borderClass,
            dragOverCol === col.key ? 'ring-2 ring-dc-primary bg-dc-primary/5' : '',
            mobileCol !== col.key ? 'hidden lg:block' : 'block',
          ]"
          @dragover.prevent="onDragOver(col.key)"
          @dragenter.prevent="dragOverCol = col.key"
          @dragleave="onDragLeave($event, col.key)"
          @drop.prevent="onDrop(col.key)"
        >
          <div class="flex items-center justify-between gap-2 pb-1">
            <h3 class="text-sm font-bold text-white">{{ col.label }}</h3>
            <CommonStatusBadge :variant="col.badgeVariant">
              {{ columns[col.key].length }} Tugas
            </CommonStatusBadge>
          </div>

          <div
            v-if="columns[col.key].length === 0"
            class="rounded-xl border border-dashed border-dc-border/80 bg-dc-canvas/40 py-10 px-4 text-center text-xs text-dc-fgMuted"
          >
            Seret kartu ke sini atau tambah tugas baru
          </div>

          <div v-else class="space-y-3">
            <article
              v-for="task in columns[col.key]"
              :key="task.id"
              draggable="true"
              :class="[
                'dc-subcard rounded-xl p-4 space-y-3 cursor-grab active:cursor-grabbing hover:border-dc-primary/60 transition relative',
                draggingTaskId === task.id ? 'opacity-50 scale-[0.99]' : '',
              ]"
              @dragstart="onDragStart($event, task, col.key)"
              @dragend="onDragEnd"
            >
              <div class="flex items-center justify-between gap-2">
                <CommonStatusBadge :variant="col.badgeVariant">
                  {{ task.weight }} Poin
                </CommonStatusBadge>

                <div class="relative">
                  <button
                    type="button"
                    class="flex h-7 w-7 items-center justify-center rounded-lg text-dc-fgMuted hover:bg-dc-surface hover:text-white transition"
                    aria-label="Menu kartu"
                    @click.stop="openMenuTaskId = openMenuTaskId === task.id ? null : task.id"
                  >
                    <MoreHorizontal class="h-4 w-4" />
                  </button>

                  <div
                    v-if="openMenuTaskId === task.id"
                    class="absolute right-0 mt-1 w-44 dc-glass rounded-xl p-1.5 z-20 space-y-1 text-xs"
                    @click.stop
                  >
                    <button
                      type="button"
                      class="flex w-full items-center gap-2 rounded-lg px-2.5 py-1.5 text-left text-dc-body hover:bg-dc-surface2 hover:text-white"
                      @click="openEditTask(task)"
                    >
                      <Pencil class="h-3.5 w-3.5" />
                      Edit &amp; Lampiran
                    </button>

                    <button
                      v-for="targetCol in kanbanCols.filter((c) => c.key !== col.key)"
                      :key="targetCol.key"
                      type="button"
                      class="flex w-full items-center gap-2 rounded-lg px-2.5 py-1.5 text-left text-dc-body hover:bg-dc-surface2 hover:text-white"
                      @click="handleMenuMove(task, col.key, targetCol.key)"
                    >
                      <ArrowRight class="h-3.5 w-3.5 text-dc-cyan" />
                      Ke {{ targetCol.shortLabel }}
                    </button>

                    <button
                      type="button"
                      class="flex w-full items-center gap-2 rounded-lg px-2.5 py-1.5 text-left text-red-300 hover:bg-dc-danger/15"
                      @click="deleteTask(task)"
                    >
                      <Trash2 class="h-3.5 w-3.5" />
                      Hapus Tugas
                    </button>
                  </div>
                </div>
              </div>

              <div class="space-y-1.5" @click="openEditTask(task)">
                <h4 class="text-xs sm:text-sm font-bold text-white leading-snug cursor-pointer hover:text-dc-cyan transition">
                  {{ task.title }}
                </h4>
                <p v-if="task.description" class="text-[11px] text-dc-fgMuted line-clamp-2">
                  {{ task.description }}
                </p>
              </div>

              <div v-if="task.attachments && task.attachments.length > 0" class="flex flex-wrap gap-1.5">
                <CommonFileChip
                  v-for="att in task.attachments"
                  :key="att.id"
                  :format="att.file_format"
                  :title="att.title"
                  :file-name="att.file_name"
                  :file-size-bytes="att.file_size_bytes"
                  :external-url="att.external_url"
                  :download-path="att.attachment_type === 'file' ? `/attachments/${att.id}/download` : null"
                />
              </div>

              <div class="flex items-center justify-between gap-2 pt-1 text-[11px] text-dc-fgMuted border-t border-dc-border/60">
                <span class="truncate">{{ task.assignee?.name || 'Belum ditugaskan' }}</span>
                <span class="font-mono shrink-0">{{ formatDayMonth(task.due_date) }}</span>
              </div>
            </article>
          </div>
        </section>
      </div>

      <!-- Modals -->
      <WorkspacesManageMembersModal
        v-model="membersModalOpen"
        :workspace-id="workspace.id"
        :members="members"
        :is-leader="isLeader"
        @changed="fetchKanban(true)"
        @left="navigateTo('/workspaces')"
      />

      <WorkspacesWorkspaceTaskModal
        v-model="taskModalOpen"
        :workspace-id="workspace.id"
        :members="members"
        :task="editingTask"
        @saved="fetchKanban(true)"
      />

      <WorkspacesEditWorkspaceModal
        v-model="editWsModalOpen"
        :workspace="workspace"
        @updated="fetchKanban(true)"
        @deleted="navigateTo('/workspaces')"
      />
    </template>
  </div>
</template>

<script setup lang="ts">
import { ArrowRight, Lock, MoreHorizontal, Pencil, Plus, Settings, Trash2, Users } from 'lucide-vue-next'
import { extractApiError } from '~/composables/useApi'
import type {
  KanbanStatus,
  WorkspaceContribution,
  WorkspaceSummaryMetrics,
  WorkspaceTask,
} from '~/types/academate'

definePageMeta({
  middleware: 'auth',
})

interface KanbanPayload {
  workspace: {
    id: number
    class_id: number
    classroom?: { id: number; name: string; class_code: string }
    name: string
    description: string | null
    due_date: string | null
    is_private: boolean
    my_role: 'leader' | 'member'
  }
  recap: WorkspaceSummaryMetrics
  contributions: WorkspaceContribution[]
  members: Array<{
    user_id: number
    role: 'leader' | 'member'
    joined_at: string | null
    user: {
      id: number
      name: string
      nim?: string
      study_program?: string
      avatar_url?: string | null
    }
  }>
  columns: {
    'To Do': WorkspaceTask[]
    'In Progress': WorkspaceTask[]
    'Done': WorkspaceTask[]
  }
}

const route = useRoute()
const shell = useAppShellStore()
const { apiFetch } = useApi()
const { formatShortDate, formatDayMonth } = useDateTime()
const confirm = useConfirm()
const toast = useToast()

const workspaceId = computed(() => Number(route.params.id))

const loading = ref(false)
const forbidden = ref(false)
const workspace = ref<KanbanPayload['workspace'] | null>(null)
const recap = ref<WorkspaceSummaryMetrics>({
  todo_count: 0,
  todo_weight: 0,
  in_progress_count: 0,
  in_progress_weight: 0,
  done_count: 0,
  done_weight: 0,
  total_weight: 0,
  progress_pct: 0,
})
const contributions = ref<WorkspaceContribution[]>([])
const members = ref<KanbanPayload['members']>([])
const columns = ref<KanbanPayload['columns']>({
  'To Do': [],
  'In Progress': [],
  'Done': [],
})

const mobileCol = ref<KanbanStatus>('To Do')
const openMenuTaskId = ref<number | null>(null)
const membersModalOpen = ref(false)
const taskModalOpen = ref(false)
const editWsModalOpen = ref(false)
const editingTask = ref<WorkspaceTask | null>(null)

// Drag-and-drop state
const draggingTaskId = ref<number | null>(null)
const dragOrigin = ref<{ task: WorkspaceTask; fromStatus: KanbanStatus } | null>(null)
const dragOverCol = ref<KanbanStatus | null>(null)

const isLeader = computed(() => workspace.value?.my_role === 'leader')

const kanbanCols: Array<{
  key: KanbanStatus
  label: string
  shortLabel: string
  badgeVariant: 'neutral' | 'amber' | 'mint'
  borderClass: string
}> = [
  {
    key: 'To Do',
    label: 'Belum Dikerjakan',
    shortLabel: 'Belum',
    badgeVariant: 'neutral',
    borderClass: 'border-dc-border',
  },
  {
    key: 'In Progress',
    label: 'Sedang Dikerjakan',
    shortLabel: 'Proses',
    badgeVariant: 'amber',
    borderClass: 'border-dc-amber/40',
  },
  {
    key: 'Done',
    label: 'Selesai',
    shortLabel: 'Selesai',
    badgeVariant: 'mint',
    borderClass: 'border-dc-mint/40',
  },
]

function getInitials(name: string): string {
  return (
    name
      .trim()
      .split(/\s+/)
      .slice(0, 2)
      .map((p) => p[0]?.toUpperCase() || '')
      .join('') || 'U'
  )
}

function formatPct(val: number): string {
  return Number.isInteger(val) ? String(val) : String(val).replace('.', ',')
}

function recomputeRecapFromColumns() {
  const todo = columns.value['To Do']
  const prog = columns.value['In Progress']
  const done = columns.value['Done']
  const todoW = todo.reduce((acc, t) => acc + t.weight, 0)
  const progW = prog.reduce((acc, t) => acc + t.weight, 0)
  const doneW = done.reduce((acc, t) => acc + t.weight, 0)
  const totalW = todoW + progW + doneW
  recap.value = {
    todo_count: todo.length,
    todo_weight: todoW,
    in_progress_count: prog.length,
    in_progress_weight: progW,
    done_count: done.length,
    done_weight: doneW,
    total_weight: totalW,
    progress_pct: totalW > 0 ? Math.round((doneW / totalW) * 100) : 0,
  }
}

async function fetchKanban(silent = false) {
  if (!silent) loading.value = true
  forbidden.value = false
  try {
    const res = await apiFetch<{ data: KanbanPayload }>(`/workspaces/${workspaceId.value}/kanban`)
    workspace.value = res.data.workspace
    recap.value = res.data.recap
    contributions.value = res.data.contributions
    members.value = res.data.members
    columns.value = {
      'To Do': res.data.columns['To Do'] || [],
      'In Progress': res.data.columns['In Progress'] || [],
      'Done': res.data.columns['Done'] || [],
    }
  } catch (err: unknown) {
    const parsed = extractApiError(err, 'Gagal memuat papan Kanban.')
    if (parsed.status === 403) {
      forbidden.value = true
      workspace.value = null
    } else {
      toast.error(parsed.message)
      await navigateTo('/workspaces')
    }
  } finally {
    loading.value = false
  }
}

async function moveTask(task: WorkspaceTask, fromStatus: KanbanStatus, toStatus: KanbanStatus) {
  if (fromStatus === toStatus) return

  const snapshotColumns: KanbanPayload['columns'] = {
    'To Do': [...columns.value['To Do']],
    'In Progress': [...columns.value['In Progress']],
    'Done': [...columns.value['Done']],
  }
  const snapshotRecap = { ...recap.value }

  columns.value[fromStatus] = columns.value[fromStatus].filter((t) => t.id !== task.id)
  columns.value[toStatus] = [{ ...task, status: toStatus }, ...columns.value[toStatus]]
  recomputeRecapFromColumns()

  try {
    await apiFetch(`/workspace-tasks/${task.id}/status`, {
      method: 'PATCH',
      body: { status: toStatus },
    })
    await fetchKanban(true)
    shell.refreshCounts()
  } catch (err: unknown) {
    columns.value = snapshotColumns
    recap.value = snapshotRecap
    toast.error(extractApiError(err, 'Gagal memindahkan kartu tugas.').message)
  }
}

function onDragStart(e: DragEvent, task: WorkspaceTask, fromStatus: KanbanStatus) {
  draggingTaskId.value = task.id
  dragOrigin.value = { task, fromStatus }
  openMenuTaskId.value = null
  if (e.dataTransfer) {
    e.dataTransfer.effectAllowed = 'move'
    e.dataTransfer.setData('text/plain', String(task.id))
  }
}

function onDragEnd() {
  draggingTaskId.value = null
  dragOrigin.value = null
  dragOverCol.value = null
}

function onDragOver(colKey: KanbanStatus) {
  dragOverCol.value = colKey
}

function onDragLeave(e: DragEvent, colKey: KanbanStatus) {
  const target = e.currentTarget as HTMLElement | null
  const related = e.relatedTarget as Node | null
  if (target && related && target.contains(related)) return
  if (dragOverCol.value === colKey) dragOverCol.value = null
}

async function onDrop(toStatus: KanbanStatus) {
  dragOverCol.value = null
  const origin = dragOrigin.value
  draggingTaskId.value = null
  dragOrigin.value = null
  if (!origin) return
  await moveTask(origin.task, origin.fromStatus, toStatus)
}

async function handleMenuMove(task: WorkspaceTask, fromStatus: KanbanStatus, toStatus: KanbanStatus) {
  openMenuTaskId.value = null
  await moveTask(task, fromStatus, toStatus)
}

function openCreateTask() {
  editingTask.value = null
  taskModalOpen.value = true
}

function openEditTask(task: WorkspaceTask) {
  openMenuTaskId.value = null
  editingTask.value = task
  taskModalOpen.value = true
}

async function deleteTask(task: WorkspaceTask) {
  openMenuTaskId.value = null
  const ok = await confirm.ask({
    title: 'Hapus Kartu Tugas?',
    message: `Kartu "${task.title}" akan dihapus dari papan Kanban.`,
    confirmText: 'Ya, Hapus',
    danger: true,
  })
  if (!ok) return
  try {
    await apiFetch(`/workspace-tasks/${task.id}`, { method: 'DELETE' })
    toast.success('Kartu tugas dihapus.')
    await fetchKanban(true)
    shell.refreshCounts()
  } catch (err: unknown) {
    toast.error(extractApiError(err, 'Gagal menghapus kartu tugas.').message)
  }
}

function closeCardMenus() {
  openMenuTaskId.value = null
}

onMounted(() => {
  document.addEventListener('click', closeCardMenus)
  fetchKanban()
})

onBeforeUnmount(() => {
  document.removeEventListener('click', closeCardMenus)
})
</script>
