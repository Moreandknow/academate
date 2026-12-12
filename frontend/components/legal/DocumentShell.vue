<template>
  <div class="relative min-h-screen overflow-hidden flex flex-col">
    <div class="dc-orb w-[380px] h-[380px] -top-36 -right-24 opacity-35" />
    <div class="dc-orb w-[320px] h-[320px] top-[420px] -left-32 opacity-25" />

    <header class="sticky top-0 z-40 border-b border-white/10 bg-dc-bg/85 backdrop-blur-xl">
      <div class="mx-auto flex max-w-5xl items-center justify-between gap-3 px-4 sm:px-6 h-16">
        <NuxtLink to="/" class="flex items-center gap-2.5">
          <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-white p-1.5 shadow-sm">
            <img src="/images/academate-logo-mark.png" alt="Academate" class="h-full w-full object-contain" />
          </div>
          <span class="text-base font-bold tracking-tight text-white">Academate</span>
        </NuxtLink>

        <nav class="flex items-center gap-2 sm:gap-3 text-xs">
          <NuxtLink
            to="/privacy"
            :class="[
              'rounded-lg px-3 py-1.5 font-semibold transition',
              activePage === 'privacy'
                ? 'bg-dc-primary/20 text-dc-cyan border border-dc-primary/40'
                : 'text-dc-fgMuted hover:text-white',
            ]"
          >
            Kebijakan Privasi
          </NuxtLink>
          <NuxtLink
            to="/terms"
            :class="[
              'rounded-lg px-3 py-1.5 font-semibold transition',
              activePage === 'terms'
                ? 'bg-dc-primary/20 text-dc-cyan border border-dc-primary/40'
                : 'text-dc-fgMuted hover:text-white',
            ]"
          >
            Ketentuan Layanan
          </NuxtLink>
          <NuxtLink to="/" class="hidden sm:inline-flex dc-btn-secondary px-3.5 py-1.5 text-xs">
            <ArrowLeft class="h-3.5 w-3.5" />
            Beranda
          </NuxtLink>
        </nav>
      </div>
    </header>

    <main class="relative z-10 flex-1 mx-auto w-full max-w-4xl px-4 sm:px-6 py-10 sm:py-14">
      <article class="dc-glass rounded-3xl p-6 sm:p-10 space-y-8">
        <div class="space-y-3 border-b border-white/10 pb-6">
          <div class="inline-flex items-center gap-2 rounded-full bg-dc-surface2 border border-dc-border px-3 py-1 font-mono text-[11px] font-semibold text-dc-mint">
            DOKUMEN LEGAL ACADEMATE · DIPERBARUI {{ updatedAt }}
          </div>
          <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-white">
            {{ title }}
          </h1>
          <p class="text-xs sm:text-sm text-dc-fgMuted leading-relaxed">
            {{ subtitle }}
          </p>
        </div>

        <div class="space-y-7 text-xs sm:text-sm text-dc-body leading-relaxed">
          <slot />
        </div>
      </article>
    </main>

    <footer class="relative z-10 border-t border-white/10 py-6">
      <div class="mx-auto max-w-5xl px-4 sm:px-6 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-dc-fgMuted">
        <span>© 2026 Academate — Make Your Academic Life Easier!</span>
        <div class="flex flex-wrap items-center gap-4">
          <NuxtLink to="/" class="hover:text-white transition">Beranda</NuxtLink>
          <NuxtLink to="/privacy" class="hover:text-white transition">Kebijakan Privasi</NuxtLink>
          <NuxtLink to="/terms" class="hover:text-white transition">Ketentuan Layanan</NuxtLink>
          <a href="mailto:madrgame@gmail.com" class="text-dc-cyan hover:underline">madrgame@gmail.com</a>
        </div>
      </div>
    </footer>
  </div>
</template>

<script setup lang="ts">
import { ArrowLeft } from 'lucide-vue-next'

withDefaults(
  defineProps<{
    title: string
    subtitle: string
    activePage: 'privacy' | 'terms'
    updatedAt?: string
  }>(),
  {
    updatedAt: '13 DESEMBER 2026',
  }
)
</script>
