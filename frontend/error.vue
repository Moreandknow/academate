<template>
  <div class="min-h-screen bg-dc-bg text-white relative overflow-hidden flex items-center justify-center p-4">
    <div class="dc-orb w-80 h-80 -top-24 -right-16 opacity-35" />
    <div class="dc-orb w-72 h-72 -bottom-24 -left-16 opacity-30" />

    <div class="relative z-10 w-full max-w-md dc-glass rounded-2xl p-6 sm:p-8 text-center space-y-5">
      <div class="flex justify-center">
        <div class="rounded-xl bg-white px-4 py-2 shadow-sm">
          <img src="/images/academate-logo-full.png" alt="Academate" class="h-7 w-auto object-contain" />
        </div>
      </div>

      <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-dc-danger/15 border border-dc-danger/40 text-dc-danger">
        <AlertTriangle class="h-7 w-7" />
      </div>

      <div class="space-y-1.5">
        <div class="font-mono text-xs font-bold uppercase tracking-widest text-dc-danger">
          Kode {{ error?.statusCode || 500 }}
        </div>
        <h1 class="text-xl font-bold text-white">{{ friendlyTitle }}</h1>
        <p class="text-xs text-dc-fgMuted leading-relaxed">{{ friendlyDescription }}</p>
      </div>

      <div class="flex flex-col sm:flex-row gap-2.5 pt-2">
        <button type="button" class="dc-btn-secondary flex-1 py-2.5 text-xs" @click="reloadPage">
          <RefreshCw class="h-4 w-4" />
          Muat Ulang
        </button>
        <button type="button" class="dc-btn-primary flex-1 py-2.5 text-xs" @click="goHome">
          <Home class="h-4 w-4" />
          Kembali ke Beranda
        </button>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { AlertTriangle, Home, RefreshCw } from 'lucide-vue-next'
import { extractApiError } from '~/composables/useApi'

const props = defineProps<{
  error: {
    statusCode?: number
    statusMessage?: string
    message?: string
  } | null
}>()

const friendlyTitle = computed(() => {
  if (props.error?.statusCode === 404) return 'Halaman Tidak Ditemukan'
  return 'Terjadi Gangguan Halaman'
})

const friendlyDescription = computed(() => {
  if (props.error?.statusCode === 404) {
    return 'Tautan yang Anda tuju tidak tersedia atau mungkin sudah dipindahkan.'
  }
  return extractApiError(props.error, 'Halaman tidak dapat dimuat saat ini. Silakan coba muat ulang.').message
})

function goHome() {
  clearError({ redirect: '/' })
}

function reloadPage() {
  if (import.meta.client) {
    window.location.reload()
  } else {
    clearError()
  }
}
</script>
