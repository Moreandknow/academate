import type { Config } from 'tailwindcss'
import typography from '@tailwindcss/typography'

export default <Partial<Config>>{
  darkMode: 'class',
  content: [
    './components/**/*.{vue,js,ts}',
    './layouts/**/*.vue',
    './pages/**/*.vue',
    './composables/**/*.{js,ts}',
    './plugins/**/*.{js,ts}',
    './app.vue',
  ],
  theme: {
    extend: {
      fontFamily: {
        sans: ['Montserrat', 'ui-sans-serif', 'system-ui', 'sans-serif'],
        mono: ['Cascadia Mono', 'JetBrains Mono', 'ui-monospace', 'SFMono-Regular', 'monospace'],
      },
      colors: {
        dc: {
          canvas: 'rgb(var(--bg-canvas-rgb) / <alpha-value>)',
          bg: 'rgb(var(--bg-obsidian-rgb) / <alpha-value>)',
          deep: 'rgb(var(--bg-deep-rgb) / <alpha-value>)',
          surface: 'rgb(var(--surface-solid-rgb) / <alpha-value>)',
          surface2: 'rgb(var(--surface-2-rgb) / <alpha-value>)',
          surfaceMuted: 'rgb(var(--surface-muted-rgb) / <alpha-value>)',
          muted: 'rgb(var(--surface-muted-rgb) / <alpha-value>)',
          border: 'rgb(var(--border-subtle-rgb) / <alpha-value>)',
          primary: 'rgb(var(--color-primary-rgb) / <alpha-value>)',
          mint: 'rgb(var(--color-mint-rgb) / <alpha-value>)',
          cyan: 'rgb(var(--color-cyan-rgb) / <alpha-value>)',
          violet: 'rgb(var(--color-violet-rgb) / <alpha-value>)',
          amber: 'rgb(var(--color-amber-rgb) / <alpha-value>)',
          danger: 'rgb(var(--color-danger-rgb) / <alpha-value>)',
          fg: 'rgb(var(--fg-primary-rgb) / <alpha-value>)',
          body: 'rgb(var(--fg-body-rgb) / <alpha-value>)',
          fgMuted: 'rgb(var(--fg-muted-rgb) / <alpha-value>)',
          fgLight: 'rgb(var(--fg-light-rgb) / <alpha-value>)',
        },
      },
      boxShadow: {
        'dc-card': '0 10px 24px rgba(9, 13, 20, 0.45)',
        'dc-primary': '0 6px 16px rgba(69, 121, 245, 0.30)',
        'dc-aurora': '0 8px 24px rgba(0, 255, 170, 0.16), 0 8px 24px rgba(156, 66, 245, 0.24)',
      },
    },
  },
  plugins: [typography],
}
