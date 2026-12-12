<template>
  <div class="relative min-h-screen overflow-hidden">
    <!-- Decorative Aurora Orbs -->
    <div class="dc-orb w-[420px] h-[420px] -top-36 -right-24 opacity-40" />
    <div class="dc-orb w-[340px] h-[340px] top-[340px] -left-32 opacity-30" />

    <!-- Sticky Glass Navbar -->
    <header class="sticky top-0 z-40 border-b border-white/10 bg-dc-bg/80 backdrop-blur-xl">
      <div class="mx-auto flex max-w-6xl items-center justify-between px-4 sm:px-6 h-16">
        <NuxtLink to="/" class="flex items-center gap-2.5">
          <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-white p-1.5 shadow-sm">
            <img src="/images/academate-logo-mark.png" alt="Academate" class="h-full w-full object-contain" />
          </div>
          <span class="text-base font-bold tracking-tight text-white">Academate</span>
        </NuxtLink>

        <nav class="hidden md:flex items-center gap-7 text-xs font-semibold text-dc-fgMuted">
          <a href="#beranda" class="hover:text-white transition">Beranda</a>
          <a href="#fitur" class="hover:text-white transition">Fitur</a>
          <a href="#cara-kerja" class="hover:text-white transition">Cara Kerja</a>
          <a href="#faq" class="hover:text-white transition">FAQ</a>
        </nav>

        <div class="hidden md:flex items-center gap-3">
          <NuxtLink to="/login" class="dc-btn-secondary px-4 py-2 text-xs">
            Masuk
          </NuxtLink>
          <NuxtLink to="/register" class="dc-btn-aurora px-4 py-2 text-xs">
            Daftar Gratis
          </NuxtLink>
        </div>

        <button
          type="button"
          class="md:hidden flex h-9 w-9 items-center justify-center rounded-xl bg-dc-surface2 border border-dc-border text-white"
          aria-label="Buka menu"
          @click="mobileMenuOpen = !mobileMenuOpen"
        >
          <Menu v-if="!mobileMenuOpen" class="h-5 w-5" />
          <X v-else class="h-5 w-5" />
        </button>
      </div>

      <!-- Mobile Dropdown Menu (M0.2) -->
      <div
        v-if="mobileMenuOpen"
        class="md:hidden border-t border-white/10 bg-dc-surface/95 backdrop-blur-xl px-4 py-4 space-y-2"
      >
        <a
          v-for="item in navLinks"
          :key="item.href"
          :href="item.href"
          class="block rounded-xl px-3 py-2 text-sm font-medium text-dc-body hover:bg-dc-surface2 hover:text-white"
          @click="mobileMenuOpen = false"
        >
          {{ item.label }}
        </a>
        <div class="grid grid-cols-2 gap-2.5 pt-2">
          <NuxtLink to="/login" class="dc-btn-secondary text-xs w-full" @click="mobileMenuOpen = false">
            Masuk
          </NuxtLink>
          <NuxtLink to="/register" class="dc-btn-aurora text-xs w-full" @click="mobileMenuOpen = false">
            Daftar Gratis
          </NuxtLink>
        </div>
      </div>
    </header>

    <!-- Hero Section -->
    <section id="beranda" class="relative z-10 mx-auto max-w-6xl px-4 sm:px-6 pt-12 pb-20 md:pt-16 md:pb-24">
      <div class="grid gap-10 lg:grid-cols-12 lg:items-center">
        <div class="min-w-0 lg:col-span-6 space-y-6">
          <div class="inline-flex items-center gap-2 rounded-full bg-dc-surface border border-white/15 px-3.5 py-1.5 text-[11px] font-semibold text-dc-body">
            <span class="h-2 w-2 rounded-full bg-dc-mint shadow-[0_0_8px_#00FFAA]" />
            Platform Manajemen Akademik &amp; Kolaborasi Mahasiswa
          </div>

          <h1 class="text-3xl sm:text-4xl lg:text-[42px] font-extrabold leading-[1.14] tracking-tight text-white">
            Kelola Kuliah, Tugas Kelompok &amp; Kontribusi Tanpa Drama.
          </h1>

          <p class="text-sm sm:text-base text-dc-fgMuted leading-relaxed max-w-xl">
            Pusatkan jadwal perkuliahan, tenggat tugas, bank catatan digital, pengingat otomatis via Telegram Bot,
            serta pelacak persentase kontribusi anggota kelompok secara terukur.
          </p>

          <div class="flex flex-wrap items-center gap-3 pt-1">
            <NuxtLink to="/register" class="dc-btn-aurora px-6 py-3 text-sm">
              Mulai Gratis Sekarang
              <ArrowRight class="h-4 w-4" />
            </NuxtLink>
            <a href="#fitur" class="dc-btn-secondary px-5 py-3 text-sm">
              Eksplorasi Workspace
            </a>
          </div>
        </div>

        <!-- Interactive Visual Preview Card -->
        <div class="min-w-0 lg:col-span-6 relative">
          <div class="dc-orb w-44 h-44 -top-6 -right-4 opacity-50" />
          <div class="dc-orb w-32 h-32 -bottom-6 -left-6 opacity-50" />

          <div class="relative dc-glass rounded-3xl p-5 sm:p-6 space-y-4">
            <div class="flex items-center justify-between gap-2 rounded-xl bg-dc-canvas/90 border border-dc-border px-3.5 py-2.5">
              <div class="flex items-center gap-2">
                <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-dc-primary/20 text-dc-primary">
                  <Layers class="h-3.5 w-3.5" />
                </span>
                <span class="text-xs font-bold text-white">Manajemen Pemasaran · Kelompok 3</span>
              </div>
              <span class="rounded-md bg-dc-surfaceMuted px-2 py-0.5 font-mono text-[10px] font-semibold text-dc-cyan">
                MP-3B · WIB
              </span>
            </div>

            <div class="rounded-2xl bg-dc-surface2/80 border border-dc-border p-4 space-y-3">
              <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                  <span class="flex h-5 w-5 items-center justify-center rounded-full bg-dc-mint/20 text-dc-mint">
                    <BarChart3 class="h-3 w-3" />
                  </span>
                  <span class="text-xs font-bold text-white">Kontribusi Anggota (Tugas Selesai)</span>
                </div>
                <span class="font-mono text-[11px] font-bold text-dc-mint">20 Poin Selesai</span>
              </div>

              <div v-for="row in heroPreviewRows" :key="row.name" class="space-y-1">
                <div class="flex items-center justify-between text-[11px]">
                  <span class="text-dc-body font-medium">{{ row.name }}</span>
                  <span class="font-mono font-bold" :class="row.textColor">{{ row.pct }}</span>
                </div>
                <div class="h-1.5 w-full rounded-full bg-dc-canvas overflow-hidden">
                  <div class="h-full rounded-full" :class="row.barColor" :style="{ width: row.width }" />
                </div>
              </div>
            </div>

            <div class="flex items-start gap-3 rounded-xl bg-dc-canvas/90 border border-dc-cyan/30 px-3.5 py-3">
              <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-dc-cyan/20 text-dc-cyan">
                <Send class="h-3.5 w-3.5" />
              </span>
              <p class="text-[11px] text-dc-body leading-relaxed">
                Pengingat Telegram: Tenggat 'Makalah Strategi Pemasaran Produk Lokal' dalam 24 jam (20/10/2026 - 23:59 WIB).
              </p>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Features Section -->
    <section id="fitur" class="relative z-10 mx-auto max-w-6xl px-4 sm:px-6 py-16 border-t border-white/10">
      <div class="grid gap-10 lg:grid-cols-12">
        <div class="min-w-0 lg:col-span-4 space-y-3">
          <h2 class="text-2xl sm:text-3xl font-bold text-white leading-tight">
            Ekosistem terpadu untuk mahasiswa
          </h2>
          <p class="text-xs sm:text-sm text-dc-fgMuted leading-relaxed">
            Dirancang khusus untuk mempermudah koordinasi tugas kelompok, transparansi kontribusi, pengingat jadwal otomatis,
            dan manajemen catatan dalam satu platform.
          </p>
        </div>

        <div class="min-w-0 lg:col-span-8 grid gap-4 sm:grid-cols-2">
          <div
            v-for="feat in features"
            :key="feat.title"
            :class="[
              'dc-glass rounded-2xl p-5 space-y-2.5 transition hover:border-dc-primary/50',
              feat.wide ? 'sm:col-span-2' : '',
            ]"
          >
            <div class="flex items-center gap-3">
              <div :class="['flex h-9 w-9 shrink-0 items-center justify-center rounded-xl', feat.iconBg]">
                <component :is="feat.icon" class="h-4 w-4" />
              </div>
              <h3 class="text-sm font-bold text-white flex items-center gap-1.5">
                {{ feat.title }}
                <ArrowUpRight class="h-3.5 w-3.5 text-dc-mint" />
              </h3>
            </div>
            <p class="text-xs text-dc-fgMuted leading-relaxed">
              {{ feat.description }}
            </p>
          </div>
        </div>
      </div>
    </section>

    <!-- How It Works Section -->
    <section id="cara-kerja" class="relative z-10 mx-auto max-w-6xl px-4 sm:px-6 py-16 border-t border-white/10">
      <div class="mb-8 space-y-2">
        <span class="font-mono text-[11px] font-bold uppercase tracking-widest text-dc-mint">CARA KERJA</span>
        <h2 class="text-2xl sm:text-3xl font-bold text-white">Mulai kelola perkuliahan dalam 4 langkah mudah</h2>
        <p class="text-xs sm:text-sm text-dc-fgMuted">
          Dari daftar akun sampai rekap kontribusi akhir semester, semua alurnya dibuat singkat dan jelas.
        </p>
      </div>

      <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div v-for="step in steps" :key="step.num" class="dc-glass rounded-2xl p-5 space-y-3 relative overflow-hidden">
          <div :class="['flex h-8 w-8 items-center justify-center rounded-full', step.badgeBg]">
            <component :is="step.icon" class="h-4 w-4" />
          </div>
          <div class="font-mono text-2xl font-extrabold text-dc-mint">{{ step.num }}</div>
          <h3 class="text-sm font-bold text-white">{{ step.title }}</h3>
          <p class="text-xs text-dc-fgMuted leading-relaxed">{{ step.description }}</p>
        </div>
      </div>
    </section>

    <!-- FAQ Section -->
    <section id="faq" class="relative z-10 mx-auto max-w-6xl px-4 sm:px-6 py-16 border-t border-white/10">
      <div class="grid gap-10 lg:grid-cols-12">
        <div class="min-w-0 lg:col-span-4 space-y-2">
          <span class="font-mono text-[11px] font-bold uppercase tracking-widest text-dc-mint">FAQ</span>
          <h2 class="text-2xl sm:text-3xl font-bold text-white">Pertanyaan yang sering ditanyakan</h2>
          <p class="text-xs sm:text-sm text-dc-fgMuted leading-relaxed">
            Hal-hal yang biasanya ditanyakan sebelum mulai pakai Academate, dari biaya, cara kerja bot Telegram,
            sampai hitungan kontribusi kelompok.
          </p>
        </div>

        <div class="min-w-0 lg:col-span-8 space-y-3">
          <div
            v-for="(faq, idx) in faqs"
            :key="faq.q"
            class="dc-glass rounded-2xl overflow-hidden transition"
          >
            <button
              type="button"
              class="flex w-full items-center justify-between gap-4 px-5 py-4 text-left"
              @click="openFaq = openFaq === idx ? null : idx"
            >
              <span class="text-xs sm:text-sm font-bold text-white">{{ faq.q }}</span>
              <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-dc-cyan/20 text-dc-cyan">
                <Minus v-if="openFaq === idx" class="h-3.5 w-3.5" />
                <Plus v-else class="h-3.5 w-3.5" />
              </span>
            </button>
            <div v-if="openFaq === idx" class="px-5 pb-4 text-xs text-dc-fgMuted leading-relaxed">
              {{ faq.a }}
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Aurora CTA Banner -->
    <section class="relative z-10 mx-auto max-w-6xl px-4 sm:px-6 pb-16">
      <div class="rounded-3xl bg-gradient-to-r from-[#00FFAA] via-[#4579F5] to-[#9C42F5] p-6 sm:p-10 flex flex-col md:flex-row md:items-center md:justify-between gap-6 shadow-dc-aurora">
        <div class="space-y-2 max-w-xl">
          <h2 class="text-xl sm:text-2xl font-extrabold text-white">
            Siap Bikin Kuliah &amp; Tugas Kelompok Lebih Teratur?
          </h2>
          <p class="text-xs sm:text-sm text-white/90">
            Bergabung bersama mahasiswa lainnya di Academate. Kelola jadwal, catatan, dan kerja kelompok dalam satu platform modern.
          </p>
        </div>
        <NuxtLink
          to="/register"
          class="inline-flex items-center justify-center gap-2 rounded-xl bg-dc-bg px-5 py-3 text-xs sm:text-sm font-bold text-dc-mint hover:bg-dc-deep transition shrink-0"
        >
          Daftar Sekarang
          <ArrowRight class="h-4 w-4" />
        </NuxtLink>
      </div>
    </section>

    <!-- Footer -->
    <footer class="relative z-10 border-t border-white/10 py-6">
      <div class="mx-auto max-w-6xl px-4 sm:px-6 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-dc-fgMuted">
        <span class="font-bold text-white">Academate — Make Your Academic Life Easier!</span>
        <div class="flex flex-wrap items-center justify-center gap-4">
          <NuxtLink to="/privacy" class="hover:text-white transition">Kebijakan Privasi</NuxtLink>
          <NuxtLink to="/terms" class="hover:text-white transition">Ketentuan Layanan</NuxtLink>
          <span>© 2026 Academate • Dibuat oleh Kelompok 6 untuk mahasiswa Indonesia</span>
        </div>
      </div>
    </footer>
  </div>
</template>

<script setup lang="ts">
import {
  ArrowRight,
  ArrowUpRight,
  BarChart3,
  BookOpen,
  Calendar,
  GraduationCap,
  Kanban,
  Layers,
  LayoutGrid,
  Menu,
  Minus,
  Plus,
  Send,
  UserPlus,
  X,
} from 'lucide-vue-next'

definePageMeta({
  layout: 'public',
  middleware: 'guest',
})

const mobileMenuOpen = ref(false)
const openFaq = ref<number | null>(0)

const navLinks = [
  { label: 'Beranda', href: '#beranda' },
  { label: 'Fitur', href: '#fitur' },
  { label: 'Cara Kerja', href: '#cara-kerja' },
  { label: 'FAQ', href: '#faq' },
]

const heroPreviewRows = [
  {
    name: 'Rizky Pratama (Ketua) — 3 Tugas Selesai (Bobot: 9)',
    pct: '45,0%',
    width: '45%',
    barColor: 'bg-dc-mint',
    textColor: 'text-dc-mint',
  },
  {
    name: 'Nadia Putri (Anggota) — 2 Tugas Selesai (Bobot: 7)',
    pct: '35,0%',
    width: '35%',
    barColor: 'bg-dc-mint',
    textColor: 'text-dc-mint',
  },
  {
    name: 'Dimas Aditya (Anggota) — 1 Tugas Selesai (Bobot: 4)',
    pct: '20,0%',
    width: '20%',
    barColor: 'bg-dc-amber',
    textColor: 'text-dc-amber',
  },
]

const features = [
  {
    wide: true,
    title: 'Ringkasan Aktivitas Terpadu',
    description:
      'Dashboard menampilkan jadwal kuliah hari ini, tugas dengan tenggat terdekat, progres kelompok, dan catatan terbaru dalam satu tampilan.',
    icon: LayoutGrid,
    iconBg: 'bg-dc-primary/20 text-dc-primary',
  },
  {
    wide: true,
    title: 'Reminder Real-Time Telegram',
    description:
      'Hubungkan akun Telegram sekali, lalu terima pengingat jadwal kelas dan tenggat tugas langsung di chat.',
    icon: Send,
    iconBg: 'bg-dc-cyan/20 text-dc-cyan',
  },
  {
    wide: false,
    title: 'Kanban & Kontribusi',
    description:
      'Papan tugas kelompok (To Do, In Progress, Done) dengan bobot & persentase kontribusi otomatis.',
    icon: Kanban,
    iconBg: 'bg-dc-mint/20 text-dc-mint',
  },
  {
    wide: false,
    title: 'Kolaborasi Kelas',
    description:
      'Buat kelas baru, bagikan kode undangan ke teman, dan sinkronkan jadwal serta tugas bersama.',
    icon: GraduationCap,
    iconBg: 'bg-dc-violet/20 text-dc-violet',
  },
  {
    wide: false,
    title: 'Kalender Akademik',
    description:
      'Visualisasi jadwal kuliah dan tenggat tugas dalam urutan kronologis & kalender interaktif sesuai zona waktu.',
    icon: Calendar,
    iconBg: 'bg-dc-primary/20 text-dc-primary',
  },
  {
    wide: false,
    title: 'Bank Catatan Digital',
    description:
      'Simpan rangkuman materi, referensi, dan checklist belajar untuk pribadi maupun dibagikan ke kelas.',
    icon: BookOpen,
    iconBg: 'bg-dc-amber/20 text-dc-amber',
  },
]

const steps = [
  {
    num: '01',
    title: 'Daftar & Gabung Kelas',
    description: 'Daftar pakai email kampus, lalu buat kelas atau gabung pakai kode undangan dari teman.',
    icon: UserPlus,
    badgeBg: 'bg-dc-mint/20 text-dc-mint',
  },
  {
    num: '02',
    title: 'Koneksi Bot Telegram',
    description: 'Hubungkan akun Telegram supaya pengingat jadwal & deadline masuk otomatis ke chat.',
    icon: Send,
    badgeBg: 'bg-dc-cyan/20 text-dc-cyan',
  },
  {
    num: '03',
    title: 'Atur Kanban Kelompok',
    description: 'Pecah tugas besar jadi kartu To Do, In Progress, dan Done, lengkap dengan penanggung jawab & bobotnya.',
    icon: Kanban,
    badgeBg: 'bg-dc-violet/20 text-dc-violet',
  },
  {
    num: '04',
    title: 'Evaluasi Kontribusi Adil',
    description: 'Persentase kontribusi tiap anggota dihitung otomatis dari bobot tugas yang selesai, transparan tanpa drama.',
    icon: BarChart3,
    badgeBg: 'bg-dc-amber/20 text-dc-amber',
  },
]

const faqs = [
  {
    q: 'Apakah Academate gratis dipakai mahasiswa?',
    a: 'Gratis. Cukup daftar pakai email, lalu semua modul (jadwal, Kanban, catatan, pengingat Telegram) langsung bisa dipakai tanpa batas jumlah kelas.',
  },
  {
    q: 'Gimana cara menghubungkan akun ke bot Telegram?',
    a: 'Buka menu Pengaturan, buat kode tautan (/link ACA-XXXXXX), lalu kirim perintah tersebut ke @AcademateBot di Telegram.',
  },
  {
    q: 'Gimana persentase kontribusi anggota dihitung?',
    a: 'Setiap kartu tugas kelompok memiliki bobot poin. Persentase kontribusi tiap anggota dihitung dari total bobot tugas berstatus Selesai (Done) yang menjadi tanggung jawabnya dibagi total bobot seluruh tugas Selesai di workspace.',
  },
  {
    q: 'Bisa gabung lebih dari satu kelas sekaligus?',
    a: 'Bisa. Anda dapat membuat maupun bergabung ke banyak ruang kelas sekaligus menggunakan kode undangan masing-masing mata kuliah.',
  },
  {
    q: 'Catatan saya bisa dibagikan ke teman sekelas?',
    a: 'Bisa. Di Editor Catatan Anda dapat memilih visibilitas Pribadi atau Bagikan ke Kelas agar teman satu ruang kelas bisa membaca rangkuman tersebut.',
  },
  {
    q: 'Jadwal dan deadline pakai zona waktu apa?',
    a: 'Academate mendukung WIB (Asia/Jakarta), WITA (Asia/Makassar), dan WIT (Asia/Jayapura) yang bisa diatur saat pendaftaran maupun di menu Pengaturan.',
  },
]
</script>
