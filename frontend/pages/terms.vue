<template>
  <LegalDocumentShell
    title="Ketentuan Layanan Academate"
    subtitle="Dengan membuat akun atau menggunakan Academate, Anda menyetujui ketentuan penggunaan platform berikut."
    active-page="terms"
  >
    <section class="space-y-2.5">
      <h2 class="text-base sm:text-lg font-bold text-white">1. Ruang Lingkup Layanan</h2>
      <p class="text-dc-fgMuted">
        Academate menyediakan platform manajemen perkuliahan dan kolaborasi mahasiswa, meliputi pengelolaan ruang kelas,
        jadwal kuliah, tugas individu, papan Kanban kelompok beserta metrik kontribusi, bank catatan digital, serta
        pengingat opsional melalui Telegram Bot.
      </p>
    </section>

    <section class="space-y-2.5">
      <h2 class="text-base sm:text-lg font-bold text-white">2. Akun &amp; Tanggung Jawab Pengguna</h2>
      <ul class="list-disc pl-5 space-y-1.5 text-dc-fgMuted">
        <li>Anda wajib memberikan informasi yang akurat (nama, NIM/NPM, program studi, dan email aktif) saat mendaftar atau melengkapi profil.</li>
        <li>Anda bertanggung jawab menjaga kerahasiaan kata sandi maupun akses akun Google yang ditautkan ke Academate.</li>
        <li>Penggunaan akun untuk menyamar sebagai mahasiswa atau dosen lain tidak diperbolehkan.</li>
      </ul>
    </section>

    <section class="space-y-2.5">
      <h2 class="text-base sm:text-lg font-bold text-white">3. Konten &amp; Etika Kolaborasi</h2>
      <ul class="list-disc pl-5 space-y-1.5 text-dc-fgMuted">
        <li>Materi kuliah, catatan, dan berkas lampiran yang Anda unggah atau bagikan ke ruang kelas tetap menjadi tanggung jawab Anda sebagai pengunggah.</li>
        <li>Dilarang mengunggah konten berbahaya (malware), materi yang melanggar hukum, spam, atau konten yang melanggar hak kekayaan intelektual pihak lain.</li>
        <li>Ketua kelas dan ketua workspace memiliki wewenang mengelola keanggotaan serta konten di dalam ruang kelas atau kelompok yang dikelolanya.</li>
      </ul>
    </section>

    <section class="space-y-2.5">
      <h2 class="text-base sm:text-lg font-bold text-white">4. Ketersediaan Layanan &amp; Pembaruan</h2>
      <p class="text-dc-fgMuted">
        Academate disediakan secara gratis untuk keperluan akademik dan terus dikembangkan secara berkala. Kami berhak
        memperbarui fitur, melakukan pemeliharaan server, atau menyesuaikan ketentuan layanan ini bila diperlukan.
        Penggunaan berkelanjutan setelah pembaruan berarti Anda menyetujui versi terbaru ketentuan ini.
      </p>
    </section>

    <section class="space-y-2.5">
      <h2 class="text-base sm:text-lg font-bold text-white">5. Hubungi Kami</h2>
      <p class="text-dc-fgMuted">
        Pertanyaan, laporan bug, atau permintaan dukungan akun dapat dikirimkan ke
        <a href="mailto:madrgame@gmail.com" class="font-semibold text-dc-cyan hover:underline">madrgame@gmail.com</a>.
      </p>
    </section>
  </LegalDocumentShell>
</template>

<script setup lang="ts">
definePageMeta({
  layout: 'public',
})

useHead({
  title: 'Ketentuan Layanan — Academate',
  meta: [
    {
      name: 'description',
      content: 'Ketentuan Layanan penggunaan platform akademik dan kolaborasi mahasiswa Academate.',
    },
  ],
})
</script>
