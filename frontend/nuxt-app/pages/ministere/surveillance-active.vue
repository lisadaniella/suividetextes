<template>
  <div class="entity-subpage">
    <header class="hero-header">
      <div>
        <button type="button" class="back-button" @click="goBack">Retour</button>
        <h1>Surveillance active</h1>
        <p>Notifications liées à votre institution.</p>
      </div>
      <div class="hero-gold-bar" aria-hidden="true"></div>
    </header>

    <AppAlert v-if="error" type="error" :message="error" />

    <section class="kpi-grid">
      <article class="kpi-card">
        <div class="gold-line" aria-hidden="true"></div>
        <span>Total notifications</span>
        <strong>{{ notifications.length }}</strong>
      </article>
      <article class="kpi-card">
        <div class="gold-line" aria-hidden="true"></div>
        <span>Non lues</span>
        <strong>{{ unreadCount }}</strong>
      </article>
    </section>

    <section class="panel">
      <h2>Liste des alertes</h2>
      <ul v-if="notifications.length" class="notification-list">
        <li v-for="entry in notifications" :key="entry.id">
          <strong>{{ entry.titre || entry.title || 'Notification' }}</strong>
          <p>{{ entry.message || entry.contenu || '-' }}</p>
          <small>{{ entry.is_read ? 'Lue' : 'Non lue' }}</small>
        </li>
      </ul>
      <p v-else class="empty">Aucune notification dans le périmètre actuel.</p>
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
const notifications = ref<any[]>([])

const unreadCount = computed(() => notifications.value.filter((entry: any) => !entry?.is_read).length)

async function loadData() {
  error.value = ''

  try {
    const current = await fetchMe()

    if (!current || current.is_supra_admin) {
      await navigateTo('/ministere')
      return
    }

    const institutionId = Number(current.institution_id || 0)
    const allNotifications = await readCollection('/notifications')

    notifications.value = allNotifications.filter((entry: any) => {
      if (entry?.institution_id == null) return true
      return Number(entry.institution_id) === institutionId
    })
  } catch (err: any) {
    error.value = err?.message || 'Impossible de charger les notifications.'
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
  grid-template-columns: repeat(2, minmax(0, 1fr));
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

.panel {
  background: #fff;
  border: 1px solid #c9daf4;
  border-radius: 12px;
  padding: 0.9rem;
}

.notification-list {
  list-style: none;
  padding: 0;
  margin: 0;
  display: grid;
  gap: 0.6rem;
}

.notification-list li {
  border: 1px solid #d7e4f8;
  border-radius: 10px;
  padding: 0.65rem;
  background: #f8fbff;
}

.notification-list p {
  margin: 0.25rem 0;
  color: #475467;
  font-size: 0.85rem;
}

.notification-list small {
  color: #1d4ed8;
  font-weight: 700;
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
