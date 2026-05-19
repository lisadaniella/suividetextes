<template>
  <div class="entity-dashboard-page">

    <!-- Header blanc — style agent -->
    <header class="bg-white border-b border-gray-200 sticky top-0 z-50">
      <div class="max-w-screen-xl mx-auto px-5 h-14 flex items-center gap-6">

        <!-- Logo -->
        <button type="button" class="flex items-center gap-2 shrink-0" @click="navigateTo('/')">
          <img src="/images/drapeau-seau.jpg" alt="" class="h-9 w-9 object-contain rounded-sm border border-gray-200" />
          <div class="text-left leading-snug">
            <p class="text-[13px] font-black text-[#1a3d8f]">Dikanda</p>
            <p class="text-[10px] text-gray-400 font-normal truncate max-w-[140px]">{{ institutionName }}</p>
          </div>
        </button>

        <!-- Navigation centre -->
        <nav class="hidden lg:flex items-center gap-5 flex-1 justify-center">
          <NuxtLink to="/ministere"
            class="text-[13px] font-bold text-[#1a3d8f] border-b-2 border-[#1a3d8f] pb-0.5">
            Vue d'ensemble
          </NuxtLink>
          <NuxtLink to="/ministere/users"
            class="text-[13px] text-gray-600 hover:text-[#1a3d8f] font-medium transition-colors">
            Utilisateurs
          </NuxtLink>
          <NuxtLink to="/agent"
            class="text-[13px] text-gray-600 hover:text-[#1a3d8f] font-medium transition-colors">
            Tableau agent
          </NuxtLink>
        </nav>

        <!-- Droite : actualiser + déconnexion -->
        <div class="flex items-center gap-2 shrink-0 ml-auto lg:ml-0">
          <button type="button"
            class="flex items-center gap-1.5 border border-gray-300 rounded-full px-3 py-1.5 text-[12px] font-semibold text-gray-600 hover:border-[#1a3d8f] hover:text-[#1a3d8f] transition-all disabled:opacity-50"
            :disabled="loading"
            @click="refreshDashboard">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
            </svg>
            <span class="hidden sm:inline">{{ loading ? '...' : 'Actualiser' }}</span>
          </button>
          <button type="button"
            class="flex items-center gap-1.5 border border-gray-300 rounded-full px-3.5 py-1.5 text-[12px] font-semibold text-gray-600 hover:border-red-400 hover:text-red-600 transition-all"
            @click="handleLogout">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
            </svg>
            <span class="hidden sm:inline">Déconnexion</span>
          </button>
        </div>
      </div>
    </header>

    <!-- Héro bleu — style agent -->
    <div class="relative shrink-0 overflow-hidden" style="min-height: 180px; padding-bottom: 48px;">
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
          {{ institutionName }} · {{ currentUserRole }}
        </p>
        <h1 class="text-white text-[1.75rem] font-black tracking-tight mb-2 drop-shadow-md">
          {{ currentUserName }}
        </h1>
        <p class="text-blue-200 text-[13px] font-medium">
          {{ institutionSubtitle }}
        </p>
      </div>
      <!-- Vague blanche -->
      <svg class="absolute bottom-0 left-0 w-full" viewBox="0 0 1440 60" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M0,60 C240,10 480,50 720,30 C960,10 1200,50 1440,20 L1440,60 Z" fill="white"/>
      </svg>
    </div>

    <!-- Contenu principal -->
    <div class="entity-content">
      <AppAlert v-if="error" type="error" :message="error" />

    <section class="stats-grid">
      <article v-for="card in statCards" :key="card.label" class="stat-card">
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

    <section class="bottom-cta" aria-label="Accès rapide dashboard agent">
      <NuxtLink to="/agent" class="bottom-agent-button">
        Aller au dashboard agent
      </NuxtLink>
    </section>

    <p v-if="loading" class="status">Chargement des données...</p>
    </div><!-- fin entity-content -->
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
  { label: 'Agents rattachés', value: institutionUsersCount.value, icon: '👥', tone: 'tone-blue' },
  { label: 'Textes suivis', value: textsCount.value, icon: '📄', tone: 'tone-slate' },
  { label: 'Textes actifs', value: openTextsCount.value, icon: '⚡', tone: 'tone-indigo' },
  { label: 'Alertes', value: notificationsCount.value, icon: '🔔', tone: 'tone-amber' },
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
  min-height: 100vh;
  background: #f3f6fb;
  color: #101828;
}

.entity-content {
  max-width: 1280px;
  margin: 0 auto;
  padding: 1.25rem;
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
  padding: 0.6rem 0.7rem 0.55rem;
  min-height: 56px;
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
  width: 30px;
  height: 30px;
  border-radius: 8px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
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
  font-size: 0.7rem;
}

.stat-value {
  margin: 0.1rem 0 0;
  color: #0f172a;
  font-size: 1.1rem;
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
  font-size: 0.82rem;
  color: #0f172a;
}

.panel-header p {
  margin: 0.25rem 0 0;
  color: #667085;
  font-size: 0.7rem;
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
  font-size: 0.92rem;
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
  font-size: 0.9rem;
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
  font-size: 0.84rem;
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
  font-size: 0.76rem;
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

.bottom-cta {
  position: relative;
  z-index: 1;
  margin-top: 1rem;
  display: flex;
  justify-content: flex-end;
}

.bottom-agent-button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  border-radius: 10px;
  border: 1px solid #7bb68a;
  padding: 0.5rem 0.85rem;
  text-decoration: none;
  font-weight: 700;
  font-size: 0.78rem;
  color: #065f46;
  background: linear-gradient(135deg, #dcfce7 0%, #e0f2fe 100%);
  box-shadow: 0 10px 24px rgba(8, 88, 65, 0.14);
  transition: transform 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease;
}

.bottom-agent-button:hover {
  border-color: #38b173;
  transform: translateY(-1px);
  box-shadow: 0 14px 30px rgba(8, 88, 65, 0.18);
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
  .entity-content {
    padding: 0.75rem;
  }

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

  .bottom-agent-button {
    width: 100%;
  }
}
</style>