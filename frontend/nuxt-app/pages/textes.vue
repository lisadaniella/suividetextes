<template>
  <div class="min-h-screen bg-white">
    <Header />

    <section class="bg-[#f8f9fa] border-b border-[#e1e8ed] py-8 px-4 md:px-8">
      <div class="max-w-7xl mx-auto">
        <NuxtLink to="/" class="inline-flex items-center px-4 py-2 rounded-lg border border-gray-300 text-sm font-medium text-gray-700 hover:bg-gray-50 transition-colors">Retour</NuxtLink>
        <h1 class="text-xl md:text-2xl font-bold text-[#2c3e50] mt-3">Tous les textes en cours</h1>
        <p class="text-sm text-[#7f8c8d] mt-1">Lois, arrêtés et ordonnances actuellement suivis dans le circuit interministériel.</p>
      </div>
    </section>

    <section class="py-8 px-4 md:px-8">
      <div class="max-w-7xl mx-auto">
        <p v-if="loading" class="text-center text-sm text-gray-600 py-10">Chargement des textes…</p>
        <p v-else-if="enCoursTexts.length === 0" class="text-center text-sm text-gray-600 py-10">
          Aucun texte en cours pour le moment.
        </p>

        <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
          <div
            v-for="text in enCoursTexts"
            :key="text.key"
            class="group cursor-pointer bg-white border border-gray-200 rounded-xl shadow-sm hover:shadow-lg transition-all p-4 flex flex-col"
            @click="goToLogin()"
          >
            <div class="flex items-center justify-between mb-2">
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

            <h3 class="text-sm font-bold text-gray-900 leading-snug line-clamp-3 group-hover:text-blue-700 transition-colors">
              {{ text.titre }}
            </h3>

            <div class="mt-3 pt-3 border-t border-gray-100 text-xs text-gray-600 space-y-1">
              <p><span class="font-semibold text-gray-700">Organe initiateur :</span> {{ text.institution }}</p>
              <p><span class="font-semibold text-gray-700">Étape actuelle :</span> {{ text.etape }} · {{ formatEtapePosition(text.etapePosition) }}</p>
              <p v-if="formatRetard(text.retardJours)" class="text-amber-700 font-medium">{{ formatRetard(text.retardJours) }}</p>
            </div>
          </div>
        </div>
      </div>
    </section>

    <Footer />
  </div>
</template>

<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useTextesPublics, getStatusStyle, getStatusDotColor, getTypeBadgeStyle, formatEtapePosition, formatRetard } from '@/composables/useTextesPublics'

const { enCoursTexts, loadTexts } = useTextesPublics()
const loading = ref(true)

onMounted(async () => {
  await loadTexts()
  loading.value = false
})

const goToLogin = () => {
  navigateTo('/login')
}
</script>
