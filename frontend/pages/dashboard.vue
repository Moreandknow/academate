<template>
  <div class="space-y-6">
    <!-- Greeting Header (2.1) -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
      <div>
        <h1 class="text-2xl sm:text-[26px] font-bold text-white tracking-tight">
          {{ getGreeting(auth.user?.name) }}
        </h1>
        <p class="text-xs text-dc-fgMuted mt-1">
          {{ formatFullDate(new Date().toISOString()) }} · Ringkasan aktivitas akademik Anda
        </p>
      </div>

      <div class="flex flex-wrap items-center gap-2.5">
        <button type="button" class="dc-btn-secondary text-xs" @click="shell.openClassModal('join')">
          <BookOpen class="h-4 w-4 text-dc-primary" />
          Gabung / Buat Kelas
        </button>
        <button type="button" class="dc-btn-primary text-xs" @click="shell.openAgendaModal({ tab: 'task' })">
          <Plus class="h-4 w-4" />
          Tambah Agenda
        </button>
      </div>
    </div>

    <!-- Loading Skeleton -->
    <div v-if="loading && !summary" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
      <div v-for="i in 4" :key="i" class="dc-card rounded-2xl p-5 h-28 animate-pulse bg-dc-surface2/50" />
    </div>

    <CommonEmptyState
      v-else-if="loadError && !summary"
      :title="loadError.title"
      :description="loadError.message"
    >
      <template #icon>
        <AlertTriangle class="h-6 w-6 text-dc-danger" />
      </template>
      <template #action>
        <button type="button" class="dc-btn-primary text-xs mt-1" @click="fetchSummary">
          <RefreshCw class="h-3.5 w-3.5" />
          Coba Lagi
        </button>
      </template>
    </CommonEmptyState>

    <template v-else-if="summary">
      <!-- KPI Row (4 Cards on Desktop, Compact 3+1 on Mobile) -->
      <div class="grid gap-4 grid-cols-2 xl:grid-cols-4">
        <div class="dc-card rounded-2xl p-4 sm:p-5 space-y-2">
          <div class="flex items-center justify-between text-xs text-dc-fgMuted">
            <span>Kuliah Hari Ini</span>
            <Calendar class="h-4 w-4 text-dc-fgLight" />
          </div>
          <div class="text-xl sm:text-2xl font-bold text-white">{{ summary.kpi.today_schedules_count }} Sesi</div>
          <p class="text-[11px] text-dc-fgMuted truncate">{{ scheduleSummaryHint }}</p>
        </div>

        <div class="dc-card rounded-2xl p-4 sm:p-5 space-y-2">
          <div class="flex items-center justify-between text-xs text-dc-fgMuted">
            <span>Tenggat Terdekat</span>
            <Clock class="h-4 w-4 text-dc-fgLight" />
          </div>
          <div class="text-xl sm:text-2xl font-bold text-white">{{ summary.kpi.upcoming_tasks_count }} Tugas</div>
          <p class="text-[11px] text-dc-fgMuted truncate">
            {{ summary.kpi.due_today_count }} jatuh tempo hari ini
          </p>
        </div>

        <div class="dc-card rounded-2xl p-4 sm:p-5 space-y-2">
          <div class="flex items-center justify-between text-xs text-dc-fgMuted">
            <span>Workspace Kelompok</span>
            <Users class="h-4 w-4 text-dc-fgLight" />
          </div>
          <div class="text-xl sm:text-2xl font-bold text-white">{{ summary.kpi.workspaces_count }} Kelompok</div>
          <p class="text-[11px] text-dc-fgMuted truncate">
            Rata-rata kontribusi Anda {{ String(summary.kpi.avg_contribution_pct).replace('.', ',') }}%
          </p>
        </div>

        <div class="dc-card rounded-2xl p-4 sm:p-5 space-y-2">
          <div class="flex items-center justify-between text-xs text-dc-fgMuted">
            <span>Catatan &amp; Materi</span>
            <FileText class="h-4 w-4 text-dc-fgLight" />
          </div>
          <div class="text-xl sm:text-2xl font-bold text-white">{{ summary.kpi.notes_and_materials_count }} Item</div>
          <p class="text-[11px] text-dc-fgMuted truncate">
            {{ summary.kpi.notes_count }} catatan · {{ summary.kpi.materials_count }} berkas &amp; tautan
          </p>
        </div>
      </div>

      <!-- Main 2-Column Workspace Grid -->
      <div class="grid gap-6 lg:grid-cols-12 items-start">
        <!-- Left 8 cols: Today Schedules + Upcoming Deadlines -->
        <div class="min-w-0 lg:col-span-8 space-y-6">
          <!-- Jadwal Hari Ini -->
          <section class="dc-card rounded-2xl p-5 space-y-4">
            <div class="flex items-center justify-between gap-3">
              <h2 class="text-sm sm:text-base font-bold text-white">Jadwal Hari Ini</h2>
              <NuxtLink to="/schedules" class="text-xs font-semibold text-dc-cyan hover:underline">
                Lihat Kalender
              </NuxtLink>
            </div>

            <div v-if="summary.today_schedules.length === 0" class="dc-subcard rounded-xl p-5 text-center text-xs text-dc-fgMuted">
              Tidak ada jadwal perkuliahan hari ini.
            </div>

            <div v-else class="space-y-3">
              <div
                v-for="sched in summary.today_schedules"
                :key="sched.id"
                :class="[
                  'dc-subcard rounded-xl p-4 flex flex-col md:flex-row md:items-center justify-between gap-3 cursor-pointer hover:border-dc-primary/55 transition',
                  DELIVERY_MODE_META[normalizeDeliveryMode(sched.delivery_mode)].accentClass,
                ]"
                @click="openScheduleDetail(sched.id)"
              >
                <div class="min-w-0 space-y-1.5">
                  <div class="flex flex-wrap items-center gap-2">
                    <span class="font-mono text-xs font-semibold text-white">
                      {{ formatTimeRange(sched.start_time, sched.end_time) }}
                    </span>
                    <span
                      v-if="sched.time_slot_label"
                      class="rounded bg-dc-primary/15 border border-dc-primary/35 px-1.5 py-0.5 font-mono text-[10px] font-semibold text-dc-primary"
                    >
                      Sesi {{ sched.time_slot_label }}
                    </span>
                    <CommonDeliveryModeBadge :mode="sched.delivery_mode" size="xs" compact />
                  </div>
                  <div class="text-xs sm:text-sm font-bold text-white leading-snug">
                    {{ sched.classroom?.name || sched.title }}
                  </div>
                  <div class="text-xs text-dc-fgMuted break-words md:truncate">
                    {{ sched.title }}
                    <template v-if="sched.location && !isHttpUrl(sched.location)"> · {{ sched.location }}</template>
                    <template v-if="sched.classroom?.lecturer_name"> · {{ sched.classroom.lecturer_name }}</template>
                  </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0" @click.stop>
                  <a
                    v-if="sched.delivery_mode === 'online' && isHttpUrl(sched.location)"
                    :href="sched.location || '#'"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-dc-cyan/45 bg-dc-cyan/15 px-2.5 py-1.5 text-[11px] font-semibold text-dc-cyan hover:bg-dc-cyan/25 transition"
                  >
                    <ExternalLink class="h-3 w-3" />
                    Buka Meeting
                  </a>
                  <CommonFileChip
                    v-for="att in sched.attachments || []"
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
          </section>

          <!-- Tenggat Tugas Terdekat -->
          <section class="dc-card rounded-2xl p-5 space-y-4">
            <div class="flex items-center justify-between gap-3">
              <h2 class="text-sm sm:text-base font-bold text-white">Tenggat Tugas Terdekat</h2>
              <NuxtLink to="/assignments" class="text-xs font-semibold text-dc-cyan hover:underline">
                Lihat Semua
              </NuxtLink>
            </div>

            <div v-if="summary.upcoming_deadlines.length === 0" class="dc-subcard rounded-xl p-5 text-center text-xs text-dc-fgMuted">
              Semua tugas sudah selesai! Belum ada tenggat aktif.
            </div>

            <div v-else class="space-y-3">
              <div
                v-for="item in summary.upcoming_deadlines"
                :key="`${item.item_type}-${item.id}`"
                class="dc-subcard rounded-xl p-3.5 sm:p-4 flex items-center justify-between gap-3"
              >
                <div class="flex items-start gap-3 min-w-0">
                  <button
                    type="button"
                    class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-md border border-dc-border bg-dc-canvas hover:border-dc-mint transition"
                    title="Tandai selesai"
                    :disabled="completingKey === `${item.item_type}-${item.id}`"
                    @click="quickComplete(item)"
                  >
                    <Loader2
                      v-if="completingKey === `${item.item_type}-${item.id}`"
                      class="h-3 w-3 animate-spin text-dc-mint"
                    />
                  </button>
                  <div class="min-w-0">
                    <div class="text-xs sm:text-sm font-bold text-white truncate">{{ item.title }}</div>
                    <div class="text-[11px] text-dc-fgMuted mt-0.5 truncate">
                      {{ item.workspace_name ? `${item.workspace_name} · ` : '' }}{{ item.class_name }} ·
                      {{ formatDueReadable(item.due_date) }}
                    </div>
                  </div>
                </div>

                <CommonStatusBadge :variant="badgeVariant(item.due_date)">
                  {{ formatDueBadge(item.due_date).text }}
                </CommonStatusBadge>
              </div>
            </div>
          </section>
        </div>

        <!-- Right 4 cols: Progres Kelompok + Materi Kuliah Terbaru -->
        <div class="min-w-0 lg:col-span-4 space-y-6">
          <!-- Progres Kelompok -->
          <section class="dc-card rounded-2xl p-5 space-y-4">
            <div class="flex items-center justify-between gap-2">
              <h2 class="text-sm sm:text-base font-bold text-white">Progres Kelompok</h2>
              <NuxtLink to="/workspaces" class="text-xs font-semibold text-dc-cyan hover:underline">
                Semua
              </NuxtLink>
            </div>

            <div v-if="summary.workspace_progress.length === 0" class="dc-subcard rounded-xl p-4 text-center text-xs text-dc-fgMuted">
              Anda belum bergabung dalam workspace kelompok.
            </div>

            <div v-else class="space-y-4">
              <div
                v-for="ws in summary.workspace_progress"
                :key="ws.id"
                class="dc-subcard rounded-xl p-3.5 space-y-2.5"
              >
                <div>
                  <div class="text-xs font-bold text-white truncate">{{ ws.name }}</div>
                  <div class="text-[11px] text-dc-fgMuted truncate">{{ ws.class_name }}</div>
                </div>

                <div class="space-y-1">
                  <div class="flex items-center justify-between text-[11px]">
                    <span class="text-dc-fgMuted">Progres Tim</span>
                    <span class="font-mono font-bold text-dc-mint">{{ ws.progress_pct }}%</span>
                  </div>
                  <div class="h-1.5 w-full rounded-full bg-dc-canvas overflow-hidden">
                    <div class="h-full rounded-full bg-dc-mint transition-all" :style="{ width: `${ws.progress_pct}%` }" />
                  </div>
                </div>

                <div class="flex items-center justify-between text-[11px]">
                  <span class="text-dc-fgMuted">Kontribusi Anda</span>
                  <span class="font-mono font-semibold text-white">{{ ws.my_contribution_pct }}%</span>
                </div>

                <NuxtLink :to="`/workspaces/${ws.id}`" class="dc-btn-secondary w-full py-2 text-xs">
                  Buka Papan Kanban
                </NuxtLink>
              </div>
            </div>
          </section>

          <!-- Materi Kuliah Terbaru -->
          <section class="dc-card rounded-2xl p-5 space-y-4">
            <div class="flex items-center justify-between gap-2">
              <h2 class="text-sm sm:text-base font-bold text-white">Materi Kuliah Terbaru</h2>
              <NuxtLink to="/classrooms" class="text-xs font-semibold text-dc-cyan hover:underline">
                Ke Kelas
              </NuxtLink>
            </div>

            <div v-if="summary.recent_materials.length === 0" class="dc-subcard rounded-xl p-4 text-center text-xs text-dc-fgMuted">
              Belum ada materi kuliah yang diunggah.
            </div>

            <div v-else class="space-y-2.5">
              <div
                v-for="mat in summary.recent_materials"
                :key="mat.id"
                class="flex flex-col gap-1"
              >
                <CommonFileChip
                  :format="mat.file_format"
                  :title="mat.title"
                  :file-name="mat.file_name"
                  :file-size-bytes="mat.file_size_bytes"
                  :external-url="mat.external_url"
                  :download-path="mat.material_type !== 'link' ? `/materials/${mat.id}/download` : null"
                />
                <span class="text-[10px] text-dc-fgLight pl-1 truncate">
                  {{ mat.classroom?.name }}
                </span>
              </div>
            </div>
          </section>
        </div>
      </div>
    </template>

    <SchedulesScheduleDetailModal
      v-model="scheduleModalOpen"
      :schedule-id="activeScheduleId"
      :owner-class-ids="dashboardOwnerClassIds"
      @changed="fetchSummary"
    />
  </div>
</template>

<script setup lang="ts">
import { AlertTriangle, BookOpen, Calendar, Clock, ExternalLink, FileText, Loader2, Plus, RefreshCw, Users } from 'lucide-vue-next'
import { extractApiError } from '~/composables/useApi'
import { DELIVERY_MODE_META, isHttpUrl, normalizeDeliveryMode } from '~/composables/useScheduleSlots'
import type { DashboardSummary } from '~/types/academate'

definePageMeta({
  middleware: 'auth',
})

const auth = useAuthStore()
const shell = useAppShellStore()
const { apiFetch } = useApi()
const { formatFullDate, formatTime, formatTimeRange, formatDueBadge, formatDueReadable, getGreeting } = useDateTime()
const toast = useToast()

const summary = ref<DashboardSummary | null>(null)
const loading = ref(false)
const loadError = ref<{ title: string; message: string } | null>(null)
const completingKey = ref<string | null>(null)
const scheduleModalOpen = ref(false)
const activeScheduleId = ref<number | null>(null)

const dashboardOwnerClassIds = computed(() => {
  const uid = auth.user?.id
  if (!uid || !summary.value) return []
  return summary.value.today_schedules
    .filter((s) => s.classroom?.owner_id === uid)
    .map((s) => s.class_id)
})

function openScheduleDetail(id: number) {
  activeScheduleId.value = id
  scheduleModalOpen.value = true
}

const scheduleSummaryHint = computed(() => {
  const list = summary.value?.today_schedules || []
  if (list.length === 0) return 'Belum ada sesi terjadwal'
  return list
    .slice(0, 2)
    .map((s) => `${formatTime(s.start_time)} ${s.classroom?.class_code || s.title}`)
    .join(' · ')
})

function badgeVariant(dueIso: string | null): 'danger' | 'amber' | 'neutral' {
  const b = formatDueBadge(dueIso)
  if (b.urgent) return 'danger'
  if (b.warn) return 'amber'
  return 'neutral'
}

async function fetchSummary() {
  loading.value = true
  loadError.value = null
  try {
    const res = await apiFetch<{ data: DashboardSummary }>('/dashboard/summary')
    summary.value = res.data
    shell.applyDashboardSummary(res.data)
  } catch (err: unknown) {
    const parsed = extractApiError(err, 'Gagal memuat ringkasan beranda.')
    loadError.value = { title: parsed.title, message: parsed.message }
    toast.error(parsed.message)
  } finally {
    loading.value = false
  }
}

async function quickComplete(item: DashboardSummary['upcoming_deadlines'][number]) {
  const key = `${item.item_type}-${item.id}`
  completingKey.value = key
  try {
    if (item.item_type === 'Task') {
      await apiFetch(`/assignments/${item.id}/progress`, {
        method: 'PATCH',
        body: { status: 'done' },
      })
    } else {
      await apiFetch(`/workspace-tasks/${item.id}/status`, {
        method: 'PATCH',
        body: { status: 'Done' },
      })
    }
    toast.success(`"${item.title}" ditandai selesai.`)
    await fetchSummary()
  } catch (err: unknown) {
    toast.error(extractApiError(err, 'Gagal memperbarui status tugas.').message)
  } finally {
    completingKey.value = null
  }
}

onMounted(fetchSummary)
watch(() => shell.refreshTick, fetchSummary)
</script>
