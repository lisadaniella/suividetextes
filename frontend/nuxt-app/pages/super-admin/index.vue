<template>
  <div class="super-admin-page">

    <!-- Header blanc — style agent -->
    <header class="bg-white border-b border-gray-200 sticky top-0 z-50">
      <div class="max-w-screen-xl mx-auto px-5 h-14 flex items-center gap-6">

        <!-- Logo -->
        <button type="button" class="flex items-center gap-2 shrink-0" @click="navigateTo('/')">
          <img src="/images/drapeau-seau.jpg" alt="" class="h-9 w-9 object-contain rounded-sm border border-gray-200" />
          <div class="text-left leading-snug">
            <p class="text-[13px] font-black text-[#1a3d8f]">Dikanda</p>
            <p class="text-[10px] text-gray-400 font-normal">Super Administration</p>
          </div>
        </button>

        <!-- Navigation centre -->
        <nav class="hidden lg:flex items-center gap-5 flex-1 justify-center">
          <NuxtLink to="/super-admin"
            class="text-[13px] font-bold text-[#1a3d8f] border-b-2 border-[#1a3d8f] pb-0.5">
            Vue d'ensemble
          </NuxtLink>
          <NuxtLink to="/super-admin/users"
            class="text-[13px] text-gray-600 hover:text-[#1a3d8f] font-medium transition-colors">
            Utilisateurs
          </NuxtLink>
          <NuxtLink to="/super-admin/institutions"
            class="text-[13px] text-gray-600 hover:text-[#1a3d8f] font-medium transition-colors">
            Institutions
          </NuxtLink>
          <NuxtLink to="/super-admin/texts"
            class="text-[13px] text-gray-600 hover:text-[#1a3d8f] font-medium transition-colors">
            Textes
          </NuxtLink>
          <NuxtLink to="/super-admin/workflow"
            class="text-[13px] text-gray-600 hover:text-[#1a3d8f] font-medium transition-colors">
            Workflows
          </NuxtLink>
          <NuxtLink to="/super-admin/notifications"
            class="text-[13px] text-gray-600 hover:text-[#1a3d8f] font-medium transition-colors">
            Notifications
          </NuxtLink>
        </nav>

        <!-- Droite : déconnexion -->
        <div class="flex items-center gap-2 shrink-0 ml-auto lg:ml-0">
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
          Administration centrale · Super Admin
        </p>
        <h1 class="text-white text-[1.75rem] font-black tracking-tight mb-2 drop-shadow-md">
          {{ currentUserName }}
        </h1>
        <p class="text-blue-200 text-[13px] font-medium">
          Vue centrale des accès, textes, notifications et flux système avec données réelles.
        </p>
      </div>
      <!-- Vague blanche -->
      <svg class="absolute bottom-0 left-0 w-full" viewBox="0 0 1440 60" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M0,60 C240,10 480,50 720,30 C960,10 1200,50 1440,20 L1440,60 Z" fill="white"/>
      </svg>
    </div>

    <!-- Contenu principal -->
    <div class="sa-content">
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
            <p>Pilotage rapide des briques critiques du système.</p>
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
      </article>

      <article class="panel">
        <div class="panel-header">
          <div>
            <h2>Session active</h2>
            <p>Compte actuellement connecté sur la console centrale.</p>
          </div>
        </div>

        <div class="identity-card">
          <p class="identity-name">{{ currentUserName }}</p>
          <p>{{ currentUserEmail }}</p>
          <div class="identity-meta">
            <span>Rôle: super admin</span>
            <span>Accès: {{ securityStatus }}</span>
          </div>
        </div>
      </article>

      <article class="panel">
        <div class="panel-header">
          <div>
            <h2>Périmètre supervisé</h2>
            <p>Chaque action ouvre une page dédiée de gestion.</p>
          </div>
        </div>

        <ul class="scope-list">
          <li v-for="item in scopeItems" :key="item.path">
            <NuxtLink :to="item.path" class="scope-link" :class="item.variant ? `scope-link-${item.variant}` : ''">
              <span>
                <strong>{{ item.title }}</strong>
                <small>{{ item.meta }}</small>
              </span>
              <em>Ouvrir</em>
            </NuxtLink>
          </li>
        </ul>
      </article>

      <article class="panel">
        <div class="panel-header">
          <div>
            <h2>Indicateurs rapides</h2>
            <p>Mesures consolidées pour le suivi quotidien.</p>
          </div>
        </div>

        <div class="mini-metrics">
          <div class="mini-metric">
            <span>Circuits</span>
            <strong>{{ circuitsCount }}</strong>
          </div>
          <div class="mini-metric">
            <span>Rôles</span>
            <strong>{{ rolesCount }}</strong>
          </div>
          <div class="mini-metric">
            <span>Historique</span>
            <strong>{{ historiquesCount }}</strong>
          </div>
          <div class="mini-metric">
            <span>Interventions</span>
            <strong>{{ interventionsCount }}</strong>
          </div>
        </div>
      </article>
    </section>

    <section class="bottom-cta" aria-label="Acces rapide agent">
      <NuxtLink to="/agent?superadmin_view=1" class="bottom-agent-button">
        Aller au dashboard agent
      </NuxtLink>
    </section>

    <p v-if="loading" class="status">Chargement des données...</p>
    </div><!-- fin sa-content -->
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { navigateTo, useRouter } from '#app'
import useAuth from '@/composables/useAuth'
import useSuperAdminApi from '@/composables/useSuperAdminApi'

definePageMeta({
  middleware: ['auth', 'super-admin'],
})

const { fetchMe, logout, user } = useAuth()
const { readCollection } = useSuperAdminApi()
const router = useRouter()

async function goBack() {
  await navigateTo('/login')
}

const loading = ref(false)
const error = ref('')
const lastSyncAt = ref<string | null>(null)

const usersCount = ref(0)
const institutionsCount = ref(0)
const textsCount = ref(0)
const activityCount = ref(0)
const notificationsCount = ref(0)
const circuitsCount = ref(0)
const rolesCount = ref(0)
const historiquesCount = ref(0)
const interventionsCount = ref(0)

const currentUserName = computed(() => {
  const current = user.value as any
  if (!current) return 'Super Admin'
  return [current.nom, current.prenom].filter(Boolean).join(' ') || current.email || 'Super Admin'
})

const currentUserEmail = computed(() => {
  const current = user.value as any
  return current?.email || 'Adresse email indisponible'
})

const securityStatus = computed(() => {
  return user.value?.is_supra_admin ? 'OK' : 'Vérification requise'
})

const syncLabel = computed(() => {
  if (!lastSyncAt.value) return 'Synchronisation en attente'
  return `Mis à jour à ${lastSyncAt.value}`
})

const statCards = computed(() => [
  { label: 'Utilisateurs', value: usersCount.value, icon: '👥', tone: 'tone-blue' },
  { label: 'Textes', value: textsCount.value, icon: '📄', tone: 'tone-slate' },
  { label: 'Activités', value: activityCount.value, icon: '⚡', tone: 'tone-indigo' },
  { label: 'Notifications', value: notificationsCount.value, icon: '🔔', tone: 'tone-amber' },
  { label: 'Institutions', value: institutionsCount.value, icon: '🏛', tone: 'tone-blue' },
  { label: 'Sécurité', value: securityStatus.value, icon: '🔒', tone: 'tone-green' },
])

const overviewItems = computed(() => [
  { label: 'Comptes gérés', value: usersCount.value, detail: 'Base utilisateurs active' },
  { label: 'Institutions suivies', value: institutionsCount.value, detail: 'Ministères et entités disponibles' },
  { label: 'Textes consolidés', value: textsCount.value, detail: 'Lois, arrêtés et ordonnances' },
  { label: 'Flux métier', value: activityCount.value, detail: 'Historique + interventions' },
])

const scopeItems = computed(() => [
  { title: 'Gestion des utilisateurs', meta: `${usersCount.value} comptes`, path: '/super-admin/users' },
  { title: 'Gestion des institutions', meta: `${institutionsCount.value} entités`, path: '/super-admin/institutions' },
  { title: 'Supervision des textes', meta: `${textsCount.value} textes`, path: '/super-admin/texts' },
  { title: 'Notifications & alertes', meta: `${notificationsCount.value} alertes`, path: '/super-admin/notifications' },
  { title: 'Gestion des circuits', meta: `${circuitsCount.value} circuit(s)`, path: '/super-admin/workflow', variant: 'circuit' },
  { title: 'Plateforme agents (lecture/suppression)', meta: 'Consulter et supprimer les textes initiés', path: '/agent?superadmin_view=1', variant: 'agent' },
])

async function loadStats() {
  loading.value = true
  error.value = ''

  try {
    await fetchMe()

    const [users, institutions, lois, decrets, ordonnances, notifications, circuits, roles, historiques, interventions] = await Promise.all([
      readCollection('/users'),
      readCollection('/institutions'),
      readCollection('/lois'),
      readCollection('/decrets'),
      readCollection('/ordonnances'),
      readCollection('/notifications'),
      readCollection('/circuits'),
      readCollection('/roles'),
      readCollection('/historiques'),
      readCollection('/interventions'),
    ])

    usersCount.value = users.length
    institutionsCount.value = institutions.length
    textsCount.value = lois.length + decrets.length + ordonnances.length
    notificationsCount.value = notifications.length
    circuitsCount.value = circuits.length
    rolesCount.value = roles.length
    historiquesCount.value = historiques.length
    interventionsCount.value = interventions.length
    activityCount.value = historiques.length + interventions.length

    lastSyncAt.value = new Date().toLocaleTimeString('fr-FR', {
      hour: '2-digit',
      minute: '2-digit',
    })
  } catch (err: any) {
    error.value = err?.message || 'Impossible de charger le tableau de bord super admin.'
  } finally {
    loading.value = false
  }
}

async function handleLogout() {
  logout()
  await navigateTo('/login')
}

onMounted(loadStats)
</script>

<style scoped>
.super-admin-page {
  min-height: 100vh;
  background: #f3f6fb;
  color: #101828;
}

.sa-content {
  max-width: 1280px;
  margin: 0 auto;
  padding: 1.25rem;
}

.stats-grid {
  position: relative;
  z-index: 1;
  display: grid;
  grid-template-columns: repeat(6, minmax(0, 1fr));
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

.tone-green {
  background: #eaf9ef;
  color: #166534;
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
.mini-metric {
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
.mini-metric strong {
  display: block;
  color: #0f172a;
  font-size: 0.92rem;
  font-weight: 800;
  margin-top: 0.2rem;
}

.overview-item small {
  display: block;
  margin-top: 0.25rem;
  color: #667085;
  font-size: 0.74rem;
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

.scope-link {
  width: 100%;
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 1rem;
  border: 1px solid #c8d8f2;
  border-radius: 12px;
  background: #fbfdff;
  padding: 0.72rem;
  text-decoration: none;
}

.scope-link strong {
  display: block;
  color: #0f172a;
  font-size: 0.76rem;
}

.scope-link small {
  display: block;
  margin-top: 0.1rem;
  color: #667085;
  font-size: 0.7rem;
}

.scope-link em {
  color: #1849a9;
  font-style: normal;
  font-weight: 700;
}

.scope-link:hover {
  border-color: #8daeea;
  background: #edf3ff;
}

.scope-link-circuit {
  border-color: #c8b5ff;
  background: linear-gradient(135deg, #f5f1ff 0%, #fff7e8 100%);
}

.scope-link-circuit strong {
  color: #4c1d95;
}

.scope-link-circuit small {
  color: #6b21a8;
}

.scope-link-circuit em {
  color: #7c2d12;
}

.scope-link-circuit:hover {
  border-color: #a78bfa;
  background: linear-gradient(135deg, #ede9fe 0%, #ffedd5 100%);
}

.scope-link-agent {
  border-color: #b7d4be;
  background: linear-gradient(135deg, #eefcf0 0%, #f3fbff 100%);
}

.scope-link-agent strong {
  color: #065f46;
}

.scope-link-agent small {
  color: #0f766e;
}

.scope-link-agent em {
  color: #0c4a6e;
}

.scope-link-agent:hover {
  border-color: #86efac;
  background: linear-gradient(135deg, #dcfce7 0%, #e0f2fe 100%);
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

.status.error {
  color: #b42318;
}

@media (max-width: 1280px) {
  .stats-grid {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }

  .overview-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 980px) {
  .content-grid {
    grid-template-columns: 1fr;
  }

  .panel-wide {
    grid-column: auto;
  }

  .stats-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 640px) {
  .sa-content {
    padding: 0.75rem;
  }

  .stats-grid,
  .overview-grid,
  .mini-metrics {
    width: 100%;
    grid-template-columns: 1fr;
  }

  .scope-link,
  .panel-header {
    flex-direction: column;
    align-items: flex-start;
  }

  .bottom-agent-button {
    width: 100%;
  }
}
</style>