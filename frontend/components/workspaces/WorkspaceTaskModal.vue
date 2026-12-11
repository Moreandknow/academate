<template>
  <CommonBaseModal
    v-model="open"
    :title="task ? 'Edit Tugas Kelompok' : 'Tambah Tugas Kelompok'"
    size="lg"
  >
    <form class="space-y-4" @submit.prevent="submit">
      <CommonErrorAlert :message="errorMsg" @dismiss="errorMsg = ''" />

      <div class="grid gap-3.5 sm:grid-cols-12">
        <div class="space-y-1.5 sm:col-span-12">
          <label class="block text-xs font-semibold text-dc-body">Judul Tugas *</label>
          <input
            v-model.trim="form.title"
            type="text"
            required
            placeholder="Cleaning Dataset & Visualisasi Korelasi"
            class="dc-input"
          />
        </div>

        <div class="space-y-1.5 sm:col-span-5">
          <label class="block text-xs font-semibold text-dc-body">Penanggung Jawab</label>
          <CommonBaseSelect
            v-model="form.assignee_id"
            :options="assigneeOptions"
            placeholder="Belum ditugaskan"
          />
        </div>

        <div class="grid grid-cols-2 gap-2.5 sm:col-span-7 sm:grid-cols-7">
          <div class="space-y-1.5 sm:col-span-4">
            <label class="block text-xs font-semibold text-dc-body">Tanggal *</label>
            <CommonBaseDatePicker v-model="form.date" />
          </div>
          <div class="space-y-1.5 sm:col-span-3">
            <label class="block text-xs font-semibold text-dc-body">Jam ({{ tzShortLabel }}) *</label>
            <CommonBaseTimePicker v-model="form.time" />
          </div>
        </div>
      </div>

      <!-- Weight & Column -->
      <div class="space-y-3.5">
        <div class="space-y-1.5">
          <label class="block text-xs font-semibold text-dc-body">Bobot Kontribusi *</label>
          <div class="flex flex-wrap items-center justify-between gap-2.5">
            <div class="dc-tab-track flex-wrap">
              <button
                v-for="w in [1, 2, 3, 4, 5]"
                :key="w"
                type="button"
                :class="['dc-tab-item', form.weight === w ? 'dc-tab-item-active' : '']"
                @click="form.weight = w"
              >
                {{ w }} Poin
              </button>
            </div>
            <div class="flex items-center gap-2">
              <label for="ws-custom-weight" class="text-[11px] font-medium text-dc-fgMuted whitespace-nowrap">
                Bobot kustom (1–100):
              </label>
              <input
                id="ws-custom-weight"
                v-model.number="form.weight"
                type="number"
                min="1"
                max="100"
                required
                class="dc-input !w-20 py-1.5 px-2.5 text-center font-mono text-xs"
              />
            </div>
          </div>
        </div>

        <div class="space-y-1.5">
          <label class="block text-xs font-semibold text-dc-body">Status Kolom</label>
          <div class="dc-tab-track w-full grid grid-cols-3">
            <button
              v-for="col in statusOptions"
              :key="col.key"
              type="button"
              :class="['dc-tab-item text-center', form.status === col.key ? 'dc-tab-item-active' : '']"
              @click="form.status = col.key"
            >
              {{ col.label }}
            </button>
          </div>
        </div>
      </div>

      <div class="space-y-1.5">
        <label class="block text-xs font-semibold text-dc-body">Deskripsi &amp; Rincian Tugas</label>
        <textarea
          v-model.trim="form.description"
          rows="3"
          placeholder="Rincian pekerjaan, format hasil, atau referensi..."
          class="dc-input"
        />
      </div>

      <!-- Attachments -->
      <div v-if="task" class="space-y-2 pt-1 border-t border-dc-border">
        <div class="text-xs font-bold text-white">Lampiran Materi / Tautan</div>
        <CommonAttachmentManager
          attachable-type="WorkspaceTask"
          :attachable-id="task.id"
          :attachments="liveAttachments"
          :can-manage="true"
          @added="onAttachmentAdded"
          @removed="onAttachmentRemoved"
        />
      </div>

      <div v-else class="grid gap-3 sm:grid-cols-2 pt-1 border-t border-dc-border">
        <div class="space-y-1.5">
          <label class="block text-xs font-semibold text-dc-body">Lampirkan Berkas (PPT/PDF maks. 25 MB)</label>
          <input type="file" accept=".ppt,.pptx,.pdf" class="dc-input text-xs py-2" @change="onFileSelect" />
        </div>
        <div class="space-y-1.5 space-y-1">
          <label class="block text-xs font-semibold text-dc-body">Sematkan Tautan (Opsional)</label>
          <div class="grid grid-cols-2 gap-2">
            <input v-model.trim="linkTitle" type="text" placeholder="Judul tautan" class="dc-input text-xs py-2" />
            <input v-model.trim="linkUrl" type="url" placeholder="https://..." class="dc-input text-xs py-2 font-mono" />
          </div>
        </div>
      </div>

      <div class="flex justify-end gap-2.5 pt-2">
        <button type="button" class="dc-btn-secondary" @click="open = false">Batal</button>
        <button type="submit" class="dc-btn-primary" :disabled="submitting">
          <Loader2 v-if="submitting" class="h-4 w-4 animate-spin" />
          <span>{{ task ? 'Simpan Perubahan' : 'Simpan Tugas' }}</span>
        </button>
      </div>
    </form>
  </CommonBaseModal>
</template>

<script setup lang="ts">
import { Loader2 } from 'lucide-vue-next'
import type { BaseSelectOption } from '~/components/common/BaseSelect.vue'
import { extractApiError } from '~/composables/useApi'
import type { Attachment, KanbanStatus, WorkspaceTask } from '~/types/academate'

interface MemberItem {
  user_id: number
  role: 'leader' | 'member'
  user: {
    id: number
    name: string
  }
}

const props = defineProps<{
  modelValue: boolean
  workspaceId: number
  members: MemberItem[]
  task?: WorkspaceTask | null
}>()

const emit = defineEmits<{
  'update:modelValue': [val: boolean]
  saved: []
}>()

const open = computed({
  get: () => props.modelValue,
  set: (v) => emit('update:modelValue', v),
})

const auth = useAuthStore()
const { apiFetch } = useApi()
const { getTodayKey, getLocalParts, combineDateAndTime, tzShortLabel } = useDateTime()
const toast = useToast()

const submitting = ref(false)
const errorMsg = ref('')

const assigneeOptions = computed<BaseSelectOption[]>(() => [
  { value: null, label: 'Belum ditugaskan' },
  ...props.members.map((m) => ({
    value: m.user_id,
    label: m.user.name,
    badge: m.role === 'leader' ? 'Ketua' : undefined,
    badgeVariant: 'mint' as const,
  })),
])

const form = reactive({
  title: '',
  assignee_id: null as number | null,
  date: '',
  time: '23:59',
  weight: 3,
  status: 'To Do' as KanbanStatus,
  description: '',
})

const selectedFile = ref<File | null>(null)
const linkTitle = ref('')
const linkUrl = ref('')
const liveAttachments = ref<Attachment[]>([])

const statusOptions: Array<{ key: KanbanStatus; label: string }> = [
  { key: 'To Do', label: 'Belum' },
  { key: 'In Progress', label: 'Proses' },
  { key: 'Done', label: 'Selesai' },
]

watch(
  () => props.modelValue,
  (val) => {
    if (val) {
      errorMsg.value = ''
      selectedFile.value = null
      linkTitle.value = ''
      linkUrl.value = ''
      if (props.task) {
        const parts = getLocalParts(props.task.due_date)
        form.title = props.task.title
        form.assignee_id = props.task.assignee_id
        form.date = parts.date
        form.time = parts.time
        form.weight = props.task.weight
        form.status = props.task.status
        form.description = props.task.description || ''
        liveAttachments.value = [...(props.task.attachments || [])]
      } else {
        form.title = ''
        form.assignee_id = auth.user?.id || props.members[0]?.user_id || null
        form.date = getTodayKey()
        form.time = '23:59'
        form.weight = 3
        form.status = 'To Do'
        form.description = ''
        liveAttachments.value = []
      }
    }
  }
)

function onFileSelect(e: Event) {
  const input = e.target as HTMLInputElement
  selectedFile.value = input.files?.[0] || null
}

function onAttachmentAdded(att: Attachment) {
  liveAttachments.value = [...liveAttachments.value, att]
  emit('saved')
}

function onAttachmentRemoved(id: number) {
  liveAttachments.value = liveAttachments.value.filter((a) => a.id !== id)
  emit('saved')
}

async function submit() {
  if (!form.date || !form.time) {
    errorMsg.value = 'Tanggal dan jam batas wajib diisi.'
    return
  }
  submitting.value = true
  errorMsg.value = ''
  try {
    const dueIso = combineDateAndTime(form.date, form.time)
    if (props.task) {
      await apiFetch(`/workspace-tasks/${props.task.id}`, {
        method: 'PUT',
        body: {
          title: form.title,
          description: form.description || null,
          assignee_id: form.assignee_id,
          due_date: dueIso,
          weight: form.weight,
          status: form.status,
        },
      })
      toast.success('Kartu tugas kelompok diperbarui.')
    } else {
      const fd = new FormData()
      fd.append('title', form.title)
      if (form.description) fd.append('description', form.description)
      if (form.assignee_id !== null) fd.append('assignee_id', String(form.assignee_id))
      fd.append('due_date', dueIso)
      fd.append('weight', String(form.weight))
      fd.append('status', form.status)
      if (selectedFile.value) {
        fd.append('files[0]', selectedFile.value)
      }
      if (linkUrl.value) {
        fd.append('links[0][title]', linkTitle.value || linkUrl.value)
        fd.append('links[0][external_url]', linkUrl.value)
      }
      await apiFetch(`/workspaces/${props.workspaceId}/tasks`, {
        method: 'POST',
        body: fd,
      })
      toast.success('Kartu tugas kelompok ditambahkan.')
    }
    open.value = false
    emit('saved')
  } catch (err: unknown) {
    errorMsg.value = extractApiError(err, 'Gagal menyimpan kartu tugas.').message
  } finally {
    submitting.value = false
  }
}
</script>
