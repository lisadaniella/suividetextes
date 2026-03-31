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

type InstitutionAccessContext = {
  institutionId?: number | null
  accessToken?: string | null
}

type LoginOptions = {
  mode?: 'default' | 'super-admin'
}

export default function useAuth() {
  // Initialiser le token depuis localStorage au premier appel
  if (!initialized && typeof window !== 'undefined') {
    token.value = localStorage.getItem('api_token')
    initialized = true
  }
  
  const config = useRuntimeConfig()
  const apiBase = config.public?.apiBase || 'http://localhost:8000/api'

  function parseErrorMessage(status: number, body: any, options?: LoginOptions): string {
    const validationErrors = body?.errors || {}
    const firstValidationError = Object.values(validationErrors)?.[0]
    const firstMessage = Array.isArray(firstValidationError)
      ? firstValidationError[0]
      : body?.message
    const isSuperAdminMode = options?.mode === 'super-admin'

    if (status === 401 || status === 422) {
      if (isSuperAdminMode) {
return firstMessage || 'Vous n\'êtes pas éligible à ce procédé ou vos identifiants super admin sont invalides.'
      }
      return firstMessage || 'Identifiants incorrects. Vérifiez votre e-mail et votre mot de passe.'
    }

    if (status === 403) {
      if (isSuperAdminMode) {
        return 'Accès refusé à la console super admin. Vos droits d\'administration centrale sont insuffisants.'
      }
      return firstMessage || 'Accès refusé. Vérifiez vos droits d\'accès.'
    }

    if (status === 404) {
      return 'Service d\'authentification introuvable. Vérifiez l\'URL API.'
    }

    if (status >= 500) {
      return 'Le serveur est indisponible. Réessayez dans un instant.'
    }

    return body?.error || body?.message || 'Échec de la connexion.'
  }

  async function login(email: string, password: string, accessContext?: InstitutionAccessContext, options?: LoginOptions) {
    const payload: Record<string, any> = { email, password }

    if (accessContext?.institutionId && accessContext?.accessToken) {
      payload.institution_id = accessContext.institutionId
      payload.institution_access_token = accessContext.accessToken
    }

    let res: Response
    try {
      res = await fetch(`${apiBase}/login`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
        },
        body: JSON.stringify(payload)
      })
    } catch {
      throw new Error('Impossible de joindre le serveur. Vérifiez que l\'API est démarrée.')
    }

    const contentType = res.headers.get('content-type') || ''
    const isJson = contentType.includes('application/json')
    const body = isJson ? await res.json().catch(() => ({})) : {}

    if (!res.ok) {
      throw new Error(parseErrorMessage(res.status, body, options))
    }

    if (!isJson) {
      throw new Error('Réponse invalide du serveur d\'authentification.')
    }

    const data = body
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
    const res = await fetch(`${apiBase}/me`, {
      headers: {
        Authorization: `Bearer ${token.value}`,
        Accept: 'application/json',
      },
    })
    if (!res.ok) return null
    const data = await res.json()
    user.value = data?.data || null
    return user.value
  }

  function isSuperAdmin() {
    const currentUser = user.value as any
    if (!currentUser) return false
    return !!currentUser.is_supra_admin
  }

  function isEntityAdmin() {
    const currentUser = user.value as any
    if (!currentUser) return false
    return !!currentUser.is_entity_admin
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

  return { login, logout, fetchMe, getToken, isAuthenticated, isSuperAdmin, isEntityAdmin, user }
}
