import { useRuntimeConfig } from '#app'
import useAuth from '@/composables/useAuth'

type JsonValue = Record<string, any>

function extractList(payload: any) {
  return Array.isArray(payload?.data) ? payload.data : []
}

function normalizeApiError(path: string, body: any, fallbackMessage: string, mode: 'read' | 'write' | 'delete') {
  const errors = body?.errors
  if (errors && typeof errors === 'object') {
    const firstField = Object.keys(errors)[0]
    const firstFieldErrors = errors[firstField]
    if (Array.isArray(firstFieldErrors) && firstFieldErrors.length > 0) {
      return String(firstFieldErrors[0])
    }
  }

  const message = String(body?.message || body?.error || '')
  const lowered = message.toLowerCase()
  const isDuplicate = lowered.includes('duplicate key') || lowered.includes('sqlstate[23505]')
  const isForeignKey = lowered.includes('violates foreign key') || lowered.includes('sqlstate[23503]')
  const isNotNull = lowered.includes('null value in column') || lowered.includes('sqlstate[23502]')

  if (path.includes('/institutions')) {
    if (lowered.includes('institutions_sigle_unique') || isDuplicate) {
      return 'Ce sigle existe deja. Merci d\'en choisir un autre.'
    }
  }

  if (path.includes('/users')) {
    if (lowered.includes('users_email_unique') || isDuplicate) {
      return 'Cet email existe deja. Merci d en choisir un autre.'
    }

    if (isForeignKey) {
      return 'Le role ou l institution selectionne(e) est invalide.'
    }
  }

  if (path.includes('/lois') || path.includes('/decrets') || path.includes('/ordonnances')) {
    if (isDuplicate) {
      return 'Un numero de texte identique existe deja. Merci de reessayer.'
    }

    if (isForeignKey) {
      return 'Impossible d enregistrer ce texte: circuit ou institution invalide.'
    }

    if (isNotNull) {
      if (lowered.includes('circuit_id')) {
        return 'Impossible d initier ce texte: aucun circuit actif n est configure pour ce type.'
      }
      if (lowered.includes('institution_id')) {
        return 'Impossible d initier ce texte: votre compte n est rattache a aucune institution.'
      }
      if (lowered.includes('objet') || lowered.includes('titre')) {
        return 'Le titre/objet du texte est obligatoire.'
      }
      if (lowered.includes('contenu')) {
        return 'Le contenu du texte est obligatoire.'
      }
    }
  }

  if (lowered.includes('sqlstate') || lowered.includes('connection: pgsql')) {
    if (mode === 'read') {
      return 'Erreur serveur lors du chargement des donnees. Reessayez dans un instant.'
    }

    if (mode === 'delete') {
      return 'Suppression impossible pour le moment. Merci de reessayer.'
    }

    return 'Erreur de donnees. Verifiez les champs saisis puis reessayez.'
  }

  return message || fallbackMessage
}

export default function useSuperAdminApi() {
  const config = useRuntimeConfig()
  const apiBase = config.public?.apiBase || 'http://localhost:8000/api'
  const { getToken } = useAuth()

  function getTokenOrThrow() {
    const token = getToken()
    if (!token) {
      throw new Error('Session expirée. Reconnectez-vous.')
    }

    return token
  }

  function getHeaders(withJson = false) {
    const token = getTokenOrThrow()

    return {
      ...(withJson ? { 'Content-Type': 'application/json' } : {}),
      Accept: 'application/json',
      Authorization: `Bearer ${token}`,
    }
  }

  async function readCollection(path: string) {
    const response = await fetch(`${apiBase}${path}`, {
      headers: getHeaders(false),
    })

    const body = await response.json().catch(() => ({}))
    if (!response.ok) {
      throw new Error(normalizeApiError(path, body, `Impossible de charger ${path}.`, 'read'))
    }

    return extractList(body)
  }

  async function createResource(path: string, payload: JsonValue) {
    const response = await fetch(`${apiBase}${path}`, {
      method: 'POST',
      headers: getHeaders(true),
      body: JSON.stringify(payload),
    })

    const body = await response.json().catch(() => ({}))
    if (!response.ok) {
      throw new Error(normalizeApiError(path, body, 'Creation impossible.', 'write'))
    }

    return body
  }

  async function updateResource(path: string, payload: JsonValue) {
    const response = await fetch(`${apiBase}${path}`, {
      method: 'PUT',
      headers: getHeaders(true),
      body: JSON.stringify(payload),
    })

    const body = await response.json().catch(() => ({}))
    if (!response.ok) {
      throw new Error(normalizeApiError(path, body, 'Mise a jour impossible.', 'write'))
    }

    return body
  }

  async function deleteResource(path: string) {
    const response = await fetch(`${apiBase}${path}`, {
      method: 'DELETE',
      headers: getHeaders(false),
    })

    if (!response.ok && response.status !== 204) {
      const body = await response.json().catch(() => ({}))
      throw new Error(normalizeApiError(path, body, 'Suppression impossible.', 'delete'))
    }
  }

  return {
    apiBase,
    createResource,
    deleteResource,
    readCollection,
    updateResource,
  }
}