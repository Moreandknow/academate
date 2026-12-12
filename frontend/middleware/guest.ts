export default defineNuxtRouteMiddleware(async () => {
  const auth = useAuthStore()
  auth.hydrateFromStorage()

  if (auth.token) {
    if (!auth.user) {
      await auth.fetchMe()
    }
    if (auth.isAuthenticated) {
      return navigateTo(auth.isProfileCompleted ? '/dashboard' : '/complete-profile')
    }
  }
})
