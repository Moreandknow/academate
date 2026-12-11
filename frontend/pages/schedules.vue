<template>
  <div class="space-y-6">
    <!-- Header (4.1 / 4.2) -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
      <div>
        <h1 class="text-2xl font-bold text-white">Jadwal &amp; Kalender</h1>
        <p class="text-xs text-dc-fgMuted mt-1">
          Visualisasi sesi kuliah, praktikum, ujian, dan tenggat tugas ({{ tzShortLabel }})
        </p>
      </div>

      <div class="flex flex-wrap items-center gap-2.5">
        <div class="dc-tab-track">
          <button
            type="button"
            :class="['dc-tab-item', viewMode === 'calendar' ? 'dc-tab-item-active' : '']"
            @click="switchView('calendar')"
          >
            Kalender
          </button>
          <button
            type="button"
            :class="['dc-tab-item', viewMode === 'agenda' ? 'dc-tab-item-active' : '']"
            @click="switchView('agenda')"
          >
            Daftar Agenda
          </button>
        </div>

        <button
          type="button"
          class="dc-btn-primary text-xs"
          @click="shell.openAgendaModal({ tab: 'schedule', date: selectedDateKey })"
        >
          <Plus class="h-4 w-4" />
          Tambah Agenda
        </button>
      </div>
    </div>

    <!-- MODE KALENDER (4.1 / M1.4) -->
    <div v-if="viewMode === 'calendar'" class="grid gap-6 lg:grid-cols-12 items-start">
      <div class="min-w-0 lg:col-span-8 dc-card rounded-2xl p-4 sm:p-5 space-y-4">
        <!-- Calendar Toolbar -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
          <div class="flex items-center gap-2">
            <button
              type="button"
              class="flex h-8 w-8 items-center justify-center rounded-lg bg-dc-surface2 border border-dc-border text-dc-body hover:text-white transition"
              aria-label="Bulan sebelumnya"
              @click="shiftMonth(-1)"
            >
              <ChevronLeft class="h-4 w-4" />
            </button>
            <h2 class="min-w-[155px] text-center text-sm sm:text-base font-bold text-white capitalize">
              {{ monthLabel }}
            </h2>
            <button
              type="button"
              class="flex h-8 w-8 items-center justify-center rounded-lg bg-dc-surface2 border border-dc-border text-dc-body hover:text-white transition"
              aria-label="Bulan berikutnya"
              @click="shiftMonth(1)"
            >
              <ChevronRight class="h-4 w-4" />
            </button>
            <button type="button" class="dc-btn-secondary py-1.5 px-3 text-xs ml-1" @click="goToday">
              Hari Ini
            </button>
          </div>

          <div class="flex flex-wrap items-center gap-2">
            <div class="dc-tab-track">
              <button
                v-for="ft in calendarFilterTabs"
                :key="ft.key"
                type="button"
                :class="['dc-tab-item', calFilter === ft.key ? 'dc-tab-item-active' : '']"
                @click="calFilter = ft.key"
              >
                {{ ft.label }}
              </button>
            </div>

            <div class="w-48">
              <CommonBaseSelect
                v-model="selectedClassId"
                :options="classSelectOptions"
                size="sm"
                placeholder="Semua Kelas"
              />
            </div>
          </div>
        </div>

        <!-- Mode Legend & Quick Mode Filter -->
        <div class="flex flex-wrap items-center justify-between gap-2 pt-1 text-[11px]">
          <div class="flex flex-wrap items-center gap-3 text-dc-fgMuted">
            <span class="inline-flex items-center gap-1.5">
              <span class="h-2 w-2 rounded-full bg-dc-mint" />
              Offline
            </span>
            <span class="inline-flex items-center gap-1.5">
              <span class="h-2 w-2 rounded-full bg-dc-cyan" />
              Online
            </span>
            <span class="inline-flex items-center gap-1.5">
              <span class="h-2 w-2 rounded-full bg-dc-amber" />
              Belum Ditentukan
            </span>
            <span class="inline-flex items-center gap-1.5">
              <span class="h-2 w-2 rounded-full bg-dc-danger" />
              Tugas
            </span>
          </div>

          <div v-if="calFilter !== 'tugas'" class="flex flex-wrap items-center gap-1">
            <button
              v-for="mf in modeFilterOptions"
              :key="mf.key"
              type="button"
              :class="[
                'rounded-lg border px-2 py-0.5 text-[11px] font-semibold transition',
                modeFilter === mf.key
                  ? 'border-dc-primary bg-dc-primary/15 text-white'
                  : 'border-dc-border bg-dc-canvas/60 text-dc-fgMuted hover:text-white',
              ]"
              @click="modeFilter = mf.key"
            >
              {{ mf.label }}
            </button>
          </div>
        </div>

        <!-- Day Headers -->
        <div class="grid grid-cols-7 gap-1.5 sm:gap-2">
          <div
            v-for="day in weekdayLabels"
            :key="day"
            class="rounded-lg bg-dc-surface2/80 py-1.5 text-center text-[11px] font-bold text-dc-fgMuted"
          >
            {{ day }}
          </div>
        </div>

        <!-- Calendar Grid -->
        <div v-if="loadingCalendar" class="grid grid-cols-7 gap-1.5 sm:gap-2">
          <div v-for="i in 35" :key="i" class="h-20 sm:h-24 rounded-xl bg-dc-surface2/40 animate-pulse" />
        </div>

        <div v-else class="grid grid-cols-7 gap-1.5 sm:gap-2">
          <button
            v-for="cell in calendarCells"
            :key="cell.dateKey"
            type="button"
            :class="[
              'min-h-[72px] sm:min-h-[96px] rounded-xl border p-1.5 sm:p-2 text-left flex flex-col gap-1 transition',
              cell.dateKey === selectedDateKey
                ? 'border-dc-primary bg-dc-primary/10 shadow-dc-primary'
                : cell.isToday
                  ? 'border-dc-mint/50 bg-dc-surface2/70'
                  : cell.inMonth
                    ? 'border-dc-border bg-dc-canvas/60 hover:border-dc-primary/50'
                    : 'border-dc-border/40 bg-dc-canvas/25 opacity-55 hover:opacity-85',
            ]"
            @click="selectedDateKey = cell.dateKey"
          >
            <div class="flex items-center justify-between gap-1 w-full">
              <span
                :class="[
                  'font-mono text-[11px] font-bold',
                  cell.isToday ? 'text-dc-mint' : cell.inMonth ? 'text-white' : 'text-dc-fgLight',
                ]"
              >
                {{ cell.dayNum }}
              </span>
              <span v-if="cell.isToday" class="hidden sm:inline text-[9px] font-bold text-dc-mint">Hari Ini</span>
              <div v-if="cell.items.length > 0" class="sm:hidden flex items-center gap-1">
                <span
                  v-for="dotEv in cell.items.slice(0, 3)"
                  :key="`dot-${dotEv.item_type}-${dotEv.item_id}`"
                  :class="['h-1.5 w-1.5 rounded-full', mobileDotClass(dotEv)]"
                />
              </div>
            </div>

            <div class="hidden sm:flex flex-col gap-1 w-full overflow-hidden">
              <div
                v-for="ev in cell.items.slice(0, 3)"
                :key="`${ev.item_type}-${ev.item_id}`"
                :title="ev.class_name ? `${ev.class_name} — ${ev.title}` : ev.title"
                :class="[
                  'truncate rounded px-1.5 py-0.5 text-[10px] font-medium border',
                  eventPillClass(ev),
                ]"
              >
                <span v-if="ev.item_type === 'Schedule'" class="font-mono font-bold mr-1">
                  [{{ DELIVERY_MODE_META[normalizeDeliveryMode(ev.delivery_mode)].shortLabel }}]
                </span>
                {{ formatTime(ev.event_time) }} {{ ev.title }}
              </div>
              <div v-if="cell.items.length > 3" class="text-[10px] font-mono text-dc-fgMuted px-1">
                +{{ cell.items.length - 3 }} lainnya
              </div>
            </div>
          </button>
        </div>
      </div>

      <!-- Selected Day Detail Panel -->
      <aside class="min-w-0 lg:col-span-4 dc-card rounded-2xl p-5 space-y-4 lg:sticky lg:top-24">
        <div class="flex items-start justify-between gap-2">
          <div>
            <h3 class="text-sm sm:text-base font-bold text-white">{{ selectedDateHeading }}</h3>
            <p class="text-[11px] text-dc-fgMuted mt-0.5">Agenda pada tanggal terpilih</p>
          </div>
          <CommonStatusBadge variant="neutral">{{ selectedDayItems.length }} Agenda</CommonStatusBadge>
        </div>

        <div v-if="selectedDayItems.length === 0" class="dc-subcard rounded-xl p-5 text-center text-xs text-dc-fgMuted">
          Tidak ada jadwal atau tenggat tugas pada tanggal ini.
        </div>

        <div v-else class="space-y-2.5 max-h-[54vh] overflow-y-auto pr-1">
          <div
            v-for="item in selectedDayItems"
            :key="`sel-${item.item_type}-${item.item_id}`"
            :class="[
              'dc-subcard rounded-xl p-3.5 space-y-2 hover:border-dc-primary/60 transition cursor-pointer',
              item.item_type === 'Schedule'
                ? DELIVERY_MODE_META[normalizeDeliveryMode(item.delivery_mode)].accentClass
                : '',
            ]"
            @click="openAgendaItem(item)"
          >
            <div class="flex flex-wrap items-center justify-between gap-2">
              <div class="flex items-center gap-1.5 min-w-0">
                <span class="font-mono text-[11px] font-semibold text-dc-cyan">
                  {{
                    item.item_type === 'Schedule'
                      ? formatTimeRange(item.event_time, item.end_time)
                      : `Batas ${formatTime(item.event_time)} ${tzShortLabel}`
                  }}
                </span>
                <span
                  v-if="item.item_type === 'Schedule' && item.time_slot_label"
                  class="rounded bg-dc-primary/15 border border-dc-primary/35 px-1.5 py-0.5 font-mono text-[9px] font-semibold text-dc-primary"
                >
                  Sesi {{ item.time_slot_label }}
                </span>
              </div>
              <div class="flex items-center gap-1.5 shrink-0">
                <CommonDeliveryModeBadge
                  v-if="item.item_type === 'Schedule'"
                  :mode="item.delivery_mode"
                  size="xs"
                  compact
                />
                <CommonStatusBadge :variant="agendaBadgeVariant(item)">
                  {{ agendaBadgeLabel(item) }}
                </CommonStatusBadge>
              </div>
            </div>

            <div class="text-xs sm:text-sm font-bold text-white leading-snug">{{ item.title }}</div>
            <div class="text-[11px] text-dc-fgMuted">
              {{ item.workspace_name ? `${item.workspace_name} · ` : '' }}{{ item.class_name }}
              <template v-if="item.location && !isHttpUrl(item.location)"> · {{ item.location }}</template>
            </div>

            <div v-if="item.item_type === 'Schedule' && item.delivery_mode === 'online' && isHttpUrl(item.location)" @click.stop>
              <a
                :href="item.location || '#'"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex items-center gap-1.5 rounded-lg border border-dc-cyan/45 bg-dc-cyan/15 px-2.5 py-1 text-[11px] font-semibold text-dc-cyan hover:bg-dc-cyan/25 transition"
              >
                <ExternalLink class="h-3 w-3" />
                Buka Tautan Meeting
              </a>
            </div>

            <div v-if="item.attachments && item.attachments.length > 0" class="flex flex-wrap gap-1.5 pt-1" @click.stop>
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
        </div>

        <button
          type="button"
          class="dc-btn-secondary w-full py-2.5 text-xs"
          @click="shell.openAgendaModal({ tab: 'schedule', date: selectedDateKey })"
        >
          <Plus class="h-3.5 w-3.5" />
          Tambah Agenda di Tanggal Ini
        </button>
      </aside>
    </div>

    <!-- MODE DAFTAR AGENDA (4.2 / M1.4B) -->
    <div v-else class="space-y-4">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="dc-tab-track overflow-x-auto max-w-full">
          <button
            v-for="rt in agendaRangeTabs"
            :key="rt.key"
            type="button"
            :class="['dc-tab-item', agendaRange === rt.key ? 'dc-tab-item-active' : '']"
            @click="agendaRange = rt.key"
          >
            {{ rt.label }}
          </button>
        </div>

        <div class="flex flex-wrap items-center gap-2">
          <div class="flex items-center gap-1">
            <button
              v-for="mf in modeFilterOptions"
              :key="`ag-${mf.key}`"
              type="button"
              :class="[
                'rounded-lg border px-2.5 py-1.5 text-xs font-semibold transition',
                modeFilter === mf.key
                  ? 'border-dc-primary bg-dc-primary/15 text-white'
                  : 'border-dc-border bg-dc-canvas/60 text-dc-fgMuted hover:text-white',
              ]"
              @click="modeFilter = mf.key"
            >
              {{ mf.label }}
            </button>
          </div>
          <div class="w-48">
            <CommonBaseSelect
              v-model="selectedClassId"
              :options="classSelectOptions"
              size="sm"
              placeholder="Semua Kelas"
            />
          </div>
        </div>
      </div>

      <div v-if="loadingAgenda" class="space-y-4">
        <div v-for="i in 2" :key="i" class="dc-card rounded-2xl h-40 animate-pulse bg-dc-surface2/50" />
      </div>

      <CommonEmptyState
        v-else-if="groupedAgenda.length === 0"
        title="Belum ada agenda pada rentang ini"
        description="Coba pilih rentang waktu lain atau tambahkan jadwal dan tenggat baru."
      />

      <div v-else class="space-y-4">
        <section v-for="grp in groupedAgenda" :key="grp.dateKey" class="dc-card rounded-2xl p-5 space-y-3">
          <h3 class="text-sm sm:text-base font-bold text-white">{{ grp.heading }}</h3>

          <div class="space-y-2.5">
            <div
              v-for="item in grp.items"
              :key="`ag-${item.item_type}-${item.item_id}`"
              :class="[
                'dc-subcard rounded-xl p-3.5 flex flex-col lg:flex-row lg:items-center justify-between gap-3',
                item.item_type === 'Schedule'
                  ? DELIVERY_MODE_META[normalizeDeliveryMode(item.delivery_mode)].accentClass
                  : '',
              ]"
            >
              <div class="flex items-start gap-3 min-w-0">
                <div class="flex flex-wrap items-center gap-1.5 mt-0.5 shrink-0">
                  <CommonDeliveryModeBadge
                    v-if="item.item_type === 'Schedule'"
                    :mode="item.delivery_mode"
                    size="xs"
                    compact
                  />
                  <CommonStatusBadge :variant="agendaBadgeVariant(item)">
                    {{ agendaBadgeLabel(item) }}
                  </CommonStatusBadge>
                </div>

                <div class="min-w-0 space-y-0.5">
                  <div class="text-xs sm:text-sm font-bold text-white flex flex-wrap items-center gap-1.5">
                    <span class="font-mono text-dc-cyan">
                      {{
                        item.item_type === 'Schedule'
                          ? formatTimeRange(item.event_time, item.end_time)
                          : `${formatTime(item.event_time)} ${tzShortLabel}`
                      }}
                    </span>
                    <span
                      v-if="item.item_type === 'Schedule' && item.time_slot_label"
                      class="rounded bg-dc-primary/15 border border-dc-primary/35 px-1.5 py-0.5 font-mono text-[10px] font-semibold text-dc-primary"
                    >
                      Sesi {{ item.time_slot_label }}
                    </span>
                    <span>· {{ item.title }}</span>
                  </div>
                  <div class="text-[11px] text-dc-fgMuted">
                    {{ item.workspace_name ? `${item.workspace_name} · ` : '' }}{{ item.class_name }}
                    <template v-if="item.location && !isHttpUrl(item.location)"> · {{ item.location }}</template>
                  </div>
                </div>
              </div>

              <div class="flex flex-wrap items-center gap-2 shrink-0">
                <a
                  v-if="item.item_type === 'Schedule' && item.delivery_mode === 'online' && isHttpUrl(item.location)"
                  :href="item.location || '#'"
                  target="_blank"
                  rel="noopener noreferrer"
                  class="inline-flex items-center gap-1.5 rounded-lg border border-dc-cyan/45 bg-dc-cyan/15 px-2.5 py-1.5 text-xs font-semibold text-dc-cyan hover:bg-dc-cyan/25 transition"
                >
                  <ExternalLink class="h-3.5 w-3.5" />
                  Buka Meeting
                </a>
                <CommonFileChip
                  v-for="att in item.attachments || []"
                  :key="att.id"
                  :format="att.file_format"
                  :title="att.title"
                  :file-name="att.file_name"
                  :file-size-bytes="att.file_size_bytes"
                  :external-url="att.external_url"
                  :download-path="att.attachment_type === 'file' ? `/attachments/${att.id}/download` : null"
                />
                <button
                  type="button"
                  class="dc-btn-secondary py-1.5 px-3 text-xs"
                  @click="openAgendaItem(item)"
                >
                  Detail
                </button>
              </div>
            </div>
          </div>
        </section>
      </div>
    </div>

    <SchedulesScheduleDetailModal
      v-model="scheduleModalOpen"
      :schedule-id="activeScheduleId"
      :owner-class-ids="ownerClassIds"
      @changed="reloadCurrentView"
    />
  </div>
</template>

<script setup lang="ts">
import { ChevronLeft, ChevronRight, ExternalLink, Plus } from 'lucide-vue-next'
import type { BaseSelectOption } from '~/components/common/BaseSelect.vue'
import { extractApiError } from '~/composables/useApi'
import { DELIVERY_MODE_META, isHttpUrl, normalizeDeliveryMode } from '~/composables/useScheduleSlots'
import type { AgendaItem, Classroom, ScheduleDeliveryMode } from '~/types/academate'

definePageMeta({
  middleware: 'auth',
})

const route = useRoute()
const shell = useAppShellStore()
const { apiFetch } = useApi()
const { formatFullDate, formatTime, formatTimeRange, getDateKey, getTodayKey, tzShortLabel } = useDateTime()
const toast = useToast()

const viewMode = ref<'calendar' | 'agenda'>(route.query.view === 'agenda' ? 'agenda' : 'calendar')
const classrooms = ref<Classroom[]>([])
const selectedClassId = ref<number | null>(null)

const todayKey = computed(() => getTodayKey())
const initialParts = getTodayKey().split('-').map(Number)
const currentYear = ref(initialParts[0] || new Date().getFullYear())
const currentMonth = ref((initialParts[1] || new Date().getMonth() + 1) - 1)
const selectedDateKey = ref(getTodayKey())

const calFilter = ref<'all' | 'kuliah' | 'tugas'>('all')
const modeFilter = ref<'all' | ScheduleDeliveryMode>('all')
const calendarItems = ref<AgendaItem[]>([])
const loadingCalendar = ref(false)

const classSelectOptions = computed<BaseSelectOption[]>(() => [
  { value: null, label: 'Semua Kelas' },
  ...classrooms.value.map((c) => ({
    value: c.id,
    label: c.name,
    badge: c.class_code,
    badgeVariant: 'neutral' as const,
  })),
])

const modeFilterOptions: Array<{ key: 'all' | ScheduleDeliveryMode; label: string }> = [
  { key: 'all', label: 'Semua' },
  { key: 'offline', label: 'Offline' },
  { key: 'online', label: 'Online' },
  { key: 'tbd', label: 'TBD' },
]

const agendaRange = ref<'this_week' | 'next_week' | 'exam_week' | 'all'>('this_week')
const agendaItems = ref<AgendaItem[]>([])
const loadingAgenda = ref(false)

const scheduleModalOpen = ref(false)
const activeScheduleId = ref<number | null>(null)

const ownerClassIds = computed(() =>
  classrooms.value.filter((c) => c.my_role === 'owner').map((c) => c.id)
)

const weekdayLabels = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu']

const calendarFilterTabs = [
  { key: 'all' as const, label: 'Semua' },
  { key: 'kuliah' as const, label: 'Kuliah' },
  { key: 'tugas' as const, label: 'Tugas' },
]

const agendaRangeTabs = [
  { key: 'this_week' as const, label: 'Minggu Ini' },
  { key: 'next_week' as const, label: 'Minggu Depan' },
  { key: 'exam_week' as const, label: 'Pekan Ujian' },
  { key: 'all' as const, label: 'Semua' },
]

function utcDateKey(year: number, month: number, day: number): string {
  const d = new Date(Date.UTC(year, month, day))
  const y = d.getUTCFullYear()
  const m = String(d.getUTCMonth() + 1).padStart(2, '0')
  const dd = String(d.getUTCDate()).padStart(2, '0')
  return `${y}-${m}-${dd}`
}

const monthLabel = computed(() => {
  const d = new Date(Date.UTC(currentYear.value, currentMonth.value, 15))
  return new Intl.DateTimeFormat('id-ID', {
    month: 'long',
    year: 'numeric',
    timeZone: 'UTC',
  }).format(d)
})

const gridMeta = computed(() => {
  const firstOfMonth = new Date(Date.UTC(currentYear.value, currentMonth.value, 1))
  const dow = firstOfMonth.getUTCDay()
  const monOffset = (dow + 6) % 7
  const daysInMonth = new Date(Date.UTC(currentYear.value, currentMonth.value + 1, 0)).getUTCDate()
  const totalCells = Math.ceil((monOffset + daysInMonth) / 7) * 7

  const cells: Array<{ dateKey: string; dayNum: number; inMonth: boolean }> = []
  for (let i = 0; i < totalCells; i++) {
    const dayNum = 1 - monOffset + i
    const d = new Date(Date.UTC(currentYear.value, currentMonth.value, dayNum))
    cells.push({
      dateKey: utcDateKey(currentYear.value, currentMonth.value, dayNum),
      dayNum: d.getUTCDate(),
      inMonth: d.getUTCMonth() === currentMonth.value,
    })
  }

  return {
    cells,
    fetchStart: utcDateKey(currentYear.value, currentMonth.value, 1 - monOffset - 1),
    fetchEnd: utcDateKey(currentYear.value, currentMonth.value, 1 - monOffset + totalCells + 1),
  }
})

const itemsByDate = computed(() => {
  const map = new Map<string, AgendaItem[]>()
  for (const item of calendarItems.value) {
    if (modeFilter.value !== 'all' && calFilter.value !== 'tugas') {
      if (item.item_type !== 'Schedule') continue
      if (normalizeDeliveryMode(item.delivery_mode) !== modeFilter.value) continue
    }
    const key = getDateKey(item.event_time)
    if (!map.has(key)) map.set(key, [])
    map.get(key)!.push(item)
  }
  return map
})

const calendarCells = computed(() =>
  gridMeta.value.cells.map((c) => ({
    ...c,
    isToday: c.dateKey === todayKey.value,
    items: itemsByDate.value.get(c.dateKey) || [],
  }))
)

const selectedDayItems = computed(() => itemsByDate.value.get(selectedDateKey.value) || [])

const selectedDateHeading = computed(() => {
  if (!selectedDateKey.value) return ''
  return formatFullDate(`${selectedDateKey.value}T12:00:00+07:00`, 'Asia/Jakarta')
})

const groupedAgenda = computed(() => {
  const map = new Map<string, { dateKey: string; heading: string; items: AgendaItem[] }>()
  for (const item of agendaItems.value) {
    if (modeFilter.value !== 'all') {
      if (item.item_type !== 'Schedule') continue
      if (normalizeDeliveryMode(item.delivery_mode) !== modeFilter.value) continue
    }
    const key = getDateKey(item.event_time)
    if (!map.has(key)) {
      map.set(key, {
        dateKey: key,
        heading: formatFullDate(item.event_time),
        items: [],
      })
    }
    map.get(key)!.items.push(item)
  }
  return Array.from(map.values())
})

function mobileDotClass(ev: AgendaItem): string {
  if (ev.item_type === 'Schedule') {
    return DELIVERY_MODE_META[normalizeDeliveryMode(ev.delivery_mode)].dotClass
  }
  return ev.user_status === 'done' ? 'bg-dc-mint' : 'bg-dc-danger'
}

function eventPillClass(ev: AgendaItem): string {
  if (ev.item_type === 'Schedule') {
    return DELIVERY_MODE_META[normalizeDeliveryMode(ev.delivery_mode)].pillClass
  }
  if (ev.user_status === 'done') {
    return 'bg-dc-mint/10 border-dc-mint/35 text-dc-mint'
  }
  if (ev.item_type === 'Task' || ev.item_type === 'WorkspaceTask') {
    return 'bg-dc-danger/15 border-dc-danger/45 text-red-200'
  }
  return 'bg-dc-surface2 border-dc-border text-dc-body'
}

function agendaBadgeLabel(item: AgendaItem): string {
  if (item.item_type === 'Task') return 'Tenggat'
  if (item.item_type === 'WorkspaceTask') return 'Kelompok'
  const map: Record<string, string> = {
    kuliah: 'Kuliah',
    pengganti: 'Pengganti',
    praktikum: 'Praktikum',
    ujian: 'Ujian',
    diskusi: 'Diskusi',
    lainnya: 'Lainnya',
  }
  return map[item.sub_category] || 'Jadwal'
}

function agendaBadgeVariant(item: AgendaItem): 'primary' | 'mint' | 'cyan' | 'violet' | 'amber' | 'danger' | 'neutral' {
  if (item.item_type === 'Task') return item.user_status === 'done' ? 'mint' : 'danger'
  if (item.item_type === 'WorkspaceTask') return item.user_status === 'done' ? 'mint' : 'amber'
  if (item.sub_category === 'ujian') return 'danger'
  if (item.sub_category === 'praktikum') return 'cyan'
  if (item.sub_category === 'pengganti' || item.sub_category === 'diskusi') return 'violet'
  return 'primary'
}

async function fetchClassrooms() {
  try {
    const res = await apiFetch<{ data: Classroom[] }>('/classrooms')
    classrooms.value = res.data
  } catch {
    classrooms.value = []
  }
}

async function fetchCalendar() {
  loadingCalendar.value = true
  try {
    const res = await apiFetch<{ data: { items: AgendaItem[] } }>('/schedules/calendar', {
      query: {
        start_date: gridMeta.value.fetchStart,
        end_date: gridMeta.value.fetchEnd,
        filter: calFilter.value,
        ...(selectedClassId.value ? { class_id: selectedClassId.value } : {}),
      },
    })
    calendarItems.value = res.data.items
  } catch (err: unknown) {
    toast.error(extractApiError(err, 'Gagal memuat kalender.').message)
  } finally {
    loadingCalendar.value = false
  }
}

async function fetchAgenda() {
  loadingAgenda.value = true
  try {
    const res = await apiFetch<{ data: AgendaItem[] }>('/schedules/agenda', {
      query: {
        range: agendaRange.value,
        ...(selectedClassId.value ? { class_id: selectedClassId.value } : {}),
      },
    })
    agendaItems.value = res.data
  } catch (err: unknown) {
    toast.error(extractApiError(err, 'Gagal memuat daftar agenda.').message)
  } finally {
    loadingAgenda.value = false
  }
}

function reloadCurrentView() {
  if (viewMode.value === 'calendar') fetchCalendar()
  else fetchAgenda()
  shell.refreshCounts()
}

function switchView(mode: 'calendar' | 'agenda') {
  viewMode.value = mode
  if (mode === 'calendar') fetchCalendar()
  else fetchAgenda()
}

function shiftMonth(delta: number) {
  const d = new Date(Date.UTC(currentYear.value, currentMonth.value + delta, 1))
  currentYear.value = d.getUTCFullYear()
  currentMonth.value = d.getUTCMonth()
}

function goToday() {
  const parts = getTodayKey().split('-').map(Number)
  currentYear.value = parts[0]
  currentMonth.value = parts[1] - 1
  selectedDateKey.value = getTodayKey()
}

async function openAgendaItem(item: AgendaItem) {
  if (item.item_type === 'Schedule') {
    activeScheduleId.value = item.item_id
    scheduleModalOpen.value = true
    return
  }
  if (item.item_type === 'Task') {
    await navigateTo(`/assignments?taskId=${item.item_id}`)
    return
  }
  if (item.item_type === 'WorkspaceTask' && item.workspace_id) {
    await navigateTo(`/workspaces/${item.workspace_id}`)
  }
}

watch([currentYear, currentMonth, calFilter, selectedClassId], () => {
  if (viewMode.value === 'calendar') fetchCalendar()
})

watch([agendaRange, selectedClassId], () => {
  if (viewMode.value === 'agenda') fetchAgenda()
})

watch(() => shell.refreshTick, reloadCurrentView)

onMounted(async () => {
  await fetchClassrooms()
  if (viewMode.value === 'calendar') await fetchCalendar()
  else await fetchAgenda()
})
</script>
