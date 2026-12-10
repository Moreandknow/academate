<template>
  <CommonBaseModal v-model="shell.logoutModalOpen" title="Keluar dari Akun?" size="sm">
    <div class="space-y-5">
      <p class="text-xs text-dc-fgMuted leading-relaxed">
        Anda perlu masuk kembali untuk mengakses ruang kelas, papan Kanban, dan catatan di perangkat ini.
      </p>

      <div class="grid grid-cols-2 gap-3">
        <button type="button" class="dc-btn-secondary w-full" @click="shell.logoutModalOpen = false">
          Batal
        </button>
        <button type="button" class="dc-btn-danger w-full" :disabled="loading" @click="confirmLogout">
          <Loader2 v-if="loading" class="h-4 w-4 animate-spin" />
          <span>Keluar</span>
        </button>
      </div>
    </div>
  </CommonBaseModal>
</template>

<script setup lang="ts">
import { Loader2 } from 'lucide-vue-next'

const shell = useAppShellStore()
const auth = useAuthStore()
const toast = useToast()
const loading = ref(false)

async function confirmLogout() {
  loading.value = true
  try {
    await auth.logout()
    shell.logoutModalOpen = false
    toast.info('Anda telah keluar dari akun.')
    await navigateTo('/login')
  } finally {
    loading.value = false
  }
}
</script>
