<template>
  <form class="space-y-4" @submit.prevent="submitJoin">
    <CommonErrorAlert :message="errorMsg" @dismiss="errorMsg = ''" />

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
          {{ lookupResult.lecturer_name || (lookupResult.class_type === 'praktikum' ? 'Kelas Praktikum' : 'Mata Kuliah') }} · {{ lookupResult.members_count }} anggota
        </div>
      </div>
      <CommonStatusBadge :variant="lookupResult.already_joined ? 'amber' : 'mint'">
        {{ lookupResult.already_joined ? 'Sudah Tergabung' : 'Ditemukan' }}
      </CommonStatusBadge>
    </div>

    <div class="flex justify-end gap-2.5 pt-1">
      <button type="button" class="dc-btn-secondary" @click="$emit('cancel')">Batal</button>
      <button type="submit" class="dc-btn-primary" :disabled="submitting || !joinCode">
        <Loader2 v-if="submitting" class="h-4 w-4 animate-spin" />
        <span>Gabung Kelas</span>
      </button>
    </div>
  </form>
</template>

<script setup lang="ts">
import { Loader2, Lock } from 'lucide-vue-next'
import { extractApiError } from '~/composables/useApi'
import type { Classroom } from '~/types/academate'

const emit = defineEmits<{
  cancel: []
  joined: []
}>()

const shell = useAppShellStore()
const { apiFetch } = useApi()
const toast = useToast()

const joinCode = ref('')
const lookingUp = ref(false)
const submitting = ref(false)
const errorMsg = ref('')
const lookupResult = ref<{
  id: number
  name: string
  class_type?: 'kuliah' | 'praktikum'
  lecturer_name: string | null
  semester: string
  class_code: string
  members_count: number
  already_joined: boolean
} | null>(null)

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
    shell.triggerRefresh()
    emit('joined')
  } catch (err: unknown) {
    errorMsg.value = extractApiError(err, 'Gagal bergabung ke kelas.').message
  } finally {
    submitting.value = false
  }
}
</script>
