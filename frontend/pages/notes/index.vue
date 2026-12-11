<template>
  <div class="space-y-6">
    <!-- Header (6.1 / M2.1) -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
      <div>
        <h1 class="text-2xl font-bold text-white">Bank Catatan</h1>
        <p class="text-xs text-dc-fgMuted mt-1">Koleksi rangkuman perkuliahan dan materi referensi Anda</p>
      </div>

      <div class="flex flex-wrap items-center gap-2.5">
        <button
          type="button"
          class="dc-btn-secondary text-xs"
          :disabled="classrooms.length === 0"
          @click="openClassPickerForUpload"
        >
          <Upload class="h-4 w-4" />
          Tambah Materi
        </button>
        <NuxtLink to="/notes/new" class="dc-btn-primary text-xs">
          <Plus class="h-4 w-4" />
          Buat Catatan Baru
        </NuxtLink>
      </div>
    </div>

    <!-- Tabs & Filters -->
    <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-3">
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
            :options="classFilterOptions"
            size="sm"
            placeholder="Semua Mata Kuliah"
          />
        </div>

        <div class="relative w-full sm:w-56">
          <Search class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-3.5 w-3.5 text-dc-fgLight" />
          <input v-model="search" type="text" placeholder="Cari catatan atau materi..." class="dc-input pl-9 py-2 text-xs" />
        </div>
      </div>
    </div>

    <!-- Loading -->
    <div v-if="loading && notes.length === 0 && materials.length === 0" class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
      <div v-for="i in 6" :key="i" class="dc-card rounded-2xl h-48 animate-pulse bg-dc-surface2/50" />
    </div>

    <!-- Empty State -->
    <CommonEmptyState
      v-else-if="notes.length === 0 && materials.length === 0"
      title="Belum ada catatan atau materi di filter ini"
      description="Mulai tulis catatan belajar baru dengan checklist target belajar atau unggah materi kuliah."
    >
      <template #action>
        <NuxtLink to="/notes/new" class="dc-btn-primary text-xs mt-2">
          <Plus class="h-4 w-4" />
          Buat Catatan Baru
        </NuxtLink>
      </template>
    </CommonEmptyState>

    <!-- Grid -->
    <div v-else class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
      <!-- Note Cards -->
      <article
        v-for="note in notes"
        :key="`note-${note.id}`"
        class="dc-card rounded-2xl p-5 flex flex-col justify-between gap-4 hover:border-dc-primary/50 transition"
      >
        <div class="space-y-3">
          <div class="flex items-center justify-between gap-2">
            <CommonStatusBadge variant="neutral" class="truncate max-w-[68%]">
              {{ note.classroom?.name || note.category_label || 'Umum' }}
            </CommonStatusBadge>

            <CommonStatusBadge :variant="note.is_shared ? 'primary' : 'violet'">
              <Users v-if="note.is_shared" class="h-3 w-3" />
              <Lock v-else class="h-3 w-3" />
              {{ note.is_shared ? 'Kelas' : 'Pribadi' }}
            </CommonStatusBadge>
          </div>

          <div>
            <h3 class="text-base font-bold text-white leading-snug line-clamp-2">{{ note.title }}</h3>
            <p class="text-xs text-dc-fgMuted mt-1.5 line-clamp-2 leading-relaxed">
              {{ stripMarkdown(note.content) }}
            </p>
          </div>

          <div v-if="note.attachments && note.attachments.length > 0" class="flex flex-wrap gap-1.5">
            <CommonFileChip
              v-for="att in note.attachments.slice(0, 2)"
              :key="att.id"
              :format="att.file_format"
              :title="att.title"
              :file-name="att.file_name"
              :file-size-bytes="att.file_size_bytes"
              :external-url="att.external_url"
              :download-path="att.attachment_type === 'file' ? `/attachments/${att.id}/download` : null"
            />
          </div>

          <div v-if="(note.checklists_count ?? 0) > 0" class="flex items-center gap-1.5 text-[11px] font-mono text-dc-mint">
            <CheckSquare class="h-3.5 w-3.5" />
            <span>{{ note.checked_checklists_count ?? 0 }}/{{ note.checklists_count }} Target Belajar</span>
          </div>
        </div>

        <NuxtLink :to="`/notes/${note.id}`" class="dc-btn-secondary w-full py-2.5 text-xs">
          Buka Catatan
        </NuxtLink>
      </article>

      <!-- Material & Link Cards (shown in 'all' & 'materials') -->
      <article
        v-for="mat in materials"
        :key="`mat-${mat.id}`"
        class="dc-card rounded-2xl p-5 flex flex-col justify-between gap-4 hover:border-dc-cyan/50 transition"
      >
        <div class="space-y-3">
          <div class="flex items-center justify-between gap-2">
            <CommonStatusBadge variant="neutral" class="truncate max-w-[70%]">
              {{ mat.classroom?.name || 'Materi Kelas' }}
            </CommonStatusBadge>
            <span class="rounded bg-dc-primary/20 text-dc-primary px-2 py-0.5 font-mono text-[10px] font-bold uppercase">
              {{ mat.file_format }}
            </span>
          </div>

          <div>
            <h3 class="text-base font-bold text-white leading-snug line-clamp-2">{{ mat.title }}</h3>
            <p class="text-xs text-dc-fgMuted mt-1.5 line-clamp-2">
              {{ mat.topic ? `${mat.topic} · ` : '' }}{{ mat.description || mat.file_name || mat.external_url }}
            </p>
          </div>

          <div class="font-mono text-[10px] text-dc-fgLight">
            {{ mat.uploader?.name || 'Anggota Kelas' }}
            <template v-if="mat.file_size_bytes"> · {{ formatFileSize(mat.file_size_bytes) }}</template>
          </div>
        </div>

        <button type="button" class="dc-btn-secondary w-full py-2.5 text-xs" @click="openMaterial(mat)">
          {{ mat.material_type === 'link' ? 'Buka Tautan' : 'Unduh Berkas' }}
        </button>
      </article>
    </div>

    <!-- Classroom Picker Modal before Upload -->
    <CommonBaseModal v-model="pickClassModalOpen" title="Pilih Ruang Kelas Tujuan" size="sm">
      <div class="space-y-4">
        <CommonBaseSelect
          v-model="uploadTargetClassId"
          :options="uploadClassOptions"
          size="sm"
          placeholder="Pilih ruang kelas..."
        />
        <div class="flex justify-end gap-2">
          <button type="button" class="dc-btn-secondary" @click="pickClassModalOpen = false">Batal</button>
          <button type="button" class="dc-btn-primary" :disabled="!uploadTargetClassId" @click="proceedUpload">
            Lanjutkan
          </button>
        </div>
      </div>
    </CommonBaseModal>

    <ClassroomsMaterialUploadModal
      v-if="uploadTargetClassId"
      v-model="uploadModalOpen"
      :class-id="uploadTargetClassId"
      @uploaded="fetchNotes"
    />
  </div>
</template>

<script setup lang="ts">
import { CheckSquare, Lock, Plus, Search, Upload, Users } from 'lucide-vue-next'
import type { BaseSelectOption } from '~/components/common/BaseSelect.vue'
import { extractApiError } from '~/composables/useApi'
import type { ClassMaterial, Classroom, Note } from '~/types/academate'

definePageMeta({
  middleware: 'auth',
})

const { apiFetch, downloadFile } = useApi()
const { formatFileSize } = useDateTime()
const toast = useToast()

const classrooms = ref<Classroom[]>([])
const notes = ref<Note[]>([])
const materials = ref<ClassMaterial[]>([])
const counts = ref({ all: 0, private: 0, shared: 0, materials: 0 })
const activeTab = ref<'all' | 'private' | 'shared' | 'materials'>('all')
const selectedClassId = ref<number | null>(null)
const search = ref('')
const loading = ref(false)

const pickClassModalOpen = ref(false)
const uploadModalOpen = ref(false)
const uploadTargetClassId = ref<number | null>(null)

const classFilterOptions = computed<BaseSelectOption[]>(() => [
  { value: null, label: 'Semua Mata Kuliah' },
  ...classrooms.value.map((c) => ({
    value: c.id,
    label: c.name,
    badge: c.class_code,
    badgeVariant: 'neutral' as const,
  })),
])

const uploadClassOptions = computed<BaseSelectOption[]>(() =>
  classrooms.value.map((c) => ({
    value: c.id,
    label: c.name,
    description: c.lecturer_name || (c.class_type === 'praktikum' ? 'Kelas Praktikum' : undefined),
  }))
)

const tabs = computed(() => [
  { key: 'all' as const, label: `Semua (${counts.value.all})` },
  { key: 'private' as const, label: `Pribadi (${counts.value.private})` },
  { key: 'shared' as const, label: `Dibagikan ke Kelas (${counts.value.shared})` },
  { key: 'materials' as const, label: `Materi & Tautan (${counts.value.materials})` },
])

function stripMarkdown(md: string): string {
  return (md || '')
    .replace(/^#{1,6}\s+/gm, '')
    .replace(/[*_`~>-]/g, ' ')
    .replace(/\s+/g, ' ')
    .trim()
}

async function fetchClassrooms() {
  try {
    const res = await apiFetch<{ data: Classroom[] }>('/classrooms')
    classrooms.value = res.data
    if (!uploadTargetClassId.value && res.data.length > 0) {
      uploadTargetClassId.value = res.data[0].id
    }
  } catch {
    classrooms.value = []
  }
}

async function fetchNotes() {
  loading.value = true
  try {
    const res = await apiFetch<{
      data: {
        notes: Note[]
        materials: ClassMaterial[]
        counts: typeof counts.value
      }
    }>('/notes', {
      query: {
        tab: activeTab.value,
        ...(selectedClassId.value ? { class_id: selectedClassId.value } : {}),
        ...(search.value.trim() ? { search: search.value.trim() } : {}),
      },
    })
    notes.value = res.data.notes
    materials.value = res.data.materials
    counts.value = res.data.counts
  } catch (err: unknown) {
    toast.error(extractApiError(err, 'Gagal memuat bank catatan.').message)
  } finally {
    loading.value = false
  }
}

function selectTab(tab: typeof activeTab.value) {
  activeTab.value = tab
  fetchNotes()
}

function openClassPickerForUpload() {
  if (selectedClassId.value) {
    uploadTargetClassId.value = selectedClassId.value
    uploadModalOpen.value = true
    return
  }
  pickClassModalOpen.value = true
}

function proceedUpload() {
  pickClassModalOpen.value = false
  uploadModalOpen.value = true
}

async function openMaterial(mat: ClassMaterial) {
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

let timer: ReturnType<typeof setTimeout> | null = null
watch(search, () => {
  if (timer) clearTimeout(timer)
  timer = setTimeout(fetchNotes, 280)
})

watch(selectedClassId, fetchNotes)

onMounted(async () => {
  await fetchClassrooms()
  await fetchNotes()
})
</script>
