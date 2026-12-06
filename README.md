# Academate

Platform manajemen akademik, jadwal kuliah, ruang kelas, materi, tugas, workspace kelompok (Kanban), dan catatan mahasiswa.

## Struktur Monorepo

```text
academate/
├── backend/     # Laravel 13 REST API + Sanctum + MySQL 8.0
└── frontend/    # Vue / Nuxt Web Application (upcoming)
```

## Setup Backend (`backend/`)

Prasyarat:
- PHP 8.3+ (disarankan PHP 8.4)
- Composer
- MySQL 8.0+

Langkah instalasi lokal:

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
```

Sesuaikan konfigurasi database di `.env` (`DB_DATABASE=academate`), lalu jalankan migrasi:

```bash
php artisan migrate
php artisan serve
```

Jalankan pengujian:

```bash
php artisan test
```
