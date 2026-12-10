<template>
  <CommonBaseModal
    v-model="shell.classModalOpen"
    title="Ruang Kelas"
    :size="shell.classModalTab === 'create' ? 'lg' : 'md'"
  >
    <div class="space-y-4">
      <div class="dc-tab-track w-full grid grid-cols-2">
        <button
          type="button"
          :class="['dc-tab-item', shell.classModalTab === 'join' ? 'dc-tab-item-active' : '']"
          @click="shell.classModalTab = 'join'"
        >
          Gabung Kelas
        </button>
        <button
          type="button"
          :class="['dc-tab-item', shell.classModalTab === 'create' ? 'dc-tab-item-active' : '']"
          @click="shell.classModalTab = 'create'"
        >
          Buat Kelas Baru
        </button>
      </div>

      <CommonErrorAlert :message="errorMsg" @dismiss="errorMsg = ''" />

      <!-- Tab: Gabung Kelas -->
      <form v-if="shell.classModalTab === 'join'" class="space-y-4" @submit.prevent="submitJoin">
        <div class="space-y-1.5">
          <label class="block text-xs font-semibold text-dc-body">Kode Undangan Kelas *</label>
          <div class="flex gap-2">
            <div class="relative flex-1">
              <Lock class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-dc-fgLight" />
              <input
                v-model.trim="joinCode"
                type="text"
                required
                placeholder="Contoh: BD-3KA04"
                class="dc-input pl-10 font-mono uppercase"
              />
            </div>
            <button
              type="button"
              class="dc-btn-secondary px-3.5 text-xs shrink-0"
              :disabled="lookingUp || !joinCode"
              @click="lookupCode"
            >
              <Loader2 v-if="lookingUp" class="h-3.5 w-3.5 animate-spin" />
              <span>Cek Kode</span>
            </button>
          </div>
        </div>

        <div v-if="lookupResult" class="dc-subcard rounded-xl p-3.5 flex items-center justify-between gap-3">
          <div>
            <div class="text-xs font-bold text-white">{{ lookupResult.name }}</div>
            <div class="text-[11px] text-dc-fgMuted mt-0.5">
              {{ lookupResult.lecturer_name }} · {{ lookupResult.members_count }} anggota
            </div>
          </div>
          <CommonStatusBadge :variant="lookupResult.already_joined ? 'amber' : 'mint'">
            {{ lookupResult.already_joined ? 'Sudah Tergabung' : 'Ditemukan' }}
          </CommonStatusBadge>
        </div>

        <div class="flex justify-end gap-2.5 pt-1">
          <button type="button" class="dc-btn-secondary" @click="shell.classModalOpen = false">Batal</button>
          <button type="submit" class="dc-btn-primary" :disabled="submitting || !joinCode">
            <Loader2 v-if="submitting" class="h-4 w-4 animate-spin" />
            <span>Gabung Kelas</span>
          </button>
        </div>
      </form>

      <!-- Tab: Buat Kelas Baru -->
      <form v-else class="space-y-3.5" @submit.prevent="submitCreate">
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
            <label class="block text-xs font-semibold text-dc-body">Ruangan / Tautan Kuliah</label>
            <input
              v-model.trim="createForm.default_location"
              type="text"
              placeholder="Lab Internet G2"
              class="dc-input"
            />
          </div>
          <div class="space-y-1.5">
            <label class="block text-xs font-semibold text-dc-body">Semester</label>
            <CommonBaseSelect v-model="createForm.semester" :options="semesterOptions" />
          </div>
        </div>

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

          <ClassroomsBaseScheduleFields v-if="generateSchedule" v-model="baseSchedule" />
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
            placeholder="Deskripsi mata kuliah (opsional)"
            class="dc-input"
          />
        </div>

        <div class="flex justify-end gap-2.5 pt-1">
          <button type="button" class="dc-btn-secondary" @click="shell.classModalOpen = false">Batal</button>
          <button type="submit" class="dc-btn-primary" :disabled="submitting">
            <Loader2 v-if="submitting" class="h-4 w-4 animate-spin" />
            <Plus v-else class="h-4 w-4" />
            <span>Buat Kelas</span>
          </button>
        </div>
      </form>
    </div>
  </CommonBaseModal>
</template>

<script setup lang="ts">
import { Loader2, Lock, Plus } from 'lucide-vue-next'
import type { BaseScheduleFormModel } from '~/components/classrooms/BaseScheduleFields.vue'
import { extractApiError } from '~/composables/useApi'
import { slotToClockRange, useScheduleSlots } from '~/composables/useScheduleSlots'
import type { Classroom, ScheduleDeliveryMode } from '~/types/academate'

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

const joinCode = ref('')
const lookingUp = ref(false)
const lookupResult = ref<{
  id: number
  name: string
  lecturer_name: string
  semester: string
  class_code: string
  members_count: number
  already_joined: boolean
} | null>(null)

const createForm = reactive({
  name: '',
  lecturer_name: '',
  default_location: '',
  semester: 'Ganjil 2026/2027',
  schedule_summary: '',
  description: '',
})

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
    initial_mode_weeks: 6,
    remind_before_minutes: 30,
    slot_config_start: slotConfig.value.startClock,
    slot_config_minutes: slotConfig.value.slotMinutes,
  }
}

const baseSchedule = ref<BaseScheduleFormModel>(createDefaultBaseSchedule())

watch(
  () => shell.classModalOpen,
  (open) => {
    if (open) {
      errorMsg.value = ''
      baseSchedule.value = createDefaultBaseSchedule()
    } else {
      errorMsg.value = ''
      lookupResult.value = null
      joinCode.value = ''
      generateSchedule.value = true
      createForm.name = ''
      createForm.lecturer_name = ''
      createForm.default_location = ''
      createForm.schedule_summary = ''
      createForm.description = ''
    }
  }
)

async function lookupCode() {
  if (!joinCode.value) return
  errorMsg.value = ''
  lookingUp.value = true
  lookupResult.value = null
  try {
    const res = await apiFetch<{ data: NonNullable<typeof lookupResult.value> }>('/classrooms/lookup', {
      query: { code: joinCode.value },
    })
    lookupResult.value = res.data
  } catch (err: unknown) {
    errorMsg.value = extractApiError(err, 'Kode undangan kelas tidak ditemukan.').message
  } finally {
    lookingUp.value = false
  }
}

async function submitJoin() {
  errorMsg.value = ''
  submitting.value = true
  try {
    const res = await apiFetch<{ data: { classroom: Classroom } }>('/classrooms/join', {
      method: 'POST',
      body: { class_code: joinCode.value },
    })
    toast.success(`Berhasil bergabung ke ${res.data.classroom.name}.`)
    shell.classModalOpen = false
    shell.triggerRefresh()
  } catch (err: unknown) {
    errorMsg.value = extractApiError(err, 'Gagal bergabung ke kelas.').message
  } finally {
    submitting.value = false
  }
}

async function submitCreate() {
  errorMsg.value = ''
  submitting.value = true
  try {
    let payload: Record<string, unknown> = { ...createForm }
    if (generateSchedule.value) {
      const b = baseSchedule.value
      let initialMode: ScheduleDeliveryMode = 'tbd'
      let initialModeWeeks: number | null = null
      if (b.pattern === 'hybrid_offline') {
        initialMode = 'offline'
        initialModeWeeks = b.initial_mode_weeks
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
    shell.classModalOpen = false
    shell.triggerRefresh()
  } catch (err: unknown) {
    errorMsg.value = extractApiError(err, 'Gagal membuat ruang kelas.').message
  } finally {
    submitting.value = false
  }
}
</script>
