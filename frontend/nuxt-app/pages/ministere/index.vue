<template>
  <div class="entity-dashboard-page">
    <div class="bg-orb bg-orb-left" aria-hidden="true"></div>
    <div class="bg-orb bg-orb-right" aria-hidden="true"></div>

    <header class="dashboard-header">
      <div class="hero-top">
        <div class="title-wrap">
          <p class="eyebrow">Espace administration d'entité</p>
          <h1>{{ institutionName }}</h1>
          <p>{{ institutionSubtitle }}</p>
        </div>

        <div class="header-actions">
          <button type="button" class="refresh-button" :disabled="loading" @click="refreshDashboard">
            {{ loading ? 'Actualisation...' : 'Actualiser' }}
          </button>
          <button type="button" class="logout-button" @click="handleLogout">
            Déconnexion
          </button>
        </div>
      </div>
      <div class="hero-gold-bar" aria-hidden="true"></div>
    </header>

    <AppAlert v-if="error" type="error" :message="error" />

    <section class="stats-grid">
      <article v-for="card in statCards" :key="card.label" class="stat-card">
        <div class="gold-line" aria-hidden="true"></div>
        <div class="stat-icon" :class="card.tone">{{ card.icon }}</div>
        <div class="stat-copy">
          <p class="stat-label">{{ card.label }}</p>
          <p class="stat-value">{{ card.value }}</p>
        </div>
      </article>
    </section>

    <section class="content-grid">
      <article class="panel panel-wide">
        <div class="panel-header">
          <div>
            <h2>Vue d'ensemble</h2>
            <p>Lecture synthétique de l'activité rattachée à votre entité.</p>
          </div>
          <span class="sync-badge">{{ syncLabel }}</span>
        </div>

        <div class="overview-grid">
          <div v-for="item in overviewItems" :key="item.label" class="overview-item">
            <span class="overview-label">{{ item.label }}</span>
            <strong>{{ item.value }}</strong>
            <small>{{ item.detail }}</small>
          </div>
        </div>

        <div class="operational-strip">
          <article class="operational-item">
            <span>Taux de traitement</span>
            <strong>{{ completionRate }}%</strong>
            <small>{{ closedTextsCount }} texte(s) finalisé(s)</small>
          </article>
          <article class="operational-item">
            <span>Alertes non lues</span>
            <strong>{{ unreadNotificationsCount }}</strong>
            <small>À surveiller en priorité</small>
          </article>
          <article class="operational-item" :class="pressureTone">
            <span>Pression opérationnelle</span>
            <strong>{{ pressureLabel }}</strong>
            <small>Basée sur textes actifs et alertes</small>
          </article>
        </div>
      </article>

      <article class="panel">
        <div class="panel-header">
          <div>
            <h2>Session active</h2>
            <p>Compte actuellement connecté sur l'espace ministère.</p>
          </div>
        </div>

        <div class="identity-card">
          <p class="identity-name">{{ currentUserName }}</p>
          <p>{{ currentUserEmail }}</p>
          <div class="identity-meta">
            <span>Rôle: {{ currentUserRole }}</span>
            <span>Institution: {{ institutionShortName }}</span>
          </div>
        </div>
      </article>

      <article class="panel">
        <div class="panel-header">
          <div>
            <h2>Périmètre couvert</h2>
            <p>Volumes actuellement rattachés à votre institution.</p>
          </div>
        </div>

        <ul class="scope-list">
          <li v-for="item in scopeItems" :key="item.title">
            <NuxtLink :to="item.path" class="scope-link">
              <span>
                <strong>{{ item.title }}</strong>
              </span>
              <span class="scope-right">
                <small>Ouvrir</small>
              </span>
            </NuxtLink>
          </li>
        </ul>
      </article>

      <article class="panel">
        <div class="panel-header">
          <div>
            <h2>Rythme de suivi</h2>
            <p>Repères rapides pour le pilotage quotidien.</p>
          </div>
        </div>

        <div class="mini-metrics">
          <div class="mini-metric">
            <span>Lois</span>
            <strong>{{ lawsCount }}</strong>
          </div>
          <div class="mini-metric">
            <span>Arrêtés</span>
            <strong>{{ decretsCount }}</strong>
          </div>
          <div class="mini-metric">
            <span>Ordonnances</span>
            <strong>{{ ordonnancesCount }}</strong>
          </div>
          <div class="mini-metric">
            <span>Notifications</span>
            <strong>{{ notificationsCount }}</strong>
          </div>
        </div>
      </article>
    </section>

    <p v-if="loading" class="status">Chargement des données...</p>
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

const { fetchMe, logout, user } = useAuth()
const { readCollection } = useSuperAdminApi()

const loading = ref(false)
const error = ref('')
const lastSyncAt = ref<string | null>(null)

const institution = ref<any | null>(null)
const institutionUsersCount = ref(0)
const notificationsCount = ref(0)
const unreadNotificationsCount = ref(0)
const lawsCount = ref(0)
const decretsCount = ref(0)
const ordonnancesCount = ref(0)
const openTextsCount = ref(0)

const currentUser = computed(() => user.value as any)

const institutionName = computed(() => institution.value?.nom || 'Dashboard entité')
const institutionShortName = computed(() => institution.value?.sigle || 'Institution')
const institutionSubtitle = computed(() => {
  if (!institution.value) {
    return 'Vue consolidée de votre institution avec les données disponibles dans la plateforme.'
  }

  return `Pilotage local des textes, comptes et alertes pour ${institution.value.nom}.`
})

const currentUserName = computed(() => {
  const current = currentUser.value
  if (!current) return 'Administrateur d entité'
  return [current.nom, current.prenom].filter(Boolean).join(' ') || current.email || 'Administrateur d entité'
})

const currentUserEmail = computed(() => {
  return currentUser.value?.email || 'Adresse email indisponible'
})

const currentUserRole = computed(() => {
  if (currentUser.value?.is_supra_admin) return 'Super administrateur'
  return 'Administrateur d entité'
})

const textsCount = computed(() => lawsCount.value + decretsCount.value + ordonnancesCount.value)
const closedTextsCount = computed(() => Math.max(textsCount.value - openTextsCount.value, 0))
const completionRate = computed(() => {
  if (!textsCount.value) return 0
  return Math.round((closedTextsCount.value / textsCount.value) * 100)
})

const pressureLabel = computed(() => {
  if (openTextsCount.value >= 8 || unreadNotificationsCount.value >= 6) return 'Élevée'
  if (openTextsCount.value >= 4 || unreadNotificationsCount.value >= 3) return 'Moyenne'
  return 'Faible'
})

const pressureTone = computed(() => {
  if (pressureLabel.value === 'Élevée') return 'pressure-high'
  if (pressureLabel.value === 'Moyenne') return 'pressure-medium'
  return 'pressure-low'
})

const syncLabel = computed(() => {
  if (!lastSyncAt.value) return 'Synchronisation en attente'
  return `Mis à jour à ${lastSyncAt.value}`
})

const statCards = computed(() => [
  { label: 'Agents rattachés', value: institutionUsersCount.value, icon: '•', tone: 'tone-blue' },
  { label: 'Textes suivis', value: textsCount.value, icon: '[]', tone: 'tone-slate' },
  { label: 'Textes actifs', value: openTextsCount.value, icon: '~', tone: 'tone-indigo' },
  { label: 'Alertes', value: notificationsCount.value, icon: '!', tone: 'tone-amber' },
])

const overviewItems = computed(() => [
  { label: 'Institution', value: institutionShortName.value, detail: institutionName.value },
  { label: 'Comptes locaux', value: institutionUsersCount.value, detail: 'Utilisateurs rattachés à votre entité' },
  { label: 'Portefeuille textes', value: textsCount.value, detail: 'Lois, arrêtés et ordonnances associés' },
  { label: 'Éléments en cours', value: openTextsCount.value, detail: 'Textes non finalisés dans le périmètre' },
])

const scopeItems = computed(() => [
  {
    title: 'Utilisateurs de l entité',
    path: '/ministere/users',
  },
  {
    title: 'Flux législatif',
    path: '/ministere/flux-legislatif',
  },
  {
    title: 'Surveillance active',
    path: '/ministere/surveillance-active',
  },
  {
    title: 'Charge en cours',
    path: '/ministere/charge-en-cours',
  },
])

function countOpenTexts(items: any[]) {
  return items.filter((item) => {
    const state = String(item?.etat || item?.statut || '').trim().toUpperCase()
    return state !== '' && state !== 'VALIDE' && state !== 'VALIDÉ'
  }).length
}

async function loadDashboard() {
  loading.value = true
  error.value = ''

  try {
    const current = await fetchMe()

    if (!current) {
      await navigateTo('/login')
      return
    }

    if (current.is_supra_admin) {
      await navigateTo('/super-admin')
      return
    }

    const institutionId = Number(current.institution_id || 0)
    if (!institutionId) {
      error.value = 'Aucune institution n est rattachée à ce compte.'
      return
    }

    const [institutionsResult, usersResult, loisResult, decretsResult, ordonnancesResult, notificationsResult] = await Promise.allSettled([
      readCollection('/institutions'),
      readCollection('/users'),
      readCollection('/lois'),
      readCollection('/decrets'),
      readCollection('/ordonnances'),
      readCollection('/notifications'),
    ])

    const institutions = institutionsResult.status === 'fulfilled' ? institutionsResult.value : []
    const users = usersResult.status === 'fulfilled' ? usersResult.value : []
    const lois = loisResult.status === 'fulfilled' ? loisResult.value : []
    const decrets = decretsResult.status === 'fulfilled' ? decretsResult.value : []
    const ordonnances = ordonnancesResult.status === 'fulfilled' ? ordonnancesResult.value : []
    const notifications = notificationsResult.status === 'fulfilled' ? notificationsResult.value : []

    if (!institutions.length && institutionsResult.status === 'rejected') {
      throw new Error('Impossible de charger les informations institutionnelles.')
    }

    institution.value = institutions.find((entry: any) => Number(entry.id) === institutionId) || null
    institutionUsersCount.value = users.filter((entry: any) => Number(entry.institution_id) === institutionId && !entry.is_supra_admin).length

    const institutionLaws = lois.filter((entry: any) => Number(entry.institution_id) === institutionId)
    const institutionDecrets = decrets.filter((entry: any) => Number(entry.institution_id) === institutionId)
    const institutionOrdonnances = ordonnances.filter((entry: any) => Number(entry.institution_id) === institutionId)
    const institutionNotifications = notifications.filter((entry: any) => {
      if (entry?.institution_id == null) return true
      return Number(entry.institution_id) === institutionId
    })

    lawsCount.value = institutionLaws.length
    decretsCount.value = institutionDecrets.length
    ordonnancesCount.value = institutionOrdonnances.length
    notificationsCount.value = institutionNotifications.length
    unreadNotificationsCount.value = institutionNotifications.filter((entry: any) => !entry?.is_read).length
    openTextsCount.value = countOpenTexts(institutionLaws) + countOpenTexts(institutionDecrets) + countOpenTexts(institutionOrdonnances)

    lastSyncAt.value = new Date().toLocaleTimeString('fr-FR', {
      hour: '2-digit',
      minute: '2-digit',
    })
  } catch (err: any) {
    error.value = err?.message || 'Impossible de charger le tableau de bord entité.'
  } finally {
    loading.value = false
  }
}

async function handleLogout() {
  logout()
  await navigateTo('/login')
}

async function refreshDashboard() {
  await loadDashboard()
}

onMounted(loadDashboard)
</script>

<style scoped>
.entity-dashboard-page {
  position: relative;
  min-height: 100vh;
  padding: 1.25rem;
  background:
    radial-gradient(circle at 10% -8%, #dce8ff 0%, #eef4ff 35%, #f3f6fb 72%),
    radial-gradient(circle at 90% 6%, rgba(242, 207, 122, 0.22) 0%, transparent 28%),
    #f3f4f6;
  color: #101828;
  overflow: hidden;
}

.bg-orb {
  position: absolute;
  border-radius: 999px;
  pointer-events: none;
  z-index: 0;
}

.bg-orb-left {
  width: 280px;
  height: 280px;
  top: 190px;
  left: -140px;
  background: radial-gradient(circle, rgba(31, 87, 190, 0.16), rgba(31, 87, 190, 0));
}

.bg-orb-right {
  width: 320px;
  height: 320px;
  top: 120px;
  right: -170px;
  background: radial-gradient(circle, rgba(224, 178, 77, 0.2), rgba(224, 178, 77, 0));
}

.dashboard-header {
  position: relative;
  z-index: 1;
  display: flex;
  flex-direction: column;
  gap: 0;
  margin-bottom: 1rem;
  padding: 0.95rem 1rem 0.85rem;
  border-radius: 18px;
  border: 1px solid #7aa2de;
  background: linear-gradient(118deg, #1642a8 0%, #1f57be 42%, #245fcb 68%, #b57e18 140%);
  box-shadow: 0 18px 36px rgba(18, 55, 140, 0.28);
  overflow: hidden;
}

.hero-top {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 0.9rem;
}

.hero-gold-bar {
  margin-top: 0.85rem;
  height: 3px;
  border-radius: 4px;
  background: linear-gradient(90deg, rgba(224, 178, 52, 0) 0%, #e0be3e 25%, #f2d96a 55%, #c89f31 80%, rgba(200, 159, 49, 0) 100%);
}

.eyebrow {
  margin: 0 0 0.3rem;
  color: #dbe8ff;
  font-size: 0.76rem;
  font-weight: 800;
  letter-spacing: 0.08em;
  text-transform: uppercase;
}

.title-wrap h1 {
  margin: 0;
  font-size: clamp(1.55rem, 2.6vw, 2rem);
  font-weight: 800;
  color: #ffffff;
}

.title-wrap p {
  margin: 0.35rem 0 0;
  color: #dbe8ff;
  font-size: 0.9rem;
}

.header-actions {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  flex-shrink: 0;
}

.refresh-button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: fit-content;
  border: 1px solid rgba(202, 222, 255, 0.65);
  background: rgba(15, 35, 65, 0.25);
  color: #f0f6ff;
  border-radius: 7px;
  padding: 0.2rem 0.46rem;
  font-weight: 700;
  font-size: 0.7rem;
  line-height: 1;
  cursor: pointer;
}

.refresh-button:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.refresh-button:hover:not(:disabled) {
  background: rgba(15, 35, 65, 0.36);
}

.logout-button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: fit-content;
  border: none;
  border-radius: 7px;
  padding: 0.2rem 0.46rem;
  background: rgba(15, 35, 65, 0.88);
  color: #fff;
  font-weight: 700;
  font-size: 0.7rem;
  line-height: 1;
  cursor: pointer;
  box-shadow: 0 6px 14px rgba(15, 35, 65, 0.22);
  border: 1px solid rgba(209, 224, 255, 0.32);
}

.logout-button:hover {
  background: rgba(18, 43, 82, 0.94);
}

.stats-grid {
  position: relative;
  z-index: 1;
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 0.75rem;
}

.stat-card {
  position: relative;
  display: flex;
  align-items: center;
  gap: 0.75rem;
  background: linear-gradient(180deg, #ffffff 0%, #f9fbff 100%);
  border: 1px solid #c7d8f2;
  border-radius: 14px;
  padding: 0.85rem 0.82rem 0.78rem;
  min-height: 78px;
  box-shadow: 0 8px 20px rgba(27, 70, 145, 0.09);
}

.gold-line {
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  height: 3px;
  border-radius: 16px 16px 0 0;
  background: linear-gradient(90deg, #c89f31 0%, #e0be63 48%, #c89f31 100%);
}

.stat-icon {
  width: 34px;
  height: 34px;
  border-radius: 10px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-weight: 800;
  font-size: 1rem;
  flex-shrink: 0;
}

.tone-blue {
  background: #e8f1ff;
  color: #174ea6;
}

.tone-slate {
  background: #eef2f6;
  color: #334155;
}

.tone-indigo {
  background: #edf0ff;
  color: #4338ca;
}

.tone-amber {
  background: #fff3df;
  color: #b45309;
}

.stat-copy {
  min-width: 0;
}

.stat-label {
  margin: 0;
  color: #475467;
  font-size: 0.84rem;
}

.stat-value {
  margin: 0.1rem 0 0;
  color: #0f172a;
  font-size: 1.5rem;
  font-weight: 800;
  line-height: 1;
}

.content-grid {
  position: relative;
  z-index: 1;
  margin-top: 0.95rem;
  display: grid;
  grid-template-columns: 1.6fr 1fr;
  gap: 0.8rem;
}

.panel {
  background: linear-gradient(180deg, #ffffff 0%, #fbfdff 100%);
  border: 1px solid #c9daf4;
  border-radius: 14px;
  padding: 0.9rem;
  box-shadow: 0 10px 24px rgba(24, 72, 157, 0.08);
}

.panel-wide {
  grid-column: 1 / 2;
}

.panel-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 1rem;
  margin-bottom: 0.75rem;
}

.panel-header h2 {
  margin: 0;
  font-size: 1rem;
  color: #0f172a;
}

.panel-header p {
  margin: 0.25rem 0 0;
  color: #667085;
  font-size: 0.84rem;
}

.sync-badge {
  display: inline-flex;
  align-items: center;
  border-radius: 999px;
  padding: 0.35rem 0.62rem;
  background: #edf3ff;
  color: #1f4ca2;
  font-size: 0.76rem;
  font-weight: 700;
  border: 1px solid #c6d8f6;
}

.overview-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 0.65rem;
}

.overview-item,
.identity-card,
.mini-metric,
.scope-card {
  border: 1px solid #d7e4f8;
  border-radius: 12px;
  padding: 0.72rem;
  background: #f8fbff;
}

.overview-label,
.mini-metric span {
  display: block;
  color: #667085;
  font-size: 0.78rem;
}

.overview-item strong,
.mini-metric strong,
.scope-card em {
  display: block;
  color: #0f172a;
  font-size: 1.25rem;
  font-weight: 800;
  margin-top: 0.2rem;
  font-style: normal;
}

.overview-item small,
.scope-card small {
  display: block;
  margin-top: 0.25rem;
  color: #667085;
  font-size: 0.74rem;
}

.operational-strip {
  margin-top: 0.7rem;
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 0.65rem;
}

.operational-item {
  border: 1px solid #d7e4f8;
  border-radius: 12px;
  background: #f8fbff;
  padding: 0.7rem;
}

.operational-item span {
  display: block;
  color: #667085;
  font-size: 0.77rem;
}

.operational-item strong {
  display: block;
  margin-top: 0.2rem;
  color: #0f172a;
  font-size: 1.12rem;
  font-weight: 800;
}

.operational-item small {
  display: block;
  margin-top: 0.2rem;
  color: #667085;
  font-size: 0.74rem;
}

.operational-item.pressure-high {
  border-color: #fdcaca;
  background: #fff5f5;
}

.operational-item.pressure-high strong {
  color: #b42318;
}

.operational-item.pressure-medium {
  border-color: #f2d39a;
  background: #fff9ee;
}

.operational-item.pressure-medium strong {
  color: #b45309;
}

.operational-item.pressure-low {
  border-color: #bde8cd;
  background: #f2fff6;
}

.operational-item.pressure-low strong {
  color: #166534;
}

.identity-name {
  margin: 0;
  color: #0f172a;
  font-size: 1.02rem;
  font-weight: 800;
}

.identity-card p {
  margin: 0.3rem 0 0;
  color: #475467;
}

.identity-meta {
  display: flex;
  flex-wrap: wrap;
  gap: 0.45rem;
  margin-top: 0.65rem;
}

.identity-meta span {
  border-radius: 999px;
  background: #edf3ff;
  color: #1d4ed8;
  padding: 0.28rem 0.54rem;
  font-size: 0.74rem;
  font-weight: 700;
}

.scope-list {
  list-style: none;
  padding: 0;
  margin: 0;
}

.scope-list li + li {
  margin-top: 0.5rem;
}

.scope-card {
  width: 100%;
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 1rem;
}

.scope-link {
  width: 100%;
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 1rem;
  border: 1px solid #d7e4f8;
  border-radius: 12px;
  padding: 0.72rem;
  background: #f8fbff;
  text-decoration: none;
}

.scope-link:hover {
  border-color: #8daeea;
  background: #edf3ff;
}

.scope-right {
  text-align: right;
}

.scope-right small {
  display: block;
  margin-top: 0.15rem;
  color: #1d4ed8;
  font-size: 0.74rem;
  font-weight: 700;
}

.scope-card strong {
  display: block;
  color: #0f172a;
  font-size: 0.88rem;
}

.mini-metrics {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.65rem;
}

.status {
  margin: 1rem 0 0;
  font-weight: 600;
  color: #1d4ed8;
}

.status.error {
  color: #b42318;
}

@media (max-width: 1280px) {
  .stats-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .overview-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .operational-strip {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 980px) {
  .content-grid {
    grid-template-columns: 1fr;
  }

  .panel-wide {
    grid-column: auto;
  }
}

@media (max-width: 640px) {
  .entity-dashboard-page {
    padding: 1rem;
  }

  .dashboard-header,
  .header-actions,
  .panel-header,
  .scope-card {
    flex-direction: column;
    align-items: flex-start;
  }

  .stats-grid,
  .overview-grid,
  .mini-metrics {
    grid-template-columns: 1fr;
  }

  .logout-button {
    width: 100%;
  }
}
</style>