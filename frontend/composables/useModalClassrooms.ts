import type { Classroom } from '~/types/academate'

/**
 * Loads the user's enrolled classrooms whenever a modal becomes active.
 */
export function useModalClassrooms(isOpen: Ref<boolean> | ComputedRef<boolean>) {
  const { apiFetch } = useApi()
  const classes = ref<Classroom[]>([])
  const loadingClasses = ref(false)

  async function loadClasses() {
    loadingClasses.value = true
    try {
      const res = await apiFetch<{ data: Classroom[] }>('/classrooms')
      classes.value = res.data
    } catch {
      classes.value = []
    } finally {
      loadingClasses.value = false
    }
  }

  watch(
    isOpen,
    (open) => {
      if (open) {
        loadClasses()
      }
    },
    { immediate: true }
  )

  return {
    classes,
    loadingClasses,
    loadClasses,
  }
}
