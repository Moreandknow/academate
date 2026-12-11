<template>
  <CommonBaseModal v-model="open" title="Pengaturan Workspace" size="md">
    <form class="space-y-4" @submit.prevent="submit">
      <CommonErrorAlert :message="errorMsg" @dismiss="errorMsg = ''" />

      <div class="space-y-1.5">
        <label class="block text-xs font-semibold text-dc-body">Nama Kelompok / Proyek *</label>
        <input v-model.trim="form.name" type="text" required class="dc-input" />
      </div>

      <div class="grid gap-3 sm:grid-cols-2">
        <div class="space-y-1.5">
          <label class="block text-xs font-semibold text-dc-body">Tenggat Proyek</label>
          <CommonBaseDatePicker v-model="form.due_date" clearable placeholder="Tanpa tenggat" />
        </div>
        <div class="space-y-1.5">
          <label class="block text-xs font-semibold text-dc-body">Privasi</label>
          <label class="flex items-center justify-between rounded-xl bg-dc-canvas border border-dc-border px-3.5 py-2.5 text-xs cursor-pointer">
            <span class="text-dc-body">Ruang Kerja Privat</span>
            <input v-model="form.is_private" type="checkbox" class="h-4 w-4 accent-dc-mint" />
          </label>
        </div>
      </div>

      <div class="space-y-1.5">
        <label class="block text-xs font-semibold text-dc-body">Deskripsi Proyek</label>
        <textarea v-model.trim="form.description" rows="2" class="dc-input" />
      </div>

      <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-dc-border">
        <button type="button" class="dc-btn-danger text-xs" :disabled="deleting" @click="deleteWorkspace">
          <Trash2 class="h-3.5 w-3.5" />
          Hapus Workspace
        </button>

        <div class="flex gap-2">
          <button type="button" class="dc-btn-secondary" @click="open = false">Batal</button>
          <button type="submit" class="dc-btn-primary" :disabled="saving">
            <Loader2 v-if="saving" class="h-4 w-4 animate-spin" />
            <span>Simpan</span>
          </button>
        </div>
      </div>
    </form>
  </CommonBaseModal>
</template>

<script setup lang="ts">
import { Loader2, Trash2 } from 'lucide-vue-next'
import { extractApiError } from '~/composables/useApi'

const props = defineProps<{
  modelValue: boolean
  workspace: {
    id: number
    name: string
    description: string | null
    due_date: string | null
    is_private: boolean
  }
}>()

const emit = defineEmits<{
  'update:modelValue': [val: boolean]
  updated: []
  deleted: []
}>()

const open = computed({
  get: () => props.modelValue,
  set: (v) => emit('update:modelValue', v),
})

const { apiFetch } = useApi()
const { getLocalParts, combineDateAndTime } = useDateTime()
const confirm = useConfirm()
const toast = useToast()

const saving = ref(false)
const deleting = ref(false)
const errorMsg = ref('')

const form = reactive({
  name: '',
  description: '',
  due_date: '',
  is_private: true,
})

watch(
  () => props.modelValue,
  (val) => {
    if (val && props.workspace) {
      errorMsg.value = ''
      form.name = props.workspace.name
      form.description = props.workspace.description || ''
      form.due_date = props.workspace.due_date ? getLocalParts(props.workspace.due_date).date : ''
      form.is_private = props.workspace.is_private
    }
  }
)

async function submit() {
  saving.value = true
  errorMsg.value = ''
  try {
    await apiFetch(`/workspaces/${props.workspace.id}`, {
      method: 'PUT',
      body: {
        name: form.name,
        description: form.description || null,
        due_date: form.due_date ? combineDateAndTime(form.due_date, '23:59') : null,
        is_private: form.is_private,
      },
    })
    toast.success('Workspace diperbarui.')
    open.value = false
    emit('updated')
  } catch (err: unknown) {
    errorMsg.value = extractApiError(err, 'Gagal memperbarui workspace.').message
  } finally {
    saving.value = false
  }
}

async function deleteWorkspace() {
  const ok = await confirm.ask({
    title: 'Hapus Workspace Kelompok?',
    message: `Seluruh kartu tugas Kanban dan lampiran di "${props.workspace.name}" akan ikut terhapus permanen.`,
    confirmText: 'Ya, Hapus',
    danger: true,
  })
  if (!ok) return
  deleting.value = true
  try {
    await apiFetch(`/workspaces/${props.workspace.id}`, { method: 'DELETE' })
    toast.success('Workspace berhasil dihapus.')
    open.value = false
    emit('deleted')
  } catch (err: unknown) {
    toast.error(extractApiError(err, 'Gagal menghapus workspace.').message)
  } finally {
    deleting.value = false
  }
}
</script>
