import useAuth from '@/composables/useAuth'

export default defineNuxtRouteMiddleware(async () => {
  if (process.server) return

  const token = localStorage.getItem('api_token')
  if (!token) return navigateTo('/login')

  const { fetchMe, isSuperAdmin, isEntityAdmin } = useAuth()
  await fetchMe()

  // Les super-admins et admins d'entité ont leur propre espace
  if (isSuperAdmin()) return navigateTo('/super-admin')
  if (isEntityAdmin()) return navigateTo('/ministere')

  // Les agents simples peuvent accéder → on laisse passer
})
