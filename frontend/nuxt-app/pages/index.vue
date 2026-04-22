<template>
  <div class="home-page min-h-screen relative overflow-hidden bg-[#f3f6fb]">
    <!-- Header -->
    <Header />

    <!-- Hero Section -->
    <section class="hero-section px-4 py-5 md:px-8 md:py-6 relative overflow-hidden">
      <div class="max-w-6xl mx-auto px-2 md:px-4">
        <div class="grid items-center gap-6 lg:grid-cols-[1.35fr_0.85fr]">
          <div>
            <div class="inline-flex items-center rounded-full bg-[#2f73c5] px-4 py-1.5 text-[11px] font-bold uppercase tracking-[0.14em] text-white">
              Portail officiel du gouvernement
            </div>

            <h1 class="mt-3 max-w-3xl text-2xl md:text-4xl font-black leading-[0.98] text-[#23364a]">
              Suivi Interministériel des
              <span class="block text-[#2f73c5]">Lois, Arrêtés &amp; Ordonnances</span>
            </h1>

            <p class="mt-4 max-w-2xl text-sm md:text-base leading-7 text-[#536579]">
              Bienvenue sur la plateforme sécurisée de gestion législative. Sélectionnez votre département ministériel pour consulter l'état d'avancement des textes en cours de validation.
            </p>

            <div class="mt-5 flex flex-wrap gap-3">
              <button
                type="button"
                class="inline-flex items-center rounded-lg border border-[#1f4ea0] bg-[#1f4ea0] px-4 py-2 text-sm font-bold text-white shadow-sm transition hover:bg-[#173f85]"
                @click="goToSuperAdminLogin"
              >
                Connexion Super Admin
              </button>
            </div>
          </div>

          <div class="flex justify-center lg:justify-end">
            <div class="w-full max-w-[220px] space-y-2">
              <div class="hero-emblem-card bg-white p-1.5 shadow-[0_12px_30px_-20px_rgba(15,23,42,0.5)]">
                <img src="/images/drapeau-seau.jpg" alt="République Gabonaise" class="h-auto w-full object-cover" />
              </div>

              <div class="grid grid-cols-2 gap-1.5">
                <div class="bg-white/95 border border-slate-200 px-2.5 py-1.5 shadow-sm">
                  <p class="text-[9px] font-bold uppercase tracking-[0.1em] text-slate-500">Textes actifs</p>
                  <p class="mt-0.5 text-lg font-black leading-none text-[#2f73c5]">{{ activeTextsCount }}</p>
                </div>
                <div class="bg-white/95 border border-slate-200 px-2.5 py-1.5 shadow-sm">
                  <p class="text-[9px] font-bold uppercase tracking-[0.1em] text-slate-500">Taux validation</p>
                  <p class="mt-0.5 text-lg font-black leading-none text-[#23364a]">{{ validationRate }}%</p>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Séparateur Hero / Recherche -->
    <div class="px-4 md:px-8">
      <div class="max-w-6xl mx-auto py-2 md:py-3">
        <div class="relative flex items-center justify-center">
          <div class="h-px w-full bg-gradient-to-r from-transparent via-blue-300 to-transparent"></div>
          <span class="absolute bg-[#f3f6fb] px-3 text-[11px] font-bold uppercase tracking-[0.14em] text-blue-700">Section Institutions</span>
        </div>
      </div>
    </div>

    <!-- Barre de recherche Institutions -->
    <section class="institution-search-section bg-gradient-to-r from-blue-50 to-indigo-50 py-8 px-4 md:px-8">
      <div class="max-w-4xl mx-auto text-center">
        <h2 class="text-2xl font-bold text-gray-900 mb-4">Rechercher une Institution</h2>
        <div class="relative max-w-md mx-auto">
          <label for="institution-search" class="sr-only">Nom ou sigle de l'institution</label>
          <input
            id="institution-search"
            name="institution-search"
            v-model="institutionSearchLevel2"
            type="search"
            autocomplete="off"
            placeholder="Nom ou sigle de l'institution..."
            class="w-full py-2 pl-6 pr-14 border-2 border-blue-300 rounded-full text-base bg-white shadow-lg focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200 transition-all"
          />
          <span class="absolute right-5 top-1/2 transform -translate-y-1/2 text-blue-500 text-xl">🏛</span>
        </div>
      </div>
    </section>

    <!-- SECTION 1: CARTES DES INSTITUTIONS -->
    <section class="institutions-cards-section bg-white py-10 px-4 md:px-8">
      <div class="max-w-7xl mx-auto">
        <p v-if="institutionsLoading" class="text-center text-sm text-gray-600 py-8">
          Chargement des institutions...
        </p>

        <p v-else-if="institutionsError" class="text-center text-sm text-red-600 py-8">
          {{ institutionsError }}
        </p>

        <p v-else-if="institutions.length === 0" class="text-center text-sm text-gray-600 py-8">
          Aucune institution renvoyée par l'API.
        </p>

        <p v-else-if="filteredInstitutionsList.length === 0" class="text-center text-sm text-gray-600 py-8">
          Aucun résultat pour la recherche "{{ institutionSearchLevel2 }}".
        </p>

        <!-- Grille responsive: 2 (mobile) / 3 (tablette) / 5 (desktop) -->
        <div v-else class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-3 md:gap-4">
          <div
            v-for="institution in filteredInstitutionsList"
            :key="institution.id"
            class="institution-card group cursor-pointer"
            @click="goToInstitution(institution)"
          >
            <!-- Barre dorée en haut -->
            <div class="h-1 bg-yellow-500 rounded-t-lg"></div>

            <!-- Contenu de la carte -->
              <div class="bg-white/90 border border-blue-200/50 backdrop-blur-sm rounded-b-lg p-1.5 shadow-md hover:shadow-lg transition-all border-t-0">
              <!-- Icône -->
              <div class="flex justify-center mb-1.5">
                <div class="w-8 h-8 bg-blue-500 rounded-full flex items-center justify-center">
                  <span class="text-white text-sm">{{ getInstitutionIcon(institution.sigle) }}</span>
                </div>
              </div>

              <!-- Nom du ministère (MAJUSCULES) -->
              <h3 class="text-center text-[11px] font-bold text-gray-900 mb-1 uppercase line-clamp-2 h-7 flex items-center justify-center">
                {{ institution.nom }}
              </h3>

              <!-- Stats -->
              <div class="text-center text-[11px] text-gray-600 mb-1.5 space-y-1">
                <p class="flex items-center justify-center gap-1">
                  <span>@</span>
                  <span>{{ Math.floor(Math.random() * 15) }} Textes Actifs</span>
                </p>
                <p class="flex items-center justify-center gap-1 text-gray-700">
                  <span>⏱</span>
                  <span>Mise à jour: {{ Math.floor(Math.random() * 24) }}H</span>
                </p>
              </div>

              <!-- Bouton -->
              <button class="w-full bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white font-bold py-1 rounded text-[11px] transition-all flex items-center justify-center gap-2">
                Accéder au Ministère
              </button>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- SECTION 2:  TEXTE INTRO + BARRE DE RECHERCHE -->
    <section class="tracking-section bg-[#f8f9fa] border-t border-[#e1e8ed] py-8 md:py-10">
      <div class="max-w-7xl mx-auto px-4 md:px-8">
        <div class="flex flex-col items-center text-center mb-8">
          <h3 class="text-lg md:text-xl font-bold text-[#2c3e50]">Suivi détaillé des textes législatifs</h3>
          <p class="text-sm md:text-base text-[#7f8c8d] mt-2 leading-6 max-w-2xl">
            Consultez l'état d'avancement des lois, arrêtés et ordonnances en cours. Recherchez par titre ou référence pour accéder aux détails complets.
          </p>
          <div class="mt-5 w-full border-t border-[#d4dbe3]"></div>
        </div>

        <!-- Search bar styled -->
        <div class="flex justify-center mb-5 md:mb-6">
          <div class="w-full md:w-96">
            <div class="relative">
              <input
                id="legal-text-search"
                name="legal-text-search"
                v-model="textSearchQuery"
                type="search"
                autocomplete="off"
                placeholder="Titre ou référence..."
                class="w-full py-3 px-4 pr-12 border-2 border-[#3498db] rounded-lg text-sm bg-white font-medium text-gray-800 focus:border-[#2980b9] focus:outline-none focus:ring-2 focus:ring-[#3498db]/30 transition-all shadow-sm hover:shadow-md"
              />
              <span class="absolute right-4 top-1/2 transform -translate-y-1/2 text-[#3498db] text-xl font-bold">📋</span>
            </div>
          </div>
        </div>
      </div>
      
    </section>

    <!-- SECTION 3: TABLEAU -->
    <section class="tracking-section bg-[#f8f9fa] py-3 md:py-4">
      <div class="max-w-7xl mx-auto px-4 md:px-8">
        <!-- Tableau -->
        <div class="mb-8 bg-white/95 backdrop-blur-md rounded-xl shadow-2xl overflow-hidden border border-blue-100/50">
          <!-- En-tête du tableau -->
          <div class="bg-gradient-to-r from-blue-600 to-yellow-500 px-6 py-6 shadow-lg">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between">
              <div>
                <h2 class="text-xl font-bold text-white drop-shadow-md mb-1">TABLEAU DE SUIVI DES TEXTES</h2>
                <p class="text-blue-100 text-sm">Suivi temps réel interministériel</p>
              </div>
              <div class="flex gap-2 mt-4 md:mt-0">
                <button class="px-4 py-2 bg-white border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50 transition-colors">
                  ⊕ Filter
                </button>
                <button class="px-4 py-2 bg-black border border-gray-800 rounded-lg text-sm font-medium text-white hover:bg-gray-900 transition-colors" @click="exportTextsCSV">
                  ⬇ Exporter (CSV)
                </button>
              </div>
            </div>
          </div>

          <!-- Contenu du tableau -->
          <div class="overflow-x-auto">
            <table class="w-full">
              <thead>
                <tr class="bg-gray-50 border-b border-gray-200">
                  <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase">Titre de la loi / arrêté</th>
                  <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase">Référence</th>
                  <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase">Étape Actuelle</th>
                  <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase">Service / Agent responsable</th>
                  <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase">Délais (JRS)</th>
                  <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase">Statut</th>
                </tr>
              </thead>
              <tbody>
                <tr
                  v-for="(text, index) in filteredTexts"
                  :key="index"
                  class="border-b border-gray-200 hover:bg-blue-50 transition-colors"
                  :class="{ 'bg-blue-100': text.highlighted }"
                >
                  <td class="px-6 py-4">
                    <div>
                      <p class="text-sm font-bold text-gray-900">{{ text.titre }}</p>
                      <p class="text-xs text-blue-600 font-medium mt-1">{{ text.institution }}</p>
                    </div>
                  </td>
                  <td class="px-6 py-4 text-sm text-gray-700">{{ text.reference }}</td>
                  <td class="px-6 py-4 text-sm text-gray-700">
                    <p class="font-semibold text-gray-800">{{ text.etape }}</p>
                    <p class="text-xs text-gray-500 mt-1">Position: {{ text.etapePosition }}</p>
                  </td>
                  <td class="px-6 py-4 text-sm text-gray-700">
                    <div class="flex items-center gap-2">
                      <span class="w-6 h-6 rounded-full bg-blue-100 flex items-center justify-center text-xs font-bold text-blue-700">
                        {{ (text.service || '-').charAt(0).toUpperCase() }}
                      </span>
                      <div>
                        <p class="font-medium text-gray-800">{{ text.service }}</p>
                        <p class="text-xs text-gray-500">{{ text.roleResponsable }} · Agent {{ text.agentResponsable }}</p>
                      </div>
                    </div>
                  </td>
                  <td class="px-6 py-4">
                    <div class="flex items-center gap-1 text-sm text-gray-700">
                      <span>⏱</span>
                      <span class="font-medium">{{ text.delais }}</span>
                    </div>
                    <p class="text-xs mt-1" :class="getDelayLabelStyle(text.delaisLabel)">{{ text.delaisLabel }}</p>
                  </td>
                  <td class="px-6 py-4">
                    <span
                      class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold"
                      :class="getStatusStyle(text.statut)"
                    >
                      <span :class="`w-2 h-2 rounded-full ${getStatusDotColor(text.statut)}`"></span>
                      {{ text.statut }}
                    </span>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <!-- Légende -->
          <div class="bg-white px-6 py-4 border-t border-gray-200">
            <div class="flex flex-wrap gap-6 text-xs">
              <div class="flex items-center gap-2">
                <span class="w-2 h-2 bg-blue-500 rounded-full"></span>
                <span class="text-gray-700">En Cours d'Examen</span>
              </div>
              <div class="flex items-center gap-2">
                <span class="w-2 h-2 bg-yellow-500 rounded-full"></span>
                <span class="text-gray-700">Attente Signature</span>
              </div>
              <div class="flex items-center gap-2">
                <span class="w-2 h-2 bg-green-500 rounded-full"></span>
                <span class="text-gray-700">Validé & Publié</span>
              </div>
              <div class="flex items-center gap-2">
                <span class="w-2 h-2 bg-red-500 rounded-full"></span>
                <span class="text-gray-700">Bloqué / Rejetés</span>
              </div>
            </div>

            <!-- Dernière mise à jour -->
            <div class="text-right text-xs text-gray-500 mt-4 pt-4 border-t border-gray-200">
              <span>⏱ DERNIÈRE MISE À JOUR : {{ lastUpdated || 'En attente…' }}</span>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Security Alert -->
    <SecurityAlert />
    

    <!-- Footer -->
    <Footer />
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { useRuntimeConfig } from '#app'

// Configuration
const config = useRuntimeConfig()
const apiBase = config.public?.apiBase || 'http://localhost:8000/api'

// État réactif
const institutions = ref<any[]>([])
const institutionSearchLevel2 = ref('')
const textSearchQuery = ref('')
const institutionsLoading = ref(false)
const institutionsError = ref('')
const normalizedInstitutionQuery = computed(() => institutionSearchLevel2.value.trim().toLowerCase())

// Données des textes législatifs (chargées depuis l'API)
const textsData = ref<any[]>([])
const lastUpdated = ref('')
let pollingTimer: ReturnType<typeof setInterval> | null = null

function mapEtatToStatut(etat: string): string {
  switch ((etat || '').toLowerCase()) {
    case 'publie':
    case 'valide': return 'VALIDÉ'
    case 'retour': return 'BLOQUÉ'
    default: return 'EN COURS'
  }
}

function normalizeDelayLabel(label: string): string {
  const value = (label || '').toLowerCase()
  if (value.includes('depasse')) return 'Dépassement'
  if (value.includes('proche')) return 'Échéance proche'
  return 'Dans les délais'
}

async function loadTexts() {
  try {
    const res = await fetch(`${apiBase}/textes-publics`)
    if (!res.ok) return
    const data = await res.json()
    const list: any[] = Array.isArray(data) ? data : (Array.isArray(data?.data) ? data.data : [])
    textsData.value = list.map((item) => ({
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
      statut: mapEtatToStatut(item.etat),
      highlighted: false,
    }))
    const now = new Date()
    lastUpdated.value = now.toLocaleDateString('fr-FR') + ' à ' + now.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' })
  } catch {
    // silence réseau
  }
}

function exportTextsCSV() {
  const rows = filteredTexts.value
  const headers = ['Titre', 'Référence', 'Étape', 'Position étape', 'Institution responsable', 'Rôle responsable', 'Agent (masqué)', 'Délais (jours)', 'État délai', 'Statut']
  const csvRows = [
    headers.join(';'),
    ...rows.map((t) =>
      [
        `"${(t.titre || '').replace(/"/g, '""')}"`,
        t.reference || '',
        t.etape || '',
        t.etapePosition || '',
        t.service || '',
        t.roleResponsable || '',
        t.agentResponsable || '',
        t.delais !== '-' ? t.delais : '',
        t.delaisLabel || '',
        t.statut || '',
      ].join(';'),
    ),
  ]
  const blob = new Blob([csvRows.join('\n')], { type: 'text/csv;charset=utf-8;' })
  const url = URL.createObjectURL(blob)
  const a = document.createElement('a')
  a.href = url
  a.download = 'textes-legislatifs.csv'
  a.click()
  URL.revokeObjectURL(url)
}

// Filtrée liste d'institutions (afficher 10 au max pour remplir 2 lignes de 5)
const filteredInstitutionsList = computed(() => {
  let filtered = institutions.value
  if (normalizedInstitutionQuery.value) {
    const query = normalizedInstitutionQuery.value
    filtered = filtered.filter(inst =>
      String(inst.nom || '').toLowerCase().includes(query) ||
      String(inst.sigle || '').toLowerCase().includes(query)
    )
  }
  return filtered.slice(0, 10)
})

// Textes filtrés par recherche
const filteredTexts = computed(() => {
  return textsData.value.filter(text => {
    const matchInstitution = institutionSearchLevel2.value === '' ||
      text.service.toLowerCase().includes(institutionSearchLevel2.value.toLowerCase())
    
    const matchText = textSearchQuery.value === '' ||
      text.titre.toLowerCase().includes(textSearchQuery.value.toLowerCase()) ||
      text.reference.toLowerCase().includes(textSearchQuery.value.toLowerCase())
    
    return matchInstitution && matchText
  })
})

const activeTextsCount = computed(() =>
  textsData.value.filter(text => text.statut !== 'VALIDÉ').length
)

const validationRate = computed(() => {
  const total = textsData.value.length
  if (!total) return 0
  const validated = textsData.value.filter(text => text.statut === 'VALIDÉ').length
  return Math.round((validated / total) * 100)
})

// Charger les institutions et les textes publics
onMounted(async () => {
  institutionsLoading.value = true
  institutionsError.value = ''
  try {
    const res = await fetch(`${apiBase}/institutions`)
    if (res.ok) {
      const data = await res.json()
      if (Array.isArray(data)) {
        institutions.value = data
      } else if (Array.isArray(data?.data)) {
        institutions.value = data.data
      } else {
        institutions.value = []
      }
    } else {
      institutions.value = []
      institutionsError.value = 'Impossible de charger les institutions depuis l\'API.'
    }
  } catch {
    institutions.value = []
    institutionsError.value = 'Erreur réseau lors du chargement des institutions.'
  } finally {
    institutionsLoading.value = false
  }

  // Chargement initial des textes + polling toutes les 30 secondes
  await loadTexts()
  pollingTimer = setInterval(loadTexts, 30_000)
})

onUnmounted(() => {
  if (pollingTimer) clearInterval(pollingTimer)
})

// Obtenir l'icône de l'institution
const getInstitutionIcon = (sigle: string) => {
  const icons: Record<string, string> = {
    'PR': '🏛',
    'AN': '⚖️',
    'MIS': '🛡️',
    'MJ': '⚔️',
    'MEF': '💰',
    'MAE': '🌍',
    'SEN': '📜',
    'CC': '✓'
  }
  return icons[sigle] || '🏢'
}

// Style du statut
const getStatusStyle = (statut: string) => {
  const styles: Record<string, string> = {
    'EN COURS': 'bg-blue-100 text-blue-700',
    'SIGNATURE': 'bg-yellow-100 text-yellow-700',
    'VALIDÉ': 'bg-green-100 text-green-700',
    'BLOQUÉ': 'bg-red-100 text-red-700'
  }
  return styles[statut] || 'bg-gray-100 text-gray-700'
}

// Couleur du point du statut
const getStatusDotColor = (statut: string) => {
  const colors: Record<string, string> = {
    'EN COURS': 'bg-blue-500',
    'SIGNATURE': 'bg-yellow-500',
    'VALIDÉ': 'bg-green-500',
    'BLOQUÉ': 'bg-red-500'
  }
  return colors[statut] || 'bg-gray-500'
}

const getDelayLabelStyle = (label: string) => {
  if (label === 'Dépassement') return 'text-red-600 font-semibold'
  if (label === 'Échéance proche') return 'text-amber-600 font-semibold'
  return 'text-emerald-600 font-semibold'
}

// Navigation vers une institution
const goToInstitution = (institution: any) => {
  navigateTo(`/ministere/${institution.id}`)
}

const goToSuperAdminLogin = () => {
  navigateTo('/login?mode=super-admin')
}
</script>

<style scoped>
/* Animation de fond porte de justice */
@keyframes floatBackground {
  0%, 100% {
    transform: translateY(0) scale(1);
  }
  50% {
    transform: translateY(-10px) scale(1.02);
  }
}

.animate-float-background {
  animation: floatBackground 15s ease-in-out infinite;
}

/* Styles pour les cartes d'institutions */
.institution-card {
  transition: all 0.3s ease;
}

.institution-card:hover {
  box-shadow: 0 8px 20px rgba(0, 0, 0, 0.12);
}

/* Responsive Table */
@media (max-width: 768px) {
  table {
    font-size: 0.875rem;
  }

  table th,
  table td {
    padding: 0.75rem !important;
  }
}
</style>
