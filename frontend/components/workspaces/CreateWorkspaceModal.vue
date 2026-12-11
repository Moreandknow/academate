<template>
  <CommonBaseModal v-model="open" title="Buat Workspace Kelompok" size="lg">
    <form class="space-y-4" @submit.prevent="submit">
      <CommonErrorAlert :message="errorMsg" @dismiss="errorMsg = ''" />

      <div class="grid gap-3.5 sm:grid-cols-2">
        <div class="space-y-1.5">
          <label class="block text-xs font-semibold text-dc-body">Nama Kelompok / Proyek *</label>
          <input v-model.trim="form.name" type="text" required placeholder="Kelompok 6 — Prediksi Kelulusan" class="dc-input" />
        </div>
        <div class="space-y-1.5">
          <label class="block text-xs font-semibold text-dc-body">Ruang Kelas *</label>
          <CommonBaseSelect
            v-model="form.class_id"
            :options="classSelectOptions"
            :disabled="Boolean(fixedClassId)"
            placeholder="Pilih ruang kelas..."
          />
        </div>
      </div>

      <div class="grid gap-3.5 sm:grid-cols-2">
        <div class="space-y-1.5">
          <label class="block text-xs font-semibold text-dc-body">Tenggat Proyek *</label>
          <CommonBaseDatePicker v-model="form.due_date" />
        </div>
        <div class="space-y-1.5">
          <label class="block text-xs font-semibold text-dc-body">Privasi Workspace</label>
          <label class="flex items-center justify-between rounded-xl bg-dc-canvas border border-dc-border px-3.5 py-2.5 text-xs cursor-pointer">
            <span class="text-dc-body">Ruang Kerja Privat (hanya anggota)</span>
            <input v-model="form.is_private" type="checkbox" class="h-4 w-4 accent-dc-mint" />
          </label>
        </div>
      </div>

      <div class="space-y-1.5">
        <label class="block text-xs font-semibold text-dc-body">
          Undang Anggota Kelas <span class="text-dc-fgMuted font-normal">(opsional, tanpa batas jumlah)</span>
        </label>
        <div v-if="classMembers.length === 0" class="text-xs text-dc-fgMuted dc-subcard rounded-xl px-3.5 py-2.5">
          Pilih kelas untuk memuat teman sekelas yang bisa diundang.
        </div>
        <div v-else class="max-h-36 overflow-y-auto dc-subcard rounded-xl p-2 grid gap-1.5 sm:grid-cols-2">
          <label
            v-for="m in classMembers"
            :key="m.user_id"
            class="flex items-center gap-2 rounded-lg px-2.5 py-1.5 text-xs hover:bg-dc-surface cursor-pointer"
          >
            <input v-model="form.member_ids" type="checkbox" :value="m.user_id" class="accent-dc-mint" />
            <span class="truncate text-white">{{ m.name }}</span>
            <span class="font-mono text-[10px] text-dc-fgMuted ml-auto">{{ m.nim }}</span>
          </label>
        </div>
      </div>

      <div class="space-y-1.5">
        <label class="block text-xs font-semibold text-dc-body">Deskripsi Proyek</label>
        <textarea v-model.trim="form.description" rows="2" placeholder="Ringkasan ruang lingkup proyek kelompok..." class="dc-input" />
      </div>

      <div class="flex justify-end gap-2.5 pt-1">
        <button type="button" class="dc-btn-secondary" @click="open = false">Batal</button>
        <button type="submit" class="dc-btn-primary" :disabled="submitting">
          <Loader2 v-if="submitting" class="h-4 w-4 animate-spin" />
          <Plus v-else class="h-4 w-4" />
          <span>Buat Workspace</span>
        </button>
      </div>
    </form>
  </CommonBaseModal>
</template>

<script setup lang="ts">
import { Loader2, Plus } from 'lucide-vue-next'
import type { BaseSelectOption } from '~/components/common/BaseSelect.vue'
import { extractApiError } from '~/composables/useApi'
import type { Classroom, ClassroomMember } from '~/types/academate'

const props = defineProps<{
  modelValue: boolean
  fixedClassId?: number | null
}>()

const emit = defineEmits<{
  'update:modelValue': [val: boolean]
  created: [workspaceId: number]
}>()

const open = computed({
  get: () => props.modelValue,
  set: (v) => emit('update:modelValue', v),
})

const auth = useAuthStore()
const { apiFetch } = useApi()
const { combineDateAndTime, getTodayKey } = useDateTime()
const toast = useToast()

const classes = ref<Classroom[]>([])
const classMembers = ref<ClassroomMember[]>([])
const submitting = ref(false)
const errorMsg = ref('')

const classSelectOptions = computed<BaseSelectOption[]>(() =>
  classes.value.map((c) => ({
    value: c.id,
    label: c.name,
    description: c.lecturer_name || (c.class_type === 'praktikum' ? 'Kelas Praktikum' : undefined),
  }))
)

const form = reactive({
  name: '',
  class_id: null as number | null,
  due_date: '',
  is_private: true,
  member_ids: [] as number[],
  description: '',
})

async function loadClassMembers(classId: number | null) {
  if (!classId) {
    classMembers.value = []
    return
  }
  try {
    const res = await apiFetch<{ data: ClassroomMember[] }>(`/classrooms/${classId}/members`)
    classMembers.value = res.data.filter((m) => m.user_id !== auth.user?.id)
  } catch {
    classMembers.value = []
  }
}

watch(
  () => props.modelValue,
  async (val) => {
    if (val) {
      errorMsg.value = ''
      form.due_date = getTodayKey()
      form.member_ids = []
      try {
        const res = await apiFetch<{ data: Classroom[] }>('/classrooms')
        classes.value = res.data
        form.class_id = props.fixedClassId || res.data[0]?.id || null
        await loadClassMembers(form.class_id)
      } catch {
        classes.value = []
      }
    } else {
      form.name = ''
      form.description = ''
      form.member_ids = []
    }
  }
)

watch(
  () => form.class_id,
  (cid) => {
    form.member_ids = []
    loadClassMembers(cid)
  }
)

async function submit() {
  if (!form.class_id) return
  if (!form.due_date) {
    errorMsg.value = 'Tenggat proyek wajib dipilih.'
    return
  }
  submitting.value = true
  errorMsg.value = ''
  try {
    const res = await apiFetch<{ data: { id: number } }>('/workspaces', {
      method: 'POST',
      body: {
        class_id: form.class_id,
        name: form.name,
        description: form.description || null,
        due_date: combineDateAndTime(form.due_date, '23:59'),
        is_private: form.is_private,
        member_ids: form.member_ids,
      },
    })
    toast.success('Workspace kelompok berhasil dibuat.')
    open.value = false
    emit('created', res.data.id)
  } catch (err: unknown) {
    errorMsg.value = extractApiError(err, 'Gagal membuat workspace.').message
  } finally {
    submitting.value = false
  }
}
</script>
