import { ref, computed } from 'vue'
import { useRuntimeConfig } from '#app'

export interface TextePublic {
  key: string
  type: string
  titre: string
  institution: string
  reference: string
  etape: string
  etapePosition: string
  service: string
  roleResponsable: string
  agentResponsable: string
  delais: number | string
  delaisLabel: string
  retardJours: number
  statut: string
  highlighted: boolean
}

function mapEtatToStatut(etat: string): string {
  switch ((etat || '').toLowerCase()) {
    case 'publie':
    case 'valide': return 'VALIDÉ'
    case 'retour': return 'EN RÉVISION'
    default: return 'EN COURS'
  }
}

function normalizeDelayLabel(label: string): string {
  const value = (label || '').toLowerCase()
  if (value.includes('depasse')) return 'Dépassement'
  if (value.includes('proche')) return 'Échéance proche'
  return 'Dans les délais'
}

// Style du badge de statut
export function getStatusStyle(statut: string) {
  const styles: Record<string, string> = {
    'EN COURS': 'bg-blue-100 text-blue-700',
    'VALIDÉ': 'bg-green-100 text-green-700',
    'EN RÉVISION': 'bg-amber-100 text-amber-700'
  }
  return styles[statut] || 'bg-gray-100 text-gray-700'
}

// Couleur du point du statut
export function getStatusDotColor(statut: string) {
  const colors: Record<string, string> = {
    'EN COURS': 'bg-blue-500',
    'VALIDÉ': 'bg-green-500',
    'EN RÉVISION': 'bg-amber-500'
  }
  return colors[statut] || 'bg-gray-500'
}

// Position dans le circuit affichée sans espaces autour du "/" (ex: "4/9")
export function formatEtapePosition(position: string) {
  return (position || '-').replace(/\s*\/\s*/, '/')
}

// Mention sobre du retard sur l'étape active, ex: "En retard de 3 jours".
// Vide si l'étape n'a pas de retard (rien à afficher dans ce cas).
export function formatRetard(retardJours: number) {
  if (!retardJours || retardJours <= 0) return ''
  return `En retard de ${retardJours} jour${retardJours > 1 ? 's' : ''}`
}

// Style du badge de nature du texte (Loi / Arrêté / Ordonnance)
export function getTypeBadgeStyle(type: string) {
  const styles: Record<string, string> = {
    'Loi': 'bg-blue-100 text-blue-700',
    'Arrêté': 'bg-purple-100 text-purple-700',
    'Ordonnance': 'bg-teal-100 text-teal-700'
  }
  return styles[type] || 'bg-gray-100 text-gray-700'
}

// Chargement partagé des textes publics (lois, décrets, ordonnances) pour la
// page d'accueil et la page "Voir plus" (liste complète des textes en cours).
export function useTextesPublics() {
  const config = useRuntimeConfig()
  const apiBase = config.public?.apiBase || 'http://localhost:8000/api'

  const textsData = ref<TextePublic[]>([])
  const lastUpdated = ref('')

  async function loadTexts() {
    try {
      const res = await fetch(`${apiBase}/textes-publics`)
      if (!res.ok) return
      const data = await res.json()
      const list: any[] = Array.isArray(data) ? data : (Array.isArray(data?.data) ? data.data : [])
      textsData.value = list.map((item) => ({
        key: `${item._type || 'texte'}-${item.id}`,
        type: item._type || '-',
        titre: item.titre || item.objet || '-',
        institution: item.institution || '-',
        reference: item.reference || '-',
        etape: item.etape || '-',
        etapePosition: item.etape_position || '-',
        service: item.institution_responsable || item.institution || '-',
        roleResponsable: item.role_responsable || '-',
        agentResponsable: item.agent_responsable || 'Non affecté',
        delais: item.delais_jours != null ? item.delais_jours : '-',
        delaisLabel: normalizeDelayLabel(item.delais_libelle || ''),
        retardJours: Number(item.retard_jours) || 0,
        statut: mapEtatToStatut(item.etat),
        highlighted: false,
      }))
      const now = new Date()
      lastUpdated.value = now.toLocaleDateString('fr-FR') + ' à ' + now.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' })
    } catch {
      // silence réseau
    }
  }

  // Textes "en cours" : tout ce qui n'est pas encore validé/publié
  const enCoursTexts = computed(() => textsData.value.filter((text) => text.statut !== 'VALIDÉ'))

  return { textsData, enCoursTexts, lastUpdated, loadTexts }
}
