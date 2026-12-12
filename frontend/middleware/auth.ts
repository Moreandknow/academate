export default defineNuxtRouteMiddleware(async (to) => {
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

  if (!auth.isProfileCompleted && to.path !== '/complete-profile') {
    return navigateTo('/complete-profile')
  }
})
