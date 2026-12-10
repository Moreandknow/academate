<template>
  <button
    type="button"
    class="group inline-flex items-center gap-2 rounded-lg bg-dc-canvas/90 border border-dc-border px-2.5 py-1.5 text-left transition hover:border-dc-primary/70 max-w-full"
    @click.stop="handleOpen"
  >
    <span
      :class="[
        'shrink-0 rounded px-1.5 py-0.5 font-mono text-[10px] font-bold uppercase tracking-wider',
        badgeClass,
      ]"
    >
      {{ displayFormat }}
    </span>
    <span class="truncate text-xs font-medium text-dc-body group-hover:text-white">
      {{ label }}
    </span>
    <span v-if="sizeText" class="shrink-0 font-mono text-[10px] text-dc-fgLight">
      · {{ sizeText }}
    </span>
    <Download v-if="isFile && !downloading" class="h-3 w-3 shrink-0 text-dc-fgMuted group-hover:text-dc-cyan" />
    <ExternalLink v-else-if="!isFile" class="h-3 w-3 shrink-0 text-dc-fgMuted group-hover:text-dc-cyan" />
    <Loader2 v-else class="h-3 w-3 shrink-0 animate-spin text-dc-primary" />
  </button>
</template>

<script setup lang="ts">
import { Download, ExternalLink, Loader2 } from 'lucide-vue-next'

const props = defineProps<{
  format?: string | null
  title: string
  fileName?: string | null
  fileSizeBytes?: number | null
  externalUrl?: string | null
  downloadPath?: string | null
}>()

const { downloadFile } = useApi()
const { formatFileSize } = useDateTime()
const toast = useToast()
const downloading = ref(false)

const displayFormat = computed(() => (props.format || (props.externalUrl ? 'LINK' : 'FILE')).toUpperCase())
const isFile = computed(() => displayFormat.value !== 'LINK' && Boolean(props.downloadPath))
const label = computed(() => props.fileName || props.title)
const sizeText = computed(() => formatFileSize(props.fileSizeBytes))

const badgeClass = computed(() => {
  switch (displayFormat.value) {
    case 'PPT':
    case 'PPTX':
      return 'bg-dc-primary/20 text-dc-primary border border-dc-primary/30'
    case 'PDF':
      return 'bg-sky-500/20 text-sky-400 border border-sky-400/30'
    case 'LINK':
      return 'bg-dc-surfaceMuted text-dc-cyan border border-dc-border'
    default:
      return 'bg-dc-surfaceMuted text-dc-fgMuted border border-dc-border'
  }
})

async function handleOpen() {
  if (!isFile.value) {
    if (props.externalUrl) {
      window.open(props.externalUrl, '_blank', 'noopener,noreferrer')
    }
    return
  }
  if (!props.downloadPath || downloading.value) return
  downloading.value = true
  try {
    await downloadFile(props.downloadPath, props.fileName || `${props.title}.pdf`)
  } catch (err: unknown) {
    toast.error(err instanceof Error ? err.message : 'Gagal mengunduh berkas.')
  } finally {
    downloading.value = false
  }
}
</script>
