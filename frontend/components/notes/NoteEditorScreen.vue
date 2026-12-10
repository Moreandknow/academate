<template>
  <div class="space-y-6">
    <!-- Loading -->
    <div v-if="loading" class="space-y-4">
      <div class="h-16 rounded-2xl bg-dc-surface2/50 animate-pulse" />
      <div class="h-96 rounded-2xl bg-dc-surface2/50 animate-pulse" />
    </div>

    <template v-else>
      <!-- Top Bar (6.2) -->
      <div class="space-y-3">
        <div class="flex items-center gap-2 text-xs text-dc-fgMuted">
          <NuxtLink to="/notes" class="hover:text-white transition">Bank Catatan</NuxtLink>
          <span>/</span>
          <span class="text-dc-body truncate">{{ form.title || 'Catatan Baru' }}</span>
        </div>

        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
          <div class="flex-1 min-w-0 space-y-1">
            <input
              v-model="form.title"
              type="text"
              :readonly="isReadOnly"
              placeholder="Judul catatan kuliah..."
              class="w-full bg-transparent text-xl sm:text-2xl font-bold text-white placeholder:text-dc-fgLight focus:outline-none border-b border-transparent focus:border-dc-primary/60 pb-0.5"
            />
            <div class="flex flex-wrap items-center gap-2 text-xs text-dc-fgMuted">
              <span>{{ activeClassName }}</span>
              <span>·</span>
              <span v-if="isReadOnly" class="text-dc-cyan">
                Mode baca saja — ditulis oleh {{ authorName }}
              </span>
              <span v-else-if="saveStatus === 'saving'" class="text-dc-cyan">Menyimpan perubahan...</span>
              <span v-else-if="saveStatus === 'saved'" class="font-mono text-dc-mint">
                {{ lastSavedLabel }}
              </span>
              <span v-else-if="saveStatus === 'dirty'" class="text-dc-amber">Perubahan belum tersimpan</span>
              <span v-else class="text-dc-fgLight">Draft catatan baru</span>
            </div>
          </div>

          <button
            v-if="!isReadOnly"
            type="button"
            class="dc-btn-primary text-xs shrink-0 self-start md:self-auto"
            :disabled="saving"
            @click="saveNote(false)"
          >
            <Loader2 v-if="saving" class="h-4 w-4 animate-spin" />
            <Check v-else class="h-4 w-4" />
            <span>{{ currentNoteId ? 'Simpan Catatan' : 'Buat & Simpan' }}</span>
          </button>
        </div>
      </div>

      <!-- 2-Column Editor Layout -->
      <div class="grid gap-6 lg:grid-cols-12 items-start">
        <!-- Left 8 cols: TipTap Markdown Editor -->
        <div class="min-w-0 lg:col-span-8">
          <NotesTipTapMarkdownEditor
            v-model="form.content"
            :readonly="isReadOnly"
            @attach-file="openAttachmentModal('file')"
            @attach-link="openAttachmentModal('link')"
          />
        </div>

        <!-- Right 4 cols: Pengaturan, Lampiran, Target Belajar -->
        <aside class="min-w-0 lg:col-span-4 space-y-5">
          <!-- Pengaturan Catatan -->
          <section class="dc-card rounded-2xl p-5 space-y-4">
            <h2 class="text-sm font-bold text-white">Pengaturan Catatan</h2>

            <div class="dc-tab-track w-full grid grid-cols-2">
              <button
                type="button"
                :class="['dc-tab-item text-center', !form.is_shared ? 'dc-tab-item-active' : '']"
                :disabled="isReadOnly"
                @click="form.is_shared = false"
              >
                Pribadi
              </button>
              <button
                type="button"
                :class="['dc-tab-item text-center', form.is_shared ? 'dc-tab-item-active' : '']"
                :disabled="isReadOnly"
                @click="form.is_shared = true"
              >
                Bagikan ke Kelas
              </button>
            </div>

            <div class="space-y-1.5">
              <label class="block text-xs font-semibold text-dc-body">
                Mata Kuliah {{ form.is_shared ? '*' : '(Opsional)' }}
              </label>
              <CommonBaseSelect
                v-model="form.class_id"
                :options="classOptions"
                :disabled="isReadOnly"
                size="sm"
                placeholder="Tanpa Mata Kuliah"
              />
              <p v-if="form.is_shared && !form.class_id" class="text-[11px] text-amber-300">
                Wajib pilih mata kuliah saat catatan dibagikan ke kelas.
              </p>
            </div>

            <div class="space-y-1.5">
              <label class="block text-xs font-semibold text-dc-body">Label Kategori</label>
              <input
                v-model.trim="form.category_label"
                type="text"
                :readonly="isReadOnly"
                placeholder="Mis. Pertemuan 8 / UTS"
                class="dc-input text-xs"
              />
            </div>

            <div v-if="currentNoteId && !isReadOnly" class="pt-2 border-t border-dc-border">
              <button type="button" class="dc-btn-danger w-full py-2 text-xs" :disabled="deleting" @click="deleteNote">
                <Trash2 class="h-3.5 w-3.5" />
                Hapus Catatan
              </button>
            </div>
          </section>

          <!-- Materi Terlampir -->
          <section class="dc-card rounded-2xl p-5 space-y-3">
            <div class="flex items-center justify-between gap-2">
              <h2 class="text-sm font-bold text-white">Materi Terlampir ({{ totalAttachments }})</h2>
              <button
                v-if="!isReadOnly"
                type="button"
                class="dc-btn-secondary py-1 px-2.5 text-[11px]"
                @click="openAttachmentModal('file')"
              >
                <Plus class="h-3 w-3" />
                Tambah
              </button>
            </div>

            <div v-if="totalAttachments === 0" class="text-xs text-dc-fgMuted">
              Belum ada berkas atau tautan terlampir.
            </div>

            <div v-else class="space-y-2">
              <!-- Saved attachments -->
              <div
                v-for="att in attachments"
                :key="att.id"
                class="dc-subcard rounded-xl p-2.5 flex items-center justify-between gap-2"
              >
                <CommonFileChip
                  :format="att.file_format"
                  :title="att.title"
                  :file-name="att.file_name"
                  :file-size-bytes="att.file_size_bytes"
                  :external-url="att.external_url"
                  :download-path="att.attachment_type === 'file' ? `/attachments/${att.id}/download` : null"
                />
                <button
                  v-if="!isReadOnly"
                  type="button"
                  class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg text-red-300 hover:bg-dc-danger/15"
                  @click="removeSavedAttachment(att)"
                >
                  <Trash2 class="h-3.5 w-3.5" />
                </button>
              </div>

              <!-- Unsaved local queue for new notes -->
              <div
                v-for="(f, idx) in pendingFiles"
                :key="`pf-${idx}`"
                class="dc-subcard rounded-xl p-2.5 flex items-center justify-between gap-2 text-xs"
              >
                <span class="truncate text-white">{{ f.name }}</span>
                <button type="button" class="text-red-300 text-[11px]" @click="pendingFiles.splice(idx, 1)">
                  Hapus
                </button>
              </div>
              <div
                v-for="(l, idx) in pendingLinks"
                :key="`pl-${idx}`"
                class="dc-subcard rounded-xl p-2.5 flex items-center justify-between gap-2 text-xs"
              >
                <span class="truncate text-dc-cyan">{{ l.title }}</span>
                <button type="button" class="text-red-300 text-[11px]" @click="pendingLinks.splice(idx, 1)">
                  Hapus
                </button>
              </div>
            </div>
          </section>

          <!-- Target Belajar (Checklists) -->
          <section class="dc-card rounded-2xl p-5 space-y-3">
            <h2 class="text-sm font-bold text-white">Target Belajar</h2>

            <div v-if="displayChecklists.length === 0" class="text-xs text-dc-fgMuted">
              Tambahkan checklist target belajar untuk catatan ini.
            </div>

            <div v-else class="space-y-2">
              <div
                v-for="(item, idx) in displayChecklists"
                :key="item.id ?? `pending-${idx}`"
                class="flex items-start justify-between gap-2 rounded-xl bg-dc-surface2/70 border border-dc-border px-3 py-2"
              >
                <label class="flex items-start gap-2.5 cursor-pointer flex-1 min-w-0">
                  <input
                    type="checkbox"
                    :checked="item.is_checked"
                    :disabled="isReadOnly"
                    class="mt-0.5 h-4 w-4 rounded accent-dc-mint"
                    @change="toggleChecklist(item, idx)"
                  />
                  <span
                    :class="[
                      'text-xs leading-snug break-words',
                      item.is_checked ? 'line-through text-dc-fgMuted' : 'text-dc-body',
                    ]"
                  >
                    {{ item.content }}
                  </span>
                </label>
                <button
                  v-if="!isReadOnly"
                  type="button"
                  class="text-dc-fgLight hover:text-red-300 shrink-0"
                  @click="removeChecklist(item, idx)"
                >
                  <X class="h-3.5 w-3.5" />
                </button>
              </div>
            </div>

            <form v-if="!isReadOnly" class="flex gap-2 pt-1" @submit.prevent="addChecklistItem">
              <input
                v-model.trim="newChecklistText"
                type="text"
                placeholder="Tambah target belajar..."
                class="dc-input py-2 text-xs flex-1"
              />
              <button type="submit" class="dc-btn-secondary py-2 px-3 text-xs shrink-0" :disabled="!newChecklistText">
                <Plus class="h-3.5 w-3.5" />
              </button>
            </form>
          </section>
        </aside>
      </div>

      <!-- Attachment Upload / Link Modal -->
      <CommonBaseModal v-model="attachModalOpen" title="Lampirkan ke Catatan" size="md">
        <div class="space-y-4">
          <div class="dc-tab-track w-full grid grid-cols-2">
            <button
              type="button"
              :class="['dc-tab-item', attachTab === 'file' ? 'dc-tab-item-active' : '']"
              @click="attachTab = 'file'"
            >
              Unggah PPT / PDF
            </button>
            <button
              type="button"
              :class="['dc-tab-item', attachTab === 'link' ? 'dc-tab-item-active' : '']"
              @click="attachTab = 'link'"
            >
              Sematkan Tautan
            </button>
          </div>

          <form v-if="attachTab === 'file'" class="space-y-3" @submit.prevent="submitAttachFile">
            <input type="file" accept=".ppt,.pptx,.pdf" required class="dc-input text-xs py-2" @change="onModalFileChange" />
            <div class="flex justify-end gap-2">
              <button type="button" class="dc-btn-secondary" @click="attachModalOpen = false">Batal</button>
              <button type="submit" class="dc-btn-primary" :disabled="attaching || !modalFile">
                <Loader2 v-if="attaching" class="h-4 w-4 animate-spin" />
                <span>Lampirkan</span>
              </button>
            </div>
          </form>

          <form v-else class="space-y-3" @submit.prevent="submitAttachLink">
            <div class="space-y-1.5">
              <label class="block text-xs font-semibold text-dc-body">Judul Tautan</label>
              <input v-model.trim="modalLinkTitle" type="text" placeholder="Rekaman Kelas Minggu 8" class="dc-input text-xs" />
            </div>
            <div class="space-y-1.5">
              <label class="block text-xs font-semibold text-dc-body">URL Tautan *</label>
              <input v-model.trim="modalLinkUrl" type="url" required placeholder="https://..." class="dc-input text-xs font-mono" />
            </div>
            <div class="flex justify-end gap-2">
              <button type="button" class="dc-btn-secondary" @click="attachModalOpen = false">Batal</button>
              <button type="submit" class="dc-btn-primary" :disabled="attaching">
                <Loader2 v-if="attaching" class="h-4 w-4 animate-spin" />
                <span>Simpan Tautan</span>
              </button>
            </div>
          </form>
        </div>
      </CommonBaseModal>
    </template>
  </div>
</template>

<script setup lang="ts">
import { Check, Loader2, Plus, Trash2, X } from 'lucide-vue-next'
import type { BaseSelectOption } from '~/components/common/BaseSelect.vue'
import { extractApiError } from '~/composables/useApi'
import type { Attachment, Classroom, Note, NoteChecklist } from '~/types/academate'

const props = withDefaults(
  defineProps<{
    noteId?: number | null
  }>(),
  { noteId: null }
)

const auth = useAuthStore()
const { apiFetch } = useApi()
const confirm = useConfirm()
const toast = useToast()

const currentNoteId = ref<number | null>(props.noteId ?? null)
const authorId = ref<number | null>(null)
const authorName = ref('')
const loading = ref(false)
const saving = ref(false)
const deleting = ref(false)
const hasLoaded = ref(false)

const classrooms = ref<Classroom[]>([])
const form = reactive({
  title: '',
  content: '',
  class_id: null as number | null,
  category_label: '',
  is_shared: false,
})

const attachments = ref<Attachment[]>([])
const checklists = ref<NoteChecklist[]>([])

// Queues for unsaved new notes
const pendingFiles = ref<File[]>([])
const pendingLinks = ref<Array<{ title: string; external_url: string }>>([])
const pendingChecklists = ref<Array<{ content: string; is_checked: boolean }>>([])
const newChecklistText = ref('')

// Save status
const saveStatus = ref<'draft' | 'dirty' | 'saving' | 'saved'>('draft')
const lastSavedLabel = ref('Tersimpan otomatis baru saja')
let autoSaveTimer: ReturnType<typeof setTimeout> | null = null

// Attachment Modal
const attachModalOpen = ref(false)
const attachTab = ref<'file' | 'link'>('file')
const modalFile = ref<File | null>(null)
const modalLinkTitle = ref('')
const modalLinkUrl = ref('')
const attaching = ref(false)

const isReadOnly = computed(() =>
  Boolean(currentNoteId.value && authorId.value !== null && authorId.value !== auth.user?.id)
)

const classOptions = computed<BaseSelectOption[]>(() => [
  { value: null, label: 'Tanpa Mata Kuliah' },
  ...classrooms.value.map((c) => ({
    value: c.id,
    label: c.name,
    badge: c.class_code,
    badgeVariant: 'neutral' as const,
  })),
])

const activeClassName = computed(() => {
  if (!form.class_id) return 'Catatan Pribadi'
  return classrooms.value.find((c) => c.id === form.class_id)?.name || 'Mata Kuliah'
})

const totalAttachments = computed(
  () => attachments.value.length + pendingFiles.value.length + pendingLinks.value.length
)

const displayChecklists = computed<Array<{ id?: number; content: string; is_checked: boolean }>>(() =>
  currentNoteId.value ? checklists.value : pendingChecklists.value
)

async function loadClassrooms() {
  try {
    const res = await apiFetch<{ data: Classroom[] }>('/classrooms')
    classrooms.value = res.data
  } catch {
    classrooms.value = []
  }
}

async function loadNote() {
  if (!currentNoteId.value) {
    hasLoaded.value = true
    saveStatus.value = 'draft'
    return
  }
  loading.value = true
  try {
    const res = await apiFetch<{ data: Note }>(`/notes/${currentNoteId.value}`)
    const n = res.data
    authorId.value = n.user_id
    authorName.value = n.author?.name || 'Anggota Kelas'
    form.title = n.title
    form.content = n.content
    form.class_id = n.class_id
    form.category_label = n.category_label || ''
    form.is_shared = n.is_shared
    attachments.value = n.attachments || []
    checklists.value = n.checklists || []
    saveStatus.value = 'saved'
    await nextTick()
    hasLoaded.value = true
  } catch (err: unknown) {
    toast.error(extractApiError(err, 'Gagal memuat catatan.').message)
    await navigateTo('/notes')
  } finally {
    loading.value = false
  }
}

async function saveNote(isAuto = false) {
  if (autoSaveTimer) {
    clearTimeout(autoSaveTimer)
    autoSaveTimer = null
  }
  if (isReadOnly.value) return

  if (!form.title.trim() || !form.content.trim()) {
    if (!isAuto) toast.error('Judul dan isi catatan wajib diisi.')
    return
  }

  if (form.is_shared && !form.class_id) {
    if (!isAuto) toast.error('Pilih mata kuliah saat membagikan catatan ke kelas.')
    return
  }

  saving.value = true
  saveStatus.value = 'saving'
  try {
    if (currentNoteId.value) {
      // Omit `checklists` so existing checklist IDs stay intact
      await apiFetch(`/notes/${currentNoteId.value}`, {
        method: 'PUT',
        body: {
          title: form.title,
          content: form.content,
          class_id: form.class_id,
          category_label: form.category_label || null,
          is_shared: form.is_shared,
        },
      })
      saveStatus.value = 'saved'
      lastSavedLabel.value = 'Tersimpan otomatis baru saja'
      if (!isAuto) toast.success('Catatan berhasil disimpan.')
    } else {
      const fd = new FormData()
      fd.append('title', form.title)
      fd.append('content', form.content)
      if (form.class_id !== null) fd.append('class_id', String(form.class_id))
      if (form.category_label) fd.append('category_label', form.category_label)
      fd.append('is_shared', form.is_shared ? '1' : '0')

      pendingChecklists.value.forEach((item, i) => {
        fd.append(`checklists[${i}][content]`, item.content)
        fd.append(`checklists[${i}][is_checked]`, item.is_checked ? '1' : '0')
        fd.append(`checklists[${i}][sort_order]`, String(i))
      })
      pendingFiles.value.forEach((file, i) => {
        fd.append(`files[${i}]`, file)
      })
      pendingLinks.value.forEach((link, i) => {
        fd.append(`links[${i}][title]`, link.title)
        fd.append(`links[${i}][external_url]`, link.external_url)
      })

      const res = await apiFetch<{ data: Note }>('/notes', {
        method: 'POST',
        body: fd,
      })
      toast.success('Catatan berhasil dibuat.')
      await navigateTo(`/notes/${res.data.id}`, { replace: true })
    }
  } catch (err: unknown) {
    saveStatus.value = 'dirty'
    if (!isAuto) {
      toast.error(extractApiError(err, 'Gagal menyimpan catatan.').message)
    }
  } finally {
    saving.value = false
  }
}

watch(
  [() => form.title, () => form.content, () => form.class_id, () => form.category_label, () => form.is_shared],
  () => {
    if (!hasLoaded.value || isReadOnly.value || !currentNoteId.value) return
    saveStatus.value = 'dirty'
    if (autoSaveTimer) clearTimeout(autoSaveTimer)
    autoSaveTimer = setTimeout(() => {
      saveNote(true)
    }, 1500)
  }
)

function openAttachmentModal(tab: 'file' | 'link') {
  attachTab.value = tab
  modalFile.value = null
  modalLinkTitle.value = ''
  modalLinkUrl.value = ''
  attachModalOpen.value = true
}

function onModalFileChange(e: Event) {
  const input = e.target as HTMLInputElement
  modalFile.value = input.files?.[0] || null
}

async function submitAttachFile() {
  if (!modalFile.value) return
  if (!currentNoteId.value) {
    pendingFiles.value.push(modalFile.value)
    attachModalOpen.value = false
    return
  }
  attaching.value = true
  try {
    const fd = new FormData()
    fd.append('attachable_type', 'Note')
    fd.append('attachable_id', String(currentNoteId.value))
    fd.append('attachment_type', 'file')
    fd.append('file', modalFile.value)
    const res = await apiFetch<{ data: Attachment }>('/attachments', {
      method: 'POST',
      body: fd,
    })
    attachments.value.push(res.data)
    toast.success('Lampiran berkas ditambahkan.')
    attachModalOpen.value = false
  } catch (err: unknown) {
    toast.error(extractApiError(err, 'Gagal melampirkan berkas.').message)
  } finally {
    attaching.value = false
  }
}

async function submitAttachLink() {
  if (!modalLinkUrl.value) return
  if (!currentNoteId.value) {
    pendingLinks.value.push({
      title: modalLinkTitle.value || modalLinkUrl.value,
      external_url: modalLinkUrl.value,
    })
    attachModalOpen.value = false
    return
  }
  attaching.value = true
  try {
    const res = await apiFetch<{ data: Attachment }>('/attachments', {
      method: 'POST',
      body: {
        attachable_type: 'Note',
        attachable_id: currentNoteId.value,
        attachment_type: 'link',
        title: modalLinkTitle.value || modalLinkUrl.value,
        external_url: modalLinkUrl.value,
      },
    })
    attachments.value.push(res.data)
    toast.success('Tautan lampiran ditambahkan.')
    attachModalOpen.value = false
  } catch (err: unknown) {
    toast.error(extractApiError(err, 'Gagal menyimpan tautan.').message)
  } finally {
    attaching.value = false
  }
}

async function removeSavedAttachment(att: Attachment) {
  try {
    await apiFetch(`/attachments/${att.id}`, { method: 'DELETE' })
    attachments.value = attachments.value.filter((a) => a.id !== att.id)
    toast.success('Lampiran dihapus.')
  } catch (err: unknown) {
    toast.error(extractApiError(err, 'Gagal menghapus lampiran.').message)
  }
}

async function addChecklistItem() {
  const text = newChecklistText.value.trim()
  if (!text) return
  if (!currentNoteId.value) {
    pendingChecklists.value.push({ content: text, is_checked: false })
    newChecklistText.value = ''
    return
  }
  try {
    const res = await apiFetch<{ data: NoteChecklist }>(`/notes/${currentNoteId.value}/checklists`, {
      method: 'POST',
      body: { content: text },
    })
    checklists.value.push(res.data)
    newChecklistText.value = ''
  } catch (err: unknown) {
    toast.error(extractApiError(err, 'Gagal menambah target belajar.').message)
  }
}

async function toggleChecklist(item: { id?: number; is_checked: boolean }, idx: number) {
  if (!currentNoteId.value || !item.id) {
    pendingChecklists.value[idx].is_checked = !pendingChecklists.value[idx].is_checked
    return
  }
  const next = !item.is_checked
  try {
    const res = await apiFetch<{ data: NoteChecklist }>(`/note-checklists/${item.id}`, {
      method: 'PATCH',
      body: { is_checked: next },
    })
    checklists.value[idx] = res.data
  } catch (err: unknown) {
    toast.error(extractApiError(err, 'Gagal memperbarui target belajar.').message)
  }
}

async function removeChecklist(item: { id?: number }, idx: number) {
  if (!currentNoteId.value || !item.id) {
    pendingChecklists.value.splice(idx, 1)
    return
  }
  try {
    await apiFetch(`/note-checklists/${item.id}`, { method: 'DELETE' })
    checklists.value.splice(idx, 1)
  } catch (err: unknown) {
    toast.error(extractApiError(err, 'Gagal menghapus target belajar.').message)
  }
}

async function deleteNote() {
  if (!currentNoteId.value) return
  const ok = await confirm.ask({
    title: 'Hapus Catatan?',
    message: `Catatan "${form.title}" beserta seluruh lampiran dan checklist-nya akan dihapus permanen.`,
    confirmText: 'Ya, Hapus',
    danger: true,
  })
  if (!ok) return
  deleting.value = true
  try {
    await apiFetch(`/notes/${currentNoteId.value}`, { method: 'DELETE' })
    toast.success('Catatan berhasil dihapus.')
    await navigateTo('/notes')
  } catch (err: unknown) {
    toast.error(extractApiError(err, 'Gagal menghapus catatan.').message)
  } finally {
    deleting.value = false
  }
}

onMounted(async () => {
  await loadClassrooms()
  await loadNote()
})

onBeforeUnmount(() => {
  if (autoSaveTimer) clearTimeout(autoSaveTimer)
})
</script>
