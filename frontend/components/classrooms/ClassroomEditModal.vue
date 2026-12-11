<template>
  <CommonBaseModal v-model="open" title="Edit Ruang Kelas" size="lg">
    <form class="space-y-4" @submit.prevent="submit">
      <CommonErrorAlert :message="errorMsg" @dismiss="errorMsg = ''" />

      <div class="space-y-1.5">
        <label class="block text-xs font-semibold text-dc-body">Jenis Kelas</label>
        <div class="dc-tab-track w-full grid grid-cols-2">
          <button
            type="button"
            :class="['dc-tab-item text-center', form.class_type === 'kuliah' ? 'dc-tab-item-active' : '']"
            @click="form.class_type = 'kuliah'"
          >
            Mata Kuliah
          </button>
          <button
            type="button"
            :class="['dc-tab-item text-center', form.class_type === 'praktikum' ? 'dc-tab-item-active' : '']"
            @click="form.class_type = 'praktikum'"
          >
            Praktikum
          </button>
        </div>
      </div>

      <template v-if="form.class_type === 'kuliah'">
        <div class="grid gap-3.5 sm:grid-cols-2">
          <div class="space-y-1.5">
            <label class="block text-xs font-semibold text-dc-body">Nama Mata Kuliah &amp; Kelas *</label>
            <input v-model.trim="form.name" type="text" required class="dc-input" />
          </div>
          <div class="space-y-1.5">
            <label class="block text-xs font-semibold text-dc-body">Dosen Pengampu *</label>
            <input v-model.trim="form.lecturer_name" type="text" required class="dc-input" />
          </div>
        </div>

        <div class="grid gap-3.5 sm:grid-cols-2">
          <div class="space-y-1.5">
            <label class="block text-xs font-semibold text-dc-body">Ruangan Kuliah</label>
            <input v-model.trim="form.default_location" type="text" placeholder="Lab Internet G2 / Ruang E422" class="dc-input" />
          </div>
          <div class="space-y-1.5">
            <label class="block text-xs font-semibold text-dc-body">Link Virtual Class (Moodle)</label>
            <input v-model.trim="form.virtual_class_url" type="url" placeholder="https://vclass.kampus.ac.id/..." class="dc-input font-mono text-xs" />
          </div>
        </div>
      </template>

      <template v-else>
        <div class="grid gap-3.5 sm:grid-cols-2">
          <div class="space-y-1.5">
            <label class="block text-xs font-semibold text-dc-body">Nama Kelas Praktikum *</label>
            <input v-model.trim="form.name" type="text" required class="dc-input" />
          </div>
          <div class="space-y-1.5">
            <label class="block text-xs font-semibold text-dc-body">Pelaksanaan Praktikum</label>
            <div class="dc-tab-track w-full grid grid-cols-2">
              <button
                type="button"
                :class="['dc-tab-item text-center', form.initial_mode === 'offline' ? 'dc-tab-item-active' : '']"
                @click="form.initial_mode = 'offline'"
              >
                Offline
              </button>
              <button
                type="button"
                :class="['dc-tab-item text-center', form.initial_mode === 'online' ? 'dc-tab-item-active' : '']"
                @click="form.initial_mode = 'online'"
              >
                Online
              </button>
            </div>
          </div>
        </div>

        <div v-if="form.initial_mode === 'offline'" class="space-y-1.5">
          <label class="block text-xs font-semibold text-dc-body">Ruangan Praktikum</label>
          <input v-model.trim="form.default_location" type="text" placeholder="Lab Terpadu Lt. 3" class="dc-input" />
        </div>
        <div v-else class="space-y-1.5">
          <label class="block text-xs font-semibold text-dc-body">Link Praktikum Online</label>
          <input v-model.trim="form.virtual_class_url" type="url" placeholder="https://vclass.kampus.ac.id/..." class="dc-input font-mono text-xs" />
        </div>
      </template>

      <div class="grid gap-3.5 sm:grid-cols-2">
        <div class="space-y-1.5">
          <label class="block text-xs font-semibold text-dc-body">Semester</label>
          <input v-model.trim="form.semester" type="text" class="dc-input" />
        </div>
        <div class="space-y-1.5">
          <label class="block text-xs font-semibold text-dc-body">Jadwal Ringkas</label>
          <input v-model.trim="form.schedule_summary" type="text" class="dc-input" />
        </div>
      </div>

      <div class="space-y-1.5">
        <label class="block text-xs font-semibold text-dc-body">Deskripsi Kelas</label>
        <textarea v-model.trim="form.description" rows="2" class="dc-input" />
      </div>

      <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-dc-surface2 border border-dc-border px-4 py-3">
        <div class="text-xs">
          <span class="text-dc-fgMuted">Kode Undangan Kelas: </span>
          <span class="font-mono font-bold text-white">{{ classroom.class_code }}</span>
        </div>
        <button
          type="button"
          class="dc-btn-secondary py-1.5 px-3 text-xs"
          :disabled="regenerating"
          @click="regenerateCode"
        >
          <RefreshCw :class="['h-3.5 w-3.5', regenerating ? 'animate-spin' : '']" />
          Acak Ulang Kode
        </button>
      </div>

      <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-dc-border">
        <button type="button" class="dc-btn-danger text-xs" :disabled="deleting" @click="deleteClass">
          <Trash2 class="h-3.5 w-3.5" />
          Hapus Kelas
        </button>
        <div class="flex gap-2.5">
          <button type="button" class="dc-btn-secondary" @click="open = false">Batal</button>
          <button type="submit" class="dc-btn-primary" :disabled="saving">
            <Loader2 v-if="saving" class="h-4 w-4 animate-spin" />
            <span>Simpan Perubahan</span>
          </button>
        </div>
      </div>
    </form>
  </CommonBaseModal>
</template>

<script setup lang="ts">
import { Loader2, RefreshCw, Trash2 } from 'lucide-vue-next'
import { extractApiError } from '~/composables/useApi'
import type { Classroom, ClassroomType } from '~/types/academate'

const props = defineProps<{
  modelValue: boolean
  classroom: Classroom
}>()

const emit = defineEmits<{
  'update:modelValue': [val: boolean]
  updated: [classroom: Classroom]
  deleted: []
}>()

const open = computed({
  get: () => props.modelValue,
  set: (v) => emit('update:modelValue', v),
})

const { apiFetch } = useApi()
const confirm = useConfirm()
const toast = useToast()

const form = reactive({
  name: '',
  class_type: 'kuliah' as ClassroomType,
  lecturer_name: '',
  default_location: '',
  virtual_class_url: '',
  initial_mode: 'offline' as 'offline' | 'online',
  semester: '',
  schedule_summary: '',
  description: '',
})

const saving = ref(false)
const regenerating = ref(false)
const deleting = ref(false)
const errorMsg = ref('')

watch(
  () => props.modelValue,
  (val) => {
    if (val && props.classroom) {
      errorMsg.value = ''
      form.name = props.classroom.name
      form.class_type = props.classroom.class_type === 'praktikum' ? 'praktikum' : 'kuliah'
      form.lecturer_name = props.classroom.lecturer_name || ''
      form.default_location = props.classroom.default_location || ''
      form.virtual_class_url = props.classroom.virtual_class_url || ''
      form.initial_mode = props.classroom.initial_mode === 'online' ? 'online' : 'offline'
      form.semester = props.classroom.semester || ''
      form.schedule_summary = props.classroom.schedule_summary || ''
      form.description = props.classroom.description || ''
    }
  }
)

async function submit() {
  saving.value = true
  errorMsg.value = ''
  try {
    const isPraktikum = form.class_type === 'praktikum'
    const res = await apiFetch<{ data: Classroom }>(`/classrooms/${props.classroom.id}`, {
      method: 'PUT',
      body: {
        name: form.name,
        class_type: form.class_type,
        lecturer_name: isPraktikum ? null : form.lecturer_name,
        default_location: isPraktikum && form.initial_mode === 'online' ? null : (form.default_location || null),
        virtual_class_url: isPraktikum && form.initial_mode === 'offline' ? null : (form.virtual_class_url || null),
        initial_mode: isPraktikum ? form.initial_mode : props.classroom.initial_mode,
        semester: form.semester,
        schedule_summary: form.schedule_summary || null,
        description: form.description || null,
      },
    })
    toast.success('Informasi kelas berhasil diperbarui.')
    emit('updated', res.data)
    open.value = false
  } catch (err: unknown) {
    errorMsg.value = extractApiError(err, 'Gagal memperbarui kelas.').message
  } finally {
    saving.value = false
  }
}

async function regenerateCode() {
  regenerating.value = true
  try {
    const res = await apiFetch<{ data: { class_code: string } }>(`/classrooms/${props.classroom.id}/regenerate-code`, {
      method: 'POST',
    })
    toast.success(`Kode kelas baru: ${res.data.class_code}`)
    emit('updated', { ...props.classroom, class_code: res.data.class_code })
  } catch (err: unknown) {
    toast.error(extractApiError(err, 'Gagal mengacak ulang kode.').message)
  } finally {
    regenerating.value = false
  }
}

async function deleteClass() {
  const ok = await confirm.ask({
    title: 'Hapus Ruang Kelas?',
    message: `Seluruh jadwal, materi, tugas, dan workspace di ${props.classroom.name} akan ikut terhapus permanen.`,
    confirmText: 'Ya, Hapus Kelas',
    danger: true,
  })
  if (!ok) return
  deleting.value = true
  try {
    await apiFetch(`/classrooms/${props.classroom.id}`, { method: 'DELETE' })
    toast.success('Ruang kelas berhasil dihapus.')
    open.value = false
    emit('deleted')
  } catch (err: unknown) {
    toast.error(extractApiError(err, 'Gagal menghapus kelas.').message)
  } finally {
    deleting.value = false
  }
}
</script>
