export default defineNuxtRouteMiddleware((to) => {
  // middleware pour protéger les pages nécessitant authentification
  if (process.server) return
  
  const token = localStorage.getItem('api_token')
  if (!token && to.path !== '/login' && to.path !== '/') {
    return navigateTo('/login')
  }
  
  // Si connecté et veut accéder à /login, rediriger vers dashboard
  if (token && to.path === '/login') {
    return navigateTo('/dashboard')
  }
})
