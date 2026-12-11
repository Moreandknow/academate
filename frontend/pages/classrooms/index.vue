<template>
  <div class="space-y-6">
    <!-- Header (3.1) -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
      <div>
        <h1 class="text-2xl font-bold text-white">Ruang Kelas</h1>
        <p class="text-xs text-dc-fgMuted mt-1">Daftar mata kuliah aktif dan arsip semester Anda</p>
      </div>
      <div class="flex flex-wrap items-center gap-2.5">
        <button type="button" class="dc-btn-secondary text-xs" @click="shell.openClassJoinModal()">
          <Lock class="h-4 w-4 text-dc-fgMuted" />
          Gabung Kelas
        </button>
        <button type="button" class="dc-btn-primary text-xs" @click="shell.openClassCreateModal()">
          <Plus class="h-4 w-4" />
          Buat Kelas Baru
        </button>
      </div>
    </div>

    <!-- Filter Tabs & Search -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
      <div class="dc-tab-track overflow-x-auto max-w-full">
        <button
          v-for="tab in tabs"
          :key="tab.key"
          type="button"
          :class="['dc-tab-item', activeFilter === tab.key ? 'dc-tab-item-active' : '']"
          @click="selectFilter(tab.key)"
        >
          {{ tab.label }}
        </button>
      </div>

      <div class="relative w-full md:w-72">
        <Search class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-dc-fgLight" />
        <input
          v-model="search"
          type="text"
          placeholder="Cari nama kelas, dosen, kode..."
          class="dc-input pl-9 py-2 text-xs"
        />
      </div>
    </div>

    <!-- Loading -->
    <div v-if="loading" class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
      <div v-for="i in 3" :key="i" class="dc-card rounded-2xl h-48 animate-pulse bg-dc-surface2/50" />
    </div>

    <!-- Empty State -->
    <CommonEmptyState
      v-else-if="classrooms.length === 0"
      title="Belum ada ruang kelas di tab ini"
      description="Gabung ke kelas memakai kode undangan dari dosen/ketua kelas, atau buat ruang kelas baru."
    >
      <template #action>
        <div class="flex gap-2 mt-2">
          <button type="button" class="dc-btn-secondary text-xs" @click="shell.openClassJoinModal()">
            Gabung Kelas
          </button>
          <button type="button" class="dc-btn-primary text-xs" @click="shell.openClassCreateModal()">
            Buat Kelas Baru
          </button>
        </div>
      </template>
    </CommonEmptyState>

    <!-- Grid -->
    <div v-else class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
      <article
        v-for="cls in classrooms"
        :key="cls.id"
        class="dc-card rounded-2xl p-5 flex flex-col justify-between gap-4 hover:border-dc-primary/50 transition"
      >
        <div class="space-y-3">
          <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-1.5">
              <CommonStatusBadge :variant="cls.my_role === 'owner' ? 'mint' : 'neutral'">
                {{ cls.my_role === 'owner' ? 'Ketua Kelas' : 'Anggota' }}
              </CommonStatusBadge>
              <CommonStatusBadge v-if="cls.class_type === 'praktikum'" variant="cyan">
                Praktikum
              </CommonStatusBadge>
            </div>

            <div class="flex items-center gap-1.5">
              <button
                type="button"
                class="inline-flex items-center gap-1.5 rounded-lg bg-dc-canvas border border-dc-border px-2.5 py-1 font-mono text-[11px] font-semibold text-dc-body hover:border-dc-primary"
                title="Salin kode kelas"
                @click="copyCode(cls.class_code)"
              >
                <Copy class="h-3 w-3 text-dc-fgMuted" />
                {{ cls.class_code }}
              </button>
              <button
                type="button"
                class="flex h-7 w-7 items-center justify-center rounded-lg bg-dc-surface2 border border-dc-border text-dc-fgMuted hover:text-white"
                :title="cls.is_archived ? 'Kembalikan dari arsip' : 'Arsipkan kelas'"
                @click="toggleArchive(cls)"
              >
                <ArchiveRestore v-if="cls.is_archived" class="h-3.5 w-3.5" />
                <Archive v-else class="h-3.5 w-3.5" />
              </button>
            </div>
          </div>

          <div>
            <h3 class="text-base font-bold text-white leading-snug">{{ cls.name }}</h3>
            <p class="text-xs text-dc-fgMuted mt-1">
              {{ cls.lecturer_name || (cls.class_type === 'praktikum' ? 'Kelas Praktikum' : 'Mata Kuliah') }}
              <template v-if="cls.schedule_summary"> · {{ cls.schedule_summary }}</template>
            </p>
          </div>
        </div>

        <div class="space-y-3 pt-2 border-t border-dc-border">
          <div class="flex items-center gap-3 text-[11px] text-dc-body font-medium">
            <span>{{ cls.tasks_count ?? 0 }} Tugas</span>
            <span class="text-dc-fgLight">·</span>
            <span>{{ cls.materials_count ?? 0 }} Materi</span>
            <span class="text-dc-fgLight">·</span>
            <span>{{ cls.members_count ?? 0 }} Anggota</span>
          </div>

          <NuxtLink :to="`/classrooms/${cls.id}`" class="dc-btn-primary w-full py-2.5 text-xs">
            Masuk Kelas
          </NuxtLink>
        </div>
      </article>
    </div>
  </div>
</template>

<script setup lang="ts">
import { Archive, ArchiveRestore, Copy, Lock, Plus, Search } from 'lucide-vue-next'
import { extractApiError } from '~/composables/useApi'
import type { Classroom } from '~/types/academate'

definePageMeta({
  middleware: 'auth',
})

const shell = useAppShellStore()
const { apiFetch } = useApi()
const toast = useToast()

const classrooms = ref<Classroom[]>([])
const counts = ref({ all: 0, owner: 0, member: 0, archived: 0 })
const activeFilter = ref<'all' | 'owner' | 'member' | 'archived'>('all')
const search = ref('')
const loading = ref(false)

const tabs = computed(() => [
  { key: 'all' as const, label: `Semua Kelas (${counts.value.all})` },
  { key: 'owner' as const, label: `Ketua Kelas (${counts.value.owner})` },
  { key: 'member' as const, label: `Anggota (${counts.value.member})` },
  { key: 'archived' as const, label: 'Arsip' },
])

let searchTimer: ReturnType<typeof setTimeout> | null = null

async function fetchClassrooms() {
  loading.value = true
  try {
    const res = await apiFetch<{ data: Classroom[]; counts: typeof counts.value }>('/classrooms', {
      query: {
        filter: activeFilter.value,
        ...(search.value.trim() ? { search: search.value.trim() } : {}),
      },
    })
    classrooms.value = res.data
    counts.value = res.counts
  } catch (err: unknown) {
    toast.error(extractApiError(err, 'Gagal memuat daftar ruang kelas.').message)
  } finally {
    loading.value = false
  }
}

function selectFilter(key: typeof activeFilter.value) {
  activeFilter.value = key
  fetchClassrooms()
}

watch(search, () => {
  if (searchTimer) clearTimeout(searchTimer)
  searchTimer = setTimeout(fetchClassrooms, 280)
})

watch(() => shell.refreshTick, fetchClassrooms)

async function copyCode(code: string) {
  try {
    await navigator.clipboard.writeText(code)
    toast.success(`Kode kelas ${code} disalin.`)
  } catch {
    toast.info(`Kode kelas: ${code}`)
  }
}

async function toggleArchive(cls: Classroom) {
  try {
    const res = await apiFetch<{ message: string }>(`/classrooms/${cls.id}/archive`, {
      method: 'PATCH',
      body: { is_archived: !cls.is_archived },
    })
    toast.success(res.message)
    await fetchClassrooms()
    shell.refreshCounts()
  } catch (err: unknown) {
    toast.error(extractApiError(err, 'Gagal mengubah status arsip.').message)
  }
}

onMounted(fetchClassrooms)
</script>
