<template>
  <CommonBaseModal v-model="shell.searchModalOpen" title="Pencarian Cepat" size="lg">
    <div class="space-y-4">
      <div class="relative">
        <Search class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-dc-fgLight" />
        <input
          v-model="query"
          type="text"
          autofocus
          placeholder="Cari nama kelas, kode, materi, tugas, atau catatan..."
          class="dc-input pl-10"
        />
      </div>

      <div class="dc-tab-track overflow-x-auto max-w-full">
        <button
          v-for="t in tabs"
          :key="t.key"
          type="button"
          :class="['dc-tab-item', activeTab === t.key ? 'dc-tab-item-active' : '']"
          @click="activeTab = t.key"
        >
          {{ t.label }}
        </button>
      </div>

      <div v-if="loading" class="py-8 flex items-center justify-center gap-2 text-xs text-dc-fgMuted">
        <Loader2 class="h-4 w-4 animate-spin text-dc-primary" />
        Mencari di seluruh ruang belajar...
      </div>

      <div v-else-if="!query.trim()" class="py-8 text-center text-xs text-dc-fgMuted">
        Ketik kata kunci untuk mencari kelas, materi kuliah, tugas, maupun catatan Anda.
      </div>

      <div v-else-if="totalVisible === 0" class="py-8 text-center text-xs text-dc-fgMuted">
        Tidak ditemukan hasil untuk "{{ query }}".
      </div>

      <div v-else class="space-y-2 max-h-[52vh] overflow-y-auto pr-1">
        <!-- Classes -->
        <div
          v-for="cls in results.classes"
          :key="`cls-${cls.id}`"
          class="dc-subcard rounded-xl p-3 flex items-center justify-between gap-3"
        >
          <div class="flex items-center gap-3 min-w-0">
            <span class="rounded-md bg-dc-primary/20 text-dc-primary px-2 py-0.5 font-mono text-[10px] font-bold">
              KELAS
            </span>
            <div class="min-w-0">
              <div class="text-xs font-bold text-white truncate">{{ cls.name }}</div>
              <div class="text-[11px] text-dc-fgMuted truncate">
                {{ cls.lecturer_name || (cls.class_type === 'praktikum' ? 'Kelas Praktikum' : 'Mata Kuliah') }} · {{ cls.class_code }}
              </div>
            </div>
          </div>
          <button type="button" class="dc-btn-secondary px-3 py-1.5 text-xs shrink-0" @click="go(`/classrooms/${cls.id}`)">
            Buka
          </button>
        </div>

        <!-- Materials -->
        <div
          v-for="mat in results.materials"
          :key="`mat-${mat.id}`"
          class="dc-subcard rounded-xl p-3 flex items-center justify-between gap-3"
        >
          <div class="flex items-center gap-3 min-w-0">
            <span class="rounded-md bg-sky-500/20 text-sky-300 px-2 py-0.5 font-mono text-[10px] font-bold">
              {{ mat.file_format }}
            </span>
            <div class="min-w-0">
              <div class="text-xs font-bold text-white truncate">{{ mat.title }}</div>
              <div class="text-[11px] text-dc-fgMuted truncate">
                {{ mat.classroom?.name }}{{ mat.topic ? ` · ${mat.topic}` : '' }}
              </div>
            </div>
          </div>
          <button
            type="button"
            class="dc-btn-secondary px-3 py-1.5 text-xs shrink-0"
            @click="handleOpenMaterial(mat)"
          >
            {{ mat.material_type === 'link' ? 'Buka' : 'Unduh' }}
          </button>
        </div>

        <!-- Tasks -->
        <div
          v-for="task in results.tasks"
          :key="`task-${task.item_type}-${task.id}`"
          class="dc-subcard rounded-xl p-3 flex items-center justify-between gap-3"
        >
          <div class="flex items-center gap-3 min-w-0">
            <span class="rounded-md bg-dc-amber/20 text-dc-amber px-2 py-0.5 font-mono text-[10px] font-bold">
              TUGAS
            </span>
            <div class="min-w-0">
              <div class="text-xs font-bold text-white truncate">{{ task.title }}</div>
              <div class="text-[11px] text-dc-fgMuted truncate">
                {{ task.class_name || task.workspace_name }} · {{ formatDueReadable(task.due_date) }}
              </div>
            </div>
          </div>
          <button
            type="button"
            class="dc-btn-secondary px-3 py-1.5 text-xs shrink-0"
            @click="go(task.item_type === 'WorkspaceTask' && task.workspace_id ? `/workspaces/${task.workspace_id}` : '/assignments')"
          >
            Lihat
          </button>
        </div>

        <!-- Notes -->
        <div
          v-for="note in results.notes"
          :key="`note-${note.id}`"
          class="dc-subcard rounded-xl p-3 flex items-center justify-between gap-3"
        >
          <div class="flex items-center gap-3 min-w-0">
            <span class="rounded-md bg-dc-mint/15 text-dc-mint px-2 py-0.5 font-mono text-[10px] font-bold">
              CATATAN
            </span>
            <div class="min-w-0">
              <div class="text-xs font-bold text-white truncate">{{ note.title }}</div>
              <div class="text-[11px] text-dc-fgMuted truncate">
                {{ note.classroom?.name || 'Catatan Pribadi' }} · {{ note.is_shared ? 'Dibagikan ke Kelas' : 'Pribadi' }}
              </div>
            </div>
          </div>
          <button type="button" class="dc-btn-secondary px-3 py-1.5 text-xs shrink-0" @click="go(`/notes/${note.id}`)">
            Baca
          </button>
        </div>
      </div>
    </div>
  </CommonBaseModal>
</template>

<script setup lang="ts">
import { Loader2, Search } from 'lucide-vue-next'
import type { ClassMaterial, Classroom, Note } from '~/types/academate'

interface SearchTask {
  item_type: 'Task' | 'WorkspaceTask'
  id: number
  class_id?: number
  class_name?: string
  workspace_id?: number
  workspace_name?: string
  title: string
  due_date: string
}

const shell = useAppShellStore()
const { apiFetch, downloadFile } = useApi()
const { formatDueReadable } = useDateTime()
const toast = useToast()

const query = ref('')
const activeTab = ref<'all' | 'classes' | 'materials' | 'tasks' | 'notes'>('all')
const loading = ref(false)

const results = reactive({
  classes: [] as Classroom[],
  materials: [] as ClassMaterial[],
  tasks: [] as SearchTask[],
  notes: [] as Note[],
  counts: { all: 0, classes: 0, materials: 0, tasks: 0, notes: 0 },
})

const tabs = computed(() => [
  { key: 'all' as const, label: `Semua (${results.counts.all})` },
  { key: 'classes' as const, label: `Kelas (${results.counts.classes})` },
  { key: 'materials' as const, label: `Materi (${results.counts.materials})` },
  { key: 'tasks' as const, label: `Tugas (${results.counts.tasks})` },
  { key: 'notes' as const, label: `Catatan (${results.counts.notes})` },
])

const totalVisible = computed(
  () => results.classes.length + results.materials.length + results.tasks.length + results.notes.length
)

let debounceTimer: ReturnType<typeof setTimeout> | null = null

async function runSearch() {
  const q = query.value.trim()
  if (!q) {
    results.classes = []
    results.materials = []
    results.tasks = []
    results.notes = []
    results.counts = { all: 0, classes: 0, materials: 0, tasks: 0, notes: 0 }
    return
  }

  loading.value = true
  try {
    const res = await apiFetch<{
      data: {
        classes: Classroom[]
        materials: ClassMaterial[]
        tasks: SearchTask[]
        notes: Note[]
        counts: typeof results.counts
      }
    }>('/search', {
      query: { q, tab: activeTab.value },
    })
    results.classes = res.data.classes
    results.materials = res.data.materials
    results.tasks = res.data.tasks
    results.notes = res.data.notes
    results.counts = res.data.counts
  } catch {
    // ignore transient search errors
  } finally {
    loading.value = false
  }
}

watch(query, () => {
  if (debounceTimer) clearTimeout(debounceTimer)
  debounceTimer = setTimeout(runSearch, 280)
})

watch(activeTab, runSearch)

watch(
  () => shell.searchModalOpen,
  (open) => {
    if (!open) {
      query.value = ''
      activeTab.value = 'all'
    }
  }
)

async function go(path: string) {
  shell.searchModalOpen = false
  await navigateTo(path)
}

async function handleOpenMaterial(mat: ClassMaterial) {
  if (mat.material_type === 'link' && mat.external_url) {
    window.open(mat.external_url, '_blank', 'noopener,noreferrer')
    return
  }
  try {
    await downloadFile(`/materials/${mat.id}/download`, mat.file_name || `${mat.title}.pdf`)
  } catch (err: unknown) {
    toast.error(err instanceof Error ? err.message : 'Gagal mengunduh materi.')
  }
}
</script>
