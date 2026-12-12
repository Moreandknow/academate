<template>
  <LegalDocumentShell
    title="Kebijakan Privasi Academate"
    subtitle="Kebijakan ini menjelaskan informasi apa saja yang dikumpulkan Academate, bagaimana kami menggunakannya, serta hak Anda atas data pribadi di platform."
    active-page="privacy"
  >
    <section class="space-y-2.5">
      <h2 class="text-base sm:text-lg font-bold text-white">1. Informasi yang Kami Kumpulkan</h2>
      <p>Saat Anda mendaftar dan menggunakan Academate, kami mengumpulkan data berikut secara langsung dari Anda:</p>
      <ul class="list-disc pl-5 space-y-1.5 text-dc-fgMuted">
        <li>
          <span class="font-semibold text-dc-body">Identitas akun &amp; akademik:</span> nama lengkap, alamat email,
          NIM/NPM, program studi, serta preferensi zona waktu (<code class="font-mono text-white">WIB</code>,
          <code class="font-mono text-white">WITA</code>, atau <code class="font-mono text-white">WIT</code>).
        </li>
        <li>
          <span class="font-semibold text-dc-body">Data autentikasi Google (opsional):</span> apabila Anda memilih
          fitur <em>Masuk atau Daftar dengan Google</em>, kami hanya meminta akses profil dasar Google
          (<code class="font-mono text-white">openid</code>, <code class="font-mono text-white">profile</code>,
          <code class="font-mono text-white">email</code>) untuk memperoleh ID akun Google, nama tampilan, email
          terverifikasi, dan URL foto profil Anda. Academate tidak meminta akses ke Google Drive, Gmail, Kalender,
          atau layanan Google pribadi lainnya.
        </li>
        <li>
          <span class="font-semibold text-dc-body">Data aktivitas perkuliahan:</span> ruang kelas, jadwal kuliah,
          tugas akademik, papan Kanban kelompok, bank catatan beserta checklist, dan lampiran berkas yang Anda unggah.
        </li>
        <li>
          <span class="font-semibold text-dc-body">Integrasi bot Telegram (opsional):</span> apabila Anda menautkan
          akun Telegram di menu Pengaturan, kami menyimpan <code class="font-mono text-white">chat_id</code>, username
          Telegram, serta preferensi pengingat jadwal dan tenggat tugas Anda.
        </li>
        <li>
          <span class="font-semibold text-dc-body">Log keamanan dasar:</span> catatan peristiwa autentikasi (login,
          gagal login, logout, pembaruan kata sandi), alamat IP, dan tipe peramban (<code class="font-mono text-white">user-agent</code>).
        </li>
      </ul>
    </section>

    <section class="space-y-2.5">
      <h2 class="text-base sm:text-lg font-bold text-white">2. Penggunaan Informasi</h2>
      <p>Seluruh data di atas digunakan secara terbatas untuk:</p>
      <ul class="list-disc pl-5 space-y-1.5 text-dc-fgMuted">
        <li>Menyediakan autentikasi yang aman (baik email/kata sandi maupun Google OAuth) serta manajemen profil mahasiswa.</li>
        <li>Menampilkan jadwal, tugas kelas, progres workspace kelompok, dan catatan sesuai ruang kelas yang Anda ikuti.</li>
        <li>Mengirimkan notifikasi dan pengingat jadwal/tenggat tugas melalui Telegram Bot jika Anda mengaktifkannya.</li>
        <li>Mencegah penyalahgunaan akun, mendeteksi kegagalan login, dan menjaga keandalan layanan.</li>
      </ul>
    </section>

    <section class="space-y-2.5">
      <h2 class="text-base sm:text-lg font-bold text-white">3. Penyimpanan, Keamanan, dan Berbagi Data</h2>
      <ul class="list-disc pl-5 space-y-1.5 text-dc-fgMuted">
        <li>Kata sandi disimpan dalam bentuk hash kriptografis dan tidak pernah disimpan atau ditampilkan dalam teks biasa.</li>
        <li>Token sesi API dikelola oleh backend Laravel Sanctum dan disimpan pada penyimpanan peramban sesuai preferensi sesi Anda.</li>
        <li>
          Data nama, NIM, program studi, dan kontribusi tugas Anda hanya terlihat oleh sesama anggota di ruang kelas
          atau workspace kelompok yang Anda ikuti sendiri.
        </li>
        <li>
          Academate <span class="font-semibold text-dc-body">tidak menjual, menyewakan, atau memperdagangkan</span>
          data pribadi Anda kepada pihak ketiga maupun pengiklan mana pun.
        </li>
      </ul>
    </section>

    <section class="space-y-2.5">
      <h2 class="text-base sm:text-lg font-bold text-white">4. Kontrol Pengguna &amp; Penghapusan Data</h2>
      <p class="text-dc-fgMuted">
        Anda dapat memperbarui informasi profil, mengganti atau membuat kata sandi, serta memutuskan tautan bot Telegram
        kapan saja melalui halaman <NuxtLink to="/settings" class="text-dc-cyan hover:underline">Pengaturan</NuxtLink>.
        Jika Anda ingin meminta penghapusan akun beserta data terkait, silakan kirim permintaan melalui email ke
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
  title: 'Kebijakan Privasi — Academate',
  meta: [
    {
      name: 'description',
      content: 'Kebijakan Privasi platform manajemen akademik mahasiswa Academate, termasuk penggunaan autentikasi Google dan bot pengingat Telegram.',
    },
  ],
})
</script>
