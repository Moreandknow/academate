<template>
  <div class="space-y-5">
    <div v-if="loadingDetail" class="py-10 flex items-center justify-center gap-2 text-xs text-dc-fgMuted">
      <Loader2 class="h-4 w-4 animate-spin text-dc-primary" />
      Memuat detail tugas...
    </div>

    <!-- CLASS TASK DETAIL (Task) -->
    <template v-else-if="item.item_type === 'Task'">
      <div class="flex items-start justify-between gap-3">
        <div class="space-y-1">
          <span class="text-[11px] font-semibold text-dc-cyan">Detail Tugas Kelas</span>
          <h3 class="text-base sm:text-lg font-bold text-white leading-snug">
            {{ taskDetail?.task.title || item.title }}
          </h3>
          <p class="text-xs text-dc-fgMuted">
            {{ taskDetail?.task.classroom?.name || item.class_name }} · Tenggat
            {{ formatDueReadable(taskDetail?.task.due_date || item.due_date) }}
          </p>
        </div>
      </div>

      <div class="flex flex-wrap items-center gap-2">
        <CommonStatusBadge v-if="taskDetail" variant="neutral">
          {{ taskDetail.progress.completed_members }}/{{ taskDetail.progress.total_members }} Anggota Selesai
        </CommonStatusBadge>
        <CommonStatusBadge v-if="taskDetail?.task.remind_h24 || taskDetail?.task.remind_h3" variant="cyan">
          Telegram {{ [taskDetail?.task.remind_h24 ? 'H-24j' : '', taskDetail?.task.remind_h3 ? 'H-3j' : ''].filter(Boolean).join(' & ') }}
        </CommonStatusBadge>
      </div>

      <!-- Inline Edit Mode -->
      <form v-if="editing" class="dc-subcard rounded-xl p-4 space-y-3" @submit.prevent="saveTaskEdit">
        <div class="space-y-1">
          <label class="block text-xs font-semibold text-dc-body">Judul Tugas *</label>
          <input v-model.trim="editForm.title" type="text" required class="dc-input py-2 text-xs" />
        </div>
        <div class="grid gap-3 sm:grid-cols-2">
          <div class="space-y-1">
            <label class="block text-xs font-semibold text-dc-body">Tanggal Tenggat *</label>
            <CommonBaseDatePicker v-model="editForm.date" size="sm" />
          </div>
          <div class="space-y-1">
            <label class="block text-xs font-semibold text-dc-body">Jam Batas *</label>
            <CommonBaseTimePicker v-model="editForm.time" size="sm" />
          </div>
        </div>
        <div class="space-y-1">
          <label class="block text-xs font-semibold text-dc-body">Deskripsi</label>
          <textarea v-model.trim="editForm.description" rows="3" class="dc-input py-2 text-xs" />
        </div>
        <div class="flex items-center gap-4 text-xs text-dc-body">
          <label class="inline-flex items-center gap-1.5 cursor-pointer">
            <input v-model="editForm.remind_h24" type="checkbox" class="accent-dc-mint" />
            H-24j
          </label>
          <label class="inline-flex items-center gap-1.5 cursor-pointer">
            <input v-model="editForm.remind_h3" type="checkbox" class="accent-dc-mint" />
            H-3j
          </label>
        </div>
        <div class="flex justify-end gap-2">
          <button type="button" class="dc-btn-secondary py-1.5 px-3 text-xs" @click="editing = false">Batal</button>
          <button type="submit" class="dc-btn-primary py-1.5 px-3 text-xs" :disabled="savingEdit">
            <Loader2 v-if="savingEdit" class="h-3.5 w-3.5 animate-spin" />
            <span>Simpan</span>
          </button>
        </div>
      </form>

      <template v-else>
        <!-- 3-Status Progress Tabs -->
        <div class="dc-tab-track w-full grid grid-cols-3">
          <button
            v-for="st in taskStatuses"
            :key="st.key"
            type="button"
            :class="['dc-tab-item text-center', currentStatus === st.key ? 'dc-tab-item-active' : '']"
            :disabled="savingProgress"
            @click="updateTaskStatus(st.key)"
          >
            {{ st.label }}
          </button>
        </div>

        <p
          v-if="taskDetail?.task.description || item.description"
          class="text-xs text-dc-body leading-relaxed whitespace-pre-line dc-subcard rounded-xl p-3.5"
        >
          {{ taskDetail?.task.description || item.description }}
        </p>

        <!-- Lampiran Tugas -->
        <div class="space-y-2">
          <div class="text-xs font-bold text-white">Lampiran Tugas</div>
          <CommonAttachmentManager
            attachable-type="Task"
            :attachable-id="item.id"
            :attachments="attachments"
            :can-manage="canManage"
            @added="onAttachmentAdded"
            @removed="onAttachmentRemoved"
          />
        </div>

        <!-- Catatan Pengerjaan Personal -->
        <div class="space-y-2">
          <div class="flex items-center justify-between">
            <label class="text-xs font-bold text-white" for="personal-note-input">Catatan Pengerjaan</label>
            <span v-if="savingProgress" class="text-[11px] text-dc-cyan">Menyimpan...</span>
          </div>
          <textarea
            id="personal-note-input"
            v-model="personalNote"
            rows="3"
            placeholder="Catat progres atau hal penting yang sedang Anda kerjakan..."
            class="dc-input text-xs"
          />
          <div class="flex justify-end">
            <button
              type="button"
              class="dc-btn-secondary py-1.5 px-3 text-xs"
              :disabled="savingProgress"
              @click="savePersonalNote"
            >
              Simpan Catatan
            </button>
          </div>
        </div>

        <!-- Footer Actions -->
        <div class="flex flex-wrap items-center justify-between gap-2 pt-3 border-t border-dc-border">
          <div v-if="canManage" class="flex items-center gap-2">
            <button type="button" class="dc-btn-danger py-2 px-3 text-xs" :disabled="deleting" @click="deleteTask">
              <Trash2 class="h-3.5 w-3.5" />
              Hapus
            </button>
            <button type="button" class="dc-btn-secondary py-2 px-3 text-xs" @click="startEdit">
              <Pencil class="h-3.5 w-3.5" />
              Edit
            </button>
          </div>
          <div v-else />

          <button
            type="button"
            :class="currentStatus === 'done' ? 'dc-btn-secondary py-2 px-4 text-xs' : 'dc-btn-primary py-2 px-4 text-xs'"
            :disabled="savingProgress"
            @click="updateTaskStatus(currentStatus === 'done' ? 'todo' : 'done')"
          >
            <Check class="h-3.5 w-3.5" />
            {{ currentStatus === 'done' ? 'Buka Kembali' : 'Tandai Selesai' }}
          </button>
        </div>
      </template>
    </template>

    <!-- WORKSPACE TASK DETAIL (WorkspaceTask) -->
    <template v-else>
      <div class="space-y-1.5">
        <div class="flex items-center justify-between gap-2">
          <CommonStatusBadge variant="violet">Tugas Kelompok</CommonStatusBadge>
          <CommonStatusBadge v-if="item.weight" variant="mint">{{ item.weight }} Poin</CommonStatusBadge>
        </div>
        <h3 class="text-base sm:text-lg font-bold text-white leading-snug pt-1">{{ item.title }}</h3>
        <p class="text-xs text-dc-fgMuted">
          {{ item.workspace_name }} · {{ item.class_name }} · Tenggat {{ formatDueReadable(item.due_date) }}
        </p>
      </div>

      <div class="dc-tab-track w-full grid grid-cols-3">
        <button
          v-for="st in kanbanStatuses"
          :key="st.key"
          type="button"
          :class="['dc-tab-item text-center', item.my_status === st.mapped ? 'dc-tab-item-active' : '']"
          :disabled="savingProgress"
          @click="updateWorkspaceStatus(st.key)"
        >
          {{ st.label }}
        </button>
      </div>

      <p v-if="item.description" class="text-xs text-dc-body leading-relaxed whitespace-pre-line dc-subcard rounded-xl p-3.5">
        {{ item.description }}
      </p>

      <div class="space-y-2">
        <div class="text-xs font-bold text-white">Lampiran</div>
        <div v-if="item.attachments.length === 0" class="text-xs text-dc-fgMuted">Belum ada lampiran.</div>
        <div v-else class="flex flex-wrap gap-2">
          <CommonFileChip
            v-for="att in item.attachments"
            :key="att.id"
            :format="att.file_format"
            :title="att.title"
            :file-name="att.file_name"
            :file-size-bytes="att.file_size_bytes"
            :external-url="att.external_url"
            :download-path="att.attachment_type === 'file' ? `/attachments/${att.id}/download` : null"
          />
        </div>
      </div>

      <div class="pt-3 border-t border-dc-border">
        <NuxtLink
          v-if="item.workspace_id"
          :to="`/workspaces/${item.workspace_id}`"
          class="dc-btn-primary w-full py-2.5 text-xs"
        >
          <Kanban class="h-4 w-4" />
          Buka di Papan Kanban
        </NuxtLink>
      </div>
    </template>
  </div>
</template>

<script setup lang="ts">
import { Check, Kanban, Loader2, Pencil, Trash2 } from 'lucide-vue-next'
import { extractApiError } from '~/composables/useApi'
import type { AssignmentItem, Attachment, KanbanStatus, TaskProgressStatus } from '~/types/academate'

interface TaskDetailPayload {
  task: {
    id: number
    class_id: number
    created_by: number
    title: string
    description: string | null
    due_date: string
    remind_h24: boolean
    remind_h3: boolean
    classroom?: { id: number; name: string; class_code: string }
    attachments: Attachment[]
  }
  my_completion: {
    status: TaskProgressStatus
    personal_note: string | null
  }
  progress: {
    completed_members: number
    total_members: number
  }
}

const props = defineProps<{
  item: AssignmentItem
  ownerClassIds: number[]
}>()

const emit = defineEmits<{
  updated: []
  deleted: []
  close: []
}>()

const auth = useAuthStore()
const { apiFetch } = useApi()
const { formatDueReadable, getLocalParts, combineDateAndTime } = useDateTime()
const confirm = useConfirm()
const toast = useToast()

const loadingDetail = ref(false)
const savingProgress = ref(false)
const savingEdit = ref(false)
const deleting = ref(false)
const editing = ref(false)

const taskDetail = ref<TaskDetailPayload | null>(null)
const currentStatus = ref<TaskProgressStatus>(props.item.my_status)
const personalNote = ref(props.item.personal_note || '')
const attachments = ref<Attachment[]>(props.item.attachments || [])

const editForm = reactive({
  title: '',
  date: '',
  time: '23:59',
  description: '',
  remind_h24: true,
  remind_h3: true,
})

const taskStatuses: Array<{ key: TaskProgressStatus; label: string }> = [
  { key: 'todo', label: 'Belum' },
  { key: 'in_progress', label: 'Dikerjakan' },
  { key: 'done', label: 'Selesai' },
]

const kanbanStatuses: Array<{ key: KanbanStatus; mapped: TaskProgressStatus; label: string }> = [
  { key: 'To Do', mapped: 'todo', label: 'Belum' },
  { key: 'In Progress', mapped: 'in_progress', label: 'Dikerjakan' },
  { key: 'Done', mapped: 'done', label: 'Selesai' },
]

const canManage = computed(() => {
  if (!auth.user || props.item.item_type !== 'Task') return false
  const t = taskDetail.value?.task
  if (!t) return false
  return t.created_by === auth.user.id || props.ownerClassIds.includes(t.class_id)
})

async function loadTaskDetail() {
  editing.value = false
  currentStatus.value = props.item.my_status
  personalNote.value = props.item.personal_note || ''
  attachments.value = props.item.attachments || []

  if (props.item.item_type !== 'Task') {
    taskDetail.value = null
    return
  }

  loadingDetail.value = true
  try {
    const res = await apiFetch<{ data: TaskDetailPayload }>(`/assignments/${props.item.id}`)
    taskDetail.value = res.data
    currentStatus.value = res.data.my_completion.status
    personalNote.value = res.data.my_completion.personal_note || ''
    attachments.value = res.data.task.attachments || []
  } catch (err: unknown) {
    toast.error(extractApiError(err, 'Gagal memuat detail tugas.').message)
  } finally {
    loadingDetail.value = false
  }
}

watch(() => [props.item.item_type, props.item.id] as const, loadTaskDetail, { immediate: true })

async function updateTaskStatus(next: TaskProgressStatus) {
  savingProgress.value = true
  try {
    await apiFetch(`/assignments/${props.item.id}/progress`, {
      method: 'PATCH',
      body: {
        status: next,
        personal_note: personalNote.value || null,
      },
    })
    currentStatus.value = next
    toast.success('Status pengerjaan diperbarui.')
    emit('updated')
    await loadTaskDetail()
  } catch (err: unknown) {
    toast.error(extractApiError(err, 'Gagal memperbarui status tugas.').message)
  } finally {
    savingProgress.value = false
  }
}

async function savePersonalNote() {
  savingProgress.value = true
  try {
    await apiFetch(`/assignments/${props.item.id}/progress`, {
      method: 'PATCH',
      body: {
        status: currentStatus.value,
        personal_note: personalNote.value || null,
      },
    })
    toast.success('Catatan pengerjaan tersimpan.')
    emit('updated')
  } catch (err: unknown) {
    toast.error(extractApiError(err, 'Gagal menyimpan catatan pengerjaan.').message)
  } finally {
    savingProgress.value = false
  }
}

async function updateWorkspaceStatus(next: KanbanStatus) {
  savingProgress.value = true
  try {
    await apiFetch(`/workspace-tasks/${props.item.id}/status`, {
      method: 'PATCH',
      body: { status: next },
    })
    toast.success('Status tugas kelompok diperbarui.')
    emit('updated')
  } catch (err: unknown) {
    toast.error(extractApiError(err, 'Gagal memperbarui status tugas kelompok.').message)
  } finally {
    savingProgress.value = false
  }
}

function startEdit() {
  const t = taskDetail.value?.task
  if (!t) return
  const parts = getLocalParts(t.due_date)
  editForm.title = t.title
  editForm.date = parts.date
  editForm.time = parts.time
  editForm.description = t.description || ''
  editForm.remind_h24 = t.remind_h24
  editForm.remind_h3 = t.remind_h3
  editing.value = true
}

async function saveTaskEdit() {
  if (!editForm.date || !editForm.time) {
    toast.error('Tanggal dan jam batas wajib diisi.')
    return
  }
  savingEdit.value = true
  try {
    await apiFetch(`/assignments/${props.item.id}`, {
      method: 'PUT',
      body: {
        title: editForm.title,
        description: editForm.description || null,
        due_date: combineDateAndTime(editForm.date, editForm.time),
        remind_h24: editForm.remind_h24,
        remind_h3: editForm.remind_h3,
      },
    })
    toast.success('Tugas kelas berhasil diperbarui.')
    editing.value = false
    emit('updated')
    await loadTaskDetail()
  } catch (err: unknown) {
    toast.error(extractApiError(err, 'Gagal memperbarui tugas.').message)
  } finally {
    savingEdit.value = false
  }
}

async function deleteTask() {
  const ok = await confirm.ask({
    title: 'Hapus Tugas Kelas?',
    message: `Tugas "${taskDetail.value?.task.title || props.item.title}" beserta lampiran dan pengingatnya akan dihapus.`,
    confirmText: 'Ya, Hapus',
    danger: true,
  })
  if (!ok) return
  deleting.value = true
  try {
    await apiFetch(`/assignments/${props.item.id}`, { method: 'DELETE' })
    toast.success('Tugas kelas dihapus.')
    emit('deleted')
  } catch (err: unknown) {
    toast.error(extractApiError(err, 'Gagal menghapus tugas.').message)
  } finally {
    deleting.value = false
  }
}

function onAttachmentAdded(att: Attachment) {
  attachments.value = [...attachments.value, att]
  emit('updated')
}

function onAttachmentRemoved(id: number) {
  attachments.value = attachments.value.filter((a) => a.id !== id)
  emit('updated')
}
</script>
