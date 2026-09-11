<template>
  <div class="home-page min-h-screen bg-white">
    <!-- Header -->
    <Header />

    <!-- Héro bleu — style agent -->
    <div class="relative shrink-0 overflow-hidden" style="min-height: 180px; padding-bottom: 52px;">
      <!-- Image de fond -->
      <div class="absolute inset-0"
        style="background-image: url('/images/bureau.png'); background-size: cover; background-position: center top;"></div>
      <!-- Dégradé bleu par-dessus -->
      <div class="absolute inset-0"
        style="background: linear-gradient(to right, rgba(11,37,98,0.94) 0%, rgba(26,79,175,0.88) 50%, rgba(43,131,212,0.82) 100%);"></div>
      <!-- Lignes diagonales -->
      <div class="absolute inset-0 opacity-[0.06]"
        style="background-image: repeating-linear-gradient(135deg, white 0px, white 1px, transparent 1px, transparent 24px);"></div>
      <!-- Contenu centré -->
      <div class="relative z-10 text-center pt-10 pb-2 px-4">
        <p class="text-blue-300 text-[11px] font-semibold uppercase tracking-widest mb-3">
          Portail officiel du gouvernement 
        </p>
        <h1 class="text-white text-[1.75rem] font-black tracking-tight mb-2 drop-shadow-md">
          Suivi des textes législatifs et règlementaires
        </h1>
      </div>
      <!-- Vague blanche -->
      <svg class="absolute bottom-0 left-0 w-full" viewBox="0 0 1440 60" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M0,60 C240,10 480,50 720,30 C960,10 1200,50 1440,20 L1440,60 Z" fill="white"/>
      </svg>
    </div>

    <!-- Texte de bienvenue + Recherche -->
    <section class="institution-search-section bg-gradient-to-r from-blue-50 to-indigo-50 py-8 px-4 md:px-8">
      <div class="max-w-4xl mx-auto text-center">

        <!-- Texte de bienvenue -->
        <p class="text-xs md:text-sm text-[#4a6080] leading-6 max-w-2xl mx-auto">
          Bienvenue sur la plateforme officielle de suivi, de coordination et de consultation des textes administratifs et normatifs du Gouvernement.
        </p>
        <p class="mt-1 mb-6 text-xs md:text-sm font-semibold text-[#1a3d8f]">
          Selectionnez votre departement ministeriel pour consulter l'etat d'avancement des textes en cours de validation.
        </p>

        <!-- Séparateur -->
        <div class="flex items-center gap-3 mb-5 max-w-xs mx-auto">
          <div class="h-px flex-1 bg-blue-200"></div>
          <span class="text-[11px] font-bold uppercase tracking-widest text-blue-400">Institutions</span>
          <div class="h-px flex-1 bg-blue-200"></div>
        </div>

        <h2 class="text-base font-bold text-gray-900 mb-3">Rechercher une Institution</h2>
        <div class="relative max-w-md mx-auto">
          <label for="institution-search" class="sr-only">Nom ou sigle de l'institution</label>
          <input
            id="institution-search"
            name="institution-search"
            v-model="institutionSearchLevel2"
            type="text"
            autocomplete="off"
            placeholder="Nom ou sigle de l'institution..."
            class="w-full py-2 px-6 border-2 border-blue-300 rounded-full text-base bg-white shadow-lg focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200 transition-all"
          />
        </div>
      </div>
    </section>

    <!-- SECTION 1: CARTES DES INSTITUTIONS -->
    <section class="institutions-cards-section bg-white py-8 px-4 md:px-8">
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
            @click="goToLogin()"
          >
            <!-- Barre en haut (dorée, ambre pour le ministère initiateur du projet) -->
            <div :class="['h-1 rounded-t-lg', isInitiatorInstitution(institution) ? 'bg-amber-500' : 'bg-yellow-500']"></div>

            <!-- Contenu de la carte -->
              <div :class="['bg-white/90 backdrop-blur-sm rounded-b-lg p-1.5 shadow-md hover:shadow-lg transition-all border-t-0', isInitiatorInstitution(institution) ? 'border-2 border-amber-400 ring-2 ring-amber-200' : 'border border-blue-200/50']">
              <!-- Icône -->
              <div class="flex justify-center mb-1.5">
                <div :class="['w-8 h-8 rounded-full flex items-center justify-center', isInitiatorInstitution(institution) ? 'bg-amber-500' : 'bg-blue-500']">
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
                  <span>{{ getActiveTextsForInstitution(institution) }} Textes Actifs</span>
                </p>
                <p class="flex items-center justify-center gap-1 text-gray-700">
                  <span>⏱</span>
                  <span>Actualisé toutes les 30s</span>
                </p>
              </div>

              <!-- Bouton -->
              <button class="w-full bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white font-bold py-1 rounded text-[11px] transition-all flex items-center justify-center gap-2">
                Se connecter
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
          <h3 class="text-sm md:text-base font-bold text-[#2c3e50]">Suivi détaillé des lois, decrets et ordonnances</h3>
          <p class="text-xs md:text-sm text-[#7f8c8d] mt-2 leading-6 max-w-2xl">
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
                type="text"
                autocomplete="off"
                placeholder="Titre ou référence..."
                class="w-full py-3 px-4 pr-12 border-2 border-[#3498db] rounded-lg text-sm bg-white font-medium text-gray-800 focus:border-[#2980b9] focus:outline-none focus:ring-2 focus:ring-[#3498db]/30 transition-all shadow-sm hover:shadow-md"
              />
              <button
                v-if="textSearchQuery"
                type="button"
                aria-label="Effacer la recherche"
                @click="textSearchQuery = ''"
                class="absolute right-4 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 text-xl leading-none"
              >
                ×
              </button>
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
          <div class="bg-gradient-to-r from-blue-600 to-yellow-500 px-5 py-4 shadow-lg">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
              <div>
                <h2 class="text-sm font-bold text-white drop-shadow-md mb-0.5">TABLEAU DE SUIVI DES TEXTES</h2>
                <p class="text-blue-100 text-xs">Suivi temps réel interministériel</p>
              </div>
              <NuxtLink
                v-if="!hasActiveTextFilter && enCoursTexts.length > 5"
                to="/textes"
                class="self-start px-4 py-2 bg-white border border-white rounded-lg text-sm font-semibold text-blue-700 hover:bg-blue-50 transition-colors"
              >
                Voir plus
              </NuxtLink>
            </div>
          </div>

          <!-- Contenu du tableau : tableau dès la tablette, cartes sur mobile -->
          <div v-if="tableTexts.length === 0" class="px-4 py-8 text-center text-sm text-gray-600">
            Aucun texte ne correspond à votre recherche
          </div>

          <template v-else>
            <!-- Tablette / desktop -->
            <div class="hidden sm:block overflow-x-auto">
              <table class="w-full">
                <thead>
                  <tr class="bg-gray-50 border-b border-gray-200">
                    <th class="px-4 py-2.5 text-left text-xs font-bold text-gray-700 uppercase">Nature et titre de textes</th>
                    <th class="px-4 py-2.5 text-left text-xs font-bold text-gray-700 uppercase">Organe initiateur</th>
                    <th class="px-4 py-2.5 text-left text-xs font-bold text-gray-700 uppercase">Étape actuelle</th>
                    <th class="px-4 py-2.5 text-left text-xs font-bold text-gray-700 uppercase">Statut</th>
                  </tr>
                </thead>
                <tbody>
                  <tr
                    v-for="(text, i) in tableTexts"
                    :key="text.key"
                    class="border-b border-gray-100 hover:bg-blue-50/60 transition-colors"
                    :class="text.highlighted ? 'bg-blue-100' : (i % 2 === 1 ? 'bg-gray-50/60' : '')"
                  >
                    <td class="px-4 py-3 align-top">
                      <div class="flex items-center gap-2">
                        <span class="shrink-0 inline-block px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wide" :class="getTypeBadgeStyle(text.type)">
                          {{ text.type }}
                        </span>
                        <p class="text-sm font-bold text-gray-900">{{ text.titre }}</p>
                      </div>
                    </td>
                    <td class="px-4 py-3 align-top text-sm font-medium text-gray-800">{{ text.institution }}</td>
                    <td class="px-4 py-3 align-top">
                      <p class="text-sm text-gray-800">{{ text.etape }}</p>
                      <p class="text-xs text-gray-500 mt-0.5">Étape {{ formatEtapePosition(text.etapePosition) }}</p>
                      <p v-if="formatRetard(text.retardJours)" class="text-xs text-amber-700 font-medium mt-0.5">
                        {{ formatRetard(text.retardJours) }}
                      </p>
                    </td>
                    <td class="px-4 py-3 align-top">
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

            <!-- Mobile : cartes -->
            <div class="sm:hidden divide-y divide-gray-100">
              <div
                v-for="text in tableTexts"
                :key="text.key"
                class="px-4 py-3"
                :class="{ 'bg-blue-50': text.highlighted }"
              >
                <div class="flex items-center justify-between gap-2 mb-1.5">
                  <span class="inline-block px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wide" :class="getTypeBadgeStyle(text.type)">
                    {{ text.type }}
                  </span>
                  <span
                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold"
                    :class="getStatusStyle(text.statut)"
                  >
                    <span :class="`w-2 h-2 rounded-full ${getStatusDotColor(text.statut)}`"></span>
                    {{ text.statut }}
                  </span>
                </div>
                <p class="text-sm font-bold text-gray-900">{{ text.titre }}</p>
                <div class="mt-1.5 text-xs text-gray-600 space-y-0.5">
                  <p><span class="font-semibold text-gray-700">Organe initiateur :</span> {{ text.institution }}</p>
                  <p><span class="font-semibold text-gray-700">Étape :</span> {{ text.etape }} · {{ formatEtapePosition(text.etapePosition) }}</p>
                  <p v-if="formatRetard(text.retardJours)" class="text-amber-700 font-medium">{{ formatRetard(text.retardJours) }}</p>
                </div>
              </div>
            </div>
          </template>

          <!-- Légende -->
          <div class="bg-white px-4 py-3 border-t border-gray-200">
            <div class="flex flex-wrap items-center justify-between gap-3">
              <div class="flex flex-wrap gap-4 text-xs">
                <div class="flex items-center gap-1.5">
                  <span class="w-2 h-2 bg-blue-500 rounded-full"></span>
                  <span class="text-gray-700">En Cours d'Examen</span>
                </div>
                <div class="flex items-center gap-1.5">
                  <span class="w-2 h-2 bg-amber-500 rounded-full"></span>
                  <span class="text-gray-700">En Révision</span>
                </div>
                <div class="flex items-center gap-1.5">
                  <span class="w-2 h-2 bg-green-500 rounded-full"></span>
                  <span class="text-gray-700">Validé & Publié</span>
                </div>
              </div>

              <!-- Dernière mise à jour -->
              <span class="text-xs text-gray-500">⏱ Dernière mise à jour : {{ lastUpdated || 'En attente…' }}</span>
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
import { useTextesPublics, getStatusStyle, getStatusDotColor, getTypeBadgeStyle, formatEtapePosition, formatRetard } from '@/composables/useTextesPublics'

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

// Données des lois, decrets et ordonnances (chargées depuis l'API, logique
// partagée avec la page "Voir plus" via useTextesPublics)
const { textsData, enCoursTexts, lastUpdated, loadTexts } = useTextesPublics()
let pollingTimer: ReturnType<typeof setInterval> | null = null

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

const normalizeSearchValue = (value: string) =>
  (value || '')
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .trim()
    .toLowerCase()

// Textes filtrés par recherche (cherche dans l'ensemble des textes en cours,
// pas seulement les 5 affichés par défaut dans le tableau)
const filteredTexts = computed(() => {
  const query = normalizeSearchValue(textSearchQuery.value)

  return enCoursTexts.value.filter((text) => {
    const matchInstitution = !institutionSearchLevel2.value ||
      normalizeSearchValue(String(text.service || '')).includes(normalizeSearchValue(institutionSearchLevel2.value))

    const title = normalizeSearchValue(String(text.titre || ''))
    const reference = normalizeSearchValue(String(text.reference || ''))
    const matchText = !query || title.includes(query) || reference.includes(query)

    return matchInstitution && matchText
  })
})

// Un filtre est actif dès que l'utilisateur tape une recherche
const hasActiveTextFilter = computed(() => !!textSearchQuery.value.trim() || !!institutionSearchLevel2.value.trim())

// Tableau : les 5 textes en cours les plus récents par défaut, ou tous les
// résultats correspondants dès qu'une recherche est en cours (même ceux
// hors des 5 derniers).
const tableTexts = computed(() => (hasActiveTextFilter.value ? filteredTexts.value : filteredTexts.value.slice(0, 5)))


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
    'CC': '✓',
    'MRRI': '⚙️'
  }
  return icons[sigle] || '🏢'
}

// Ministère de la Réforme et des Relations avec les Institutions (MRRI) :
// initiateur du projet, mis en évidence visuellement sur la page publique.
const isInitiatorInstitution = (institution: { sigle?: string }) => institution.sigle === 'MRRI'

const activeTextsByInstitution = computed(() => {
  const counts: Record<string, number> = {}
  for (const text of textsData.value) {
    if (text.statut !== 'VALIDÉ') {
      const key = (text.institution || '').toLowerCase()
      if (key) counts[key] = (counts[key] || 0) + 1
    }
  }
  return counts
})

function getActiveTextsForInstitution(institution: any): number {
  const nom = (institution.nom || '').toLowerCase()
  const sigle = (institution.sigle || '').toLowerCase()
  const counts = activeTextsByInstitution.value
  for (const [key, count] of Object.entries(counts)) {
    if (key === nom || key === sigle || nom.includes(key) || sigle.includes(key)) {
      return count
    }
  }
  return 0
}

// Navigation vers la connexion
const goToLogin = () => {
  navigateTo('/login')
}
</script>

<style scoped>
input[type='search']::-webkit-search-cancel-button {
  -webkit-appearance: none;
  appearance: none;
  display: none;
}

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




