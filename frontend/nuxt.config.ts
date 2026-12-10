export default defineNuxtConfig({
  compatibilityDate: '2025-07-15',
  devtools: { enabled: false },
  ssr: false,

  experimental: {
    appManifest: false,
  },

  modules: [
    '@nuxtjs/tailwindcss',
    '@pinia/nuxt',
  ],

  css: ['~/assets/css/decimalchain.css'],

  tailwindcss: {
    cssPath: '~/assets/css/decimalchain.css',
    configPath: 'tailwind.config.ts',
  },

  runtimeConfig: {
    public: {
      apiBaseUrl: 'http://localhost:8000/api/v1',
      appName: 'Academate',
    },
  },

  app: {
    head: {
      title: 'Academate — Make Your Academic Life Easier!',
      htmlAttrs: {
        lang: 'id',
        class: 'dark',
      },
      meta: [
        { charset: 'utf-8' },
        { name: 'viewport', content: 'width=device-width, initial-scale=1' },
        {
          name: 'description',
          content: 'Platform manajemen akademik, ruang kelas, jadwal kuliah, tugas, papan Kanban kelompok, dan catatan mahasiswa dengan pengingat Telegram.',
        },
        { name: 'theme-color', content: '#212429' },
      ],
      link: [
        { rel: 'icon', type: 'image/svg+xml', href: '/images/academate-logo-mark.svg' },
        { rel: 'preconnect', href: 'https://fonts.googleapis.com' },
        { rel: 'preconnect', href: 'https://fonts.gstatic.com', crossorigin: '' },
        {
          rel: 'stylesheet',
          href: 'https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600;700&family=Montserrat:wght@400;500;600;700;800&display=swap',
        },
      ],
    },
  },

  typescript: {
    strict: true,
    typeCheck: false,
  },
})
