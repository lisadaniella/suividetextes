import useAuth from '@/composables/useAuth'

export default defineNuxtRouteMiddleware(async (to) => {
  if (process.server) return

  const token = localStorage.getItem('api_token')
  if (!token) return navigateTo('/login')

  const { fetchMe, isSuperAdmin, isEntityAdmin } = useAuth()
  await fetchMe()

  // Les super-admins ont leur espace dédié, sauf en mode consultation/suppression côté agent.
  if (isSuperAdmin()) {
    const isSuperAdminAgentView = String(to.query.superadmin_view || '') === '1'
    if (!isSuperAdminAgentView) return navigateTo('/super-admin')
    return
  }

  // Les admins d'entité ont leur propre espace
  if (isEntityAdmin()) return navigateTo('/ministere')

  // Les agents simples peuvent accéder → on laisse passer
})
