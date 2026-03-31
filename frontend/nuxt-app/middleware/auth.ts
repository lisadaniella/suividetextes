import useAuth from '@/composables/useAuth'

export default defineNuxtRouteMiddleware(async (to) => {
  // middleware pour protéger les pages nécessitant authentification
  if (process.server) return
  
  const token = localStorage.getItem('api_token')
  if (!token && to.path !== '/login' && to.path !== '/') {
    return navigateTo('/login')
  }
  
  // Si connecté et veut accéder à /login, rediriger vers interface appropriée
  if (token && to.path === '/login') {
    const { fetchMe, isSuperAdmin, isEntityAdmin } = useAuth()
    await fetchMe()

    if (isSuperAdmin()) {
      return navigateTo('/super-admin')
    }

    if (isEntityAdmin()) {
      return navigateTo('/ministere')
    }

    return navigateTo('/agent')
  }

  if (token && to.path === '/dashboard') {
    const { fetchMe, isSuperAdmin, isEntityAdmin } = useAuth()
    await fetchMe()

    if (isSuperAdmin()) {
      return navigateTo('/super-admin')
    }

    if (isEntityAdmin()) {
      return navigateTo('/ministere')
    }

    return navigateTo('/agent')
  }
})
