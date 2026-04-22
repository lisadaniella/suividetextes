<template>
  <div class="super-admin-page">
    <div class="bg-orb bg-orb-left" aria-hidden="true"></div>
    <div class="bg-orb bg-orb-right" aria-hidden="true"></div>

    <header class="dashboard-header">
      <div class="hero-top">
        <div class="title-wrap">
          <button type="button" class="back-button header-back" @click="goBack">Retour</button>
          <h1>Super Admin Dashboard</h1>
          <p>Vue centrale des accès, textes, notifications et flux système avec données réelles.</p>
        </div>

        <div class="header-actions">
          <div class="hero-badge" aria-hidden="true">
            <span class="badge-icon">🛡️</span>
            <span class="badge-label">Administration centrale</span>
          </div>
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
  { label: 'Utilisateurs', value: usersCount.value, icon: '•', tone: 'tone-blue' },
  { label: 'Textes', value: textsCount.value, icon: '[]', tone: 'tone-slate' },
  { label: 'Activités', value: activityCount.value, icon: '~', tone: 'tone-indigo' },
  { label: 'Notifications', value: notificationsCount.value, icon: '!', tone: 'tone-amber' },
  { label: 'Institutions', value: institutionsCount.value, icon: '•', tone: 'tone-blue' },
  { label: 'Sécurité', value: securityStatus.value, icon: 'O', tone: 'tone-green' },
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

.hero-badge {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.4rem;
  background: rgba(255, 255, 255, 0.1);
  border: 1px solid rgba(255, 255, 255, 0.22);
  border-radius: 14px;
  padding: 0.6rem 0.9rem;
  flex-shrink: 0;
  backdrop-filter: blur(6px);
}

.badge-icon {
  font-size: 1.5rem;
  line-height: 1;
}

.badge-label {
  color: rgba(255, 255, 255, 0.85);
  font-size: 0.68rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.07em;
  white-space: nowrap;
}

.title-wrap h1 {
  margin: 0;
  font-size: clamp(1.55rem, 2.6vw, 2rem);
  font-weight: 800;
  color: #ffffff;
}

.header-back {
  margin-bottom: 0.35rem;
}

.title-wrap p {
  margin: 0.35rem 0 0;
  color: #dbe8ff;
  font-size: 0.9rem;
}

.header-actions {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  flex-shrink: 0;
}

.back-button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: fit-content;
  gap: 0;
  border: 1px solid rgba(224, 190, 63, 0.55);
  background: rgba(224, 178, 52, 0.12);
  color: #f5e170;
  border-radius: 6px;
  padding: 0.14rem 0.36rem;
  font-weight: 700;
  font-size: 0.66rem;
  line-height: 1;
  cursor: pointer;
  letter-spacing: 0.02em;
  transition: background 0.15s;
}

.back-button:hover {
  background: rgba(224, 178, 52, 0.22);
  border-color: rgba(242, 210, 90, 0.7);
}

.logout-button {
  border: none;
  border-radius: 10px;
  padding: 0.6rem 0.95rem;
  background: rgba(15, 35, 65, 0.88);
  color: #fff;
  font-weight: 700;
  font-size: 0.9rem;
  cursor: pointer;
  box-shadow: 0 10px 24px rgba(15, 35, 65, 0.28);
  border: 1px solid rgba(209, 224, 255, 0.32);
}

.logout-button:hover {
  background: rgba(18, 43, 82, 0.94);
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
  font-size: 1.25rem;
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
  font-size: 0.88rem;
}

.scope-link small {
  display: block;
  margin-top: 0.1rem;
  color: #667085;
  font-size: 0.8rem;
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
  border-radius: 12px;
  border: 1px solid #7bb68a;
  padding: 0.8rem 1.2rem;
  text-decoration: none;
  font-weight: 800;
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
  .super-admin-page {
    padding: 1rem;
  }

  .dashboard-header {
    flex-direction: column;
    align-items: stretch;
  }

  .logout-button,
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