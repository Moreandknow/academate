export interface ToastMessage {
  id: number
  type: 'success' | 'error' | 'info'
  text: string
}

const toasts = ref<ToastMessage[]>([])
let nextId = 1

export function useToast() {
  function push(text: string, type: ToastMessage['type'] = 'info', duration = 3500) {
    const id = nextId++
    toasts.value.push({ id, type, text })
    if (duration > 0 && import.meta.client) {
      setTimeout(() => dismiss(id), duration)
    }
  }

  function dismiss(id: number) {
    toasts.value = toasts.value.filter((t) => t.id !== id)
  }

  return {
    toasts: readonly(toasts),
    success: (text: string) => push(text, 'success'),
    error: (text: string) => push(text, 'error', 4800),
    info: (text: string) => push(text, 'info'),
    dismiss,
  }
}
