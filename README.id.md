<div align="center">

<p>
  <a href="README.md">English</a> · <strong>Bahasa Indonesia</strong>
</p>

<img src="docs/images/hero-banner-id.svg" alt="Academate — Platform Manajemen Akademik & Kolaborasi Mahasiswa" width="100%" />

<br />

[![Laravel 13](https://img.shields.io/badge/Laravel-13.x-4579F5?style=flat-square&logo=laravel&logoColor=white&labelColor=1A1D23)](https://laravel.com)
[![Nuxt 3](https://img.shields.io/badge/Nuxt-3.21-00FFAA?style=flat-square&logo=nuxt&logoColor=00FFAA&labelColor=1A1D23)](https://nuxt.com)
[![Vue 3](https://img.shields.io/badge/Vue-3.5-4579F5?style=flat-square&logo=vuedotjs&logoColor=white&labelColor=1A1D23)](https://vuejs.org)
[![TypeScript](https://img.shields.io/badge/TypeScript-5.8-00BBFF?style=flat-square&logo=typescript&logoColor=white&labelColor=1A1D23)](https://www.typescriptlang.org)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-DecimalChain_UI-9C42F5?style=flat-square&logo=tailwindcss&logoColor=white&labelColor=1A1D23)](https://tailwindcss.com)
[![MySQL 8.0](https://img.shields.io/badge/MySQL-8.0-F59842?style=flat-square&logo=mysql&logoColor=white&labelColor=1A1D23)](https://www.mysql.com)
[![Telegram Bot](https://img.shields.io/badge/Telegram-Bot_Reminders-00BBFF?style=flat-square&logo=telegram&logoColor=white&labelColor=1A1D23)](https://core.telegram.org/bots/api)

<p>
  <a href="#fitur-utama"><strong>Fitur Utama</strong></a> ·
  <a href="#alur-kanban-berbobot"><strong>Alur Kanban</strong></a> ·
  <a href="#tech-stack"><strong>Tech Stack</strong></a> ·
  <a href="#arsitektur-sistem"><strong>Arsitektur</strong></a> ·
  <a href="#panduan-instalasi"><strong>Panduan Instalasi</strong></a>
</p>

</div>

---

**Academate** adalah platform ruang kerja akademik dan kolaborasi mahasiswa terpadu yang menyatukan manajemen ruang kelas, jadwal perkuliahan semester berulang, pelacak tugas pribadi maupun kelompok, catatan kuliah berbasis Markdown, serta pengingat otomatis melalui Telegram Bot—dilengkapi papan Kanban berbobot poin untuk menghitung persentase kontribusi anggota tim secara transparan.

<p align="center">
  <img src="docs/images/dashboard-preview.png" alt="Pratinjau Dashboard Academate" width="100%" />
</p>

## Fitur Utama

- **Dashboard Akademik Terpadu** — Ringkasan jadwal kuliah hari ini, tenggat tugas terdekat, progres proyek kelompok, materi kuliah terbaru, serta pencarian cepat lintas kelas, materi, tugas, dan catatan.
- **Ruang Kelas & Jadwal Semester Berulang** — Gabung kelas lewat kode undangan, kelola materi (`PPT`, `PDF`, tautan), dan buat 1–32 pertemuan mingguan otomatis lengkap dengan status pelaksanaan per sesi (`Offline`, `Online`, `TBD`) serta jadwal kelas `pengganti`.
- **Workspace Kanban Berbobot & Rekap Kontribusi** — Ruang kerja privat untuk tugas kelompok dengan papan Kanban 3 kolom (`Belum Dikerjakan`, `Sedang Dikerjakan`, `Selesai`) yang menghitung persentase kontribusi tiap anggota secara otomatis berdasarkan bobot poin tugas yang diselesaikan.
- **Pelacak Tugas Pribadi & Kelompok** — Pantau seluruh tenggat tugas kelas dan penugasan tim dalam satu halaman dengan 3 status progres, catatan pengerjaan pribadi, serta lampiran berkas atau tautan pengumpulan.
- **Bank Catatan TipTap & Target Belajar** — Editor Markdown interaktif berbasis TipTap dengan opsi visibilitas pribadi atau dibagikan ke kelas, lampiran materi, dan daftar *checklist* target belajar.
- **Pengingat Otomatis Telegram Bot** — Hubungkan akun sekali menggunakan perintah `/link ACA-XXXXXX` untuk menerima notifikasi jadwal kuliah dan pengingat tenggat (`H-24j` & `H-3j`) sesuai zona waktu (`WIB`, `WITA`, `WIT`) yang otomatis berhenti saat tugas selesai.

### Galeri Modul

| Ruang Kelas & Mode Perkuliahan | Kalender Bulanan & Agenda Harian |
| :--- | :--- |
| ![Ruang Kelas & Jadwal](docs/images/classroom-schedules.png) | ![Kalender & Agenda](docs/images/calendar-agenda.png) |
| Buat jadwal pertemuan semester otomatis, atur status tiap pertemuan (`Offline`, `Online`, `TBD`), dan bagikan materi kuliah. | Visualisasi seluruh sesi kuliah, praktikum, kelas pengganti, dan tenggat tugas dalam kalender bulanan maupun daftar agenda. |

| Pelacak Tugas Akademik | Editor Catatan TipTap & Checklist |
| :--- | :--- |
| ![Pelacak Tugas Akademik](docs/images/assignments-tracker.png) | ![Catatan Markdown TipTap](docs/images/notes-tiptap.png) |
| Kelola tugas kelas pribadi dan tugas kelompok dengan filter status, catatan pengerjaan, serta tautan pengumpulan. | Susun rangkuman kuliah terstruktur dengan format Markdown, lampirkan slide/PDF, bagikan ke kelas, dan pantau target belajar. |

| Pencarian Cepat Global | Zona Waktu & Integrasi Telegram |
| :--- | :--- |
| ![Pencarian Cepat](docs/images/quick-search.png) | ![Pengaturan Pengingat Telegram](docs/images/telegram-reminders.png) |
| Temukan ruang kelas, materi perkuliahan, tugas, dan catatan bersama secara instan dari halaman mana pun. | Atur zona waktu lokal (`UTC+7` / `UTC+8` / `UTC+9`) dan hubungkan akun Telegram menggunakan kode *pairing* sekali pakai. |

## Alur Kanban Berbobot

Koordinasi tugas kelompok sering terkendala pembagian beban kerja yang tidak terukur. Di **Academate**, setiap kartu tugas pada papan Kanban memiliki bobot kontribusi (`1–100 poin`). Saat tugas dipindahkan ke kolom `Selesai`, total poin tim dan persentase kontribusi masing-masing anggota langsung diperbarui secara *real-time*:

<p align="center">
  <img src="docs/images/kanban-workflow.gif" alt="Alur Papan Kanban Berbobot & Perhitungan Kontribusi Otomatis" width="100%" />
</p>

## Tech Stack

| Lapisan | Teknologi |
| :--- | :--- |
| **Frontend (`frontend/`)** | Nuxt 3 (mode SPA), Vue 3.5, TypeScript 5.8, Pinia, Tailwind CSS (design system gelap **DecimalChain UI**), TipTap 3 Markdown Editor, Lucide Icons |
| **Backend (`backend/`)** | PHP 8.3+, Laravel 13 REST API (`/api/v1`), Laravel Sanctum (autentikasi token & sesi), otorisasi berbasis Policy, *scheduled* Artisan *workers* |
| **Database** | MySQL 8.0 (skema relasional, *views*, *triggers*, *stored procedures*) · mendukung SQLite untuk evaluasi lokal instan & pengujian otomatis |
| **Integrasi** | Telegram Bot HTTP API (*webhook* & *long-polling* lokal via `academate:telegram-poll`, pengiriman pengingat terjadwal via `academate:send-reminders`) |

## Arsitektur Sistem

```mermaid
%%{init: {'theme': 'base', 'themeVariables': {'primaryColor': '#1A1D23', 'primaryTextColor': '#FFFFFF', 'primaryBorderColor': '#4579F5', 'lineColor': '#9EA3B5', 'secondaryColor': '#212429', 'tertiaryColor': '#14161A', 'clusterBkg': '#14161A', 'clusterBorder': '#2E323D', 'edgeLabelBackground': '#1A1D23'}}}%%
flowchart LR
    subgraph Client["Lapisan Klien"]
        FE["Nuxt 3 SPA (Vue 3, Pinia, TipTap, Tailwind)"]
    end

    subgraph API["Lapisan Aplikasi (Laravel 13)"]
        REST["REST API (/api/v1 + Sanctum Auth)"]
        SCHED["Scheduler & Artisan Reminder Workers"]
    end

    subgraph Data["Penyimpanan Data"]
        DB[("Database MySQL 8.0")]
        FS["Penyimpanan Berkas Lokal (PPT, PDF)"]
    end

    subgraph External["Layanan Pesan Eksternal"]
        TG["Telegram Bot API"]
    end

    FE <-->|"JSON via HTTP"| REST
    REST <--> DB
    REST <--> FS
    SCHED <--> DB
    REST <-->|"Webhook / Pairing"| TG
    SCHED -->|"Kirim Pengingat Jatuh Tempo"| TG
```

### Struktur Monorepo

```text
academate/
├── backend/       # REST API Laravel 13, Sanctum auth, policy, migrasi, seeder & pengujian
├── frontend/      # Aplikasi web Nuxt 3, store Pinia, editor TipTap & komponen DecimalChain UI
└── docs/images/   # Banner SVG, tangkapan layar antarmuka & animasi alur fitur
```

## Panduan Instalasi

### Prasyarat

- **PHP 8.3+** & **Composer**
- **Node.js 20+** & **npm 10+**
- **MySQL 8.0+** *(atau SQLite untuk menjalankan secara lokal tanpa setup server database)*

### 1. Setup Backend (`backend/`)

```bash
git clone https://github.com/Moreandknow/academate.git
cd academate/backend

composer install
cp .env.example .env
php artisan key:generate
```

Sesuaikan konfigurasi database MySQL pada `backend/.env` (`DB_DATABASE=academate`), lalu jalankan migrasi beserta *seeder* data demo dan nyalakan server API:

```bash
php artisan migrate --seed
php artisan serve
```

> [!TIP]
> Jika ingin mencoba aplikasi secara cepat tanpa menyalakan MySQL, ubah `DB_CONNECTION=sqlite` (dan beri tanda komentar `#` pada `DB_DATABASE`) di `backend/.env`, buat berkas kosong `backend/database/database.sqlite`, lalu jalankan `php artisan migrate --seed`.

### 2. Setup Frontend (`frontend/`)

Buka terminal kedua dan jalankan *development server* Nuxt 3:

```bash
cd academate/frontend

npm install
cp .env.example .env
npm run dev
```

Buka **`http://localhost:3000`** di peramban (`backend` melayani REST API pada `http://localhost:8000/api/v1`).

<details>
<summary><strong>Akun Demo Siap Pakai (<code>DatabaseSeeder</code>)</strong></summary>

<br />

Perintah `php artisan migrate --seed` mengisi data kelas, jadwal pertemuan berulang, materi, papan Kanban kelompok, dan catatan kuliah. Masuk menggunakan salah satu akun berikut dengan kata sandi `password`:

| Nama | Email | NIM | Peran pada Data Demo |
| :--- | :--- | :--- | :--- |
| **Jennifer Laurent** | `jennifer.laurent@student.ac.id` | `50423612` | Ketua Kelas (`BD-3KA04`) & Ketua Workspace Kelompok |
| **Rizky Pratama** | `rizky.pratama@student.ac.id` | `50423819` | Ketua Kelas (`PSD-3KA08`) & Anggota Kelompok |
| **Aulia Nisa** | `aulia.nisa@student.ac.id` | `50423705` | Anggota Kelas & Kelompok |
| **Dimas Wahyu** | `dimas.wahyu@student.ac.id` | `50423911` | Anggota Kelas & Kelompok |

</details>

<details>
<summary><strong>Variabel Lingkungan Utama & Polling Telegram Lokal</strong></summary>

<br />

| Berkas | Variabel | Default / Keterangan |
| :--- | :--- | :--- |
| `backend/.env` | `APP_URL` | `http://localhost:8000` — URL dasar REST API Laravel |
| `backend/.env` | `FRONTEND_URL` | `http://localhost:3000` — Origin aplikasi Nuxt |
| `backend/.env` | `CORS_ALLOWED_ORIGINS` | Daftar origin frontend yang diizinkan oleh CORS/Sanctum |
| `backend/.env` | `DB_CONNECTION` | `mysql` (skema `academate`) atau `sqlite` |
| `backend/.env` | `TELEGRAM_BOT_TOKEN` | Token bot dari `@BotFather` (opsional untuk penggunaan UI lokal) |
| `backend/.env` | `TELEGRAM_BOT_USERNAME` | Username bot tanpa `@` (contoh: `AcademateBot`) |
| `frontend/.env` | `NUXT_PUBLIC_API_BASE_URL` | `http://localhost:8000/api/v1` — Endpoint API backend tujuan |

Untuk menguji penautan akun Telegram secara lokal tanpa *webhook* HTTPS publik, jalankan perintah *long-polling* dan *scheduler* berikut di direktori `backend/`:

```bash
php artisan academate:telegram-poll
php artisan schedule:work
```

</details>

### Pengujian & Verifikasi

```bash
# Menjalankan feature & integration test backend (backend/)
cd backend && php artisan test

# Menjalankan pemeriksaan tipe TypeScript frontend (frontend/)
cd frontend && npm run typecheck
```
