<template>
  <div class="min-h-screen bg-dc-bg text-white flex flex-col lg:grid lg:grid-cols-[480px_1fr] xl:grid-cols-[540px_1fr]">
    <!-- Desktop Left Dark Hero Panel (1.1 / 1.2) -->
    <aside class="hidden lg:flex relative overflow-hidden bg-dc-deep border-r border-dc-border flex-col justify-between p-11">
      <div class="dc-orb w-72 h-72 -top-20 -right-16" />
      <div class="dc-orb w-64 h-64 -bottom-20 -left-16" />

      <div class="relative z-10">
        <h1 class="text-2xl xl:text-[26px] font-bold leading-snug text-white">
          {{ headline }}
        </h1>
        <p class="mt-3 text-sm text-dc-fgMuted leading-relaxed">
          {{ subtitle }}
        </p>
      </div>

      <!-- Centered Logo per Hi-Fi R2 -->
      <div class="relative z-10 my-8 flex justify-center">
        <div class="rounded-3xl bg-white px-8 py-4 shadow-[0_14px_40px_rgba(0,0,0,0.45)]">
          <img src="/images/academate-logo-full.png" alt="Academate" class="h-14 w-auto object-contain" />
        </div>
      </div>

      <div class="relative z-10 space-y-6">
        <div class="rounded-2xl bg-dc-surface2/70 border border-white/10 p-4 space-y-3 backdrop-blur-md">
          <div class="flex items-start gap-2.5 text-xs text-dc-body">
            <CheckCircle2 class="h-4 w-4 shrink-0 text-dc-mint mt-0.5" />
            <span>Ruang kelas terpusat untuk jadwal, tugas, dan materi kuliah</span>
          </div>
          <div class="flex items-start gap-2.5 text-xs text-dc-body">
            <CheckCircle2 class="h-4 w-4 shrink-0 text-dc-mint mt-0.5" />
            <span>Papan Kanban kelompok dengan pelacakan kontribusi otomatis</span>
          </div>
          <div class="flex items-start gap-2.5 text-xs text-dc-body">
            <CheckCircle2 class="h-4 w-4 shrink-0 text-dc-mint mt-0.5" />
            <span>Pengingat jadwal dan tenggat langsung ke Telegram</span>
          </div>
        </div>
        <p class="text-xs text-dc-fgLight">© 2026 Academate</p>
      </div>
    </aside>

    <!-- Mobile Top Hero Header (M1.1) -->
    <div class="lg:hidden relative overflow-hidden bg-dc-deep border-b border-dc-border px-5 pt-7 pb-6 text-center">
      <div class="dc-orb w-44 h-44 -top-16 -right-12" />
      <div class="relative z-10 flex flex-col items-center">
        <div class="rounded-2xl bg-white px-5 py-2.5 shadow-dc-card mb-3">
          <img src="/images/academate-logo-full.png" alt="Academate" class="h-9 w-auto object-contain" />
        </div>
        <h1 class="text-lg font-bold text-white">Kelola Perkuliahan Lebih Mudah</h1>
        <p class="text-xs text-dc-fgMuted mt-1 max-w-xs">
          Jadwal kuliah, materi kelas, tugas kelompok, dan pengingat Telegram dalam satu tempat.
        </p>
      </div>
    </div>

    <!-- Right Form Content -->
    <main class="relative flex-1 flex items-center justify-center p-4 sm:p-8 lg:p-10">
      <slot />
    </main>
  </div>
</template>

<script setup lang="ts">
import { CheckCircle2 } from 'lucide-vue-next'

const route = useRoute()

const isRegister = computed(() => route.path.includes('register'))
const headline = computed(() =>
  isRegister.value
    ? 'Mulai Semester Baru dengan Ruang Belajar Terstruktur.'
    : 'Kelola Perkuliahan, Materi, dan Tugas Kelompok Lebih Terarah.'
)
const subtitle = computed(() =>
  isRegister.value
    ? 'Bergabung ke ruang kelas menggunakan kode undangan dan akses seluruh jadwal serta materi kuliah dalam hitungan detik.'
    : 'Satu tempat terpadu untuk mengatur jadwal kuliah, menyimpan materi perkuliahan, dan berkolaborasi bersama teman sekelas.'
)
</script>
