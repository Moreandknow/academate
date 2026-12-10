interface ConfirmOptions {
  title: string
  message: string
  confirmText?: string
  cancelText?: string
  danger?: boolean
}

const state = reactive<{
  open: boolean
  title: string
  message: string
  confirmText: string
  cancelText: string
  danger: boolean
  resolver: ((ok: boolean) => void) | null
}>({
  open: false,
  title: '',
  message: '',
  confirmText: 'Ya, Lanjutkan',
  cancelText: 'Batal',
  danger: false,
  resolver: null,
})

export function useConfirm() {
  function ask(options: ConfirmOptions): Promise<boolean> {
    state.title = options.title
    state.message = options.message
    state.confirmText = options.confirmText || 'Ya, Lanjutkan'
    state.cancelText = options.cancelText || 'Batal'
    state.danger = options.danger ?? false
    state.open = true

    return new Promise((resolve) => {
      state.resolver = resolve
    })
  }

  function respond(value: boolean) {
    state.open = false
    const res = state.resolver
    state.resolver = null
    if (res) res(value)
  }

  return {
    state,
    ask,
    respond,
  }
}
