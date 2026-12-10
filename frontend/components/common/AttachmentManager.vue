<template>
  <div class="space-y-2.5">
    <div v-if="attachments.length === 0" class="text-xs text-dc-fgMuted">
      {{ emptyText }}
    </div>

    <div v-else class="flex flex-wrap gap-2">
      <div v-for="att in attachments" :key="att.id" class="inline-flex items-center gap-1 max-w-full">
        <CommonFileChip
          :format="att.file_format"
          :title="att.title"
          :file-name="att.file_name"
          :file-size-bytes="att.file_size_bytes"
          :external-url="att.external_url"
          :download-path="att.attachment_type === 'file' ? `/attachments/${att.id}/download` : null"
        />
        <button
          v-if="canManage"
          type="button"
          class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-dc-danger/10 text-red-300 hover:bg-dc-danger/25 transition"
          title="Hapus lampiran"
          :disabled="deletingId === att.id"
          @click="removeAttachment(att)"
        >
          <Loader2 v-if="deletingId === att.id" class="h-3 w-3 animate-spin" />
          <Trash2 v-else class="h-3 w-3" />
        </button>
      </div>
    </div>

    <div v-if="canManage" class="pt-1">
      <button
        v-if="!showForm"
        type="button"
        class="dc-btn-secondary py-1.5 px-3 text-xs"
        @click="showForm = true"
      >
        <Paperclip class="h-3.5 w-3.5" />
        Tambah Lampiran
      </button>

      <div v-else class="dc-subcard rounded-xl p-3 space-y-2.5">
        <div class="flex items-center justify-between gap-2">
          <div class="dc-tab-track">
            <button
              type="button"
              :class="['dc-tab-item', mode === 'file' ? 'dc-tab-item-active' : '']"
              @click="mode = 'file'"
            >
              Berkas PPT/PDF
            </button>
            <button
              type="button"
              :class="['dc-tab-item', mode === 'link' ? 'dc-tab-item-active' : '']"
              @click="mode = 'link'"
            >
              Sematkan Tautan
            </button>
          </div>
          <button
            type="button"
            class="text-xs text-dc-fgMuted hover:text-white"
            @click="resetForm"
          >
            Tutup
          </button>
        </div>

        <div v-if="mode === 'file'" class="space-y-2">
          <input
            type="file"
            accept=".ppt,.pptx,.pdf"
            class="dc-input text-xs py-2"
            @change="onFileSelect"
          />
          <div class="flex justify-end">
            <button
              type="button"
              class="dc-btn-primary py-1.5 px-3 text-xs"
              :disabled="uploading || !selectedFile"
              @click="uploadFile"
            >
              <Loader2 v-if="uploading" class="h-3.5 w-3.5 animate-spin" />
              <span>Unggah</span>
            </button>
          </div>
        </div>

        <div v-else class="space-y-2">
          <input
            v-model.trim="linkTitle"
            type="text"
            placeholder="Judul tautan (opsional)"
            class="dc-input py-2 text-xs"
          />
          <input
            v-model.trim="linkUrl"
            type="url"
            placeholder="https://..."
            class="dc-input py-2 text-xs font-mono"
          />
          <div class="flex justify-end">
            <button
              type="button"
              class="dc-btn-primary py-1.5 px-3 text-xs"
              :disabled="uploading || !linkUrl"
              @click="submitLink"
            >
              <Loader2 v-if="uploading" class="h-3.5 w-3.5 animate-spin" />
              <span>Simpan Tautan</span>
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { Loader2, Paperclip, Trash2 } from 'lucide-vue-next'
import { extractApiError } from '~/composables/useApi'
import type { Attachment } from '~/types/academate'

const props = withDefaults(
  defineProps<{
    attachableType: Attachment['attachable_type']
    attachableId: number
    attachments: Attachment[]
    canManage?: boolean
    emptyText?: string
  }>(),
  {
    canManage: false,
    emptyText: 'Belum ada lampiran.',
  }
)

const emit = defineEmits<{
  added: [attachment: Attachment]
  removed: [attachmentId: number]
}>()

const { apiFetch } = useApi()
const confirm = useConfirm()
const toast = useToast()

const showForm = ref(false)
const mode = ref<'file' | 'link'>('file')
const selectedFile = ref<File | null>(null)
const linkTitle = ref('')
const linkUrl = ref('')
const uploading = ref(false)
const deletingId = ref<number | null>(null)

function resetForm() {
  showForm.value = false
  selectedFile.value = null
  linkTitle.value = ''
  linkUrl.value = ''
}

function onFileSelect(e: Event) {
  const input = e.target as HTMLInputElement
  selectedFile.value = input.files?.[0] || null
}

async function uploadFile() {
  if (!selectedFile.value) return
  uploading.value = true
  try {
    const fd = new FormData()
    fd.append('attachable_type', props.attachableType)
    fd.append('attachable_id', String(props.attachableId))
    fd.append('attachment_type', 'file')
    fd.append('file', selectedFile.value)
    const res = await apiFetch<{ data: Attachment }>('/attachments', {
      method: 'POST',
      body: fd,
    })
    toast.success('Lampiran berkas ditambahkan.')
    emit('added', res.data)
    resetForm()
  } catch (err: unknown) {
    toast.error(extractApiError(err, 'Gagal mengunggah lampiran.').message)
  } finally {
    uploading.value = false
  }
}

async function submitLink() {
  if (!linkUrl.value) return
  uploading.value = true
  try {
    const res = await apiFetch<{ data: Attachment }>('/attachments', {
      method: 'POST',
      body: {
        attachable_type: props.attachableType,
        attachable_id: props.attachableId,
        attachment_type: 'link',
        title: linkTitle.value || linkUrl.value,
        external_url: linkUrl.value,
      },
    })
    toast.success('Tautan lampiran ditambahkan.')
    emit('added', res.data)
    resetForm()
  } catch (err: unknown) {
    toast.error(extractApiError(err, 'Gagal menyimpan tautan lampiran.').message)
  } finally {
    uploading.value = false
  }
}

async function removeAttachment(att: Attachment) {
  const ok = await confirm.ask({
    title: 'Hapus Lampiran?',
    message: `Lampiran "${att.file_name || att.title}" akan dihapus.`,
    confirmText: 'Hapus',
    danger: true,
  })
  if (!ok) return
  deletingId.value = att.id
  try {
    await apiFetch(`/attachments/${att.id}`, { method: 'DELETE' })
    toast.success('Lampiran dihapus.')
    emit('removed', att.id)
  } catch (err: unknown) {
    toast.error(extractApiError(err, 'Gagal menghapus lampiran.').message)
  } finally {
    deletingId.value = null
  }
}
</script>
