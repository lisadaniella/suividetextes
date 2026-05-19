<template>
  <div class="entity-subpage">

    <div class="relative overflow-hidden" style="min-height: 180px; padding-bottom: 52px;">
      <div class="absolute inset-0" style="background-image: url('/images/bureau.png'); background-size: cover; background-position: center top;"></div>
      <div class="absolute inset-0" style="background: linear-gradient(to right, rgba(11,37,98,0.94) 0%, rgba(26,79,175,0.88) 50%, rgba(43,131,212,0.82) 100%);"></div>
      <div class="absolute inset-0" style="opacity: 0.06; background-image: repeating-linear-gradient(135deg, white 0px, white 1px, transparent 1px, transparent 24px);"></div>
      <div class="relative z-10 px-6 pt-4 pb-2">
        <button type="button" @click="goBack" class="hero-back-btn">Retour</button>
        <div style="text-align: center; padding-bottom: 8px;">
          <p style="color: #93c5fd; font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.1em; margin: 0 0 12px;">Administration · Entité</p>
          <h1 style="color: white; font-size: 1.75rem; font-weight: 900; letter-spacing: -0.02em; margin: 0 0 8px; text-shadow: 0 2px 8px rgba(0,0,0,0.3);">Flux législatif</h1>
          <p style="color: #bfdbfe; font-size: 13px; font-weight: 500; margin: 0;">Ensemble des lois, arrêtés et ordonnances de votre institution.</p>
        </div>
      </div>
      <svg class="absolute bottom-0 left-0 w-full" viewBox="0 0 1440 60" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M0,60 C240,10 480,50 720,30 C960,10 1200,50 1440,20 L1440,60 Z" fill="white"/>
      </svg>
    </div>

    <div class="sa-content">
      <AppAlert v-if="error" type="error" :message="error" />

      <section class="kpi-grid">
        <article class="kpi-card">
          <div class="kpi-icon">⚖️</div>
          <div class="kpi-copy">
            <p class="kpi-label">Lois</p>
            <p class="kpi-value">{{ laws.length }}</p>
          </div>
        </article>
        <article class="kpi-card">
          <div class="kpi-icon">📋</div>
          <div class="kpi-copy">
            <p class="kpi-label">Arrêtés</p>
            <p class="kpi-value">{{ decrets.length }}</p>
          </div>
        </article>
        <article class="kpi-card">
          <div class="kpi-icon">📜</div>
          <div class="kpi-copy">
            <p class="kpi-label">Ordonnances</p>
            <p class="kpi-value">{{ ordonnances.length }}</p>
          </div>
        </article>
      </section>

      <section class="panel">
        <h2>Textes disponibles</h2>
        <table v-if="allTexts.length" class="table">
          <thead>
            <tr>
              <th>Type</th>
              <th>Titre</th>
              <th>État</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="entry in allTexts" :key="`${entry.type}-${entry.id}`">
              <td>{{ entry.type }}</td>
              <td>{{ entry.titre || entry.objet || entry.nom || '-' }}</td>
              <td>{{ entry.etat || entry.statut || '-' }}</td>
            </tr>
          </tbody>
        </table>
        <p v-else class="empty">Aucun texte trouvé pour votre institution.</p>
      </section>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { navigateTo } from '#app'
import useAuth from '@/composables/useAuth'
import useSuperAdminApi from '@/composables/useSuperAdminApi'

definePageMeta({
  middleware: ['auth', 'entity-admin'],
})

const { fetchMe } = useAuth()
const { readCollection } = useSuperAdminApi()

const error = ref('')
const laws = ref<any[]>([])
const decrets = ref<any[]>([])
const ordonnances = ref<any[]>([])

const allTexts = computed(() => [
  ...laws.value.map((entry: any) => ({ ...entry, type: 'Loi' })),
  ...decrets.value.map((entry: any) => ({ ...entry, type: 'Arrêté' })),
  ...ordonnances.value.map((entry: any) => ({ ...entry, type: 'Ordonnance' })),
])

async function loadData() {
  error.value = ''

  try {
    const current = await fetchMe()

    if (!current || current.is_supra_admin) {
      await navigateTo('/ministere')
      return
    }

    const institutionId = Number(current.institution_id || 0)
    const [loisResult, decretsResult, ordonnancesResult] = await Promise.allSettled([
      readCollection('/lois'),
      readCollection('/decrets'),
      readCollection('/ordonnances'),
    ])

    const lois = loisResult.status === 'fulfilled' ? loisResult.value : []
    const decretsData = decretsResult.status === 'fulfilled' ? decretsResult.value : []
    const ordonnancesData = ordonnancesResult.status === 'fulfilled' ? ordonnancesResult.value : []

    laws.value = lois.filter((entry: any) => Number(entry.institution_id) === institutionId)
    decrets.value = decretsData.filter((entry: any) => Number(entry.institution_id) === institutionId)
    ordonnances.value = ordonnancesData.filter((entry: any) => Number(entry.institution_id) === institutionId)

    const allFailed = loisResult.status === 'rejected'
      && decretsResult.status === 'rejected'
      && ordonnancesResult.status === 'rejected'

    if (allFailed) {
      throw new Error('Impossible de charger les données législatives de votre institution.')
    }
  } catch (err: any) {
    error.value = err?.message || 'Impossible de charger le flux législatif.'
  }
}

async function goBack() {
  await navigateTo('/ministere')
}

onMounted(loadData)
</script>

<style scoped>
.entity-subpage {
  min-height: 100vh;
  background: #f3f6fb;
}

.sa-content {
  max-width: 1280px;
  margin: 0 auto;
  padding: 1.25rem;
}

.hero-back-btn {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  color: #93c5fd;
  background: transparent;
  border: none;
  cursor: pointer;
  font-size: 12px;
  font-weight: 500;
  margin-bottom: 16px;
  transition: color 0.2s;
  padding: 0;
}

.hero-back-btn:hover {
  color: white;
}

.kpi-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
  gap: 0.75rem;
  margin-bottom: 1rem;
}

.kpi-card {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  background: linear-gradient(180deg, #ffffff 0%, #f9fbff 100%);
  border: 1px solid #c7d8f2;
  border-radius: 14px;
  padding: 0.6rem 0.75rem;
  min-height: 56px;
  box-shadow: 0 8px 20px rgba(27, 70, 145, 0.09);
}

.kpi-icon {
  width: 32px;
  height: 32px;
  border-radius: 8px;
  background: #e8f1ff;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 1rem;
  flex-shrink: 0;
}

.kpi-copy { min-width: 0; }
.kpi-label { margin: 0; color: #475467; font-size: 0.7rem; }
.kpi-value { margin: 0.1rem 0 0; color: #0f172a; font-size: 1.1rem; font-weight: 800; line-height: 1; }

.panel {
  background: #fff;
  border: 1px solid #c9daf4;
  border-radius: 12px;
  padding: 0.9rem;
}

.panel h2 {
  margin: 0 0 0.6rem;
  font-size: 1rem;
}

.table {
  width: 100%;
  border-collapse: collapse;
}

.table th,
.table td {
  text-align: left;
  border-bottom: 1px solid #e7edf6;
  padding: 0.58rem;
  font-size: 0.84rem;
}

.empty {
  margin: 0;
  color: #667085;
}

@media (max-width: 760px) {
  .kpi-grid {
    grid-template-columns: 1fr;
  }
}
</style>
