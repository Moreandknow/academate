<template>
  <form class="space-y-3.5" @submit.prevent="submitCreate">
    <CommonErrorAlert :message="errorMsg" @dismiss="errorMsg = ''" />

    <!-- Jenis Kelas Switcher -->
    <div class="space-y-1.5">
      <label class="block text-xs font-semibold text-dc-body">Jenis Kelas</label>
      <div class="dc-tab-track w-full grid grid-cols-2">
        <button
          type="button"
          :class="['dc-tab-item text-center', createForm.class_type === 'kuliah' ? 'dc-tab-item-active' : '']"
          @click="switchClassType('kuliah')"
        >
          Mata Kuliah
        </button>
        <button
          type="button"
          :class="['dc-tab-item text-center', createForm.class_type === 'praktikum' ? 'dc-tab-item-active' : '']"
          @click="switchClassType('praktikum')"
        >
          Praktikum
        </button>
      </div>
    </div>

    <!-- Mata Kuliah Regular -->
    <template v-if="createForm.class_type === 'kuliah'">
      <div class="grid gap-3.5 sm:grid-cols-2">
        <div class="space-y-1.5">
          <label class="block text-xs font-semibold text-dc-body">Nama Mata Kuliah &amp; Kelas *</label>
          <input
            v-model.trim="createForm.name"
            type="text"
            required
            placeholder="Pemrograman Web (3KA04)"
            class="dc-input"
          />
        </div>
        <div class="space-y-1.5">
          <label class="block text-xs font-semibold text-dc-body">Dosen Pengampu *</label>
          <input
            v-model.trim="createForm.lecturer_name"
            type="text"
            required
            placeholder="Ir. Budi Santoso, M.Kom."
            class="dc-input"
          />
        </div>
      </div>

      <div class="grid gap-3.5 sm:grid-cols-2">
        <div class="space-y-1.5">
          <label class="block text-xs font-semibold text-dc-body">Ruangan Kuliah</label>
          <input
            v-model.trim="createForm.default_location"
            type="text"
            placeholder="Lab Internet G2 / Ruang E422"
            class="dc-input"
          />
        </div>
        <div class="space-y-1.5">
          <label class="block text-xs font-semibold text-dc-body">Semester</label>
          <CommonBaseSelect v-model="createForm.semester" :options="semesterOptions" />
        </div>
      </div>

      <div class="space-y-1.5">
        <label class="block text-xs font-semibold text-dc-body">Link Virtual Class (Moodle)</label>
        <input
          v-model.trim="createForm.virtual_class_url"
          type="url"
          placeholder="https://vclass.kampus.ac.id/course/..."
          class="dc-input font-mono text-xs"
        />
      </div>
    </template>

    <!-- Kelas Praktikum (Tanpa Dosen Pengampu, Offline / Online saja) -->
    <template v-else>
      <div class="grid gap-3.5 sm:grid-cols-2">
        <div class="space-y-1.5">
          <label class="block text-xs font-semibold text-dc-body">Nama Kelas Praktikum *</label>
          <input
            v-model.trim="createForm.name"
            type="text"
            required
            placeholder="Praktikum Basis Data (3KA04)"
            class="dc-input"
          />
        </div>
        <div class="space-y-1.5">
          <label class="block text-xs font-semibold text-dc-body">Semester</label>
          <CommonBaseSelect v-model="createForm.semester" :options="semesterOptions" />
        </div>
      </div>

      <div class="grid gap-3.5 sm:grid-cols-2 items-start">
        <div class="space-y-1.5">
          <label class="block text-xs font-semibold text-dc-body">Pelaksanaan Praktikum</label>
          <div class="dc-tab-track w-full grid grid-cols-2">
            <button
              type="button"
              :class="['dc-tab-item text-center', praktikumMode === 'offline' ? 'dc-tab-item-active' : '']"
              @click="setPraktikumMode('offline')"
            >
              Offline
            </button>
            <button
              type="button"
              :class="['dc-tab-item text-center', praktikumMode === 'online' ? 'dc-tab-item-active' : '']"
              @click="setPraktikumMode('online')"
            >
              Online
            </button>
          </div>
        </div>

        <div v-if="praktikumMode === 'offline'" class="space-y-1.5">
          <label class="block text-xs font-semibold text-dc-body">Ruangan Praktikum</label>
          <input
            v-model.trim="createForm.default_location"
            type="text"
            placeholder="Lab Terpadu Lt. 3"
            class="dc-input"
          />
        </div>

        <div v-else class="space-y-1.5">
          <label class="block text-xs font-semibold text-dc-body">Link Praktikum Online</label>
          <input
            v-model.trim="createForm.virtual_class_url"
            type="url"
            placeholder="https://vclass.kampus.ac.id/... atau link meeting"
            class="dc-input font-mono text-xs"
          />
        </div>
      </div>
    </template>

    <!-- Optional Recurring Base Schedule Generator -->
    <div class="rounded-xl border border-dc-border bg-dc-surface2/45 p-3.5 space-y-3">
      <div class="flex items-center justify-between gap-3">
        <div>
          <div class="text-xs font-bold text-white">Jadwal Tetap Satu Semester</div>
          <p class="text-[11px] text-dc-fgMuted mt-0.5">
            Otomatis isi kalender mingguan untuk seluruh pertemuan semester ini.
          </p>
        </div>
        <button
          type="button"
          role="switch"
          :aria-checked="generateSchedule"
          :class="[
            'relative inline-flex h-6 w-11 shrink-0 items-center rounded-full border transition-colors',
            generateSchedule ? 'bg-dc-primary border-dc-primary' : 'bg-dc-canvas border-dc-border',
          ]"
          @click="generateSchedule = !generateSchedule"
        >
          <span
            :class="[
              'inline-block h-4 w-4 rounded-full bg-white transition-transform',
              generateSchedule ? 'translate-x-6' : 'translate-x-1',
            ]"
          />
        </button>
      </div>

      <ClassroomsBaseScheduleFields
        v-if="generateSchedule"
        v-model="baseSchedule"
        :class-type="createForm.class_type"
        :hide-pattern="createForm.class_type === 'praktikum'"
      />
    </div>

    <div v-if="!generateSchedule" class="space-y-1.5">
      <label class="block text-xs font-semibold text-dc-body">Jadwal Ringkas</label>
      <input
        v-model.trim="createForm.schedule_summary"
        type="text"
        placeholder="Senin 08:00 – 10:00 WIB"
        class="dc-input"
      />
    </div>

    <div class="space-y-1.5">
      <label class="block text-xs font-semibold text-dc-body">Deskripsi Singkat</label>
      <textarea
        v-model.trim="createForm.description"
        rows="2"
        placeholder="Deskripsi kelas (opsional)"
        class="dc-input"
      />
    </div>

    <div class="flex justify-end gap-2.5 pt-1">
      <button type="button" class="dc-btn-secondary" @click="$emit('cancel')">Batal</button>
      <button type="submit" class="dc-btn-primary" :disabled="submitting">
        <Loader2 v-if="submitting" class="h-4 w-4 animate-spin" />
        <Plus v-else class="h-4 w-4" />
        <span>Buat Kelas</span>
      </button>
    </div>
  </form>
</template>

<script setup lang="ts">
import { Loader2, Plus } from 'lucide-vue-next'
import type { BaseScheduleFormModel } from '~/components/classrooms/BaseScheduleFields.vue'
import { extractApiError } from '~/composables/useApi'
import { slotToClockRange, useScheduleSlots } from '~/composables/useScheduleSlots'
import type { Classroom, ClassroomType, ScheduleDeliveryMode } from '~/types/academate'

const emit = defineEmits<{
  cancel: []
  created: []
}>()

const shell = useAppShellStore()
const { apiFetch } = useApi()
const { getTodayKey } = useDateTime()
const { slotConfig } = useScheduleSlots()
const toast = useToast()

const semesterOptions = [
  { value: 'Ganjil 2026/2027', label: 'Ganjil 2026/2027' },
  { value: 'Genap 2026/2027', label: 'Genap 2026/2027' },
  { value: 'Ganjil 2025/2026', label: 'Ganjil 2025/2026' },
  { value: 'Genap 2025/2026', label: 'Genap 2025/2026' },
]

const createForm = reactive({
  name: '',
  class_type: 'kuliah' as ClassroomType,
  lecturer_name: '',
  default_location: '',
  virtual_class_url: '',
  semester: 'Ganjil 2026/2027',
  schedule_summary: '',
  description: '',
})

const praktikumMode = ref<'offline' | 'online'>('offline')
const submitting = ref(false)
const errorMsg = ref('')
const generateSchedule = ref(true)

function createDefaultBaseSchedule(): BaseScheduleFormModel {
  const todayKey = getTodayKey()
  const parsedDate = new Date(`${todayKey}T12:00:00`)
  const jsDay = parsedDate.getDay()
  const isoDay = jsDay === 0 ? 7 : jsDay
  const range = slotToClockRange(1, 2, slotConfig.value)
  return {
    schedule_day_of_week: isoDay,
    schedule_start_clock: range.startTime,
    schedule_end_clock: range.endTime,
    schedule_time_slot: '1/2',
    semester_start_date: todayKey,
    total_meetings: 14,
    pattern: 'hybrid_offline',
    initial_mode_weeks: 5,
    remind_before_minutes: 30,
    slot_config_start: slotConfig.value.startClock,
    slot_config_minutes: slotConfig.value.slotMinutes,
  }
}

const baseSchedule = ref<BaseScheduleFormModel>(createDefaultBaseSchedule())

function switchClassType(nextType: ClassroomType) {
  createForm.class_type = nextType
  if (nextType === 'praktikum') {
    baseSchedule.value.pattern = praktikumMode.value === 'online' ? 'all_online' : 'all_offline'
  } else {
    baseSchedule.value.pattern = 'hybrid_offline'
    baseSchedule.value.initial_mode_weeks = 5
  }
}

function setPraktikumMode(mode: 'offline' | 'online') {
  praktikumMode.value = mode
  baseSchedule.value.pattern = mode === 'online' ? 'all_online' : 'all_offline'
}

async function submitCreate() {
  errorMsg.value = ''
  submitting.value = true
  try {
    const isPraktikum = createForm.class_type === 'praktikum'

    let payload: Record<string, unknown> = {
      name: createForm.name,
      class_type: createForm.class_type,
      lecturer_name: isPraktikum ? null : createForm.lecturer_name,
      default_location: isPraktikum && praktikumMode.value === 'online'
        ? null
        : (createForm.default_location || null),
      virtual_class_url: isPraktikum && praktikumMode.value === 'offline'
        ? null
        : (createForm.virtual_class_url || null),
      semester: createForm.semester,
      schedule_summary: createForm.schedule_summary || null,
      description: createForm.description || null,
      initial_mode: isPraktikum ? praktikumMode.value : undefined,
    }

    if (generateSchedule.value) {
      const b = baseSchedule.value
      let initialMode: ScheduleDeliveryMode = 'tbd'
      let initialModeWeeks: number | null = null
      if (isPraktikum) {
        initialMode = praktikumMode.value
      } else if (b.pattern === 'hybrid_offline') {
        initialMode = 'offline'
        initialModeWeeks = 5
      } else if (b.pattern === 'all_offline') {
        initialMode = 'offline'
      } else if (b.pattern === 'all_online') {
        initialMode = 'online'
      }
      payload = {
        ...payload,
        generate_schedule: true,
        schedule_day_of_week: b.schedule_day_of_week,
        schedule_start_clock: b.schedule_start_clock,
        schedule_end_clock: b.schedule_end_clock || null,
        schedule_time_slot: b.schedule_time_slot || null,
        semester_start_date: b.semester_start_date,
        total_meetings: b.total_meetings,
        initial_mode: initialMode,
        initial_mode_weeks: initialModeWeeks,
        slot_config_start: b.slot_config_start,
        slot_config_minutes: b.slot_config_minutes,
        remind_before_minutes: b.remind_before_minutes,
      }
    }

    const res = await apiFetch<{ data: Classroom; generated_schedules_count?: number }>('/classrooms', {
      method: 'POST',
      body: payload,
    })
    const genCount = res.generated_schedules_count ?? 0
    toast.success(
      genCount > 0
        ? `Kelas ${res.data.name} dibuat dengan ${genCount} jadwal otomatis (Kode: ${res.data.class_code}).`
        : `Kelas ${res.data.name} berhasil dibuat (Kode: ${res.data.class_code}).`
    )
    shell.triggerRefresh()
    emit('created')
  } catch (err: unknown) {
    errorMsg.value = extractApiError(err, 'Gagal membuat ruang kelas.').message
  } finally {
    submitting.value = false
  }
}
</script>
