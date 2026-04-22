<template>
  <div class="entity-subpage">
    <header class="hero-header">
      <div>
        <button type="button" class="back-button" @click="goBack">Retour</button>
        <h1>Flux législatif</h1>
        <p>Ensemble des lois, arrêtés et ordonnances de votre institution.</p>
      </div>
      <div class="hero-gold-bar" aria-hidden="true"></div>
    </header>

    <AppAlert v-if="error" type="error" :message="error" />

    <section class="kpi-grid">
      <article class="kpi-card">
        <div class="gold-line" aria-hidden="true"></div>
        <span>Lois</span>
        <strong>{{ laws.length }}</strong>
      </article>
      <article class="kpi-card">
        <div class="gold-line" aria-hidden="true"></div>
        <span>Arrêtés</span>
        <strong>{{ decrets.length }}</strong>
      </article>
      <article class="kpi-card">
        <div class="gold-line" aria-hidden="true"></div>
        <span>Ordonnances</span>
        <strong>{{ ordonnances.length }}</strong>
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
  padding: 1.2rem;
  background: #f3f6fb;
}

.hero-header {
  margin-bottom: 1rem;
  padding: 1rem;
  border-radius: 16px;
  border: 1px solid #7aa2de;
  background: linear-gradient(118deg, #1642a8 0%, #1f57be 42%, #245fcb 68%, #b57e18 140%);
  box-shadow: 0 14px 28px rgba(18, 55, 140, 0.24);
}

.hero-header h1 {
  margin: 0.25rem 0 0;
  color: #fff;
}

.hero-header p {
  margin: 0.3rem 0 0;
  color: #c8dcff;
  font-size: 0.88rem;
}

.hero-gold-bar {
  margin-top: 0.75rem;
  height: 3px;
  border-radius: 4px;
  background: linear-gradient(90deg, rgba(224, 178, 52, 0) 0%, #e0be3e 25%, #f2d96a 55%, #c89f31 80%, rgba(200, 159, 49, 0) 100%);
}

.back-button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: fit-content;
  border: 1px solid rgba(224, 190, 63, 0.55);
  background: rgba(224, 178, 52, 0.12);
  color: #f5e170;
  border-radius: 6px;
  padding: 0.14rem 0.36rem;
  font-weight: 700;
  font-size: 0.66rem;
  line-height: 1;
  cursor: pointer;
}

.kpi-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 0.75rem;
  margin-bottom: 0.9rem;
}

.kpi-card {
  position: relative;
  padding: 0.8rem;
  background: #fff;
  border: 1px solid #c9daf4;
  border-radius: 12px;
}

.gold-line {
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  height: 3px;
  border-radius: 12px 12px 0 0;
  background: linear-gradient(90deg, #c89f31 0%, #e0be63 48%, #c89f31 100%);
}

.kpi-card span {
  display: block;
  color: #667085;
  font-size: 0.82rem;
}

.kpi-card strong {
  display: block;
  margin-top: 0.2rem;
  font-size: 1.35rem;
}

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
