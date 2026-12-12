export default defineNuxtRouteMiddleware(async () => {
  const auth = useAuthStore()
  auth.hydrateFromStorage()

  if (!auth.token) {
    return navigateTo('/login')
  }

  if (!auth.user) {
    const user = await auth.fetchMe()
    if (!user) {
      return navigateTo('/login')
    }
  }

  if (auth.isProfileCompleted) {
    return navigateTo('/dashboard')
  }
})
