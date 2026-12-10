<template>
  <CommonBaseModal
    v-model="open"
    :title="group?.name || 'Ringkasan Kelompok'"
    subtitle="Ringkasan progres publik di dalam kelas (mode baca saja)"
    size="md"
  >
    <div v-if="group" class="space-y-4">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <CommonStatusBadge :variant="group.is_private ? 'violet' : 'neutral'">
          <Lock v-if="group.is_private" class="h-3 w-3" />
          {{ group.is_private ? 'Ruang Kerja Privat' : 'Tim Kelas' }}
        </CommonStatusBadge>
        <span class="font-mono text-xs font-bold text-dc-mint">{{ group.summary.progress_pct }}% Selesai</span>
      </div>

      <p v-if="group.description" class="text-xs text-dc-body leading-relaxed dc-subcard rounded-xl p-3.5">
        {{ group.description }}
      </p>

      <div class="grid gap-3 sm:grid-cols-2 text-xs">
        <div class="dc-subcard rounded-xl p-3">
          <div class="text-dc-fgMuted">Ketua Kelompok</div>
          <div class="font-bold text-white mt-0.5">{{ group.leader?.name || '—' }}</div>
        </div>
        <div class="dc-subcard rounded-xl p-3">
          <div class="text-dc-fgMuted">Anggota &amp; Tenggat</div>
          <div class="font-bold text-white mt-0.5">
            {{ group.members_count }} anggota
            <template v-if="group.due_date"> · {{ formatShortDate(group.due_date) }}</template>
          </div>
        </div>
      </div>

      <div class="space-y-2">
        <div class="text-xs font-bold text-white">Rekap Tugas Kanban</div>
        <div class="grid grid-cols-3 gap-2.5 text-center">
          <div class="dc-subcard rounded-xl p-3">
            <div class="text-[11px] text-dc-fgMuted">Belum</div>
            <div class="text-sm font-bold text-white mt-0.5">{{ group.summary.todo_count }} Tugas</div>
            <div class="font-mono text-[10px] text-dc-fgMuted">{{ group.summary.todo_weight }} Poin</div>
          </div>
          <div class="rounded-xl bg-dc-amber/10 border border-dc-amber/35 p-3">
            <div class="text-[11px] text-dc-amber">Proses</div>
            <div class="text-sm font-bold text-white mt-0.5">{{ group.summary.in_progress_count }} Tugas</div>
            <div class="font-mono text-[10px] text-dc-amber">{{ group.summary.in_progress_weight }} Poin</div>
          </div>
          <div class="rounded-xl bg-dc-mint/10 border border-dc-mint/35 p-3">
            <div class="text-[11px] text-dc-mint">Selesai</div>
            <div class="text-sm font-bold text-white mt-0.5">{{ group.summary.done_count }} Tugas</div>
            <div class="font-mono text-[10px] text-dc-mint">{{ group.summary.done_weight }} Poin</div>
          </div>
        </div>
      </div>

      <div class="rounded-xl bg-dc-canvas border border-dc-border px-3.5 py-2.5 text-[11px] text-dc-fgMuted flex items-center gap-2">
        <Shield class="h-4 w-4 shrink-0 text-dc-violet" />
        <span>Anda bukan anggota kelompok ini. Rincian papan Kanban dan lampiran internal bersifat privat untuk anggota tim.</span>
      </div>

      <div class="flex justify-end">
        <button type="button" class="dc-btn-secondary" @click="open = false">Tutup</button>
      </div>
    </div>
  </CommonBaseModal>
</template>

<script setup lang="ts">
import { Lock, Shield } from 'lucide-vue-next'
import type { ClassroomGroupCard } from '~/types/academate'

const props = defineProps<{
  modelValue: boolean
  group: ClassroomGroupCard | null
}>()

const emit = defineEmits<{
  'update:modelValue': [val: boolean]
}>()

const open = computed({
  get: () => props.modelValue,
  set: (v) => emit('update:modelValue', v),
})

const { formatShortDate } = useDateTime()
</script>
