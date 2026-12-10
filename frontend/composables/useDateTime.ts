const TIMEZONE_LABELS: Record<string, string> = {
  'Asia/Jakarta': 'WIB',
  'Asia/Makassar': 'WITA',
  'Asia/Jayapura': 'WIT',
}

const TIMEZONE_OFFSETS: Record<string, string> = {
  'Asia/Jakarta': '+07:00',
  'Asia/Makassar': '+08:00',
  'Asia/Jayapura': '+09:00',
}

export function useDateTime() {
  const auth = useAuthStore()

  const timezone = computed(() => auth.user?.timezone || 'Asia/Jakarta')
  const tzShortLabel = computed(() => TIMEZONE_LABELS[timezone.value] || 'WIB')

  function getTzLabel(tz?: string): string {
    return TIMEZONE_LABELS[tz || timezone.value] || 'WIB'
  }

  function formatFullDate(iso: string | null | undefined, tz?: string): string {
    if (!iso) return '—'
    const date = new Date(iso)
    if (Number.isNaN(date.getTime())) return '—'
    return new Intl.DateTimeFormat('id-ID', {
      timeZone: tz || timezone.value,
      weekday: 'long',
      day: 'numeric',
      month: 'long',
      year: 'numeric',
    }).format(date)
  }

  function formatShortDate(iso: string | null | undefined, tz?: string): string {
    if (!iso) return '—'
    const date = new Date(iso)
    if (Number.isNaN(date.getTime())) return '—'
    return new Intl.DateTimeFormat('id-ID', {
      timeZone: tz || timezone.value,
      day: 'numeric',
      month: 'short',
      year: 'numeric',
    }).format(date)
  }

  function formatDayMonth(iso: string | null | undefined, tz?: string): string {
    if (!iso) return '—'
    const date = new Date(iso)
    if (Number.isNaN(date.getTime())) return '—'
    return new Intl.DateTimeFormat('id-ID', {
      timeZone: tz || timezone.value,
      day: 'numeric',
      month: 'short',
    }).format(date)
  }

  function formatTime(iso: string | null | undefined, tz?: string): string {
    if (!iso) return '—'
    const date = new Date(iso)
    if (Number.isNaN(date.getTime())) return '—'
    return new Intl.DateTimeFormat('id-ID', {
      timeZone: tz || timezone.value,
      hour: '2-digit',
      minute: '2-digit',
      hour12: false,
    })
      .format(date)
      .replace('.', ':')
  }

  function formatTimeRange(startIso: string | null | undefined, endIso: string | null | undefined, tz?: string): string {
    const start = formatTime(startIso, tz)
    const label = getTzLabel(tz)
    if (!endIso) return `${start} ${label}`
    const end = formatTime(endIso, tz)
    return `${start} – ${end} ${label}`
  }

  function getDateKey(iso: string | Date, tz?: string): string {
    const date = iso instanceof Date ? iso : new Date(iso)
    if (Number.isNaN(date.getTime())) return ''
    const parts = new Intl.DateTimeFormat('en-CA', {
      timeZone: tz || timezone.value,
      year: 'numeric',
      month: '2-digit',
      day: '2-digit',
    }).formatToParts(date)
    const y = parts.find((p) => p.type === 'year')?.value
    const m = parts.find((p) => p.type === 'month')?.value
    const d = parts.find((p) => p.type === 'day')?.value
    return `${y}-${m}-${d}`
  }

  function getTodayKey(tz?: string): string {
    return getDateKey(new Date(), tz)
  }

  function formatDueBadge(iso: string | null | undefined, tz?: string): { text: string; urgent: boolean; warn: boolean } {
    if (!iso) return { text: 'Tanpa Tenggat', urgent: false, warn: false }
    const due = new Date(iso)
    if (Number.isNaN(due.getTime())) return { text: '—', urgent: false, warn: false }

    const todayKey = getTodayKey(tz)
    const dueKey = getDateKey(due, tz)
    const tomorrowDate = new Date()
    tomorrowDate.setDate(tomorrowDate.getDate() + 1)
    const tomorrowKey = getDateKey(tomorrowDate, tz)

    if (due.getTime() < Date.now()) {
      return { text: 'Terlewat', urgent: true, warn: false }
    }
    if (dueKey === todayKey) {
      return { text: 'Hari Ini', urgent: true, warn: false }
    }
    if (dueKey === tomorrowKey) {
      return { text: 'Besok (H-1)', urgent: false, warn: true }
    }
    return { text: formatDayMonth(iso, tz), urgent: false, warn: false }
  }

  function formatDueReadable(iso: string | null | undefined, tz?: string): string {
    if (!iso) return '—'
    const badge = formatDueBadge(iso, tz)
    const time = formatTime(iso, tz)
    const label = getTzLabel(tz)
    if (badge.text === 'Hari Ini') return `Hari Ini, ${time} ${label}`
    if (badge.text === 'Besok (H-1)') return `Besok, ${time} ${label}`
    return `${formatShortDate(iso, tz)}, ${time} ${label}`
  }

  function formatRelativeTime(iso: string | null | undefined): string {
    if (!iso) return 'Baru saja'
    const date = new Date(iso)
    if (Number.isNaN(date.getTime())) return '—'
    const diffMs = Date.now() - date.getTime()
    const mins = Math.floor(diffMs / 60000)
    if (mins < 1) return 'Baru saja'
    if (mins < 60) return `${mins} menit lalu`
    const hours = Math.floor(mins / 60)
    if (hours < 24) return `${hours} jam lalu`
    const days = Math.floor(hours / 24)
    if (days < 7) return `${days} hari lalu`
    const weeks = Math.floor(days / 7)
    if (weeks < 5) return `${weeks} minggu lalu`
    return formatShortDate(iso)
  }

  /**
   * Combine local YYYY-MM-DD and HH:mm into an ISO-8601 string with the user's timezone offset.
   */
  function combineDateAndTime(dateStr: string, timeStr: string, tz?: string): string {
    const activeTz = tz || timezone.value
    const offset = TIMEZONE_OFFSETS[activeTz] || '+07:00'
    const safeTime = timeStr.length === 5 ? `${timeStr}:00` : timeStr
    return `${dateStr}T${safeTime}${offset}`
  }

  function getLocalParts(iso: string | null | undefined, tz?: string): { date: string; time: string } {
    if (!iso) {
      return { date: getTodayKey(tz), time: '23:59' }
    }
    const d = new Date(iso)
    if (Number.isNaN(d.getTime())) {
      return { date: getTodayKey(tz), time: '23:59' }
    }
    return {
      date: getDateKey(d, tz),
      time: formatTime(iso, tz),
    }
  }

  function getGreeting(name?: string): string {
    const hourStr = new Intl.DateTimeFormat('en-GB', {
      timeZone: timezone.value,
      hour: '2-digit',
      hour12: false,
    }).format(new Date())
    const hour = Number.parseInt(hourStr, 10)
    let prefix = 'Selamat Malam'
    if (hour >= 4 && hour < 11) prefix = 'Selamat Pagi'
    else if (hour >= 11 && hour < 15) prefix = 'Selamat Siang'
    else if (hour >= 15 && hour < 18) prefix = 'Selamat Sore'
    const first = (name || '').trim().split(/\s+/)[0] || 'Mahasiswa'
    return `${prefix}, ${first}`
  }

  function formatFileSize(bytes: number | null | undefined): string {
    if (!bytes || bytes <= 0) return ''
    if (bytes < 1024) return `${bytes} B`
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(0)} KB`
    return `${(bytes / (1024 * 1024)).toFixed(1).replace('.', ',')} MB`
  }

  return {
    timezone,
    tzShortLabel,
    getTzLabel,
    formatFullDate,
    formatShortDate,
    formatDayMonth,
    formatTime,
    formatTimeRange,
    getDateKey,
    getTodayKey,
    formatDueBadge,
    formatDueReadable,
    formatRelativeTime,
    combineDateAndTime,
    getLocalParts,
    getGreeting,
    formatFileSize,
  }
}
