export default defineNuxtPlugin(() => {
  const auth = useAuthStore()
  auth.hydrateFromStorage()

  if (auth.token) {
    void auth.fetchMe().then((user) => {
      if (user && auth.isAuthenticated) {
        const shell = useAppShellStore()
        shell.refreshCounts()
      }
    })
  }
})
