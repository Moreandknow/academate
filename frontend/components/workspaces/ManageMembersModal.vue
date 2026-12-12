<template>
  <CommonBaseModal v-model="open" title="Kelola Anggota" subtitle="Anggota workspace diambil dari kelas yang sama (tanpa batas jumlah)" size="md">
    <div class="space-y-5">
      <!-- Leader Invite Section -->
      <div v-if="isLeader" class="space-y-2.5">
        <label class="block text-xs font-semibold text-dc-body">Undang Teman Sekelas</label>
        <div class="flex gap-2">
          <div class="relative flex-1">
            <Search class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-3.5 w-3.5 text-dc-fgLight" />
            <input
              v-model="inviteQuery"
              type="text"
              placeholder="Cari nama atau NIM teman sekelas..."
              class="dc-input pl-9 py-2 text-xs"
            />
          </div>
        </div>

        <div v-if="loadingCandidates" class="text-xs text-dc-fgMuted py-2">Mencari teman sekelas...</div>
        <div v-else-if="candidates.length > 0" class="max-h-36 overflow-y-auto dc-subcard rounded-xl p-2 space-y-1.5">
          <div
            v-for="cand in candidates"
            :key="cand.id"
            class="flex items-center justify-between gap-2 rounded-lg bg-dc-canvas/70 px-3 py-2"
          >
            <div class="min-w-0">
              <div class="text-xs font-bold text-white truncate">{{ cand.name }}</div>
              <div class="font-mono text-[10px] text-dc-fgMuted truncate">
                {{ cand.nim || '—' }}{{ cand.study_program ? ` · ${cand.study_program}` : '' }}
              </div>
            </div>
            <button
              type="button"
              class="dc-btn-primary py-1 px-2.5 text-[11px] shrink-0"
              :disabled="busyUserId === cand.id"
              @click="inviteMember(cand.id)"
            >
              <Loader2 v-if="busyUserId === cand.id" class="h-3 w-3 animate-spin" />
              <Plus v-else class="h-3 w-3" />
              Undang
            </button>
          </div>
        </div>
        <div v-else class="text-[11px] text-dc-fgMuted">
          {{ inviteQuery.trim() ? 'Tidak ada kandidat yang cocok.' : 'Semua teman di kelas sudah tergabung di workspace ini.' }}
        </div>
      </div>

      <!-- Current Members -->
      <div class="space-y-2.5">
        <div class="text-xs font-bold text-white">Anggota Aktif ({{ members.length }})</div>
        <div class="space-y-2 max-h-72 overflow-y-auto pr-1">
          <div
            v-for="m in members"
            :key="m.user_id"
            class="dc-subcard rounded-xl p-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5"
          >
            <div class="flex items-center gap-2.5 min-w-0">
              <span
                :class="[
                  'flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-[11px] font-bold',
                  m.role === 'leader' ? 'bg-dc-primary text-white' : 'bg-dc-surface text-dc-body border border-dc-border',
                ]"
              >
                {{ getInitials(m.user?.name || '') }}
              </span>
              <div class="min-w-0">
                <div class="text-xs font-bold text-white truncate">
                  {{ m.user?.name }}
                  <span v-if="m.user_id === auth.user?.id" class="text-dc-cyan">(Anda)</span>
                </div>
                <div class="font-mono text-[10px] text-dc-fgMuted truncate">
                  {{ m.user?.nim || '—' }}{{ m.user?.study_program ? ` · ${m.user.study_program}` : '' }}
                </div>
              </div>
            </div>

            <div class="flex flex-wrap items-center gap-1.5 shrink-0">
              <CommonStatusBadge :variant="m.role === 'leader' ? 'mint' : 'neutral'">
                {{ m.role === 'leader' ? 'Ketua Tim' : 'Anggota' }}
              </CommonStatusBadge>

              <button
                v-if="isLeader && m.user_id !== auth.user?.id"
                type="button"
                class="dc-btn-secondary py-1 px-2 text-[11px]"
                :disabled="busyUserId === m.user_id"
                @click="toggleRole(m)"
              >
                {{ m.role === 'leader' ? 'Jadikan Anggota' : 'Jadikan Ketua' }}
              </button>

              <button
                v-if="(isLeader && m.user_id !== auth.user?.id) || m.user_id === auth.user?.id"
                type="button"
                class="dc-btn-danger py-1 px-2 text-[11px]"
                :disabled="busyUserId === m.user_id"
                @click="removeMember(m)"
              >
                {{ m.user_id === auth.user?.id ? 'Keluar' : 'Hapus' }}
              </button>
            </div>
          </div>
        </div>
      </div>

      <div class="flex justify-end pt-1">
        <button type="button" class="dc-btn-secondary text-xs" @click="open = false">Tutup</button>
      </div>
    </div>
  </CommonBaseModal>
</template>

<script setup lang="ts">
import { Loader2, Plus, Search } from 'lucide-vue-next'
import { extractApiError } from '~/composables/useApi'

interface MemberItem {
  user_id: number
  role: 'leader' | 'member'
  joined_at: string | null
  user: {
    id: number
    name: string
    nim?: string
    study_program?: string
    avatar_url?: string | null
  }
}

interface Candidate {
  id: number
  name: string
  nim: string | null
  study_program: string | null
  avatar_url: string | null
}

const props = defineProps<{
  modelValue: boolean
  workspaceId: number
  members: MemberItem[]
  isLeader: boolean
}>()

const emit = defineEmits<{
  'update:modelValue': [val: boolean]
  changed: []
  left: []
}>()

const open = computed({
  get: () => props.modelValue,
  set: (v) => emit('update:modelValue', v),
})

const auth = useAuthStore()
const { apiFetch } = useApi()
const confirm = useConfirm()
const toast = useToast()

const inviteQuery = ref('')
const candidates = ref<Candidate[]>([])
const loadingCandidates = ref(false)
const busyUserId = ref<number | null>(null)

function getInitials(name: string): string {
  return (
    name
      .trim()
      .split(/\s+/)
      .slice(0, 2)
      .map((p) => p[0]?.toUpperCase() || '')
      .join('') || 'U'
  )
}

async function fetchCandidates() {
  if (!props.isLeader) return
  loadingCandidates.value = true
  try {
    const res = await apiFetch<{ data: Candidate[] }>(`/workspaces/${props.workspaceId}/invitable-members`, {
      query: inviteQuery.value.trim() ? { q: inviteQuery.value.trim() } : {},
    })
    candidates.value = res.data
  } catch {
    candidates.value = []
  } finally {
    loadingCandidates.value = false
  }
}

let timer: ReturnType<typeof setTimeout> | null = null
watch(inviteQuery, () => {
  if (!open.value || !props.isLeader) return
  if (timer) clearTimeout(timer)
  timer = setTimeout(fetchCandidates, 280)
})

watch(
  () => props.modelValue,
  (val) => {
    if (val) {
      inviteQuery.value = ''
      fetchCandidates()
    }
  }
)

async function inviteMember(userId: number) {
  busyUserId.value = userId
  try {
    await apiFetch(`/workspaces/${props.workspaceId}/members`, {
      method: 'POST',
      body: { user_id: userId, role: 'member' },
    })
    toast.success('Anggota berhasil ditambahkan ke workspace.')
    emit('changed')
    await fetchCandidates()
  } catch (err: unknown) {
    toast.error(extractApiError(err, 'Gagal mengundang anggota.').message)
  } finally {
    busyUserId.value = null
  }
}

async function toggleRole(m: MemberItem) {
  busyUserId.value = m.user_id
  try {
    const nextRole = m.role === 'leader' ? 'member' : 'leader'
    await apiFetch(`/workspaces/${props.workspaceId}/members/${m.user_id}`, {
      method: 'PATCH',
      body: { role: nextRole },
    })
    toast.success(`Peran ${m.user.name} diperbarui.`)
    emit('changed')
  } catch (err: unknown) {
    toast.error(extractApiError(err, 'Gagal mengubah peran anggota.').message)
  } finally {
    busyUserId.value = null
  }
}

async function removeMember(m: MemberItem) {
  const isSelf = m.user_id === auth.user?.id
  const ok = await confirm.ask({
    title: isSelf ? 'Keluar dari Workspace?' : 'Keluarkan Anggota?',
    message: isSelf
      ? 'Anda akan keluar dari workspace kelompok ini.'
      : `${m.user.name} akan dikeluarkan dan tugasnya akan menjadi belum ditugaskan.`,
    confirmText: isSelf ? 'Keluar' : 'Keluarkan',
    danger: true,
  })
  if (!ok) return
  busyUserId.value = m.user_id
  try {
    await apiFetch(`/workspaces/${props.workspaceId}/members/${m.user_id}`, { method: 'DELETE' })
    toast.success(isSelf ? 'Anda keluar dari workspace.' : `${m.user.name} dikeluarkan dari workspace.`)
    if (isSelf) {
      open.value = false
      emit('left')
    } else {
      emit('changed')
      await fetchCandidates()
    }
  } catch (err: unknown) {
    toast.error(extractApiError(err, 'Gagal memproses anggota.').message)
  } finally {
    busyUserId.value = null
  }
}
</script>
