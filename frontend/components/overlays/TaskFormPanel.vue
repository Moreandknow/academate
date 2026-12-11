<template>
  <form class="space-y-3.5" @submit.prevent="submitTask">
    <CommonErrorAlert :message="errorMsg" @dismiss="errorMsg = ''" />

    <div
      v-if="classes.length === 0 && !loadingClasses"
      class="rounded-xl bg-dc-amber/15 border border-dc-amber/40 px-3.5 py-3 text-xs text-amber-200"
    >
      Anda belum tergabung di ruang kelas mana pun. Gabung atau buat ruang kelas terlebih dahulu.
    </div>

    <div class="grid gap-3.5 sm:grid-cols-2">
      <div class="space-y-1.5">
        <label class="block text-xs font-semibold text-dc-body">Judul Tugas *</label>
        <input
          v-model.trim="taskForm.title"
          type="text"
          required
          placeholder="Laporan Akhir Analisis Kebutuhan"
          class="dc-input"
        />
      </div>
      <div class="space-y-1.5">
        <label class="block text-xs font-semibold text-dc-body">Ruang Kelas *</label>
        <CommonBaseSelect
          v-model="taskForm.class_id"
          :options="classSelectOptions"
          placeholder="Pilih ruang kelas..."
        />
      </div>
    </div>

    <div class="grid gap-3.5 sm:grid-cols-2">
      <div class="space-y-1.5">
        <label class="block text-xs font-semibold text-dc-body">Tanggal Tenggat *</label>
        <CommonBaseDatePicker v-model="taskForm.date" />
      </div>
      <div class="space-y-1.5">
        <label class="block text-xs font-semibold text-dc-body">Jam Batas ({{ tzShortLabel }}) *</label>
        <CommonBaseTimePicker v-model="taskForm.time" />
      </div>
    </div>

    <div class="space-y-1.5">
      <label class="block text-xs font-semibold text-dc-body">Deskripsi / Catatan Pengerjaan</label>
      <textarea
        v-model.trim="taskForm.description"
        rows="3"
        placeholder="Rincian instruksi pengumpulan tugas..."
        class="dc-input"
      />
    </div>

    <div class="grid gap-3 sm:grid-cols-2">
      <div class="space-y-1.5">
        <label class="block text-xs font-semibold text-dc-body">Lampiran Berkas (PPT/PDF maks. 25 MB)</label>
        <input type="file" accept=".ppt,.pptx,.pdf" class="dc-input text-xs py-2" @change="onTaskFileChange" />
      </div>
      <div class="space-y-1.5">
        <label class="block text-xs font-semibold text-dc-body">Tautan Pengumpulan (Opsional)</label>
        <input v-model.trim="taskForm.linkUrl" type="url" placeholder="https://drive.google.com/..." class="dc-input" />
      </div>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-dc-surface2 border border-dc-border px-3.5 py-2.5">
      <span class="text-xs font-semibold text-white">Pengingat Telegram</span>
      <div class="flex items-center gap-3 text-xs">
        <label class="inline-flex items-center gap-1.5 cursor-pointer text-dc-body">
          <input v-model="taskForm.remind_h24" type="checkbox" class="accent-dc-mint" />
          H-24j
        </label>
        <label class="inline-flex items-center gap-1.5 cursor-pointer text-dc-body">
          <input v-model="taskForm.remind_h3" type="checkbox" class="accent-dc-mint" />
          H-3j
        </label>
      </div>
    </div>

    <div class="flex justify-end gap-2.5 pt-1">
      <button type="button" class="dc-btn-secondary" @click="$emit('cancel')">Batal</button>
      <button type="submit" class="dc-btn-primary" :disabled="submitting || classes.length === 0">
        <Loader2 v-if="submitting" class="h-4 w-4 animate-spin" />
        <span>Simpan Tugas</span>
      </button>
    </div>
  </form>
</template>

<script setup lang="ts">
import { Loader2 } from 'lucide-vue-next'
import type { BaseSelectOption } from '~/components/common/BaseSelect.vue'
import { extractApiError } from '~/composables/useApi'
import type { Classroom } from '~/types/academate'

const props = withDefaults(
  defineProps<{
    classes: Classroom[]
    loadingClasses?: boolean
    defaultDate?: string
    defaultClassId?: number | null
  }>(),
  {
    loadingClasses: false,
    defaultDate: '',
    defaultClassId: null,
  }
)

const emit = defineEmits<{
  cancel: []
  saved: []
}>()

const shell = useAppShellStore()
const { apiFetch } = useApi()
const { getTodayKey, combineDateAndTime, tzShortLabel } = useDateTime()
const toast = useToast()

const submitting = ref(false)
const errorMsg = ref('')

const taskForm = reactive({
  title: '',
  class_id: props.defaultClassId ?? props.classes[0]?.id ?? null as number | null,
  date: props.defaultDate || getTodayKey(),
  time: '23:59',
  description: '',
  remind_h24: true,
  remind_h3: true,
  file: null as File | null,
  linkUrl: '',
})

const classSelectOptions = computed<BaseSelectOption[]>(() =>
  props.classes.map((c) => ({
    value: c.id,
    label: c.name,
    description: [c.lecturer_name || (c.class_type === 'praktikum' ? 'Praktikum' : ''), c.default_location].filter(Boolean).join(' · '),
    badge: c.my_role === 'owner' ? 'Ketua' : undefined,
    badgeVariant: 'mint',
  }))
)

watch(
  () => props.classes,
  (list) => {
    if (!taskForm.class_id && list.length > 0) {
      taskForm.class_id = props.defaultClassId ?? list[0].id
    }
  },
  { immediate: true }
)

function onTaskFileChange(e: Event) {
  const input = e.target as HTMLInputElement
  taskForm.file = input.files?.[0] || null
}

async function submitTask() {
  if (!taskForm.class_id) {
    errorMsg.value = 'Ruang kelas wajib dipilih.'
    return
  }
  if (!taskForm.date || !taskForm.time) {
    errorMsg.value = 'Tanggal dan jam batas wajib diisi.'
    return
  }

  errorMsg.value = ''
  submitting.value = true
  try {
    const dueIso = combineDateAndTime(taskForm.date, taskForm.time)
    const fd = new FormData()
    fd.append('class_id', String(taskForm.class_id))
    fd.append('title', taskForm.title)
    if (taskForm.description) fd.append('description', taskForm.description)
    fd.append('due_date', dueIso)
    fd.append('remind_h24', taskForm.remind_h24 ? '1' : '0')
    fd.append('remind_h3', taskForm.remind_h3 ? '1' : '0')
    if (taskForm.file) {
      fd.append('files[0]', taskForm.file)
    }
    if (taskForm.linkUrl) {
      fd.append('links[0][title]', 'Tautan Pengumpulan')
      fd.append('links[0][external_url]', taskForm.linkUrl)
    }

    await apiFetch('/assignments', {
      method: 'POST',
      body: fd,
    })

    toast.success('Tugas kelas berhasil ditambahkan.')
    shell.triggerRefresh()
    emit('saved')
  } catch (err: unknown) {
    errorMsg.value = extractApiError(err, 'Gagal menyimpan tugas kelas.').message
  } finally {
    submitting.value = false
  }
}
</script>
