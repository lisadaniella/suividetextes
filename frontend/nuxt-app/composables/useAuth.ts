import { useRuntimeConfig } from '#app'
import { ref } from 'vue'

/**
 * Composable d'authentification minimal
 * - login(email,password)
 * - logout()
 * - getToken()
 * - user reactive (optionnel)
 *
 * Stocke le token dans localStorage sous la clé 'api_token'.
 */

const token = ref<string | null>(null)
const user = ref<any>(null)
let initialized = false

export default function useAuth() {
  // Initialiser le token depuis localStorage au premier appel
  if (!initialized && typeof window !== 'undefined') {
    token.value = localStorage.getItem('api_token')
    initialized = true
  }
  
  const config = useRuntimeConfig()
  const apiBase = config.public?.apiBase || 'http://localhost:8000/api'

  async function login(email: string, password: string) {
    const res = await fetch(`${apiBase}/login`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ email, password })
    })

    if (!res.ok) {
      const body = await res.json().catch(() => ({}))
      throw new Error(body?.message || 'Échec de la connexion')
    }

    const data = await res.json()
    const t = data?.data?.token
    if (!t) throw new Error('Token introuvable dans la réponse')

    token.value = t
    if (typeof window !== 'undefined') localStorage.setItem('api_token', t)

    // récupérer l'utilisateur 'me' facultatif
    await fetchMe()

    return data
  }

  async function fetchMe() {
    if (!token.value) return null
    const res = await fetch(`${apiBase}/me`, { headers: { Authorization: `Bearer ${token.value}` } })
    if (!res.ok) return null
    const data = await res.json()
    user.value = data?.data || null
    return user.value
  }

  function logout() {
    if (!token.value) return
    // envoyer requête logout (silencieuse si échoue)
    if (typeof window !== 'undefined') {
      fetch(`${apiBase}/logout`, { method: 'POST', headers: { Authorization: `Bearer ${token.value}` } }).catch(() => {})
    }
    token.value = null
    user.value = null
    if (typeof window !== 'undefined') localStorage.removeItem('api_token')
  }

  function getToken() {
    return token.value
  }

  function isAuthenticated() {
    return !!token.value
  }

  return { login, logout, fetchMe, getToken, isAuthenticated, user }
}
