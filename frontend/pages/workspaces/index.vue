<template>
  <div class="space-y-6">
    <!-- Header (5.1) -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
      <div>
        <h1 class="text-2xl font-bold text-white">Workspace Kelompok</h1>
        <p class="text-xs text-dc-fgMuted mt-1">Proyek kolaborasi kelompok semester aktif</p>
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

        <div class="relative w-full sm:w-52">
          <Search class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-3.5 w-3.5 text-dc-fgLight" />
          <input v-model="search" type="text" placeholder="Cari workspace..." class="dc-input pl-9 py-2 text-xs" />
        </div>

        <button type="button" class="dc-btn-primary text-xs" @click="createModalOpen = true">
          <Plus class="h-4 w-4" />
          Buat Workspace
        </button>
      </div>
    </div>

    <!-- Loading -->
    <div v-if="loading && workspaces.length === 0" class="space-y-4">
      <div class="grid gap-4 sm:grid-cols-3">
        <div v-for="i in 3" :key="i" class="dc-card rounded-2xl h-28 animate-pulse bg-dc-surface2/50" />
      </div>
      <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        <div v-for="i in 3" :key="i" class="dc-card rounded-2xl h-52 animate-pulse bg-dc-surface2/50" />
      </div>
    </div>

    <template v-else>
      <!-- KPI Row (3 Cards per 5.1) -->
      <div class="grid gap-4 sm:grid-cols-3">
        <div class="dc-card rounded-2xl p-5 space-y-1.5">
          <div class="text-xs text-dc-fgMuted">Workspace Aktif</div>
          <div class="text-2xl font-bold text-white">{{ kpi.active_workspaces_count }} Kelompok</div>
          <p class="text-[11px] text-dc-fgMuted">Tergabung di {{ distinctClassCount }} mata kuliah</p>
        </div>

        <div class="dc-card rounded-2xl p-5 space-y-1.5">
          <div class="text-xs text-dc-fgMuted">Tugas Bagian Anda</div>
          <div class="text-2xl font-bold text-white">{{ kpi.assigned_tasks_count }} Sub-Tugas</div>
          <p class="text-[11px] text-dc-fgMuted">
            {{ kpi.completed_tasks_count }} selesai · {{ kpi.in_progress_tasks_count }} dikerjakan · {{ kpi.todo_tasks_count }} belum
          </p>
        </div>

        <div class="dc-card rounded-2xl p-5 space-y-1.5">
          <div class="text-xs text-dc-fgMuted">Rata-rata Progres Tim</div>
          <div class="text-2xl font-bold text-white">{{ kpi.avg_progress_pct }}%</div>
          <p class="text-[11px] text-dc-fgMuted">Berdasarkan bobot tugas selesai</p>
        </div>
      </div>

      <CommonEmptyState
        v-if="workspaces.length === 0"
        title="Belum ada workspace kelompok"
        description="Buat workspace kelompok baru di salah satu ruang kelas Anda untuk membagi tugas dan memantau kontribusi tim."
      >
        <template #action>
          <button type="button" class="dc-btn-primary text-xs mt-2" @click="createModalOpen = true">
            <Plus class="h-4 w-4" />
            Buat Workspace
          </button>
        </template>
      </CommonEmptyState>

      <!-- Workspace Cards Grid -->
      <div v-else class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        <article
          v-for="ws in workspaces"
          :key="ws.id"
          class="dc-card rounded-2xl p-5 flex flex-col justify-between gap-4 hover:border-dc-primary/50 transition"
        >
          <div class="space-y-3">
            <div class="flex items-center justify-between gap-2">
              <CommonStatusBadge variant="neutral" class="truncate max-w-[75%]">
                {{ ws.classroom?.name || 'Ruang Kelas' }}
              </CommonStatusBadge>
              <span class="font-mono text-xs font-bold text-white">{{ ws.summary.progress_pct }}%</span>
            </div>

            <div>
              <h3 class="text-base font-bold text-white leading-snug">{{ ws.name }}</h3>
              <p class="text-xs text-dc-fgMuted mt-1">
                Tenggat: {{ ws.due_date ? formatShortDate(ws.due_date) : 'Belum ditentukan' }}
              </p>
            </div>

            <div class="h-1.5 w-full rounded-full bg-dc-canvas overflow-hidden">
              <div class="h-full rounded-full bg-dc-mint transition-all" :style="{ width: `${ws.summary.progress_pct}%` }" />
            </div>

            <!-- Member contribution pills (no member cap) -->
            <div class="flex flex-wrap gap-1.5 pt-1">
              <div
                v-for="c in ws.contributions"
                :key="c.user_id"
                class="inline-flex items-center gap-1.5 rounded-full bg-dc-surface2 border border-dc-border px-2 py-0.5 text-[11px]"
              >
                <span
                  :class="[
                    'flex h-4 w-4 items-center justify-center rounded-full text-[9px] font-bold',
                    c.user_id === auth.user?.id ? 'bg-dc-primary text-white' : 'bg-dc-canvas text-dc-body',
                  ]"
                >
                  {{ getInitials(c.user_name || '') }}
                </span>
                <span class="font-mono font-semibold text-white">{{ Math.round(c.contribution_pct) }}%</span>
              </div>
            </div>
          </div>

          <NuxtLink :to="`/workspaces/${ws.id}`" class="dc-btn-primary w-full py-2.5 text-xs">
            Buka Papan Kanban
          </NuxtLink>
        </article>
      </div>
    </template>

    <WorkspacesCreateWorkspaceModal
      v-model="createModalOpen"
      @created="(id) => navigateTo(`/workspaces/${id}`)"
    />
  </div>
</template>

<script setup lang="ts">
import { Plus, Search } from 'lucide-vue-next'
import type { BaseSelectOption } from '~/components/common/BaseSelect.vue'
import { extractApiError } from '~/composables/useApi'
import type { Classroom, WorkspaceListItem } from '~/types/academate'

definePageMeta({
  middleware: 'auth',
})

const auth = useAuthStore()
const shell = useAppShellStore()
const { apiFetch } = useApi()
const { formatShortDate } = useDateTime()
const toast = useToast()

const classrooms = ref<Classroom[]>([])
const workspaces = ref<WorkspaceListItem[]>([])
const kpi = ref({
  active_workspaces_count: 0,
  avg_progress_pct: 0,
  assigned_tasks_count: 0,
  completed_tasks_count: 0,
  in_progress_tasks_count: 0,
  todo_tasks_count: 0,
})
const selectedClassId = ref<number | null>(null)
const search = ref('')
const loading = ref(false)
const createModalOpen = ref(false)

const distinctClassCount = computed(() => new Set(workspaces.value.map((w) => w.class_id)).size)

const classSelectOptions = computed<BaseSelectOption[]>(() => [
  { value: null, label: 'Semua Kelas' },
  ...classrooms.value.map((c) => ({
    value: c.id,
    label: c.name,
    badge: c.class_code,
    badgeVariant: 'neutral' as const,
  })),
])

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

async function fetchClassrooms() {
  try {
    const res = await apiFetch<{ data: Classroom[] }>('/classrooms')
    classrooms.value = res.data
  } catch {
    classrooms.value = []
  }
}

async function fetchWorkspaces() {
  loading.value = true
  try {
    const res = await apiFetch<{
      data: {
        kpi: typeof kpi.value
        workspaces: WorkspaceListItem[]
      }
    }>('/workspaces', {
      query: {
        ...(selectedClassId.value ? { class_id: selectedClassId.value } : {}),
        ...(search.value.trim() ? { search: search.value.trim() } : {}),
      },
    })
    kpi.value = res.data.kpi
    workspaces.value = res.data.workspaces
  } catch (err: unknown) {
    toast.error(extractApiError(err, 'Gagal memuat daftar workspace.').message)
  } finally {
    loading.value = false
  }
}

let searchTimer: ReturnType<typeof setTimeout> | null = null
watch(search, () => {
  if (searchTimer) clearTimeout(searchTimer)
  searchTimer = setTimeout(fetchWorkspaces, 280)
})

watch(selectedClassId, fetchWorkspaces)
watch(() => shell.refreshTick, fetchWorkspaces)

onMounted(async () => {
  await fetchClassrooms()
  await fetchWorkspaces()
})
</script>
