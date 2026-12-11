import type { ScheduleCategory, ScheduleDeliveryMode } from '~/types/academate'

export interface SlotConfig {
  startClock: string
  slotMinutes: number
  totalSlots: number
}

const SLOT_CONFIG_STORAGE_KEY = 'academate_slot_config_v1'

export const MAX_SLOTS_PER_SESSION = 3

export const DEFAULT_SLOT_CONFIG: SlotConfig = {
  startClock: '07:30',
  slotMinutes: 60,
  totalSlots: 14,
}

export const WEEKDAY_OPTIONS = [
  { value: 1, label: 'Senin' },
  { value: 2, label: 'Selasa' },
  { value: 3, label: 'Rabu' },
  { value: 4, label: 'Kamis' },
  { value: 5, label: 'Jumat' },
  { value: 6, label: 'Sabtu' },
  { value: 7, label: 'Minggu' },
]

export const SCHEDULE_CATEGORY_OPTIONS: Array<{
  value: ScheduleCategory
  label: string
  description: string
  dotClass: string
}> = [
  {
    value: 'kuliah',
    label: 'Kuliah Rutin',
    description: 'Pertemuan perkuliahan reguler',
    dotClass: 'bg-dc-primary',
  },
  {
    value: 'pengganti',
    label: 'Kuliah Pengganti',
    description: 'Kelas pengganti / sesi tambahan di luar jadwal tetap',
    dotClass: 'bg-dc-violet',
  },
  {
    value: 'praktikum',
    label: 'Praktikum',
    description: 'Sesi praktikum lab / responsi',
    dotClass: 'bg-dc-cyan',
  },
  {
    value: 'ujian',
    label: 'Ujian / UTS / UAS',
    description: 'Evaluasi, kuis besar, UTS, atau UAS',
    dotClass: 'bg-dc-danger',
  },
  {
    value: 'diskusi',
    label: 'Diskusi Kelompok',
    description: 'Bimbingan atau diskusi proyek kelas',
    dotClass: 'bg-dc-mint',
  },
  {
    value: 'lainnya',
    label: 'Lainnya',
    description: 'Agenda akademik lainnya',
    dotClass: 'bg-dc-fgMuted',
  },
]

export const REMINDER_OPTIONS = [
  { value: 15, label: 'H-15 menit', description: 'Cocok untuk kuliah atau praktikum online' },
  { value: 30, label: 'H-30 menit', description: 'Ingatkan 30 menit sebelum mulai' },
  { value: 60, label: 'H-1 jam', description: 'Ideal untuk kuliah tatap muka (offline)' },
  { value: 120, label: 'H-2 jam', description: 'Persiapan lebih awal / perjalanan ke kampus' },
  { value: 1440, label: 'H-1 hari (24 jam)', description: 'Cocok untuk ujian atau kuliah pengganti' },
  { value: 0, label: 'Nonaktif', description: 'Tanpa pengingat otomatis' },
]

export function getDefaultReminderMinutes(
  mode?: ScheduleDeliveryMode | string | null,
  category?: ScheduleCategory | string | null
): number {
  if (category === 'ujian') return 1440
  if (mode === 'online') return 30
  return 60
}

export function formatReminderLabel(minutes: number | null | undefined): string {
  const mins = Number(minutes ?? 0)
  if (mins <= 0) return 'Nonaktif'
  if (mins >= 1440 && mins % 1440 === 0) {
    const days = mins / 1440
    return `H-${days} hari`
  }
  if (mins >= 60 && mins % 60 === 0) {
    const hours = mins / 60
    return `H-${hours} jam`
  }
  return `H-${mins} menit`
}

export const DELIVERY_MODE_META: Record<
  ScheduleDeliveryMode,
  {
    value: ScheduleDeliveryMode
    label: string
    shortLabel: string
    description: string
    badgeClass: string
    pillClass: string
    accentClass: string
    dotClass: string
  }
> = {
  offline: {
    value: 'offline',
    label: 'Offline',
    shortLabel: 'OFF',
    description: 'Tatap muka di ruang kelas',
    badgeClass: 'bg-dc-mint/15 text-dc-mint border-dc-mint/50',
    pillClass: 'bg-dc-mint/15 text-dc-mint border-dc-mint/45',
    accentClass: 'border-l-[3px] border-l-dc-mint',
    dotClass: 'bg-dc-mint',
  },
  online: {
    value: 'online',
    label: 'Online',
    shortLabel: 'ON',
    description: 'Daring / tautan video meeting',
    badgeClass: 'bg-dc-cyan/15 text-dc-cyan border-dc-cyan/50',
    pillClass: 'bg-dc-cyan/15 text-dc-cyan border-dc-cyan/45',
    accentClass: 'border-l-[3px] border-l-dc-cyan',
    dotClass: 'bg-dc-cyan',
  },
  tbd: {
    value: 'tbd',
    label: 'Belum Ditentukan',
    shortLabel: 'TBD',
    description: 'Status pelaksanaan diatur menyusul',
    badgeClass: 'bg-dc-amber/15 text-amber-300 border-dashed border-dc-amber/50',
    pillClass: 'bg-dc-amber/15 text-amber-300 border-dashed border-dc-amber/45',
    accentClass: 'border-l-[3px] border-l-dc-amber',
    dotClass: 'bg-dc-amber',
  },
}

export function getScheduleCategoryLabel(category: ScheduleCategory | string): string {
  const found = SCHEDULE_CATEGORY_OPTIONS.find((item) => item.value === category)
  return found ? found.label : String(category)
}

export function normalizeDeliveryMode(mode?: string | null): ScheduleDeliveryMode {
  if (mode === 'offline' || mode === 'online' || mode === 'tbd') {
    return mode
  }
  return 'tbd'
}

export function isHttpUrl(value?: string | null): boolean {
  if (!value) return false
  return /^https?:\/\//i.test(value.trim())
}

export function clockToMinutes(clock: string): number {
  const [hStr, mStr] = clock.split(':')
  const h = Number(hStr)
  const m = Number(mStr)
  if (!Number.isFinite(h) || !Number.isFinite(m)) return 7 * 60 + 30
  return h * 60 + m
}

export function minutesToClock(totalMinutes: number): string {
  const clamped = ((totalMinutes % 1440) + 1440) % 1440
  const hh = String(Math.floor(clamped / 60)).padStart(2, '0')
  const mm = String(clamped % 60).padStart(2, '0')
  return `${hh}:${mm}`
}

export function addMinutesToClock(clock: string, deltaMinutes: number): string {
  return minutesToClock(clockToMinutes(clock) + deltaMinutes)
}

export function getSlotTimesList(cfg: SlotConfig = DEFAULT_SLOT_CONFIG): Array<{
  slot: number
  start: string
  end: string
}> {
  const baseMins = clockToMinutes(cfg.startClock || '07:30')
  const dur = Math.max(15, Math.min(180, cfg.slotMinutes || 60))
  const count = Math.max(1, Math.min(20, cfg.totalSlots || 14))
  return Array.from({ length: count }, (_, idx) => {
    const slot = idx + 1
    const s = baseMins + idx * dur
    const e = s + dur
    return {
      slot,
      start: minutesToClock(s),
      end: minutesToClock(e),
    }
  })
}

export function slotToClockRange(
  startSlot: number,
  endSlot: number,
  cfg: SlotConfig = DEFAULT_SLOT_CONFIG
): { startTime: string; endTime: string } {
  const s = Math.max(1, Math.min(startSlot, endSlot))
  const e = Math.max(s, endSlot)
  const baseMins = clockToMinutes(cfg.startClock || '07:30')
  const dur = Math.max(15, Math.min(180, cfg.slotMinutes || 60))
  return {
    startTime: minutesToClock(baseMins + (s - 1) * dur),
    endTime: minutesToClock(baseMins + e * dur),
  }
}

export function formatSlotLabel(startSlot: number, endSlot: number): string {
  const s = Math.max(1, Math.min(startSlot, endSlot))
  const e = Math.max(s, endSlot)
  const list: number[] = []
  for (let i = s; i <= e; i++) {
    list.push(i)
  }
  return list.join('/')
}

export function parseSlotLabel(
  input: string | null | undefined,
  totalSlots = 14,
  maxSlots = MAX_SLOTS_PER_SESSION
): { startSlot: number; endSlot: number } | null {
  if (!input) return null
  const cleaned = input.trim().replace(/\s+/g, '')
  if (!cleaned) return null

  const nums = cleaned
    .split(/[\/,\-]+/)
    .map((p) => Number(p))
    .filter((n) => Number.isInteger(n) && n >= 1 && n <= totalSlots)

  if (nums.length === 0) return null
  const start = Math.min(...nums)
  const rawEnd = Math.max(...nums)
  const end = Math.min(totalSlots, rawEnd, start + Math.max(1, maxSlots) - 1)
  return { startSlot: start, endSlot: end }
}

export function useScheduleSlots() {
  const config = useState<SlotConfig>('schedule_slot_config', () => ({ ...DEFAULT_SLOT_CONFIG }))
  const hydrated = useState<boolean>('schedule_slot_config_hydrated', () => false)

  if (import.meta.client && !hydrated.value) {
    hydrated.value = true
    try {
      const raw = localStorage.getItem(SLOT_CONFIG_STORAGE_KEY)
      if (raw) {
        const parsed = JSON.parse(raw) as Partial<SlotConfig>
        config.value = {
          startClock: typeof parsed.startClock === 'string' && /^\d{2}:\d{2}$/.test(parsed.startClock)
            ? parsed.startClock
            : DEFAULT_SLOT_CONFIG.startClock,
          slotMinutes:
            typeof parsed.slotMinutes === 'number' && parsed.slotMinutes >= 15 && parsed.slotMinutes <= 180
              ? parsed.slotMinutes
              : DEFAULT_SLOT_CONFIG.slotMinutes,
          totalSlots:
            typeof parsed.totalSlots === 'number' && parsed.totalSlots >= 6 && parsed.totalSlots <= 20
              ? parsed.totalSlots
              : DEFAULT_SLOT_CONFIG.totalSlots,
        }
      }
    } catch {
      // ignore invalid storage payload
    }
  }

  function updateSlotConfig(partial: Partial<SlotConfig>) {
    config.value = {
      ...config.value,
      ...partial,
    }
    if (import.meta.client) {
      try {
        localStorage.setItem(SLOT_CONFIG_STORAGE_KEY, JSON.stringify(config.value))
      } catch {
        // ignore quota errors
      }
    }
  }

  return {
    slotConfig: config,
    updateSlotConfig,
  }
}
