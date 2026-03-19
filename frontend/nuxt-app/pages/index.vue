<template>
  <div class="home-page min-h-screen relative overflow-hidden" style="background-image: url('/images/justice-scale.jpg'); background-size: cover; background-position: center; background-attachment: fixed;">
    <!-- Header -->
    <Header />

    <!-- Hero Section -->
    <section class="hero-section bg-gradient-to-r from-blue-600 to-blue-800 py-16 px-4 md:px-8 relative overflow-hidden">
      <!-- background image with animation -->
      <div class="absolute inset-0 bg-cover bg-center opacity-40 animate-float-background" style="background-image: url('/images/justice-scale.jpg');"></div>
      <div class="absolute inset-0 bg-yellow-500 opacity-10"></div>
      <div class="max-w-4xl mx-auto text-center relative z-10">
        <h1 class="text-4xl md:text-6xl font-bold text-white mb-4">Bienvenue sur le Suivi des Textes Interministériels</h1>
        <p class="text-xl md:text-2xl text-blue-100 mb-8">Plateforme de suivi en temps réel du cycle de validation des lois et décrets au Gabon</p>
        <div class="flex justify-center">
          <div class="w-24 h-1 bg-yellow-500 rounded"></div>
        </div>
      </div>
    </section>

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
    <section class="institutions-cards-section bg-white py-12 px-4 md:px-8">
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

        <!-- Grille de cartes 4 colonnes -->
        <div v-else class="grid grid-cols-2 md:grid-cols-4 gap-6">
          <div
            v-for="institution in filteredInstitutionsList"
            :key="institution.id"
            class="institution-card group cursor-pointer"
            @click="goToInstitution(institution)"
          >
            <!-- Barre dorée en haut -->
            <div class="h-1 bg-yellow-500 rounded-t-lg"></div>

            <!-- Contenu de la carte -->
              <div class="bg-white/90 border border-blue-200/50 backdrop-blur-sm rounded-b-lg p-2 shadow-lg hover:shadow-xl transition-all border-t-0">
              <!-- Icône -->
              <div class="flex justify-center mb-2">
                <div class="w-10 h-10 bg-blue-500 rounded-full flex items-center justify-center">
                  <span class="text-white text-lg">{{ getInstitutionIcon(institution.sigle) }}</span>
                </div>
              </div>

              <!-- Nom du ministère (MAJUSCULES) -->
              <h3 class="text-center text-xs font-bold text-gray-900 mb-1 uppercase line-clamp-2 h-7 flex items-center justify-center">
                {{ institution.nom }}
              </h3>

              <!-- Stats -->
              <div class="text-center text-xs text-gray-600 mb-2 space-y-1">
                <p class="flex items-center justify-center gap-1">
                  <span>@</span>
                  <span>{{ Math.floor(Math.random() * 15) }} Textes Actifs</span>
                </p>
                <p class="flex items-center justify-center gap-1 text-gray-700">
                  <span>⏱</span>
                  <span>Mise à jour: {{ Math.floor(Math.random() * 24) }}H</span>
                </p>
              </div>

              <!-- Badge priorité -->
              <div class="text-center mb-2">
                <span class="inline-block px-2 py-1 bg-red-50 text-red-600 text-xs font-bold rounded">
                  🔴 PRIORITÉ HAUTE
                </span>
              </div>

              <!-- Bouton -->
              <button class="w-full bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white font-bold py-1.5 rounded text-xs transition-all flex items-center justify-center gap-2">
                Accéder au Ministère
                <span>›</span>
              </button>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- SECTION 2: DEUX BARRES DE RECHERCHE + TABLEAU -->
    <section class="tracking-section bg-gray-50 py-12 px-4 md:px-8">
      <div class="max-w-7xl mx-auto">
        <!-- Barre de recherche Texte Juridique -->
        <div class="bg-white/90 backdrop-blur-sm rounded-lg shadow-lg p-6 mb-12 max-w-2xl mx-auto border border-blue-200/50">
          <div>
            <label for="legal-text-search" class="block text-sm font-bold text-gray-800 mb-3">Rechercher une Loi ou un Texte Juridique</label>
            <div class="relative">
              <input
                id="legal-text-search"
                name="legal-text-search"
                v-model="textSearchQuery"
                type="search"
                autocomplete="off"
                placeholder="Titre ou référence..."
                class="w-full py-3 pl-4 pr-12 border-2 border-gray-300 rounded-lg text-base transition-colors focus:border-blue-600 focus:outline-none focus:border-2"
              />
              <span class="absolute right-4 top-1/2 transform -translate-y-1/2 text-gray-500 text-xl">📋</span>
            </div>
          </div>
        </div>

        <!-- Trait de séparation -->
        <div class="flex items-center justify-center mb-8">
          <div class="w-24 h-1 bg-yellow-500 rounded"></div>
        </div>

        <!-- Tableau -->
        <div class="bg-white/95 backdrop-blur-md rounded-xl shadow-2xl overflow-hidden border border-blue-100/50">
          <!-- En-tête du tableau -->
          <div class="bg-gradient-to-r from-blue-600 to-yellow-500 px-6 py-6 shadow-lg">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between">
              <div>
                <h2 class="text-xl font-bold text-white drop-shadow-md mb-1">📊 TABLEAU DE SUIVI DES TEXTES</h2>
                <p class="text-blue-100 text-sm">Suivi temps réel interministériel</p>
              </div>
              <div class="flex gap-2 mt-4 md:mt-0">
                <button class="px-4 py-2 bg-white border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50 transition-colors">
                  ⊕ Filter
                </button>
                <button class="px-4 py-2 bg-white border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50 transition-colors">
                  ⬇ Exporter (PDF)
                </button>
                <button class="px-4 py-2 bg-gray-900 text-white rounded-lg text-sm font-medium hover:bg-gray-800 transition-colors">
                  + Nouveau Projet
                </button>
              </div>
            </div>
          </div>

          <!-- Contenu du tableau -->
          <div class="overflow-x-auto">
            <table class="w-full">
              <thead>
                <tr class="bg-gray-50 border-b border-gray-200">
                  <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase">Titre de la Loi / Décret</th>
                  <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase">Référence</th>
                  <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase">Étape Actuelle</th>
                  <th class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase">Service</th>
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
                  <td class="px-6 py-4 text-sm text-gray-700">{{ text.etape }}</td>
                  <td class="px-6 py-4 text-sm text-gray-700">
                    <div class="flex items-center gap-2">
                      <img
                        :src="`https://ui-avatars.com/api/?name=${text.service}&background=random&size=32&rounded=true`"
                        :alt="text.service"
                        class="w-6 h-6 rounded-full"
                      />
                      <span>{{ text.service }}</span>
                    </div>
                  </td>
                  <td class="px-6 py-4">
                    <div class="flex items-center gap-1 text-sm text-gray-700">
                      <span>⏱</span>
                      <span class="font-medium">{{ text.delais }}</span>
                    </div>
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
              <span>⏱ DERNIÈRE MISE À JOUR: AU JOUR D'HUI À 09:42</span>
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


    <!-- Tableau de Suivi des Textes -->

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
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

// Mock data pour les textes législatifs
const textsData = ref<any[]>([
  {
    titre: 'Projet de Loi portant réorganisation foncière',
    institution: 'GABON REPUBLIQUE',
    reference: 'PL-2024-089/MIN-ECO',
    etape: 'Examen Juridique',
    service: 'Jean-Pierre Mba',
    delais: 12,
    statut: 'EN COURS',
    highlighted: false
  },
  {
    titre: 'Décret d\'application des mesures sanitaires d\'urgence',
    institution: 'GABON REPUBLIQUE',
    reference: 'DEC-2024-112/SANT',
    etape: 'Attente Signature',
    service: 'Awa Diop',
    delais: 4,
    statut: 'SIGNATURE',
    highlighted: false
  },
  {
    titre: 'Ordonnance sur le financement des PME',
    institution: 'GABON REPUBLIQUE',
    reference: 'ORD-2023-045/FIN',
    etape: 'Validé',
    service: 'Luc Nze',
    delais: 28,
    statut: 'VALIDÉ',
    highlighted: true
  },
  {
    titre: 'Loi de Programmation Militaire 2024-2028',
    institution: 'GABON REPUBLIQUE',
    reference: 'LPM-2024-001/DEF',
    etape: 'Avis Technique',
    service: 'Marc Ondo',
    delais: 15,
    statut: 'BLOQUÉ',
    highlighted: false
  },
  {
    titre: 'Décret sur la protection des forêts primaires',
    institution: 'GABON REPUBLIQUE',
    reference: 'DEC-2024-056/ENV',
    etape: 'Rédaction Initiale',
    service: 'Marie Bongho',
    delais: 2,
    statut: 'EN COURS',
    highlighted: false
  }
])

// Filtrée liste d'institutions (afficher 8 au max)
const filteredInstitutionsList = computed(() => {
  let filtered = institutions.value
  if (normalizedInstitutionQuery.value) {
    const query = normalizedInstitutionQuery.value
    filtered = filtered.filter(inst =>
      String(inst.nom || '').toLowerCase().includes(query) ||
      String(inst.sigle || '').toLowerCase().includes(query)
    )
  }
  return filtered.slice(0, 8)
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

// Charger les institutions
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
      console.error('Erreur API:', res.status, res.statusText)
      institutions.value = []
      institutionsError.value = 'Impossible de charger les institutions depuis l\'API.'
    }
  } catch (err) {
    console.error('Erreur lors du chargement des institutions', err)
    institutions.value = []
    institutionsError.value = 'Erreur réseau lors du chargement des institutions.'
  } finally {
    institutionsLoading.value = false
  }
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

// Navigation vers une institution
const goToInstitution = (institution: any) => {
  navigateTo(`/institution/${institution.id}`)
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
