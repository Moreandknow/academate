# Academate Frontend

Aplikasi web frontend **Academate** berbasis **Nuxt 3** (Vue 3 + TypeScript + Tailwind CSS + Pinia) yang terintegrasi dengan REST API di `../backend`.

## Prasyarat

- Node.js 20+ (atau Node.js 23) & npm 10+
- Backend Laravel berjalan di `http://localhost:8000` (atau sesuaikan `NUXT_PUBLIC_API_BASE_URL`)

## Instalasi & Menjalankan Secara Lokal

```bash
cd frontend
npm install
cp .env.example .env
npm run dev
```

Aplikasi berjalan secara default di `http://localhost:3000`.

## Skrip Lainnya

```bash
npm run typecheck   # Pemeriksaan tipe TypeScript (nuxt typecheck)
npm run build       # Build produksi (.output)
npm run preview     # Pratinjau hasil build produksi
```
