<template>
  <CommonBaseModal v-model="open" title="Tambah Materi" size="md">
    <div class="space-y-4">
      <div class="dc-tab-track w-full grid grid-cols-2">
        <button
          type="button"
          :class="['dc-tab-item', tab === 'file' ? 'dc-tab-item-active' : '']"
          @click="tab = 'file'"
        >
          Unggah Berkas
        </button>
        <button
          type="button"
          :class="['dc-tab-item', tab === 'link' ? 'dc-tab-item-active' : '']"
          @click="tab = 'link'"
        >
          Sematkan Tautan
        </button>
      </div>

      <CommonErrorAlert :message="errorMsg" @dismiss="errorMsg = ''" />

      <!-- Tab: Unggah Berkas -->
      <form v-if="tab === 'file'" class="space-y-3.5" @submit.prevent="submitFile">
        <label
          class="flex flex-col items-center justify-center rounded-2xl border-2 border-dashed border-dc-border bg-dc-canvas/60 px-4 py-6 text-center cursor-pointer hover:border-dc-primary/70 transition"
          @dragover.prevent
          @drop.prevent="onDropFile"
        >
          <Upload class="h-6 w-6 text-dc-fgMuted mb-2" />
          <span class="text-xs font-bold text-white">Klik atau seret berkas PPT / PDF ke sini</span>
          <span class="text-[11px] text-dc-fgMuted mt-1">Format .ppt, .pptx, atau .pdf (Maks. 25 MB)</span>
          <input type="file" accept=".ppt,.pptx,.pdf" class="hidden" @change="onFileSelect" />
        </label>

        <div
          v-if="selectedFile"
          class="dc-subcard rounded-xl px-3.5 py-2.5 flex items-center justify-between gap-2 text-xs"
        >
          <div class="flex items-center gap-2 min-w-0">
            <span class="rounded bg-dc-primary/20 text-dc-primary px-1.5 py-0.5 font-mono text-[10px] font-bold uppercase">
              {{ selectedFileExt }}
            </span>
            <span class="truncate text-white font-medium">{{ selectedFile.name }}</span>
            <span class="font-mono text-[10px] text-dc-fgMuted shrink-0">· {{ formatFileSize(selectedFile.size) }}</span>
          </div>
          <button type="button" class="text-xs text-red-300 hover:underline shrink-0" @click="selectedFile = null">
            Hapus
          </button>
        </div>

        <div class="grid gap-3 sm:grid-cols-2">
          <div class="space-y-1.5">
            <label class="block text-xs font-semibold text-dc-body">Judul Materi *</label>
            <input v-model.trim="fileForm.title" type="text" required placeholder="Slide Pertemuan 8 — Normalisasi" class="dc-input" />
          </div>
          <div class="space-y-1.5">
            <label class="block text-xs font-semibold text-dc-body">Topik / Pertemuan</label>
            <input v-model.trim="fileForm.topic" type="text" placeholder="Pertemuan 8 — ERD & Normalisasi" class="dc-input" />
          </div>
        </div>

        <div class="space-y-1.5">
          <label class="block text-xs font-semibold text-dc-body">Deskripsi Materi</label>
          <textarea v-model.trim="fileForm.description" rows="2" placeholder="Penjelasan singkat materi..." class="dc-input" />
        </div>

        <div class="flex justify-end gap-2.5 pt-1">
          <button type="button" class="dc-btn-secondary" @click="open = false">Batal</button>
          <button type="submit" class="dc-btn-primary" :disabled="submitting || !selectedFile">
            <Loader2 v-if="submitting" class="h-4 w-4 animate-spin" />
            <Upload v-else class="h-4 w-4" />
            <span>Unggah Materi</span>
          </button>
        </div>
      </form>

      <!-- Tab: Sematkan Tautan -->
      <form v-else class="space-y-3.5" @submit.prevent="submitLink">
        <div class="space-y-1.5">
          <label class="block text-xs font-semibold text-dc-body">URL Tautan *</label>
          <input
            v-model.trim="linkForm.external_url"
            type="url"
            required
            placeholder="https://drive.google.com/drive/folders/..."
            class="dc-input font-mono text-xs"
          />
        </div>

        <div class="grid gap-3 sm:grid-cols-2">
          <div class="space-y-1.5">
            <label class="block text-xs font-semibold text-dc-body">Judul Tautan *</label>
            <input v-model.trim="linkForm.title" type="text" required placeholder="Rekaman Kelas Minggu 8" class="dc-input" />
          </div>
          <div class="space-y-1.5">
            <label class="block text-xs font-semibold text-dc-body">Topik / Pertemuan</label>
            <input v-model.trim="linkForm.topic" type="text" placeholder="Pertemuan 8" class="dc-input" />
          </div>
        </div>

        <div class="space-y-1.5">
          <label class="block text-xs font-semibold text-dc-body">Deskripsi Tautan</label>
          <textarea v-model.trim="linkForm.description" rows="2" placeholder="Deskripsi isi tautan..." class="dc-input" />
        </div>

        <div class="flex justify-end gap-2.5 pt-1">
          <button type="button" class="dc-btn-secondary" @click="open = false">Batal</button>
          <button type="submit" class="dc-btn-primary" :disabled="submitting">
            <Loader2 v-if="submitting" class="h-4 w-4 animate-spin" />
            <Link2 v-else class="h-4 w-4" />
            <span>Simpan Tautan</span>
          </button>
        </div>
      </form>
    </div>
  </CommonBaseModal>
</template>

<script setup lang="ts">
import { Link2, Loader2, Upload } from 'lucide-vue-next'
import { extractApiError } from '~/composables/useApi'

const props = defineProps<{
  modelValue: boolean
  classId: number
}>()

const emit = defineEmits<{
  'update:modelValue': [val: boolean]
  uploaded: []
}>()

const open = computed({
  get: () => props.modelValue,
  set: (v) => emit('update:modelValue', v),
})

const { apiFetch } = useApi()
const { formatFileSize } = useDateTime()
const toast = useToast()

const tab = ref<'file' | 'link'>('file')
const selectedFile = ref<File | null>(null)
const submitting = ref(false)
const errorMsg = ref('')

const fileForm = reactive({ title: '', topic: '', description: '' })
const linkForm = reactive({ external_url: '', title: '', topic: '', description: '' })

const selectedFileExt = computed(() => {
  const name = selectedFile.value?.name || ''
  return name.split('.').pop()?.toUpperCase() || 'FILE'
})

watch(
  () => props.modelValue,
  (v) => {
    if (!v) {
      errorMsg.value = ''
      selectedFile.value = null
      fileForm.title = ''
      fileForm.topic = ''
      fileForm.description = ''
      linkForm.external_url = ''
      linkForm.title = ''
      linkForm.topic = ''
      linkForm.description = ''
    }
  }
)

function assignFile(file: File | null) {
  if (!file) return
  selectedFile.value = file
  if (!fileForm.title) {
    fileForm.title = file.name.replace(/\.[^.]+$/, '')
  }
}

function onFileSelect(e: Event) {
  const input = e.target as HTMLInputElement
  assignFile(input.files?.[0] || null)
}

function onDropFile(e: DragEvent) {
  assignFile(e.dataTransfer?.files?.[0] || null)
}

async function submitFile() {
  if (!selectedFile.value) return
  errorMsg.value = ''
  submitting.value = true
  try {
    const ext = selectedFileExt.value.toLowerCase()
    const materialType = ext === 'pdf' ? 'pdf' : 'ppt'
    const fd = new FormData()
    fd.append('title', fileForm.title)
    if (fileForm.topic) fd.append('topic', fileForm.topic)
    if (fileForm.description) fd.append('description', fileForm.description)
    fd.append('material_type', materialType)
    fd.append('file', selectedFile.value)

    await apiFetch(`/classrooms/${props.classId}/materials`, {
      method: 'POST',
      body: fd,
    })

    toast.success('Materi kuliah berhasil diunggah.')
    open.value = false
    emit('uploaded')
  } catch (err: unknown) {
    errorMsg.value = extractApiError(err, 'Gagal mengunggah materi.').message
  } finally {
    submitting.value = false
  }
}

async function submitLink() {
  errorMsg.value = ''
  submitting.value = true
  try {
    await apiFetch('/materials/link', {
      method: 'POST',
      body: {
        class_id: props.classId,
        ...linkForm,
      },
    })
    toast.success('Tautan materi berhasil disimpan.')
    open.value = false
    emit('uploaded')
  } catch (err: unknown) {
    errorMsg.value = extractApiError(err, 'Gagal menyimpan tautan.').message
  } finally {
    submitting.value = false
  }
}
</script>
