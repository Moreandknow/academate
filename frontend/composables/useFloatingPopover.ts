export interface FloatingPopoverOptions {
  minWidth?: number
  maxWidth?: number
  estimatedHeight?: number
  onClose?: () => void
}

/**
 * Shared viewport-aware positioning and dismissal logic for teleported dropdown popovers.
 */
export function useFloatingPopover(options: FloatingPopoverOptions = {}) {
  const rootRef = ref<HTMLElement | null>(null)
  const triggerRef = ref<HTMLElement | null>(null)
  const menuRef = ref<HTMLElement | null>(null)
  const open = ref(false)
  const menuStyle = ref<Record<string, string>>({})

  function updatePosition() {
    if (!triggerRef.value || !import.meta.client) return
    const rect = triggerRef.value.getBoundingClientRect()
    const vw = window.innerWidth
    const vh = window.innerHeight

    const preferredWidth = Math.max(rect.width, options.minWidth ?? rect.width)
    const maxW = options.maxWidth ?? preferredWidth
    const width = Math.min(Math.min(preferredWidth, maxW), vw - 16)
    let left = rect.left
    if (left + width > vw - 8) {
      left = Math.max(8, vw - width - 8)
    }

    const spaceBelow = vh - rect.bottom
    const spaceAbove = rect.top
    const flipUp = spaceBelow < (options.estimatedHeight ?? 340) && spaceAbove > spaceBelow

    menuStyle.value = flipUp
      ? {
          left: `${Math.round(left)}px`,
          bottom: `${Math.round(vh - rect.top + 6)}px`,
          width: `${Math.round(width)}px`,
          transformOrigin: 'bottom center',
        }
      : {
          left: `${Math.round(left)}px`,
          top: `${Math.round(rect.bottom + 6)}px`,
          width: `${Math.round(width)}px`,
          transformOrigin: 'top center',
        }
  }

  function closeMenu() {
    if (!open.value) return
    open.value = false
    options.onClose?.()
  }

  function onDocumentKeydown(e: KeyboardEvent) {
    if (open.value && e.key === 'Escape') {
      closeMenu()
    }
  }

  function onDocumentMouseDown(e: MouseEvent) {
    if (!open.value) return
    const target = e.target as Node | null
    if (!target) return
    if (rootRef.value?.contains(target) || menuRef.value?.contains(target)) {
      return
    }
    closeMenu()
  }

  function onViewportChange(e?: Event) {
    if (!open.value) return
    if (e?.type === 'scroll' && e.target instanceof Node && menuRef.value?.contains(e.target)) {
      return
    }
    updatePosition()
  }

  onMounted(() => {
    document.addEventListener('mousedown', onDocumentMouseDown)
    document.addEventListener('keydown', onDocumentKeydown)
    window.addEventListener('resize', onViewportChange)
    window.addEventListener('scroll', onViewportChange, true)
  })

  onBeforeUnmount(() => {
    document.removeEventListener('mousedown', onDocumentMouseDown)
    document.removeEventListener('keydown', onDocumentKeydown)
    window.removeEventListener('resize', onViewportChange)
    window.removeEventListener('scroll', onViewportChange, true)
  })

  return {
    rootRef,
    triggerRef,
    menuRef,
    open,
    menuStyle,
    updatePosition,
    closeMenu,
  }
}
