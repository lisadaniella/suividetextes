<template>
  <div class="admin-section-page">
    <div class="bg-orb bg-orb-left"></div>
    <div class="bg-orb bg-orb-right"></div>

    <header class="hero-header">
      <div class="hero-inner">
        <div class="hero-text">
          <button type="button" class="back-button" @click="goBack">Retour</button>
          <h1>Notifications & alertes</h1>
          <p>Liste des notifications système avec statut de lecture.</p>
        </div>
        <div class="hero-badge" aria-hidden="true">
          <span class="badge-icon">🔔</span>
          <span class="badge-label">Notifications</span>
        </div>
      </div>
      <div class="hero-gold-bar" aria-hidden="true"></div>
    </header>

    <section class="kpi-grid">
      <article class="kpi-card">
        <div class="gold-line"></div>
        <div class="kpi-content">
          <span class="kpi-label">Total</span>
          <strong class="kpi-value">{{ notifications.length }}</strong>
        </div>
      </article>
      <article class="kpi-card">
        <div class="gold-line"></div>
        <div class="kpi-content">
          <span class="kpi-label">À traiter</span>
          <strong class="kpi-value">{{ notifications.filter((n: any) => !n.is_read).length }}</strong>
        </div>
      </article>
    </section>

    <AppAlert v-if="error" type="error" :message="error" />

    <section class="list-card">
      <div class="list-head">
        <h2>Notifications</h2>
        <span>{{ notifications.length }} éléments</span>
      </div>

      <div class="notification-list">
        <article v-for="notification in notifications" :key="notification.id" class="notification-item">
          <div>
            <h3>{{ notification.title || 'Notification système' }}</h3>
            <p>{{ notification.message || 'Aucun détail disponible.' }}</p>
          </div>
          <span class="pill" :class="notification.is_read ? 'pill-muted' : 'pill-alert'">
            {{ notification.is_read ? 'Lue' : 'À traiter' }}
          </span>
        </article>
      </div>
    </section>
  </div>
</template>

<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { navigateTo, useRouter } from '#app'
import useSuperAdminApi from '@/composables/useSuperAdminApi'

definePageMeta({
  middleware: ['auth', 'super-admin'],
})

const { readCollection } = useSuperAdminApi()
const router = useRouter()
const notifications = ref<any[]>([])
const error = ref('')

async function goBack() {
  if (process.client && window.history.length > 1) {
    router.back()
    return
  }
  await navigateTo('/super-admin')
}

onMounted(async () => {
  try {
    notifications.value = await readCollection('/notifications')
  } catch (err: any) {
    error.value = err?.message || 'Impossible de charger les notifications.'
  }
})
</script>

<style scoped>
.admin-section-page {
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

.hero-header {
  position: relative;
  z-index: 1;
  margin-bottom: 1rem;
  padding: 1.1rem 1.2rem 1rem;
  border-radius: 18px;
  border: 1px solid #7aa2de;
  background: linear-gradient(118deg, #1642a8 0%, #1f57be 42%, #245fcb 68%, #b57e18 140%);
  box-shadow: 0 18px 36px rgba(18, 55, 140, 0.28);
  overflow: hidden;
}

.hero-header h1 {
  margin: 0;
  font-size: clamp(1.35rem, 2.2vw, 1.8rem);
  font-weight: 800;
  color: #ffffff;
  text-shadow: 0 2px 8px rgba(10, 35, 90, 0.35);
}

.hero-header p {
  margin: 0.3rem 0 0;
  color: #c8dcff;
  font-size: 0.88rem;
  max-width: 520px;
}

.hero-inner {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
}

.hero-text {
  display: flex;
  flex-direction: column;
}

.hero-badge {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.4rem;
  background: rgba(255, 255, 255, 0.1);
  border: 1px solid rgba(255, 255, 255, 0.22);
  border-radius: 14px;
  padding: 0.7rem 1rem;
  flex-shrink: 0;
  backdrop-filter: blur(6px);
}

.badge-icon {
  font-size: 1.6rem;
  line-height: 1;
}

.badge-label {
  color: rgba(255, 255, 255, 0.85);
  font-size: 0.7rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.07em;
  white-space: nowrap;
}

.hero-gold-bar {
  margin-top: 0.85rem;
  height: 3px;
  border-radius: 4px;
  background: linear-gradient(90deg, rgba(224, 178, 52, 0) 0%, #e0be3e 25%, #f2d96a 55%, #c89f31 80%, rgba(200, 159, 49, 0) 100%);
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
  margin-bottom: 0.4rem;
  transition: background 0.15s;
}

.back-button:hover {
  background: rgba(224, 178, 52, 0.22);
  border-color: rgba(242, 210, 90, 0.7);
}

.kpi-grid {
  position: relative;
  z-index: 1;
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.75rem;
  margin-bottom: 1rem;
}

.kpi-card {
  position: relative;
  display: flex;
  align-items: center;
  background: linear-gradient(180deg, #ffffff 0%, #f9fbff 100%);
  border: 1px solid #c7d8f2;
  border-radius: 14px;
  padding: 0.85rem;
  min-height: 72px;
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

.kpi-content {
  width: 100%;
}

.kpi-label {
  display: block;
  color: #475467;
  font-size: 0.85rem;
}

.kpi-value {
  display: block;
  color: #0f172a;
  font-size: 1.55rem;
  font-weight: 800;
  margin-top: 0.2rem;
  line-height: 1;
}

.list-card {
  position: relative;
  z-index: 1;
  background: linear-gradient(180deg, #ffffff 0%, #fbfdff 100%);
  border: 1px solid #c9daf4;
  border-radius: 14px;
  padding: 0.9rem;
  box-shadow: 0 10px 24px rgba(24, 72, 157, 0.08);
}

.list-card h2 {
  margin: 0;
  color: #0f172a;
  font-size: 1rem;
}

.list-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 0.6rem;
  margin-bottom: 0.75rem;
}

.list-head span {
  color: #667085;
  font-size: 0.85rem;
}

.notification-list {
  display: grid;
  gap: 0.65rem;
}

.notification-item {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 1rem;
  border: 1px solid #c9daf4;
  border-radius: 12px;
  padding: 0.72rem;
  background: linear-gradient(180deg, #fafbfd 0%, #f5f8fd 100%);
}

.notification-item h3 {
  margin: 0;
  color: #0f172a;
  font-size: 0.95rem;
}

.notification-item p {
  margin: 0.35rem 0 0;
  color: #667085;
  font-size: 0.85rem;
}

.pill {
  display: inline-flex;
  align-items: center;
  border-radius: 999px;
  padding: 0.4rem 0.75rem;
  font-size: 0.78rem;
  font-weight: 700;
  white-space: nowrap;
}

.pill-muted {
  background: #eef2f6;
  color: #475467;
}

.pill-alert {
  background: #fff1f3;
  color: #c01048;
}

@media (max-width: 640px) {
  .list-head,
  .notification-item {
    flex-direction: column;
    align-items: flex-start;
  }

  .kpi-grid {
    grid-template-columns: repeat(1, minmax(0, 1fr));
  }
}
</style>